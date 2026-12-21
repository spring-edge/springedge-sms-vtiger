<?php
/*
 * Workflow task "SpringEdge WhatsApp": sends an approved WhatsApp template to the record's phone number(s).
 * Values, header and button values may use the record's fields ($firstname, $(account_id : (Accounts) accountname), ...).
 * Optional SMS instead when WhatsApp certainly did not send it (through SMS Notifier, so the text must match a DLT template).
 * Never throws: a WhatsApp problem must not stop the record from being saved.
 * Copyright (c) Spring Edge. MIT licence.
 */

require_once 'modules/com_vtiger_workflow/VTEntityCache.inc';
require_once 'modules/com_vtiger_workflow/VTWorkflowUtils.php';
require_once 'modules/com_vtiger_workflow/VTSimpleTemplate.inc';
require_once 'modules/SpringEdgeWhatsApp/SpringEdgeWhatsApp.php';
require_once 'modules/SpringEdgeWhatsApp/lib/whatsapp/load.php';

use Springedgevt\WhatsApp\Client as SpringedgevtWaClient;
use Springedgevt\WhatsApp\Idempotency as SpringedgevtWaIdempotency;
use Springedgevt\WhatsApp\Phone as SpringedgevtWaPhone;
use Springedgevt\WhatsApp\Templates as SpringedgevtWaTemplates;
use Springedgevt\WhatsApp\WhatsAppException as SpringedgevtWaException;

#[\AllowDynamicProperties]
class VTSpringEdgeWhatsAppTask extends VTTask
{
	public $executeImmediately = true;

	public $wa_recipient = '';
	public $wa_phone_number_id = '';
	public $wa_waba_id = '';
	public $wa_template = '';
	public $wa_values = '';
	public $wa_header = '';
	public $wa_buttons = '';
	public $wa_sms_text = '';

	/** @var object|null Transport for tests */
	public static $transport = null;

	/** @var string|null WhatsApp API address for tests ('' = SpringEdge) */
	public static $baseUrl = null;

	public function getFieldNames()
	{
		return array('wa_recipient', 'wa_phone_number_id', 'wa_waba_id', 'wa_template', 'wa_values', 'wa_header', 'wa_buttons', 'wa_sms_text');
	}

	public function doTask($entity)
	{
		try {
			$this->run($entity);
		} catch (Exception $e) {
			SpringEdgeWhatsApp::log(self::crmId($entity), '', (string) $this->wa_template, 'error', '', $e->getMessage());
		} catch (Error $e) {
			SpringEdgeWhatsApp::log(self::crmId($entity), '', (string) $this->wa_template, 'error', '', $e->getMessage());
		}
	}

	private static function crmId($entity)
	{
		$ws = (string) $entity->getId();

		return (int) substr($ws, strpos($ws, 'x') + 1);
	}

