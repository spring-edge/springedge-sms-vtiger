<?php
/*
 * "Refresh status" on the SpringEdge WhatsApp log page: asks SpringEdge about messages still on their way. Sends nothing.
 * Admins only, POST with Vtiger's CSRF token. Copyright (c) Spring Edge. MIT licence.
 */

require_once 'modules/SpringEdgeWhatsApp/SpringEdgeWhatsApp.php';

class Settings_SpringEdgeWhatsApp_RefreshStatus_Action extends Settings_Vtiger_Basic_Action
{
	public function process(Vtiger_Request $request)
	{
		Vtiger_Session::set('springedgewa_refresh', SpringEdgeWhatsApp::refreshStatuses());
		header('Location: ' . SpringEdgeWhatsApp::LOG_URL);
	}

	public function validateRequest(Vtiger_Request $request)
	{
		$request->validateWriteAccess();
	}
}
