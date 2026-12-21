<?php
/*
 * SpringEdge WhatsApp for Vtiger CRM: adds a "SpringEdge WhatsApp" workflow task that sends an approved
 * WhatsApp template through SpringEdge. Uses the API key of the SpringEdge SMS provider (SMS Notifier).
 * Copyright (c) Spring Edge. MIT licence.
 */

class SpringEdgeWhatsApp
{
	const TASK = 'VTSpringEdgeWhatsAppTask';
	const LOG_TABLE = 'vtiger_springedgewa_log';

	/** @var string Folder where Vtiger looks for workflow task classes when it runs a workflow (tests change it) */
	public static $coreTasksDir = 'modules/com_vtiger_workflow/tasks';

	/**
	 * Install, update and uninstall events from vtlib.
	 */
	public function vtlib_handler($moduleName, $eventType)
	{
		if (in_array($eventType, array('module.postinstall', 'module.postupdate', 'module.enabled'), true)) {
			self::registerTask();
			self::addSettingsLink();
		} elseif ('module.disabled' === $eventType) {
			self::removeSettingsLink();
		} elseif ('module.preuninstall' === $eventType) {
			self::removeSettingsLink();
			self::unregisterTask();
		}
	}

	const LOG_URL = 'index.php?module=SpringEdgeWhatsApp&parent=Settings&view=Log';
	const LOG_LINK = 'SpringEdge WhatsApp log';

	/**
	 * Settings > Other Settings > "SpringEdge WhatsApp log" (the log page and its Refresh status button).
	 */
	public static function addSettingsLink()
	{
		$adb = PearDatabase::getInstance();
		$r = $adb->pquery('SELECT fieldid FROM vtiger_settings_field WHERE name = ?', array(self::LOG_LINK));
		if ($r && $adb->num_rows($r) > 0) {
			return;
		}
		$b = $adb->pquery('SELECT blockid FROM vtiger_settings_blocks WHERE label = ?', array('LBL_OTHER_SETTINGS'));
		if (!$b || $adb->num_rows($b) < 1) {
			return;
		}
		$blockId = (int) $adb->query_result($b, 0, 'blockid');
		$s = $adb->pquery('SELECT MAX(sequence) AS seq FROM vtiger_settings_field WHERE blockid = ?', array($blockId));
		$seq = $s && $adb->num_rows($s) > 0 ? (int) $adb->query_result($s, 0, 'seq') + 1 : 1;
		$adb->pquery('INSERT INTO vtiger_settings_field (fieldid, blockid, name, iconpath, description, linkto, sequence, active, pinned) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
			array($adb->getUniqueID('vtiger_settings_field'), $blockId, self::LOG_LINK, '', 'WhatsApp messages sent by the SpringEdge WhatsApp workflow task', self::LOG_URL, $seq, 0, 0));
	}

	public static function removeSettingsLink()
	{
		PearDatabase::getInstance()->pquery('DELETE FROM vtiger_settings_field WHERE name = ?', array(self::LOG_LINK));
	}

	/**
	 * Latest log rows, newest first.
	 */
	public static function recentLog($limit = 200)
	{
		$adb = PearDatabase::getInstance();
		$r = $adb->pquery('SELECT id, created_at, crmid, phone, template, status, message_id, note FROM ' . self::LOG_TABLE . ' ORDER BY id DESC LIMIT ' . max(1, (int) $limit), array());
		$rows = array();
		$n = $r ? $adb->num_rows($r) : 0;
		for ($i = 0; $i < $n; $i++) {
			$row = array();
			foreach (array('id', 'created_at', 'crmid', 'phone', 'template', 'status', 'message_id', 'note') as $c) {
				// Vtiger's query_result() HTML-encodes values; the page escapes them itself.
				$row[$c] = html_entity_decode((string) $adb->query_result($r, $i, $c), ENT_QUOTES, 'UTF-8');
			}
			$rows[] = $row;
		}

		return $rows;
	}

	/** @var object|null Transport for tests */
	public static $transport = null;

	/** @var string|null WhatsApp API address for tests ('' = SpringEdge) */
	public static $baseUrl = null;

