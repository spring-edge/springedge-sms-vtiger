# SpringEdge SMS for Vtiger CRM

[![Tests](https://github.com/spring-edge/springedge-sms-vtiger/actions/workflows/ci.yml/badge.svg)](https://github.com/spring-edge/springedge-sms-vtiger/actions/workflows/ci.yml)
[![Latest release](https://img.shields.io/github/v/release/spring-edge/springedge-sms-vtiger)](https://github.com/spring-edge/springedge-sms-vtiger/releases/latest)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

Send DLT-compliant SMS from open-source [Vtiger CRM](https://www.vtiger.com/open-source-crm/) through your [SpringEdge](https://www.springedge.com) account: to one record, to a whole list, or automatically from workflows, with delivery status for every message.

It is a single provider file for Vtiger's built-in **SMS Notifier** module. Nothing else in Vtiger is changed.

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
| Vtiger | Open-source Vtiger **8.4** (tested). 7.5 uses the same SMS code but has not been tested. Vtiger Cloud is not supported. |
| PHP | 7.4 or newer, with the `curl` and `mbstring` extensions (both standard in Vtiger installs) |
| Network | Outgoing HTTPS to `web.springedge.com` |
| SpringEdge | An account with SMS credits, an approved sender ID (DLT header) and approved DLT templates. [Sign up](https://www.springedge.com/signup) |

## Installation

1. Download `springedge-sms-vtiger-<version>.zip` from the [latest release](https://github.com/spring-edge/springedge-sms-vtiger/releases/latest).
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

`./build.sh` builds the release zip in `dist/`.

## Support

- Email: [contact@springedge.com](mailto:contact@springedge.com)
- Bugs and feature requests: [GitHub issues](https://github.com/spring-edge/springedge-sms-vtiger/issues)
- Security issues: see [SECURITY.md](SECURITY.md)

## License

[MIT](LICENSE) © Spring Edge
