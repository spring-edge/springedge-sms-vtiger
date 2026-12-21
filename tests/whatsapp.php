<?php
// SpringEdge WhatsApp workflow task against stand-ins for the Vtiger classes it uses and the SpringEdge API stand-in
// (tests/wa-mock, address in SE_WA_BASE). Run by tests/run-whatsapp.sh. No real message is sent.
error_reporting(E_ALL);
set_error_handler(function ($no, $msg, $file, $line) { throw new ErrorException($msg, 0, $no, $file, $line); });
$WA = getenv('SE_WA_BASE'); if (!$WA) { fwrite(STDERR, "SE_WA_BASE not set\n"); exit(2); }

// ---- stand-ins
#[AllowDynamicProperties]
abstract class VTTask { public $id; public function __get($n) { return isset($this->$n) ? $this->$n : null; } }
class VTWorkflowUtils { public static $depth = 0; public function adminUser() { self::$depth++; return (object) array('id' => 1); } public function revertUser() { self::$depth--; } }
class VTEntityCache { public function __construct($u) {} }
class VTSimpleTemplate { public static $data = array(); private $t; public function __construct($t) { $this->t = $t; }
	public function render($cache, $id) { return preg_replace_callback('/\$(\w+)/', function ($m) { return isset(self::$data[$m[1]]) ? self::$data[$m[1]] : ''; }, $this->t); } }
class VTTaskType { public static $registered = array(); public static function registerTaskType($t) { self::$registered[] = $t; global $db; $db->pdo->prepare('INSERT INTO com_vtiger_workflow_tasktypes (tasktypename, classpath, templatepath) VALUES (?,?,?)')->execute(array($t['name'], $t['classpath'], $t['templatepath'])); } }
class PearDatabase { public $pdo; public static function getInstance() { global $db; return $db; }
	public function pquery($sql, $p) { $s = $this->pdo->prepare(str_replace('DROP TABLE IF EXISTS', 'DROP TABLE IF EXISTS', $sql)); $s->execute($p); return stripos(trim($sql), 'SELECT') === 0 ? $s->fetchAll(PDO::FETCH_ASSOC) : true; }
	public function num_rows($r) { return is_array($r) ? count($r) : 0; }
	public function query_result($r, $i, $c) { return $r[$i][$c]; }
	public function getUniqueID($t) { return 1 + (int) $this->pdo->query('SELECT COALESCE(MAX(fieldid), 0) FROM ' . $t)->fetchColumn(); } }
class SMSNotifier { public static $sent = array(); public static $active = true; public static function checkServer() { return self::$active; }
	public static function sendsms($text, $numbers, $owner, $ids) { self::$sent[] = array($text, $numbers, $ids); return 900 + count(self::$sent); } }
$GLOBALS['moduleActive'] = true; function vtlib_isModuleActive($m) { return $GLOBALS['moduleActive']; }
function vtemplate_path($t, $m) { return 'modules/Settings/Workflows/' . $t; }
class Entity { public $data; private $id; public function __construct($id, $d) { $this->id = $id; $this->data = $d; } public function getId() { return $this->id; } public function get($k) { return isset($this->data[$k]) ? $this->data[$k] : null; } public function getModuleName() { return 'Contacts'; } }
$site_URL = 'https://crm.example.org/';

