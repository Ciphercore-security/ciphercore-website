# HostAfrica deployment

The main site and the PHP questionnaire deploy to separate HostAfrica document roots. The workflows use FTP secrets; add them under **Settings → Secrets and variables → Actions** in this repository:

| Secret | Purpose |
| --- | --- |
| `HOSTAFRICA_FTP_HOST` | HostAfrica FTP hostname |
| `HOSTAFRICA_FTP_USERNAME` | FTP username |
| `HOSTAFRICA_FTP_PASSWORD` | FTP password |
| `HOSTAFRICA_FTP_PORT` | Optional FTP port; defaults to `21` |
| `HOSTAFRICA_WEBSITE_FTP_REMOTE_PATH` | Main domain's document root (for example, the HostAfrica-provided `public_html` path) |
| `HOSTAFRICA_FTP_REMOTE_PATH` | Questionnaire subdomain's document root |

The main-site workflow uploads the repository's root website files, excluding the questionnaire app and development/hosting metadata. The questionnaire workflow continues to upload only `questionnaire/` to its own document root. Both workflows run on pushes to `main` and can also be started manually from **Actions**.

## Domain and DNS setup

DNS records cannot be determined from this repository. Use the exact values shown for the hosting account in HostAfrica, and make changes at the DNS provider authoritative for `ciphercoresecurity.co.za` (which may or may not be HostAfrica):

1. In HostAfrica, configure `ciphercoresecurity.co.za` to use the main-site document root and create the `questionnaire.ciphercoresecurity.co.za` subdomain with the questionnaire document root.
2. At the authoritative DNS provider, point the apex (`ciphercoresecurity.co.za`) to the HostAfrica-provided IPv4 address (A record). Point `www` to the apex using a CNAME if the provider supports it, or use the exact alternative HostAfrica specifies.
3. Point `questionnaire` to the HostAfrica-provided target (typically the same hosting IPv4 address, as an A record) unless HostAfrica specifies a different record. Do not copy the main site's document root setting onto the subdomain; the subdomain must use its own questionnaire document root.
4. After DNS has propagated, enable/install SSL for the apex, `www`, and `questionnaire` hostnames in HostAfrica.

Do not change nameservers or remove the repository's existing GitHub Pages `CNAME` until the HostAfrica site and DNS are confirmed working; that file currently identifies the existing custom domain configuration. The DNS target and nameserver changes must be taken from HostAfrica's account, not guessed.