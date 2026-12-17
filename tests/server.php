<?php
// Stand-in for https://web.springedge.com/api. Errors come back as HTTP 200, like the real API.
$log = sys_get_temp_dir() . '/springedge-vt.log'; $seen = is_file($log) ? count(file($log)) : 0;
file_put_contents($log, json_encode($_POST) . "\n", FILE_APPEND);
$m = isset($_POST['message']) ? $_POST['message'] : ''; $id = isset($_POST['messageid']) ? $_POST['messageid'] : '';
if ($_POST['apikey'] !== 'GOOD') { echo '{"error":"Invalid Credentials or Inactive Account"}'; }
elseif (strpos($_SERVER['REQUEST_URI'], 'status') !== false) {
	echo $id === 'LIST' ? '[{"id":"other","status":"FAILED"},{"id":"LIST","status":"DELIVRD"}]' : json_encode(array('id' => $id, 'Recipient' => '919876543210', 'status' => $id, 'UpdatedTime' => '2026-12-10 16:29:06'));
}
elseif ($m === 'MISMATCH') { echo '{"error":"Invalid Template Match"}'; }
elseif ($m === 'BADNUMBER') { echo '{"error":"Invalid Mobile Numbers"}'; }
elseif ($m === 'LIMIT' && $seen === 0) { http_response_code(429); header('Retry-After: 1'); echo '{"error":"Too many requests"}'; }
elseif ($m === 'HTML') { http_response_code(502); echo '<html>Bad gateway</html>'; }
else { echo json_encode(array('groupID' => 10, 'MessageIDs' => uniqid() . '-1', 'status' => 'AWAITED-DLR')); }
