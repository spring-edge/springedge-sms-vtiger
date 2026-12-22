# SpringEdge Messaging for Vtiger CRM: SMS setup guide (open source)

Send SMS to your leads, contacts and organisations from Vtiger through your SpringEdge account, one at a time, to a list, or automatically with workflows. You upload one file; nothing else in Vtiger changes. For WhatsApp, see [WHATSAPP.md](WHATSAPP.md).

For Vtiger you host yourself: tested on Vtiger 8.4. Vtiger 7.5 uses the same SMS code but has not been tested. Vtiger Cloud works differently and is not covered here.

## What you can do
- Send an SMS to one lead, contact or organization from its page.
- Send to many people at once from a list. Each person gets their own SMS.
- Send automatically with Vtiger workflows, for example a welcome SMS when a lead is created or a reminder when a field changes.
- See every SMS in Vtiger's SMS Notifier, and check whether it was delivered.
- Type Indian mobile numbers the way you usually do. Hindi and other languages are sent as Unicode automatically.

## Before you start
- A SpringEdge account with SMS credits, an approved sender ID (DLT header) and approved DLT templates.
- Access to your Vtiger files (cPanel, FTP or SSH) and an admin login to Vtiger.

## 1. Switch on SMS Notifier and upload the file
1. In Vtiger, open **Settings > Module Management > Modules** and tick **SMS Notifier**. A new Vtiger 8.4 installation has it switched off, and without it the **Send SMS** options do not appear.
2. Download `springedge-sms-vtiger-<version>.zip` from the [latest release](https://github.com/spring-edge/springedge-vtiger/releases/latest) and copy `SpringEdge.php` into this folder of your Vtiger installation:

   `modules/SMSNotifier/providers/`

   The zip already has this folder structure, so you can also extract it straight into your Vtiger folder. Keep the file name exactly as it is.

## 2. Add your key
1. Open `https://your-vtiger-address/index.php?module=SMSNotifier&parent=Settings&view=List`, or find SMS Notifier in Settings.
2. Click **New Configuration**.
3. Provider: **SpringEdge**. Active: **Yes** (it starts at No).
4. API Key: from the developer section of https://web.springedge.com
5. Sender ID: your approved sender ID. Save.

The form notes that numbers must be in international E.164 format. With SpringEdge you can ignore that: see step 3.

Keep only one provider active. Vtiger stores the key in its database, so limit who has admin access.

## 3. Send an SMS
- **One person:** open a contact, lead or organization, then More > **Send SMS**.
- **Several people:** tick them in the Contacts, Leads or Organizations list, then More > **Send SMS**. Each person gets their own SMS.

Choose the phone field, type the message and click Send. This box takes at most 160 characters. For a longer template, send it with a workflow (step 5), which has no such limit. SpringEdge delivers it only if the text matches one of your approved DLT templates, so copy the template exactly and change only the variable parts.

Indian mobile numbers work in any usual form, such as 98765 43210 or +91 98765 43210. Other numbers are marked Failed and not sent.

## 4. Check delivery
Open SMS Notifier, open the message, then More > **Check Status**. Vtiger shows the status of the first person the message went to. For the others, see your reports on https://web.springedge.com.

## 5. Send automatically
1. Open **Settings > Automation > Workflows** and click **New Workflow**.
2. Choose the module (for example Contacts) and when it runs (for example on creation).
3. Click **Add Action > SMS Task**. Give it a title.
4. **Recepients** (Vtiger's spelling): pick the phone field from **Select Fields**, for example (Contacts) Mobile Phone.
5. **Sms Text**: paste your approved template. Where the template has a variable, put the cursor there and pick the field from **Add Fields**, for example First Name.
6. Save the action, then save the workflow.

Workflows change some characters before SpringEdge sees them, so the text would no longer match the template:
- **Avoid apostrophes and quotation marks.** Vtiger replaces them with spaces. A name such as O'Brien is sent as O Brien.
- **Avoid `<` and `>`.** Vtiger treats text such as `<Acme>` or `Rs<500` as code and deletes it.

## If an SMS fails

| Message | Do this |
|---|---|
| Invalid Template Match | Make the text identical to the approved template |
| Invalid API Key, or Invalid Credentials | Check the key in step 2 and that your SMS balance is not zero |
| Invalid Sender ID | Use a sender ID approved on your SpringEdge account |
| Not an Indian mobile number | Correct the number on the record |
| Could not connect | Ask your host to allow outgoing HTTPS to web.springedge.com |
| No reply from SpringEdge | The SMS may have been sent. Check SpringEdge reports before sending again |

## After a Vtiger upgrade
Check that `SpringEdge.php` is still in the folder. If not, upload it again. Your settings stay.

Help: contact@springedge.com
