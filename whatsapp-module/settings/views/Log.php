<?php
/*
 * Settings > Other Settings > SpringEdge WhatsApp log: messages sent by the workflow task, with Refresh status.
 * Admins only (Settings_Vtiger_Index_View). Copyright (c) Spring Edge. MIT licence.
 */

require_once 'modules/SpringEdgeWhatsApp/SpringEdgeWhatsApp.php';

class Settings_SpringEdgeWhatsApp_Log_View extends Settings_Vtiger_Index_View
{
	public function process(Vtiger_Request $request)
	{
		$qualified = $request->getModule(false);
		$rows = SpringEdgeWhatsApp::recentLog(200);
		$types = array();
		foreach ($rows as $i => $row) {
			$id = (int) $row['crmid'];
			if ($id > 0 && !array_key_exists($id, $types)) {
				$types[$id] = (string) getSalesEntityType($id);
			}
			$rows[$i]['link'] = $id > 0 && '' !== $types[$id] ? 'index.php?module=' . rawurlencode($types[$id]) . '&view=Detail&record=' . $id : '';
		}
		$notice = Vtiger_Session::get('springedgewa_refresh', '');
		Vtiger_Session::set('springedgewa_refresh', '');

		$viewer = $this->getViewer($request);
		$viewer->assign('ROWS', $rows);
		$viewer->assign('NOTICE', is_array($notice) ? $notice : null);
		$viewer->assign('QUALIFIED_MODULE', $qualified);
		$viewer->view('Log.tpl', $qualified);
	}

	public function getPageTitle(Vtiger_Request $request)
	{
		return vtranslate('LBL_SPRINGEDGEWA_LOG', $request->getModule(false));
	}
}
