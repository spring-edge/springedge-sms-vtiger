# SpringEdge Messaging for Vtiger CRM: WhatsApp setup guide (open source)

Send approved WhatsApp templates from Vtiger workflows through your SpringEdge account, for example an order update when a contact is saved. It is a small module that adds a **SpringEdge WhatsApp** action to Vtiger workflows, next to Vtiger's SMS Task. It uses the API key of the SpringEdge SMS provider, so set that up first (see [GUIDE.md](GUIDE.md)).

For Vtiger you host yourself: tested on Vtiger 8.4.

## Before you start
- The SpringEdge SMS provider set up in Vtiger (Settings > SMS Provider Configuration, provider SpringEdge, Active Yes). WhatsApp uses its API key.
- WhatsApp switched on for your SpringEdge account, and at least one approved WhatsApp template.
- Your **Phone number ID** and **WABA ID**: SpringEdge panel, WhatsApp > Connections.
- An admin login to Vtiger.

## 1. Install the module
1. Open **Settings > Module Management > Modules** and click **Import Module from Zip**.
2. Tick the disclaimer, choose `springedge-whatsapp-vtiger-<version>.zip` (from the [WhatsApp module release](https://github.com/spring-edge/springedge-vtiger/releases/tag/whatsapp-v0.2.0); do not unzip it), tick the licence and click **Import** (or **Update Now** if an older version is installed).

## 2. Send WhatsApp from a workflow
1. Open **Settings > Automation > Workflows** and click **New Workflow**.
2. Choose the module (for example Contacts) and when it runs (for example every time the record is saved).
3. Click **Add Action > SpringEdge WhatsApp** and fill in:
   - **Phone**: the phone field(s), picked from **Add fields**, for example `$mobile`. Several fields: separate them with commas; each number gets one message.
   - **Phone number ID** and **WABA ID**: from the SpringEdge panel.
   - **Template**: the approved template's name and language as `name|language`, for example `order_update|en`.
   - **Values**: one per line, in the order of the template's variables. Use record fields, for example `$firstname`. For named variables write `name=value`, for example `first_name=$firstname`.
   - **Header**: only if the template has one: the text, or an `https://` link to the image, video or PDF.
   - **Button values**: only for buttons that take a value, one per line in button order.
   - **SMS instead** (optional): an SMS text sent through the SpringEdge SMS provider when WhatsApp certainly did not deliver (for example the number is not on WhatsApp). It must match an approved DLT template.
4. Save the action, then save the workflow.

A repeated save of the same record version never sends twice. A later save sends again.

## 3. See what was sent
Open **Settings > Other Settings > SpringEdge WhatsApp log**. It lists the last 200 messages with the record, number, template, status and a note. **Refresh status** asks SpringEdge about messages from the last 30 days that are still accepted, sent or delivered; it sends nothing.

Statuses: accepted, sent, delivered, read, failed (the note says why), skipped (nothing was sent; the note says why), unknown (SpringEdge gave no clear answer; the message may have gone out and is not sent again).

## If a message is not sent

| Note in the log | Do this |
|---|---|
| No SpringEdge SMS provider with an API key | Set up the SpringEdge SMS provider (Settings > SMS Provider Configuration) |
| Phone number ID and WABA ID are required | Fill both in the workflow action |
| No approved WhatsApp template "..." | Check the name and language (`name\|language`) against your approved templates |
| body needs values for ..., or ... needs a value | Give one value per template variable, in order (and a header or button value if the template has one) |
| Invalid API key ... for WhatsApp (code 190) | Ask SpringEdge to switch on WhatsApp for your key |
| Message undeliverable (code 131026): the number is not on WhatsApp | Use **SMS instead**, or correct the number |
| The record has no phone number in the chosen field(s) | Fill the phone field you chose in **Phone** |
| Could not read the WhatsApp templates | Check that your server can reach web.springedge.com over HTTPS; nothing was sent |

A WhatsApp problem never stops the record from being saved.

## Remove the module
Vtiger 8 has no uninstall button. A Vtiger developer can run `Vtiger_Module::getInstance('SpringEdgeWhatsApp')->delete();` from a vtlib script. That removes the workflow actions of this type, the log and the Settings link; your other workflows keep working. Vtiger leaves the files: to install the module again later, first delete the folders `modules/SpringEdgeWhatsApp`, `modules/Settings/SpringEdgeWhatsApp` and `layouts/v7/modules/Settings/SpringEdgeWhatsApp`.

Help: contact@springedge.com