	private function run($entity)
	{
		if (function_exists('vtlib_isModuleActive') && !vtlib_isModuleActive('SpringEdgeWhatsApp')) {
			return;
		}
		$crmid = self::crmId($entity);
		$ref = trim((string) $this->wa_template);
		$apiKey = SpringEdgeWhatsApp::apiKey();
		if ('' === $apiKey) {
			SpringEdgeWhatsApp::log($crmid, '', $ref, 'skipped', '', 'No SpringEdge SMS provider with an API key (Settings > SMS Provider Configuration).');

			return;
		}

		$util = new VTWorkflowUtils();
		$admin = $util->adminUser();
		try {
			$cache = new VTEntityCache($admin);
			$wsId = $entity->getId();
			$render = function ($text) use ($cache, $wsId) {
				$t = new VTSimpleTemplate((string) $text);

				return trim(html_entity_decode(strip_tags(br2nl_vt($t->render($cache, $wsId))), ENT_QUOTES, 'UTF-8'));
			};
			$numbers = array();
			foreach (explode(',', $render($this->wa_recipient)) as $raw) {
				if ('' === trim($raw)) {
					continue;
				}
				try {
					$num = (string) SpringedgevtWaPhone::normalize($raw);
					if (!in_array($num, $numbers, true)) {
						$numbers[] = $num; // a list, not array keys: PHP would turn digit-only keys into integers
					}
				} catch (SpringedgevtWaException $e) {
					SpringEdgeWhatsApp::log($crmid, $raw, $ref, 'skipped', '', 'Not a valid phone number.');
				}
			}
			$lines = function ($text) use ($render) {
				$out = array();
				foreach (preg_split('/\r\n|\r|\n/', (string) $text) as $line) {
					if ('' !== trim($line)) {
						$out[] = $render($line);
					}
				}

				return $out;
			};
			$spec = array('values' => $lines($this->wa_values), 'header' => $render($this->wa_header), 'buttons' => $lines($this->wa_buttons));
			$smsText = $render($this->wa_sms_text);
			$modified = (string) $entity->get('modifiedtime');
		} finally {
			$util->revertUser();
		}
		if (!$numbers) {
			SpringEdgeWhatsApp::log($crmid, '', $ref, 'skipped', '', 'The record has no phone number in the chosen field(s).');

			return;
		}

		$cfg = array('apiKey' => $apiKey, 'phoneNumberId' => trim((string) $this->wa_phone_number_id), 'wabaId' => trim((string) $this->wa_waba_id),
			'timeoutMs' => 15000, 'maxRetries' => 0, 'userAgent' => 'springedge-vtiger-whatsapp/0.2.0');
		// Test labs only: config.inc.php may define SPRINGEDGE_WA_BASE_URL to reach a stand-in. Not set = SpringEdge.
		$base = null !== self::$baseUrl ? self::$baseUrl : (defined('SPRINGEDGE_WA_BASE_URL') ? (string) SPRINGEDGE_WA_BASE_URL : '');
		if ('' !== $base) {
			$cfg['baseUrl'] = $base;
		}
		if (null !== self::$transport) {
			$cfg['transport'] = self::$transport;
		}
		$problem = '' === $cfg['phoneNumberId'] || '' === $cfg['wabaId'] ? 'Phone number ID and WABA ID are required (SpringEdge panel: WhatsApp > Connections).' : '';
		$template = null;
		if ('' === $problem) {
			try {
				$client = new SpringedgevtWaClient($cfg);
				$template = self::findTemplate($client, $ref);
				if (null === $template) {
					$problem = 'No approved WhatsApp template "' . $ref . '" (give it as name|language, e.g. order_update|en).';
				} else {
					$built = self::buildValues($template, $spec);
					SpringedgevtWaTemplates::build($template, $built);
				}
			} catch (SpringedgevtWaException $e) {
				if ('unknown' === $e->getKind() || 'retry' === $e->getKind()) {
					foreach ($numbers as $n) {
						SpringEdgeWhatsApp::log($crmid, $n, $ref, 'failed', '', 'Could not read the WhatsApp templates: ' . self::errorText($e));
					}

					return;
				}
				$problem = self::errorText($e);
			}
		}

		foreach ($numbers as $number) {
			if ('' !== $problem) {
				SpringEdgeWhatsApp::log($crmid, $number, $ref, 'skipped', '', $problem);
				$this->smsInstead($crmid, $number, $smsText, $ref);
				continue;
			}
			try {
				$res = $client->sendTemplateWithValues($number, $template, $built, array(
					'idempotencyKey' => self::idempotencyKey($this->id, $crmid, $number, $modified),
					'reference' => 'vt-' . $crmid,
				));
				SpringEdgeWhatsApp::log($crmid, $number, $ref, '' !== (string) $res['messageStatus'] ? strtolower((string) $res['messageStatus']) : 'sent', $res['messageId'], 'WhatsApp sent');
			} catch (SpringedgevtWaException $e) {
				$unknown = !$e->canFallBackToSms();
				SpringEdgeWhatsApp::log($crmid, $number, $ref, $unknown ? 'unknown' : 'failed', '', self::errorText($e) . ($unknown ? ' Not resent: it may have gone out.' : ''));
				if (!$unknown) {
					$this->smsInstead($crmid, $number, $smsText, $ref);
				}
			}
		}
	}

