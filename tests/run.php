<?php
// Runs the provider against a stand-in for SpringEdge. No SMS is sent. The same cases were run inside a real Vtiger 8.4.0.
error_reporting(E_ALL);
interface SMSNotifier_ISMSProvider_Model { // same constants and methods as Vtiger's
	const MSG_STATUS_DISPATCHED = 'Dispatched'; const MSG_STATUS_PROCESSING = 'Processing'; const MSG_STATUS_DELIVERED = 'Delivered';
	const MSG_STATUS_FAILED = 'Failed'; const MSG_STATUS_ERROR = 'ERR: ';
	const SERVICE_SEND = 'SEND'; const SERVICE_QUERY = 'QUERY'; const SERVICE_PING = 'PING'; const SERVICE_AUTH = 'AUTH';
	public function getRequiredParams(); public function getServiceURL($type = false); public function setAuthParameters($userName, $password);
	public function setParameter($key, $value); public function send($message, $toNumbers); public function query($messageId);
}
require __DIR__ . '/../modules/SMSNotifier/providers/SpringEdge.php';
class TestProvider extends SMSNotifier_SpringEdge_Provider {
	public $base = 'http://127.0.0.1:8598/';
	public function getServiceURL($type = false) { return str_replace('https://web.springedge.com/api/', $this->base, parent::getServiceURL($type)); }
}
$server = proc_open(array(PHP_BINARY, '-S', '127.0.0.1:8598', __DIR__ . '/server.php'), array(array('pipe', 'r'), array('file', '/dev/null', 'w'), array('file', '/dev/null', 'w')), $pipes);
register_shutdown_function(function () use ($server) { proc_terminate($server); });
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', 8598); $i++) { usleep(100000); }
set_error_handler(function ($no, $msg, $file, $line) { throw new ErrorException($msg, 0, $no, $file, $line); });

$log = sys_get_temp_dir() . '/springedge-vt.log'; $n = 0; $bad = 0;
function provider($key = 'GOOD', $sender = 'SCHOOL') { $p = new TestProvider(); $p->setAuthParameters('', ''); $p->setParameter('api_key', $key); $p->setParameter('sender', $sender); return $p; }
function calls() { global $log; $r = is_file($log) ? array_map(function ($l) { return json_decode($l, true); }, file($log)) : array(); if (is_file($log)) { unlink($log); } return $r; }
function ok($name, $cond, $info = null) { global $n, $bad; $n++; if (!$cond) { $bad++; } echo ($cond ? 'ok   ' : 'FAIL ') . $name . ($cond ? '' : ' ' . var_export($info, true)) . "\n"; }
calls();

$r = provider()->send('Hello', array('98765 43210', '+91-98765-43211', '09876543210', '+1 555 123 4567')); $c = calls();
ok('one request per number, repeats skipped', array_column($c, 'to') === array('919876543210', '919876543211'), $c);
ok('each row has its own message ID', $r[0]['id'] !== $r[1]['id'] && $r[0]['status'] === 'Processing' && $r[0]['error'] === false, $r);
ok('foreign number is reported, not sent', count($r) === 3 && $r[2]['error'] && $r[2]['to'] === '+1 555 123 4567', $r);
$r = provider()->send('Hello', '9876543210'); calls(); ok('a single number works too', count($r) === 1 && !$r[0]['error'], $r);
provider()->send('Fee &lt; 500 &amp; O&#039;Brien &quot;A&quot;\r\nBye' . "\r\nEnd\xC2\xA0now ", '9876543210'); $c = calls();
ok('HTML codes and line breaks restored', $c[0]['message'] === "Fee < 500 & O'Brien \"A\"\nBye\nEnd now", $c);
ok('plain text is not marked Unicode', !isset($c[0]['unicode']) && !isset($c[0]['promo']), $c);
provider()->send('शुल्क ₹500', '9876543210'); $c = calls(); ok('Hindi is sent as Unicode', $c[0]['unicode'] === '1' && $c[0]['message'] === 'शुल्क ₹500', $c);
provider('GOOD', '624262')->send('Offer', '9876543210'); $c = calls(); ok('numeric sender is promotional', $c[0]['promo'] === '1', $c);
$r = provider()->send('MISMATCH', array('9876543210', '9876543211')); $c = calls(); ok('template mismatch stops after one request', count($c) === 1 && count($r) === 2 && $r[1]['error'] && strpos($r[1]['statusmessage'], 'DLT template') !== false, $r);
$r = provider('BAD')->send('Hi', array('9876543210', '9876543211')); $c = calls(); ok('wrong key stops after one request', count($c) === 1 && $r[1]['error'], $r);
$r = provider()->send('BADNUMBER', array('9876543210', '9876543211')); $c = calls(); ok('a bad number does not stop the others', count($c) === 2, $c);
$r = provider()->send('LIMIT', '9876543210'); $c = calls(); ok('rate limit: retried, then sent', count($c) === 2 && !$r[0]['error'], $r);
$r = provider()->send('HTML', '9876543210'); calls(); ok('a broken reply is a clear error', $r[0]['error'] && strpos($r[0]['statusmessage'], 'HTTP 502') !== false, $r);
$r = provider()->send(' ', '9876543210'); $c = calls(); ok('empty message is not sent', $r[0]['error'] && !$c, $r);
$p = provider(); $p->base = 'http://127.0.0.1:1/'; $r = $p->send('Hi', array('9876543210', '9876543211')); ok('no connection: says so for all', $r[0]['error'] && $r[1]['error'] && strpos($r[0]['statusmessage'], 'Could not connect') === 0, $r);
foreach (array('DELIVRD' => array('Delivered', 0), 'AWAITED-DLR' => array('Processing', 1), 'DNDNUMB' => array('Failed', 0), 'UNDELIV' => array('Failed', 0), 'EXPIRED-DLR' => array('Dispatched', 0), 'NEWCODE' => array('Processing', 1)) as $code => $want) {
	$q = provider()->query($code); ok("status $code is $want[0]", $q['status'] === $want[0] && $q['needlookup'] === $want[1] && $q['error'] === false, $q);
}
$q = provider()->query('LIST'); ok('status list: picks the right message', $q['status'] === 'Delivered', $q);
$q = provider('BAD')->query('DELIVRD'); ok('a failed lookup does not mark the SMS failed', $q['status'] === 'Processing' && $q['needlookup'] === 1 && mb_strlen($q['statusmessage']) <= 100, $q);
echo PHP_VERSION . ': ' . ($n - $bad) . " of $n passed\n"; exit($bad ? 1 : 0);