$db = new PearDatabase(); $db->pdo = new PDO('sqlite::memory:'); $db->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->pdo->exec('CREATE TABLE vtiger_smsnotifier_servers (id INTEGER PRIMARY KEY, providertype TEXT, isactive INT, parameters TEXT)');
$db->pdo->exec('CREATE TABLE vtiger_springedgewa_log (id INTEGER PRIMARY KEY AUTOINCREMENT, created_at TEXT, crmid INT, phone TEXT, template TEXT, status TEXT, message_id TEXT, note TEXT)');
$db->pdo->exec('CREATE TABLE com_vtiger_workflow_tasktypes (id INTEGER PRIMARY KEY AUTOINCREMENT, tasktypename TEXT, label TEXT, classname TEXT, classpath TEXT, templatepath TEXT)');
$db->pdo->exec('CREATE TABLE com_vtiger_workflowtasks (task_id INTEGER PRIMARY KEY, task TEXT)');
$db->pdo->exec('CREATE TABLE vtiger_settings_blocks (blockid INTEGER PRIMARY KEY, label TEXT)');
$db->pdo->exec("INSERT INTO vtiger_settings_blocks VALUES (3, 'LBL_INTEGRATION'), (4, 'LBL_OTHER_SETTINGS')");
$db->pdo->exec('CREATE TABLE vtiger_settings_field (fieldid INTEGER PRIMARY KEY, blockid INT, name TEXT, iconpath TEXT, description TEXT, linkto TEXT, sequence INT, active INT, pinned INT)');
$db->pdo->exec("INSERT INTO vtiger_settings_field VALUES (40, 4, 'LBL_OTHER', '', '', 'index.php', 6, 0, 0)");

chdir(__DIR__ . '/../whatsapp-module');
set_include_path(__DIR__ . '/stubs-vt' . PATH_SEPARATOR . get_include_path());
require 'modules/SpringEdgeWhatsApp/workflow/VTSpringEdgeWhatsAppTask.php';
VTSpringEdgeWhatsAppTask::$baseUrl = $WA;
SpringEdgeWhatsApp::$baseUrl = $WA;

$n = 0; $bad = 0;
function ok($name, $cond, $info = null) { global $n, $bad; $n++; if (!$cond) { $bad++; } echo ($cond ? 'ok   ' : 'FAIL ') . $name . ($cond ? '' : ' ' . var_export($info, true)) . "\n"; }
function mock($path, $body = null) { global $WA; $ctx = stream_context_create(array('http' => $body === null ? array('method' => 'GET') : array('method' => 'POST', 'header' => "content-type: application/json\r\n", 'content' => json_encode($body)))); return json_decode(file_get_contents($WA . $path, false, $ctx), true); }
function logRows() { global $db; return $db->pdo->query('SELECT * FROM vtiger_springedgewa_log ORDER BY id')->fetchAll(PDO::FETCH_ASSOC); }
function reset_all($key = 'test-key') { global $db; $db->pdo->exec('DELETE FROM vtiger_smsnotifier_servers'); $db->pdo->exec('DELETE FROM vtiger_springedgewa_log');
	if ($key !== null) { $db->pdo->prepare('INSERT INTO vtiger_smsnotifier_servers (providertype, isactive, parameters) VALUES (?,?,?)')->execute(array('SpringEdge', 1, htmlspecialchars(json_encode(array('api_key' => $key, 'sender' => 'SEDEMO')), ENT_QUOTES))); }
	SMSNotifier::$sent = array(); SMSNotifier::$active = true; $GLOBALS['moduleActive'] = true; VTSpringEdgeWhatsAppTask::$transport = null; mock('/__mock/reset', array());
	VTSimpleTemplate::$data = array('firstname' => 'O&#039;Brien', 'lastname' => 'Rao', 'mobile' => '98765 43210', 'phone' => '', 'contact_no' => 'CON12'); }
function task($over = array()) { $t = new VTSpringEdgeWhatsAppTask(); $t->id = 7;
	foreach (array_merge(array('wa_recipient' => ',$mobile,$phone', 'wa_phone_number_id' => 'PNID-MOCK', 'wa_waba_id' => 'WABA-MOCK', 'wa_template' => 'order_update|en', 'wa_values' => "\$firstname\n\$contact_no", 'wa_header' => '', 'wa_buttons' => '', 'wa_sms_text' => ''), $over) as $k => $v) { $t->$k = $v; } return $t; }
$entity = function ($mod = '2026-12-19 10:00:00') { return new Entity('12x34', array('modifiedtime' => $mod)); };

