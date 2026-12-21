{*<!--
/* SpringEdge WhatsApp workflow task form. Copyright (c) Spring Edge. MIT licence. */
-->*}
{strip}
    <div class="row" style="margin-bottom: 70px;">
        <div class="col-lg-9">
            <div class="row form-group">
                <div class="col-lg-2">Phone<span class="redColor">*</span></div>
                <div class="col-lg-8"><div class="row">
                    <div class="col-lg-5"><input type="text" class="inputElement fields" data-rule-required="true" name="wa_recipient" value="{$TASK_OBJECT->wa_recipient|escape:'html'}" /></div>
                    <div class="col-lg-6">
                        <select class="select2 task-fields" style="min-width: 150px;" data-placeholder="Select a phone field">
                            <option></option>
                            {foreach from=$RECORD_STRUCTURE_MODEL->getFieldsByType('phone') item=FIELD key=FIELD_VALUE}
                                <option value=",${$FIELD_VALUE}">({vtranslate($FIELD->getModule()->get('name'),$FIELD->getModule()->get('name'))}) {vtranslate($FIELD->get('label'),$FIELD->getModule()->get('name'))}</option>
                            {/foreach}
                        </select>
                    </div>
                </div></div>
            </div>
            <div class="row form-group">
                <div class="col-lg-2">Phone number ID<span class="redColor">*</span></div>
                <div class="col-lg-4"><input type="text" class="inputElement" data-rule-required="true" name="wa_phone_number_id" value="{$TASK_OBJECT->wa_phone_number_id|escape:'html'}" /></div>
                <div class="col-lg-1">WABA ID<span class="redColor">*</span></div>
                <div class="col-lg-3"><input type="text" class="inputElement" data-rule-required="true" name="wa_waba_id" value="{$TASK_OBJECT->wa_waba_id|escape:'html'}" /></div>
            </div>
            <div class="row form-group">
                <div class="col-lg-2">&nbsp;</div>
                <div class="col-lg-8"><small>Both IDs are in the SpringEdge panel: WhatsApp &gt; Connections. The API key comes from the SpringEdge SMS provider (Settings &gt; SMS Provider Configuration).</small></div>
            </div>
            <div class="row form-group">
                <div class="col-lg-2">Template<span class="redColor">*</span></div>
                <div class="col-lg-5"><input type="text" class="inputElement" data-rule-required="true" name="wa_template" placeholder="order_update|en" value="{$TASK_OBJECT->wa_template|escape:'html'}" /></div>
                <div class="col-lg-4"><small>Approved template name and language, as name|language.</small></div>
            </div>
            <div class="row form-group">
                <div class="col-lg-2">Add fields</div>
                <div class="col-lg-10">
                    <select class="select2 task-fields" style="min-width: 150px;" data-placeholder="{vtranslate('LBL_SELECT_FIELDS', $QUALIFIED_MODULE)}">
                        <option></option>
                        {$ALL_FIELD_OPTIONS}
                    </select>
                </div>
            </div>
            <div class="row form-group">
                <div class="col-lg-2">Values</div>
                <div class="col-lg-6"><textarea name="wa_values" class="inputElement fields" style="height: inherit;" rows="3" placeholder="One per line, in the order of the template variables (name=value for named ones)">{$TASK_OBJECT->wa_values|escape:'html'}</textarea></div>
            </div>
            <div class="row form-group">
                <div class="col-lg-2">Header</div>
                <div class="col-lg-6"><input type="text" class="inputElement fields" name="wa_header" placeholder="Only if the template has one: text, or an https:// link to the image or PDF" value="{$TASK_OBJECT->wa_header|escape:'html'}" /></div>
            </div>
            <div class="row form-group">
                <div class="col-lg-2">Button values</div>
                <div class="col-lg-6"><textarea name="wa_buttons" class="inputElement fields" style="height: inherit;" rows="2" placeholder="One per line, in button order, only buttons that take a value">{$TASK_OBJECT->wa_buttons|escape:'html'}</textarea></div>
            </div>
            <div class="row form-group">
                <div class="col-lg-2">SMS instead</div>
                <div class="col-lg-6"><textarea name="wa_sms_text" class="inputElement fields" style="height: inherit;" rows="2" placeholder="Optional. Sent by SMS only when WhatsApp did not send it (must match an approved DLT template)">{$TASK_OBJECT->wa_sms_text|escape:'html'}</textarea></div>
            </div>
        </div>
    </div>
{/strip}