	/**
	 * SMS through SMS Notifier (the SpringEdge provider) when WhatsApp certainly did not send; only if an SMS text is set.
	 */
	private function smsInstead($crmid, $number, $text, $ref)
	{
		if ('' === $text || !class_exists('SMSNotifier') && !self::loadSmsNotifier()) {
			return;
		}
		if (!SMSNotifier::checkServer()) {
			SpringEdgeWhatsApp::log($crmid, $number, $ref, 'sms-skipped', '', 'No active SMS provider for the SMS instead.');

			return;
		}
		global $current_user;
		$id = SMSNotifier::sendsms($text, array($number), isset($current_user->id) ? $current_user->id : 1, array($crmid));
		SpringEdgeWhatsApp::log($crmid, $number, $ref, 'sms', (string) $id, 'SMS sent instead (SMS Notifier record ' . $id . ')');
	}

	private static function loadSmsNotifier()
	{
		if (is_file('modules/SMSNotifier/SMSNotifier.php')) {
			require_once 'modules/SMSNotifier/SMSNotifier.php';
		}

		return class_exists('SMSNotifier');
	}

	public static function findTemplate($client, $ref)
	{
		$parts = explode('|', (string) $ref, 2);
		if (2 !== count($parts) || '' === trim($parts[0]) || '' === trim($parts[1])) {
			return null;
		}
		foreach ($client->listTemplates(array('name' => trim($parts[0]))) as $t) {
			if (isset($t['language'], $t['status']) && (string) $t['language'] === trim($parts[1]) && 'APPROVED' === strtoupper((string) $t['status'])) {
				return $t;
			}
		}

		return null;
	}

	/**
	 * Body: one line per {{1}}, {{2}}... in order, or name=value lines for named variables. Header: text, or an https link
	 * for an image/video/PDF header. Buttons: one line per button that takes a value, in button order.
	 */
	public static function buildValues(array $template, array $spec)
	{
		$req = SpringedgevtWaTemplates::requirements($template);
		$out = array();
		if ($req['body']['variables']) {
			$body = array();
			foreach ($spec['values'] as $i => $line) {
				if ($req['body']['named'] && preg_match('/^\s*([A-Za-z0-9_]+)\s*=\s?(.*)$/s', $line, $m) && in_array($m[1], $req['body']['variables'], true)) {
					$body[$m[1]] = $m[2];
				} else {
					$body[(string) ($i + 1)] = $line;
				}
			}
			$out['body'] = $body;
		}
		if (null !== $req['header'] && '' !== $spec['header']) {
			$out['header'] = 'TEXT' === $req['header']['format'] ? array('text' => $spec['header']) : (preg_match('#^https://#i', $spec['header']) ? array('link' => $spec['header']) : array('id' => $spec['header']));
		}
		if ('AUTHENTICATION' !== $req['category'] && $spec['buttons']) {
			$slots = array();
			foreach ($req['buttons'] as $b) {
				if ($b['needsValue']) {
					$slots[] = $b['index'];
				}
			}
			if (count($spec['buttons']) > count($slots)) {
				$msg = 'The template has ' . count($slots) . ' button(s) that take a value, but ' . count($spec['buttons']) . ' button values are set.';
				throw new SpringedgevtWaException($msg, 'invalid', null, null, $msg);
			}
			foreach ($spec['buttons'] as $i => $v) {
				$out['buttons'][$slots[$i]] = $v;
			}
		}

		return $out;
	}

	/**
	 * Same workflow task, record, number and record version (modified time) = same key: a retried save never sends twice.
	 */
	public static function idempotencyKey($taskId, $crmid, $number, $modified)
	{
		global $site_URL;

		return SpringedgevtWaIdempotency::key('vt', substr(md5((string) $site_URL), 0, 8), (int) $taskId, (int) $crmid, preg_replace('/\D+/', '', $number), substr(md5($modified), 0, 10));
	}

	public static function errorText(SpringedgevtWaException $e)
	{
		$t = null !== $e->getDetails() ? (string) $e->getDetails() : $e->getMessage();

		return null !== $e->getErrorCode() ? $t . ' (code ' . $e->getErrorCode() . ')' : $t;
	}
}

if (!function_exists('br2nl_vt')) {
	/** Vtiger stores line breaks in text as <br>; turn them back into new lines. */
	function br2nl_vt($text)
	{
		return preg_replace('/<br\s*\/?>/i', "\n", (string) $text);
	}
}