reset_all();
task()->doTask($entity());
$last = mock('/__mock/stats')['last']; $rows = logRows();
ok('sends the template with values from the record, HTML codes undone', $last['to'] === '919876543210' && array_column($last['template']['components'][0]['parameters'], 'text') === array("O'Brien", 'CON12'), $last);
ok('logged with the wamid; reference is the record', count($rows) === 1 && $rows[0]['status'] === 'accepted' && strpos($rows[0]['message_id'], 'wamid.') === 0 && $rows[0]['crmid'] == 34 && $last['biz_opaque_callback_data'] === 'vt-34', $rows);
ok('admin user switched back', VTWorkflowUtils::$depth === 0);
task()->doTask($entity());
ok('same save run again: Idempotency-Key, not sent twice', mock('/__mock/stats')['sends'] === 1);
task()->doTask($entity('2026-12-19 11:00:00'));
ok('a later save of the record sends again', mock('/__mock/stats')['sends'] === 2);
VTSimpleTemplate::$data['phone'] = '+91 98765-43210, 9876543211';
reset_all(); VTSimpleTemplate::$data['phone'] = '+91 98765-43210, 09876543211'; task()->doTask($entity());
ok('several numbers, repeats sent once', mock('/__mock/stats')['sends'] === 2 && count(logRows()) === 2, logRows());

reset_all(null); task()->doTask($entity());
ok('no SpringEdge SMS provider: skipped with the reason, nothing sent', logRows()[0]['status'] === 'skipped' && strpos(logRows()[0]['note'], 'SMS Provider Configuration') !== false && mock('/__mock/stats')['sends'] === 0);
reset_all(); $GLOBALS['moduleActive'] = false; task()->doTask($entity());
ok('module disabled: nothing at all', !logRows() && mock('/__mock/stats')['sends'] === 0);
reset_all(); VTSimpleTemplate::$data['mobile'] = ''; task()->doTask($entity());
ok('no phone on the record: skipped', logRows()[0]['status'] === 'skipped' && strpos(logRows()[0]['note'], 'no phone') !== false);

reset_all(); VTSimpleTemplate::$data['mobile'] = '9999999999'; task(array('wa_sms_text' => 'Hello $firstname, order $contact_no'))->doTask($entity());
$rows = logRows();
ok('not on WhatsApp: SMS instead through SMS Notifier, linked to the record', count(SMSNotifier::$sent) === 1 && SMSNotifier::$sent[0][0] === "Hello O'Brien, order CON12" && SMSNotifier::$sent[0][1] === array('919999999999') && SMSNotifier::$sent[0][2] === array(34), SMSNotifier::$sent);
ok('log: WhatsApp failed with the reason, then the SMS', $rows[0]['status'] === 'failed' && strpos($rows[0]['note'], '131026') !== false && $rows[1]['status'] === 'sms', $rows);
reset_all(); VTSimpleTemplate::$data['mobile'] = '9999999999'; task()->doTask($entity());
ok('no SMS text: no SMS', !SMSNotifier::$sent && logRows()[0]['status'] === 'failed');
reset_all(); VTSimpleTemplate::$data['mobile'] = '9999999999'; SMSNotifier::$active = false; task(array('wa_sms_text' => 'x'))->doTask($entity());
ok('SMS instead but no active SMS provider: said so', !SMSNotifier::$sent && logRows()[1]['status'] === 'sms-skipped');

reset_all();
$down = new class implements Springedgevt\WhatsApp\Transport\TransportInterface { public $inner; public function request($m, $u, array $h, $b, $t) { if ($m === 'POST') { return array('status' => 503, 'headers' => array(), 'body' => '{}'); } return (new Springedgevt\WhatsApp\Transport\CurlTransport())->request($m, $u, $h, $b, $t); } };
VTSpringEdgeWhatsAppTask::$transport = $down; task(array('wa_sms_text' => 'x'))->doTask($entity());
ok('no clear answer (503): unknown, no SMS', logRows()[0]['status'] === 'unknown' && !SMSNotifier::$sent, logRows());
reset_all(); VTSpringEdgeWhatsAppTask::$transport = new class implements Springedgevt\WhatsApp\Transport\TransportInterface { public function request($m, $u, array $h, $b, $t) { return array('status' => 502, 'headers' => array(), 'body' => '{}'); } };
task(array('wa_sms_text' => 'x'))->doTask($entity());
ok('templates cannot be read: failed, no SMS (tried again on the next save)', logRows()[0]['status'] === 'failed' && strpos(logRows()[0]['note'], 'Could not read') !== false && !SMSNotifier::$sent, logRows());

