# Enterprise Cloudflare WAF Setup Guide 🛡️

To achieve enterprise-level security for your AI Tools Directory, follow these steps to configure your Cloudflare dashboard.

## 1. SSL/TLS Mode
- **Setting**: Go to **SSL/TLS** -> **Overview**.
- **Change**: Set to **Full (Strict)**. 
- **Why**: This ensures that traffic is encrypted from the visitor to Cloudflare, AND from Cloudflare to your server. 

## 2. HSTS (Edge Enforcement)
- **Setting**: Go to **SSL/TLS** -> **Edge Certificates**.
- **Change**: Scroll to **HTTP Strict Transport Security (HSTS)** and enable it.
- **Config**: 
    - Max Age: 12 months (31536000)
    - Include subdomains: On
    - Preload: On
    - No-sniff header: On

## 3. Web Application Firewall (WAF)
- **Setting**: Go to **Security** -> **WAF**.
- **Rules**: Ensure the **Cloudflare Managed Ruleset** is enabled (Free plan covers basic protection).
- **Custom Rule (Recommended)**: Create a rule to block "Bad Bots" and "SQL Injection" patterns if they aren't already filtered.

## 4. Bot Fight Mode
- **Setting**: Go to **Security** -> **Bots**.
- **Change**: Turn on **Bot Fight Mode**.
- **Why**: This stops automated scrapers and malicious scripts from scanning your directory for vulnerabilities.

## 5. Security Level
- **Setting**: Go to **Security** -> **Settings**.
- **Change**: Set **Security Level** to **High**.
- **Why**: This challenges IPs that have shown suspicious behavior recently across the Cloudflare network.

---
**Final Step**: Once configured, check your "Analytics" tab after 24 hours to see how many threats Cloudflare has blocked before they even reached your PHP server.
