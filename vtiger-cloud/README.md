# SpringEdge for Vtiger Cloud (draft, not yet tested on a Vtiger Cloud account)

The module in this repository (`modules/SMSNotifier/providers/SpringEdge.php` and the WhatsApp workflow module) is PHP and is
installed into a self-hosted, open-source Vtiger. **Vtiger Cloud does not let anyone upload PHP**, so it cannot be used there.

Vtiger Cloud has its own way to add an SMS or WhatsApp provider: **VTAP connectors**. An administrator creates a connector in
Module Designer and pastes an XML description of the provider's API; no code is uploaded. This folder holds that XML for SpringEdge.

## SMS (`springedge-sms-connector.xml`)

1. In Vtiger Cloud: **Menu > Platform > Module Designer > Add New Module**, create an *Extension Module* named `SpringEdge`.
2. In the module, add a resource of type **Connectors**, choose **SMS**, name it `SpringEdge`.
3. Replace the default XML with the contents of `springedge-sms-connector.xml`, then **Save** and **Publish**.
4. **Settings > Extensions > SMS Provider Configuration**: choose SpringEdge, enter the API key (SpringEdge panel > Developers > API Keys),
   the Sender ID (your DLT header) and the message type (Unicode for Hindi and other languages), and activate it.
5. Send a test from a Contact (**SMS** action). The message text must match one of your DLT-approved templates exactly.

What it does: sends with `web/send` and stores the SpringEdge message ID; Vtiger then asks `status/message` for the delivery status
(`DELIVRD` = Delivered; `UNDELIV`, `FAILED`, `EXPIRED`, `REJECTD`, `DNDNUMB`, `INVLD-NUM` = Failed; `AWAITED-DLR`, `EXPIRED-DLR` = still processing).
No delivery-report callback is used: SpringEdge does not send them yet (found 17 Dec 2026), and the status lookup covers it.

Checked so far: the XML follows VTAP's SMS connector reference (`vtap.vtiger.com/platform/connectors/sms-connector.html`);
SpringEdge's send and status replies (`MessageIDs` / `error`, and `id`, `Recipient`, `status`) were checked on the real API.

**To check on a Vtiger Cloud account before this is published** (none of these can be tried without one):
- that VTAP posts the parameters as a form (SpringEdge's send API wants form fields, not JSON);
- the picklist field syntax for "Message type";
- phone numbers: SpringEdge wants `91XXXXXXXXXX` or 10 digits. Vtiger sends the number as stored on the record; check what happens
  with `+91 98765 43210` and add a note for users if needed;
- several recipients in one action: SpringEdge accepts a comma list but then returns several message IDs (`61-1,61-2`) for one send;
  check whether VTAP sends one request per number;
- the status lookup with `@messageid`, and how an error reply (`{"error": ...}`) shows on the SMS record.

## WhatsApp (not built yet)

VTAP also has **WhatsApp connectors** (`vtap.vtiger.com/platform/connectors/whatsapp-connector.html`): text, media, template messages,
template sync and incoming messages. SpringEdge's WhatsApp API uses Meta's Cloud API format (`POST /{phone_number_id}/messages`,
`GET /{waba_id}/message_templates`, `apikey` header), which fits that framework. The part that must be worked out on a real account is the
template message body: Meta's format wants the values as a nested `components` list, and the VTAP variables (`@template_values`,
`@template_params`) have to be mapped into it. Incoming messages and delivery updates need SpringEdge's webhook pointed at the
connector's `@incoming_callback` / `@callback` URLs; whether VTAP can check SpringEdge's webhook signature is still to be found out.

## Publishing for other Vtiger Cloud customers

A connector made in one Vtiger Cloud account works in that account only. To offer it to every Vtiger Cloud customer, Vtiger's
**Add-On Publisher** packages it for the Vtiger Marketplace (`vtap.vtiger.com/platform/addons-designer.html`):

1. Create an account on the VTAP Add-On Publisher portal (`vtiger.com/vtap/add-on-publisher/`); it gives a Developer Edition instance.
2. In that instance build the `SpringEdge` extension module with the connector (steps above) and test it.
3. Open **Add-On Publisher**, create an add-on, select the module and its **TAP Connectors** (plus any whitelisted domains), and submit it for review.
4. The Vtiger team reviews it and asks for changes if needed; once approved it is listed and any Vtiger Cloud account can install it.

Until it is listed, a customer can paste the XML into their own account by following the steps above (a few minutes).
