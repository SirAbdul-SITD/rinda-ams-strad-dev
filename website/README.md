# Rinda product website

A small multi-page PHP site for Rinda (home, features, who it's for, pricing, about, contact, privacy).

- Host it as its own site, with this `website/` folder as the document root (for example `rinda.strad.africa`).
- Settings such as the contact email and location are in `config.php`.
- The contact and pricing forms post to `contact-submit.php`. It emails each message to `SITE_EMAIL` with PHP `mail()`, and also saves a copy to `data/leads.csv`, so no message is lost if mail fails. `data/` is blocked from the web by `.htaccess` (Apache). On nginx, deny `/data/` in the server block.
- If your host rejects mail from `rinda@strad.africa`, change `SITE_MAIL_FROM` to an address on the host's domain.
- Screenshots in `assets/img/shots/` come from an anonymized demo school, with invented names and no real school data.
- The logo is `assets/img/logo-mark.svg`, with PNG exports alongside it.
