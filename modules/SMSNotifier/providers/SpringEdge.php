<?php
/**
 * SpringEdge SMS provider for Vtiger CRM (open source), version 1.0.0.
 *
 * Copy this file to modules/SMSNotifier/providers/ and choose SpringEdge in the SMS provider configuration.
 * Vtiger finds it by its file name, so keep the name SpringEdge.php. Nothing else in Vtiger is changed.
 */
class SMSNotifier_SpringEdge_Provider implements SMSNotifier_ISMSProvider_Model {

	const SERVICE_URI = 'https://web.springedge.com/api/';
	const MESSAGE_LIMIT = 100; // size of vtiger_smsnotifier_status.statusmessage

	private $parameters = array();

	private static $REQUIRED_PARAMETERS = array(
		array('name' => 'api_key', 'label' => 'API Key', 'type' => 'password'),
		array('name' => 'sender', 'label' => 'Sender ID', 'type' => 'text'),
	);

	public function getName() {
		return 'SpringEdge';
	}

	public function getRequiredParams() {
		return self::$REQUIRED_PARAMETERS;
	}

	public function getServiceURL($type = false) {
		switch (strtoupper((string) $type)) {
			case self::SERVICE_SEND: return self::SERVICE_URI . 'web/send';
			case self::SERVICE_QUERY: return self::SERVICE_URI . 'status/message';
		}
		return false;
	}

	/** Vtiger always calls this. SpringEdge signs in with the API key only. */
	public function setAuthParameters($userName, $password) {
	}

	public function setParameter($key, $value) {
		$this->parameters[$key] = $value;
	}

	public function getParameter($key, $defaultValue = false) {
		return isset($this->parameters[$key]) ? $this->parameters[$key] : $defaultValue;
	}

	/** Show only the two fields above, without Vtiger's extra user name and password. */
	public function getProviderEditFieldTemplateName() {
		return 'BaseProviderEditFields.tpl';
	}

	/**
	 * One request per number, because Vtiger needs each recipient's own message ID to look up its delivery status.
	 * @return array one row per number: error, to, id, status, statusmessage
	 */
	public function send($message, $toNumbers) {
		$message = $this->plainText($message);
		$results = array();
		$done = array();
		$stop = ''; // an error that would be the same for every other number, such as a wrong API key

		foreach (is_array($toNumbers) ? $toNumbers : array($toNumbers) as $toNumber) {
			$number = $this->indianMobile($toNumber);
			if ($number === '') {
				$results[] = $this->failed(substr(trim((string) $toNumber), 0, 20), 'Not an Indian mobile number');
				continue;
			}
			if (isset($done[$number])) {
				continue; // the same person twice gets one SMS
			}
			$done[$number] = true;
			if ($message === '') {
				$stop = 'The message is empty';
			}
			if ($stop !== '') {
				$results[] = $this->failed($number, $stop);
				continue;
			}

			$sender = trim((string) $this->getParameter('sender', ''));
			$fields = array('sender' => $sender, 'to' => $number, 'message' => $message);
			if ($this->needsUnicode($message)) {
				$fields['unicode'] = '1';
			}
			if (ctype_digit($sender)) {
				$fields['promo'] = '1'; // numeric headers are promotional
			}
			$reply = $this->call(self::SERVICE_SEND, $fields);

			if ($reply['error'] !== '') {
				$results[] = $this->failed($number, $reply['error']);
				if ($reply['same_for_all']) {
					$stop = $reply['error'];
				}
				continue;
			}
			$ids = explode(',', isset($reply['data']['MessageIDs']) ? (string) $reply['data']['MessageIDs'] : '');
			if (trim($ids[0]) === '') {
				$results[] = $this->failed($number, 'Unclear reply. Check SpringEdge reports before sending again');
				continue;
			}
			$results[] = array(
				'error' => false,
				'to' => $number,
				'id' => trim($ids[0]),
				'status' => self::MSG_STATUS_PROCESSING,
				'statusmessage' => 'Awaiting delivery report',
			);
		}
		return $results;
	}

	/** Delivery status of one message. Vtiger asks again later while needlookup is 1. */
	public function query($messageId) {
		$result = array('error' => false, 'id' => $messageId, 'status' => self::MSG_STATUS_PROCESSING, 'needlookup' => 1);
		$reply = $this->call(self::SERVICE_QUERY, array('messageid' => $messageId));
		if ($reply['error'] !== '') {
			// Not being able to ask is not a failed SMS, so the status stays open.
			$result['statusmessage'] = $this->limit('Status not available: ' . $reply['error']);
			return $result;
		}

		// The reply is one message or a list of them.
		$rows = isset($reply['data']['status']) ? array($reply['data']) : $reply['data'];
		$status = '';
		foreach ($rows as $row) {
			if (is_array($row) && isset($row['status']) && (!isset($row['id']) || (string) $row['id'] === (string) $messageId)) {
				$status = strtoupper(trim((string) $row['status']));
				break;
			}
		}
		$failed = array(
			'UNDELIV' => 'Undelivered', 'FAILED' => 'Failed', 'EXPIRED' => 'Expired before delivery',
			'REJECTD' => 'Rejected by the operator', 'DNDNUMB' => 'Blocked by DND', 'INVLD-NUM' => 'Invalid number',
		);
		if ($status === 'DELIVRD') {
			$result['status'] = self::MSG_STATUS_DELIVERED;
			$result['statusmessage'] = 'Delivered';
			$result['needlookup'] = 0;
		} elseif ($status === 'EXPIRED-DLR') {
			$result['status'] = self::MSG_STATUS_DISPATCHED;
			$result['statusmessage'] = 'Sent, but the operator gave no delivery report';
			$result['needlookup'] = 0;
		} elseif (isset($failed[$status])) {
			$result['status'] = self::MSG_STATUS_FAILED;
			$result['statusmessage'] = $failed[$status];
			$result['needlookup'] = 0;
		} elseif ($status === '' || $status === 'AWAITED-DLR') {
			$result['statusmessage'] = 'Awaiting delivery report';
		} else {
			$result['statusmessage'] = $this->limit('Status: ' . $status);
		}
		return $result;
	}

