<?php
/* Loads the bundled SpringEdge WhatsApp library (copied by vendor-whatsapp.sh; do not edit here). MIT licence. */
foreach (array('WhatsAppException', 'ValidationException', 'Util', 'Phone', 'Idempotency', 'Templates', 'Webhook', 'Client', 'Transport/TransportInterface', 'Transport/CurlTransport', 'Transport/StreamTransport') as $springedgevtWaFile) {
	require_once dirname(__FILE__) . "/" . $springedgevtWaFile . ".php";
}
unset($springedgevtWaFile);
