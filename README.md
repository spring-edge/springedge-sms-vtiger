# SpringEdge Messaging for Vtiger CRM

[![Tests](https://github.com/spring-edge/springedge-vtiger/actions/workflows/ci.yml/badge.svg)](https://github.com/spring-edge/springedge-vtiger/actions/workflows/ci.yml)
[![Latest release](https://img.shields.io/github/v/release/spring-edge/springedge-vtiger)](https://github.com/spring-edge/springedge-vtiger/releases/latest)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

**SMS and WhatsApp messaging for open-source [Vtiger CRM](https://www.vtiger.com/open-source-crm/)**, through your [SpringEdge](https://www.springedge.com) account. Send DLT-compliant SMS to one record, to a whole list, or automatically from workflows, with delivery status for every message, and send approved WhatsApp templates from workflows.

It is a single provider file for Vtiger's built-in **SMS Notifier** module. Nothing else in Vtiger is changed.

For **WhatsApp**, a separate optional module adds a **SpringEdge WhatsApp** workflow action (see [WhatsApp module](#whatsapp-module)).

## Features

- **Send from anywhere SMS Notifier works:** a contact, lead or organization page, a list of selected records, or a workflow **SMS Task**.
- **Delivery status:** each recipient gets their own SpringEdge message ID; **Check Status** updates the record to Delivered, Failed and so on.
- **Indian numbers in any format:** `98765 43210`, `+91 98765-43210` and `098765 43210` are all sent as `919876543210`. Invalid numbers are reported, duplicates are sent once.
- **DLT-friendly text:** undoes the HTML escaping and line-break encoding Vtiger adds, so your message still matches the approved template.
- **Hindi and other languages:** sent as Unicode automatically.
- **Clear errors:** every SpringEdge error is shown on the SMS record with a hint (for example *Invalid Template Match. Text must match an approved DLT template of this sender*). Account-level errors such as a wrong API key stop the rest of the list instead of failing it number by number.
- **Safe retries:** one automatic retry when SpringEdge rate-limits a request; a message whose reply was lost is never resent.

## Requirements

| | |
|---|---|
| Vtiger | Open-source Vtiger **8.4** (tested). 7.5 uses the same SMS code but has not been tested. Vtiger Cloud cannot install PHP modules; a VTAP connector for it is drafted in [vtiger-cloud/](vtiger-cloud/README.md) (not yet tested on Vtiger Cloud). |
| PHP | 7.4 or newer, with the `curl` and `mbstring` extensions (both standard in Vtiger installs) |
| Network | Outgoing HTTPS to `web.springedge.com` |
| SpringEdge | An account with SMS credits, an approved sender ID (DLT header) and approved DLT templates. [Sign up](https://www.springedge.com/signup) |

## Installation

1. Download `springedge-sms-vtiger-<version>.zip` from the [latest release](https://github.com/spring-edge/springedge-vtiger/releases/latest).
2. Extract it into your Vtiger folder, or copy `SpringEdge.php` into `modules/SMSNotifier/providers/` yourself. Keep the file name.
3. In Vtiger, open **Settings > Module Management > Modules** and make sure **SMS Notifier** is enabled (it is off in a new 8.4 install).

## Configuration

1. Open **SMS Notifier** settings (`index.php?module=SMSNotifier&parent=Settings&view=List`) and click **New Configuration**.
2. Provider: **SpringEdge**. Active: **Yes**.
3. **API Key:** from the developer section of [web.springedge.com](https://web.springedge.com).
4. **Sender ID:** your approved DLT header. Save.

Keep only one provider active.

## Usage

- **One record:** open a contact, lead or organization, then **More > Send SMS**.
- **Many records:** tick them in a list view, then **More > Send SMS**. Each person gets their own SMS.
- **Automatically:** **Settings > Automation > Workflows > New Workflow > Add Action > SMS Task**.
- **Delivery status:** open the SMS in SMS Notifier, then **More > Check Status**.

SpringEdge only delivers text that matches one of your approved DLT templates, so copy the template exactly and change only the variable parts.

The full step-by-step guide, including workflow tips and a troubleshooting table, is in **[docs/GUIDE.md](docs/GUIDE.md)**.

## WhatsApp module

Vtiger's SMS Notifier is SMS-only, so WhatsApp is a small separate module in [`whatsapp-module/`](whatsapp-module) (version 0.2.0). It uses the API key of the SpringEdge SMS provider above. Setup guide: **[docs/WHATSAPP.md](docs/WHATSAPP.md)**.

- **Workflow action "SpringEdge WhatsApp"** next to Vtiger's SMS Task: phone field(s), Phone number ID, WABA ID, approved template (`name|language`), values from record fields, header (text or an `https://` image, video or PDF link), button values, and an optional **SMS instead** text.
- **Never twice:** a repeated save of the same record version never sends again (idempotency key); a later save does.
- **SMS instead** goes through SMS Notifier only when WhatsApp certainly did not deliver (for example the number is not on WhatsApp). After an unclear answer the row is `unknown` and nothing else is sent.
- **Log** under Settings > Other Settings > **SpringEdge WhatsApp log**, with **Refresh status** (sends nothing).
- A WhatsApp problem never stops a record from being saved; no waiting inside the save (15 s timeout, no 429 retry).
- Bundles the SpringEdge WhatsApp PHP library (`modules/SpringEdgeWhatsApp/lib/whatsapp`, curl or PHP streams).

Install: download `springedge-whatsapp-vtiger-0.2.0.zip` from the [WhatsApp module release](https://github.com/spring-edge/springedge-vtiger/releases/tag/whatsapp-v0.2.0), then **Settings > Module Management > Modules > Import Module from Zip**. Tested on Vtiger 8.4.0 (import, update over itself, workflow action saved in the workflow editor, send, log, refresh, uninstall).

## Known limitations

These come from Vtiger itself, not from SpringEdge:

- The manual **Send SMS** box stops at 160 characters. Send longer templates with a workflow.
- Workflows replace apostrophes and quotation marks with spaces and strip text that looks like HTML (such as `<Acme>`). Avoid these characters in workflow templates.
- **Check Status** shows the status of the first recipient of a message. See SpringEdge reports for the rest.

## Development

The tests run the provider against a local stand-in for the SpringEdge API. Nothing is sent.

```sh
php tests/run.php
# or, without PHP installed:
docker run --rm -v "$PWD":/w:ro php:8.4-cli php /w/tests/run.php
```

WhatsApp module tests (needs Docker and Node 18+; a local stand-in for the SpringEdge API, nothing is sent):

```sh
tests/run-whatsapp.sh    # PHP 7.4, 8.2 and 8.4
```

`./build.sh` builds the SMS provider zip and `./build-whatsapp.sh` the WhatsApp module zip, both in `dist/`.

## Support

- Email: [contact@springedge.com](mailto:contact@springedge.com)
- Bugs and feature requests: [GitHub issues](https://github.com/spring-edge/springedge-vtiger/issues)
- Security issues: see [SECURITY.md](SECURITY.md)

## License

[MIT](LICENSE) © Spring Edge
