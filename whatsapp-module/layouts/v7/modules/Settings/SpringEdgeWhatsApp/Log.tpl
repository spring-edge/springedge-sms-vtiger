{* SpringEdge WhatsApp log (settings/views/Log.php). Copyright (c) Spring Edge. MIT licence. *}
{strip}
<div class="col-lg-12 col-md-12 col-sm-12" id="springedgewa-log">
	<div class="clearfix" style="margin:10px 0">
		<h4 class="pull-left">{vtranslate('LBL_SPRINGEDGEWA_LOG', $QUALIFIED_MODULE)}</h4>
		<form class="pull-right" method="post" action="index.php">
			<input type="hidden" name="module" value="SpringEdgeWhatsApp">
			<input type="hidden" name="parent" value="Settings">
			<input type="hidden" name="action" value="RefreshStatus">
			<button type="submit" class="btn btn-default" id="springedgewa-refresh">{vtranslate('LBL_SPRINGEDGEWA_REFRESH', $QUALIFIED_MODULE)}</button>
		</form>
	</div>
	<p class="text-muted">{vtranslate('LBL_SPRINGEDGEWA_HELP', $QUALIFIED_MODULE)}</p>
	{if $NOTICE}
		<div class="alert {if $NOTICE.error}alert-warning{else}alert-success{/if}" id="springedgewa-notice">
			{vtranslate('LBL_SPRINGEDGEWA_CHECKED', $QUALIFIED_MODULE)}: {$NOTICE.checked|intval}, {vtranslate('LBL_SPRINGEDGEWA_CHANGED', $QUALIFIED_MODULE)}: {$NOTICE.changed|intval}.
			{if $NOTICE.error} {vtranslate('LBL_SPRINGEDGEWA_ERROR', $QUALIFIED_MODULE)}: {$NOTICE.error|escape:'html':'UTF-8'}{/if}
		</div>
	{/if}
	<table class="table table-bordered listview-table">
		<thead><tr>
			<th>{vtranslate('LBL_SPRINGEDGEWA_TIME', $QUALIFIED_MODULE)}</th>
			<th>{vtranslate('LBL_SPRINGEDGEWA_RECORD', $QUALIFIED_MODULE)}</th>
			<th>{vtranslate('LBL_SPRINGEDGEWA_PHONE', $QUALIFIED_MODULE)}</th>
			<th>{vtranslate('LBL_SPRINGEDGEWA_TEMPLATE', $QUALIFIED_MODULE)}</th>
			<th>{vtranslate('LBL_SPRINGEDGEWA_STATUS', $QUALIFIED_MODULE)}</th>
			<th>{vtranslate('LBL_SPRINGEDGEWA_NOTE', $QUALIFIED_MODULE)}</th>
		</tr></thead>
		<tbody>
		{foreach from=$ROWS item=R}
			<tr>
				<td>{$R.created_at|escape:'html':'UTF-8'} UTC</td>
				<td>{if $R.link}<a href="{$R.link|escape:'html':'UTF-8'}">{$R.crmid|intval}</a>{elseif $R.crmid}{$R.crmid|intval}{/if}</td>
				<td>{$R.phone|escape:'html':'UTF-8'}</td>
				<td>{$R.template|escape:'html':'UTF-8'}</td>
				<td><span title="{$R.message_id|escape:'html':'UTF-8'}">{$R.status|escape:'html':'UTF-8'}</span></td>
				<td>{$R.note|escape:'html':'UTF-8'}</td>
			</tr>
		{foreachelse}
			<tr><td colspan="6">{vtranslate('LBL_SPRINGEDGEWA_EMPTY', $QUALIFIED_MODULE)}</td></tr>
		{/foreach}
		</tbody>
	</table>
</div>
{/strip}