	/**
	 * Asks SpringEdge for the status of messages still on their way (accepted, sent, delivered) from the last 30 days,
	 * newest first, at most $limit. Sends nothing.
	 *
	 * @return array{checked:int, changed:int, error:string}
	 */
	public static function refreshStatuses($limit = 100)
	{
		$out = array('checked' => 0, 'changed' => 0, 'error' => '');
		$apiKey = self::apiKey();
		if ('' === $apiKey) {
			$out['error'] = 'No SpringEdge SMS provider with an API key (Settings > SMS Provider Configuration).';

			return $out;
		}
		require_once 'modules/SpringEdgeWhatsApp/lib/whatsapp/load.php';
		$cfg = array('apiKey' => $apiKey, 'timeoutMs' => 15000, 'maxRetries' => 0, 'userAgent' => 'springedge-vtiger-whatsapp/0.2.0');
		// Test labs only: config.inc.php may define SPRINGEDGE_WA_BASE_URL to reach a stand-in. Not set = SpringEdge.
		$base = null !== self::$baseUrl ? self::$baseUrl : (defined('SPRINGEDGE_WA_BASE_URL') ? (string) SPRINGEDGE_WA_BASE_URL : '');
		if ('' !== $base) {
			$cfg['baseUrl'] = $base;
		}
		if (null !== self::$transport) {
			$cfg['transport'] = self::$transport;
		}
		try {
			$client = new \Springedgevt\WhatsApp\Client($cfg);
		} catch (\Exception $e) {
			$out['error'] = $e->getMessage();

			return $out;
		}
		$adb = PearDatabase::getInstance();
		$r = $adb->pquery('SELECT id, status, message_id FROM ' . self::LOG_TABLE . " WHERE status IN ('accepted', 'sent', 'delivered') AND message_id <> '' AND created_at >= ? ORDER BY id DESC LIMIT " . max(1, (int) $limit),
			array(gmdate('Y-m-d H:i:s', time() - 30 * 86400)));
		$n = $r ? $adb->num_rows($r) : 0;
		for ($i = 0; $i < $n; $i++) {
			$id = (int) $adb->query_result($r, $i, 'id');
			$old = (string) $adb->query_result($r, $i, 'status');
			try {
				$s = $client->getStatus((string) $adb->query_result($r, $i, 'message_id'));
			} catch (\Springedgevt\WhatsApp\WhatsAppException $e) {
				$out['error'] = (null !== $e->getDetails() ? (string) $e->getDetails() : $e->getMessage()) . (null !== $e->getErrorCode() ? ' (code ' . $e->getErrorCode() . ')' : '');
				// Key or account problems (and rate limits) affect every row: stop rather than repeat the same error.
				if ('retry' === $e->getKind() || in_array($e->getHttpStatus(), array(401, 403), true)) {
					break;
				}
				continue;
			}
			$out['checked']++;
			$new = strtolower((string) $s['status']);
			if ('' === $new || $new === $old) {
				continue;
			}
			$note = 'Status ' . $new . ' (refreshed)';
			if ('failed' === $new && !empty($s['errors'][0])) {
				$er = $s['errors'][0];
				$note = 'Failed: ' . trim(($er['title'] ?: $er['message']) . ($er['details'] ? ' - ' . $er['details'] : '')) . (null !== $er['code'] ? ' (code ' . $er['code'] . ')' : '');
			}
			$adb->pquery('UPDATE ' . self::LOG_TABLE . ' SET status = ?, note = ? WHERE id = ?', array(substr($new, 0, 20), substr(strip_tags($note), 0, 500), $id));
			$out['changed']++;
		}

		return $out;
	}

	/**
	 * When Vtiger runs a workflow it loads each task class from modules/com_vtiger_workflow/tasks/<Class>.inc
	 * (not from the registered classpath), a folder a module package cannot ship into. Write that loader here,
	 * as Vtiger's own SMS task has one.
	 */
	public static function writeLoader()
	{
		$file = self::$coreTasksDir . '/' . self::TASK . '.inc';
		$code = "<?php\n// Written by the SpringEdge WhatsApp module (removed when it is uninstalled).\n"
			. "if (file_exists('modules/SpringEdgeWhatsApp/workflow/" . self::TASK . ".php')) {\n"
			. "\trequire_once 'modules/SpringEdgeWhatsApp/workflow/" . self::TASK . ".php';\n}\n";

		return (is_file($file) && file_get_contents($file) === $code) || false !== @file_put_contents($file, $code);
	}