reset_all(); task(array('wa_template' => 'draft_offer|en', 'wa_sms_text' => 'x'))->doTask($entity());
ok('template not approved: skipped, SMS instead', logRows()[0]['status'] === 'skipped' && count(SMSNotifier::$sent) === 1, logRows());
reset_all(); task(array('wa_template' => 'order_update'))->doTask($entity());
ok('template without language: clear note', strpos(logRows()[0]['note'], 'name|language') !== false);
reset_all(); task(array('wa_values' => '$firstname'))->doTask($entity());
ok('missing value: refused before sending', logRows()[0]['status'] === 'skipped' && mock('/__mock/stats')['sends'] === 0, logRows());
reset_all(); task(array('wa_phone_number_id' => ''))->doTask($entity());
ok('missing phone number ID: skipped, no exception', logRows()[0]['status'] === 'skipped', logRows());
reset_all(); task(array('wa_waba_id' => 'OTHER'))->doTask($entity());
ok('unknown WABA: skipped with the reason', logRows()[0]['status'] === 'skipped' && strpos(logRows()[0]['note'], 'WABA') !== false, logRows());
reset_all('GOOD'); task(array('wa_sms_text' => 'x'))->doTask($entity());
ok('SMS-only key (190): skipped, SMS instead', strpos(logRows()[0]['note'], '190') !== false && count(SMSNotifier::$sent) === 1, logRows());

reset_all(); task(array('wa_template' => 'festive_offer|en', 'wa_values' => '$firstname', 'wa_header' => 'https://x.example/o.jpg', 'wa_buttons' => "offers/\$contact_no\nSAVE20"))->doTask($entity());
$c = mock('/__mock/stats')['last']['template']['components']; $btn = array(); foreach ($c as $x) { if ($x['type'] === 'button') { $btn[$x['sub_type']] = $x['parameters'][0]; } }
ok('header link and two button values in button order', $btn['url']['text'] === 'offers/CON12' && $btn['copy_code']['coupon_code'] === 'SAVE20' && $c[0]['parameters'][0]['image']['link'] === 'https://x.example/o.jpg', $c);
$tpl = array('name' => 't', 'language' => 'en', 'category' => 'UTILITY', 'components' => array(array('type' => 'BODY', 'text' => 'Hi'), array('type' => 'BUTTONS', 'buttons' => array(array('type' => 'QUICK_REPLY', 'text' => 'Stop'), array('type' => 'URL', 'text' => 'Pay', 'url' => 'https://p.example/{{1}}'), array('type' => 'COPY_CODE', 'text' => 'Code')))));
ok('buttons skip those without a value', VTSpringEdgeWhatsAppTask::buildValues($tpl, array('values' => array(), 'header' => '', 'buttons' => array('A', 'B')))['buttons'] === array(1 => 'A', 2 => 'B'));
reset_all(); task(array('wa_template' => 'appointment_reminder|en', 'wa_values' => "date=1 Jan\nfirst_name=\$firstname"))->doTask($entity());
$p = mock('/__mock/stats')['last']['template']['components'][0]['parameters'];
ok('named variables', $p[0]['parameter_name'] === 'first_name' && $p[0]['text'] === "O'Brien" && $p[1]['text'] === '1 Jan', $p);

