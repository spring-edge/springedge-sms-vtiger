# Security

Please report security problems privately to **contact@springedge.com**, not in a public issue. We reply within a few working days.

Notes on how this provider handles your API key:

- The key is stored by Vtiger in its own database (`vtiger_smsnotifier_servers`), the same way as Vtiger's built-in providers. Limit admin access accordingly.
- Requests go to `https://web.springedge.com` over HTTPS as POST, so the key never appears in a URL or web server log.
- The key is never written to SMS records or status messages.