	/** @return array error ('' if fine), data, same_for_all */
	private function call($type, $fields) {
		$fields['apikey'] = trim(html_entity_decode((string) $this->getParameter('api_key', ''), ENT_QUOTES, 'UTF-8'));
		$fields['format'] = 'json';

		for ($try = 1; ; $try++) {
			$retryAfter = 1;
			$curl = curl_init($this->getServiceURL($type));
			curl_setopt_array($curl, array(
				CURLOPT_POST => true,
				CURLOPT_POSTFIELDS => http_build_query($fields, '', '&'),
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_CONNECTTIMEOUT => 10,
				CURLOPT_TIMEOUT => 20,
				CURLOPT_HEADERFUNCTION => function ($curl, $line) use (&$retryAfter) {
					if (stripos($line, 'retry-after:') === 0) {
						$retryAfter = (int) trim(substr($line, 12));
					}
					return strlen($line);
				},
			));
			$body = curl_exec($curl);
			$connected = curl_getinfo($curl, CURLINFO_PRETRANSFER_TIME) > 0;
			$status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
			unset($curl);
			if ($status !== 429 || $try === 3) {
				break;
			}
			sleep(min(max($retryAfter, 1), 30)); // over the rate limit: nothing was sent, so trying again is safe
		}

		if ($body === false) {
			// If the request never left, nothing was sent. Otherwise the SMS may have gone out, so it is not repeated.
			return $this->problem($connected ? 'No reply from SpringEdge. Check its reports before sending again' : 'Could not connect to web.springedge.com', !$connected);
		}
		if ($status === 429) {
			return $this->problem('SpringEdge is receiving too many requests. Try again in a few minutes', true);
		}
		$data = json_decode($body, true);
		if (is_array($data) && !empty($data['error'])) {
			return $this->problem($this->explain((string) $data['error']), stripos($data['error'], 'mobile') === false);
		}
		if ($status !== 200 || !is_array($data)) {
			return $this->problem('Unexpected reply from SpringEdge (HTTP ' . $status . ')', false);
		}
		return array('error' => '', 'data' => $data, 'same_for_all' => false);
	}

	private function problem($message, $sameForAll) {
		return array('error' => $message, 'data' => array(), 'same_for_all' => $sameForAll);
	}

	/** SpringEdge's error plus what to do about it, within Vtiger's 100 characters. */
	private function explain($error) {
		$hints = array(
			'template' => 'Text must match an approved DLT template of this sender',
			'credentials' => 'Check the API key and your SMS balance',
			'api key' => 'Check the API key in the SMS provider configuration',
			'sender' => 'Check the sender ID in the SMS provider configuration',
			'funds' => 'Recharge your SpringEdge account',
			'promo time' => 'Promotional SMS go out only from 9 AM to 9 PM',
		);
		$error = rtrim(trim($error), '.');
		foreach ($hints as $word => $hint) {
			if (stripos($error, $word) !== false) {
				return $error . '. ' . $hint;
			}
		}
		return $error;
	}

	private function failed($to, $message) {
		return array('error' => true, 'to' => $to, 'id' => '', 'status' => self::MSG_STATUS_FAILED, 'statusmessage' => $this->limit($message));
	}

	private function limit($text) {
		return mb_substr($text, 0, self::MESSAGE_LIMIT, 'UTF-8');
	}

	/** "+91 98765-43210", "098765 43210" or "9876543210" -> "919876543210"; anything else -> "". */
	private function indianMobile($number) {
		$digits = preg_replace('/\D/', '', (string) $number);
		return preg_match('/^(?:0|91|0091|091)?([6-9]\d{9})$/', $digits, $m) ? '91' . $m[1] : '';
	}

	/**
	 * Undo what Vtiger does to the text, because DLT matching needs the original characters: "<" and similar arrive as
	 * HTML codes, and workflows turn each line break into the four characters \r\n (Vtiger_Functions::br2nl).
	 */
	private function plainText($message) {
		$text = html_entity_decode((string) $message, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		return trim(str_replace(array('\r\n', "\r\n", "\r", "\xC2\xA0"), array("\n", "\n", "\n", ' '), $text));
	}

	/** True for text outside the GSM alphabet, such as Hindi or the rupee sign. */
	private function needsUnicode($text) {
		return !preg_match('/^[\x00-\x5F\x61-\x7F£¥èéùìòÇØøÅåΔΦΓΛΩΠΨΣΘΞÆæßÉ¤¡ÄÖÑÜ§¿äöñüà€]*$/u', $text);
	}
}