// ---- log page: Refresh status (sends nothing)
reset_all(); task()->doTask($entity()); task(array('wa_values' => "\$firstname\nX2"))->doTask($entity('2026-12-19 12:00:00'));
$db->pdo->exec("INSERT INTO vtiger_springedgewa_log (created_at, crmid, phone, template, status, message_id, note) VALUES (datetime('now'), 34, '919876543210', 'order_update|en', 'failed', 'wamid.OLDFAIL', 'x'), (datetime('now'), 34, '919876543210', 'order_update|en', 'unknown', '', 'y'), (datetime('now', '-40 days'), 34, '919876543210', 'order_update|en', 'accepted', 'wamid.OLD', 'z')");
$sends = mock('/__mock/stats')['sends']; $req0 = mock('/__mock/stats')['requests'];
$r = SpringEdgeWhatsApp::refreshStatuses(); $rows = logRows();
ok('refresh: accepted rows become delivered, notes say so', $r['checked'] === 2 && $r['changed'] === 2 && $r['error'] === '' && $rows[0]['status'] === 'delivered' && $rows[1]['status'] === 'delivered' && strpos($rows[0]['note'], 'delivered') !== false, array($r, $rows));
ok('refresh: failed, unknown (no id) and rows older than 30 days are not asked', $rows[2]['status'] === 'failed' && $rows[3]['status'] === 'unknown' && $rows[4]['status'] === 'accepted' && mock('/__mock/stats')['requests'] - $req0 === 3, mock('/__mock/stats'));
ok('refresh: sends nothing', mock('/__mock/stats')['sends'] === $sends);
$r = SpringEdgeWhatsApp::refreshStatuses();
ok('refresh again: delivered rows are asked again (they can still be read), nothing changes', $r['checked'] === 2 && $r['changed'] === 0, $r);
$id1 = (int) $rows[0]['id']; $id2 = (int) $rows[1]['id'];
$db->pdo->exec("UPDATE vtiger_springedgewa_log SET status = 'sent', message_id = 'wamid.GONE' WHERE id = $id1");
$db->pdo->exec("UPDATE vtiger_springedgewa_log SET status = 'accepted' WHERE id = $id2");
$r = SpringEdgeWhatsApp::refreshStatuses();
ok('refresh: an unknown message id is reported, the other rows are still checked', $r['checked'] === 1 && $r['changed'] === 1 && strpos($r['error'], 'No such message') !== false && logRows()[0]['status'] === 'sent' && logRows()[1]['status'] === 'delivered', array($r, logRows()));
$db->pdo->exec("UPDATE vtiger_springedgewa_log SET status = 'failed' WHERE id = $id1"); $db->pdo->exec("UPDATE vtiger_springedgewa_log SET status = 'accepted' WHERE id = $id2");
mock('/__mock/fail-next', array('status' => 500, 'body' => array('error' => array('message' => 'Internal error', 'code' => 1))));
$r = SpringEdgeWhatsApp::refreshStatuses();
ok('refresh: a 5xx on one row is reported, the status is left as it was', $r['checked'] === 0 && strpos($r['error'], 'Internal error') !== false && logRows()[1]['status'] === 'accepted', array($r, logRows()[1]));
reset_all('sms-only-key'); $db->pdo->exec("INSERT INTO vtiger_springedgewa_log (created_at, crmid, phone, template, status, message_id, note) VALUES (datetime('now'), 1, '1', 't', 'accepted', 'wamid.A', ''), (datetime('now'), 1, '1', 't', 'accepted', 'wamid.B', '')");
$req0 = mock('/__mock/stats')['requests']; $r = SpringEdgeWhatsApp::refreshStatuses();
ok('refresh: a key WhatsApp refuses stops after the first row', $r['checked'] === 0 && strpos($r['error'], '190') !== false && mock('/__mock/stats')['requests'] - $req0 === 2, array($r, $req0, mock('/__mock/stats')));
reset_all(null); $r = SpringEdgeWhatsApp::refreshStatuses();
ok('refresh: no SpringEdge provider -> plain message, nothing asked', $r['checked'] === 0 && strpos($r['error'], 'SMS Provider Configuration') !== false, $r);
reset_all(); $db->pdo->exec("INSERT INTO vtiger_springedgewa_log (created_at, crmid, phone, template, status, message_id, note) VALUES ('2026-12-01 10:00:00', 5, '1', 'a', 'accepted', '', ''), ('2026-12-02 10:00:00', 6, '2', 'b', 'failed', '', '<b>n</b>')");
$l = SpringEdgeWhatsApp::recentLog(1);
ok('log page rows: newest first, limited', count($l) === 1 && $l[0]['crmid'] === '6' && $l[0]['template'] === 'b', $l);
$db->pdo->exec("UPDATE vtiger_springedgewa_log SET note = 'Settings &gt; SMS' WHERE crmid = 6");
ok('log page rows: HTML codes from Vtiger undone once (the page escapes)', SpringEdgeWhatsApp::recentLog(1)[0]['note'] === 'Settings > SMS', SpringEdgeWhatsApp::recentLog(1));