	public static function registerTask()
	{
		if (!self::writeLoader() && class_exists('Vtiger_Utils')) {
			Vtiger_Utils::Log('SpringEdge WhatsApp: could not write ' . self::$coreTasksDir . '/' . self::TASK . '.inc; make the folder writable and re-enable the module');
		}
		require_once 'modules/com_vtiger_workflow/VTTaskManager.inc';
		$adb = PearDatabase::getInstance();
		$template = function_exists('vtemplate_path') ? vtemplate_path('Tasks/' . self::TASK . '.tpl', 'Settings:Workflows') : 'modules/Settings/Workflows/Tasks/' . self::TASK . '.tpl';
		$classpath = 'modules/SpringEdgeWhatsApp/workflow/' . self::TASK . '.php';
		$r = $adb->pquery('SELECT id FROM com_vtiger_workflow_tasktypes WHERE tasktypename = ?', array(self::TASK));
		if ($adb->num_rows($r) > 0) {
			$adb->pquery('UPDATE com_vtiger_workflow_tasktypes SET label = ?, classname = ?, classpath = ?, templatepath = ? WHERE tasktypename = ?',
				array('SpringEdge WhatsApp', self::TASK, $classpath, $template, self::TASK));

			return;
		}
		VTTaskType::registerTaskType(array(
			'name' => self::TASK, 'label' => 'SpringEdge WhatsApp', 'classname' => self::TASK, 'classpath' => $classpath,
			'templatepath' => $template, 'modules' => array('include' => array(), 'exclude' => array()), 'sourcemodule' => '',
		));
	}

	/**
	 * Uninstall: workflow tasks of this type cannot load without the module (Vtiger would stop on them), so they go too.
	 */
	public static function unregisterTask()
	{
		$adb = PearDatabase::getInstance();
		$adb->pquery('DELETE FROM com_vtiger_workflowtasks WHERE task LIKE ?', array('O:' . strlen(self::TASK) . ':"' . self::TASK . '"%'));
		$adb->pquery('DELETE FROM com_vtiger_workflow_tasktypes WHERE tasktypename = ?', array(self::TASK));
		$adb->pquery('DROP TABLE IF EXISTS ' . self::LOG_TABLE, array());
		@unlink(self::$coreTasksDir . '/' . self::TASK . '.inc');
	}

	/**
	 * API key of the SpringEdge SMS provider (Settings > SMS Provider Configuration), active one first; '' when none.
	 */
	public static function apiKey()
	{
		$adb = PearDatabase::getInstance();
		$r = $adb->pquery("SELECT parameters FROM vtiger_smsnotifier_servers WHERE providertype = 'SpringEdge' ORDER BY isactive DESC LIMIT 1", array());
		if (!$r || $adb->num_rows($r) < 1) {
			return '';
		}
		$p = json_decode(html_entity_decode((string) $adb->query_result($r, 0, 'parameters'), ENT_QUOTES, 'UTF-8'), true);

		return is_array($p) && isset($p['api_key']) ? trim(html_entity_decode((string) $p['api_key'], ENT_QUOTES, 'UTF-8')) : '';
	}

	public static function log($crmid, $phone, $template, $status, $messageId, $note)
	{
		$adb = PearDatabase::getInstance();
		$adb->pquery('INSERT INTO ' . self::LOG_TABLE . ' (created_at, crmid, phone, template, status, message_id, note) VALUES (?, ?, ?, ?, ?, ?, ?)', array(
			gmdate('Y-m-d H:i:s'), (int) $crmid, substr(preg_replace('/\D+/', '', (string) $phone), 0, 20), substr((string) $template, 0, 200),
			substr((string) $status, 0, 20), substr((string) $messageId, 0, 120), substr(strip_tags((string) $note), 0, 500),
		));
	}
}
