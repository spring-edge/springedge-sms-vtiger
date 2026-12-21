# Changelog

## WhatsApp module 0.2.0 (2026-12-20)

First release of the separate WhatsApp module (`whatsapp-module/`). The SMS provider is unchanged (1.0.0).

- Workflow action **SpringEdge WhatsApp**: approved templates with values from record fields, header and button values; optional **SMS instead** through the SpringEdge SMS provider when WhatsApp certainly did not deliver.
- Idempotency key per task, record, number and record version: a repeated save never sends twice.
- **SpringEdge WhatsApp log** (Settings > Other Settings) with **Refresh status**.
- Never blocks a record save; no waiting (15 s timeout, no 429 retry).
- Install, update and uninstall through Vtiger's module manager and vtlib. Tested on Vtiger 8.4.0.

## 1.0.0 (2026-12-14)

First release.

- SpringEdge provider for Vtiger's SMS Notifier: send from a record, from a list, and from workflow SMS tasks.
- Delivery status through **Check Status**, using SpringEdge's status API.
- Indian mobile numbers accepted in any common format and sent as `91XXXXXXXXXX`; duplicates sent once.
- Hindi and other non-GSM text sent as Unicode automatically; numeric (promotional) headers flagged as promotional.
- Undoes Vtiger's HTML escaping and workflow line-break encoding so text matches the DLT template.
- Clear error messages with a hint for each SpringEdge error; account-level errors stop the rest of the list.
- One automatic retry when SpringEdge rate-limits a request (HTTP 429); a lost reply is never resent.