// ---- install / uninstall
$m = new SpringEdgeWhatsApp(); SpringEdgeWhatsApp::$coreTasksDir = sys_get_temp_dir();
$m->vtlib_handler('SpringEdgeWhatsApp', 'module.postinstall');
$loader = sys_get_temp_dir() . '/VTSpringEdgeWhatsAppTask.inc';
ok('install: writes the loader Vtiger uses to run the task', is_file($loader) && strpos(file_get_contents($loader), "require_once 'modules/SpringEdgeWhatsApp/workflow/VTSpringEdgeWhatsAppTask.php'") !== false);
$tt = $db->pdo->query('SELECT * FROM com_vtiger_workflow_tasktypes')->fetchAll(PDO::FETCH_ASSOC);
ok('install: task type registered with the v7 template path', count($tt) === 1 && $tt[0]['templatepath'] === 'modules/Settings/Workflows/Tasks/VTSpringEdgeWhatsAppTask.tpl' && $tt[0]['classpath'] === 'modules/SpringEdgeWhatsApp/workflow/VTSpringEdgeWhatsAppTask.php', $tt);
$link = function () use ($db) { return $db->pdo->query("SELECT * FROM vtiger_settings_field WHERE name = 'SpringEdge WhatsApp log'")->fetchAll(PDO::FETCH_ASSOC); };
ok('install: Settings > Other Settings link to the log page', count($link()) === 1 && $link()[0]['blockid'] == 4 && $link()[0]['linkto'] === 'index.php?module=SpringEdgeWhatsApp&parent=Settings&view=Log' && $link()[0]['fieldid'] == 41 && $link()[0]['sequence'] == 7, $link());
$m->vtlib_handler('SpringEdgeWhatsApp', 'module.postupdate');
ok('update: not registered twice', count($db->pdo->query('SELECT * FROM com_vtiger_workflow_tasktypes')->fetchAll()) === 1 && count($link()) === 1);
$m->vtlib_handler('SpringEdgeWhatsApp', 'module.disabled');
ok('disable: link removed', count($link()) === 0);
$m->vtlib_handler('SpringEdgeWhatsApp', 'module.enabled');
ok('enable: link back', count($link()) === 1);
$db->pdo->prepare('INSERT INTO com_vtiger_workflowtasks (task) VALUES (?)')->execute(array(serialize(task())));
$db->pdo->prepare('INSERT INTO com_vtiger_workflowtasks (task) VALUES (?)')->execute(array('O:9:"VTSMSTask":1:{s:2:"id";i:1;}'));
$m->vtlib_handler('SpringEdgeWhatsApp', 'module.preuninstall');
$left = $db->pdo->query('SELECT task FROM com_vtiger_workflowtasks')->fetchAll(PDO::FETCH_COLUMN);
ok('uninstall: loader removed', !is_file($loader));
ok('uninstall: link removed, other Settings links kept', count($link()) === 0 && count($db->pdo->query('SELECT * FROM vtiger_settings_field')->fetchAll()) === 1);
ok('uninstall: only this module\'s tasks and task type removed', count($left) === 1 && strpos($left[0], 'VTSMSTask') !== false && !$db->pdo->query('SELECT * FROM com_vtiger_workflow_tasktypes')->fetchAll(), $left);

echo PHP_VERSION . ' Vtiger WhatsApp: ' . ($n - $bad) . " of $n passed\n"; exit($bad ? 1 : 0);
