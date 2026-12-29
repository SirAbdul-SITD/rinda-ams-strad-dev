# Rinda product website

A small multi-page PHP site for Rinda (home, features, who it's for, pricing, about, contact, privacy).

- This folder is complete on its own: copy everything in it, including the hidden `.htaccess` files (here and in `data/`), to where the site lives. Copying a newer version over it keeps `data/leads.csv` and `data/mail-settings.php`.
- `404.php` is the page for addresses that do not exist (switched on in `.htaccess`; on nginx: `error_page 404 /404.php;`).
- Host it as its own site, with this `website/` folder as the document root (for example `rinda.strad.africa`).
- Settings such as the contact email and location are in `config.php`. `SITE_WHATSAPP` there is empty; fill in a number to show it on the contact page and at the foot of every page.
- The contact and pricing forms post to `contact-submit.php`. It emails each message to `SITE_EMAIL` through the mailbox in `data/mail-settings.php` (copy `data/mail-settings.example.php` and fill it in; it is separate from the platform's `.env`), or with PHP `mail()` when there is none, and also saves a copy to `data/leads.csv`, so no message is lost if mail fails. `data/` is blocked from the web by `.htaccess` (Apache). On nginx, deny `/data/` in the server block.
- If your host rejects mail from `rinda@strad.africa`, change `SITE_MAIL_FROM` to an address on the host's domain.
- Screenshots in `assets/img/shots/` come from a demo school with invented names, and hold no real school data. Each is saved in two widths (`name-900.webp` and `name-1700.webp` for computers, `-420` and `-780` for phones).
- The logo is `assets/img/logo.svg` (`logo-on-dark.svg` for dark backgrounds) and the app icon is `logo-mark.svg`, with PNG copies alongside.
- Fonts (Outfit and Inter, both under the SIL Open Font License) are in `assets/fonts/`, so pages load nothing from other sites.
- `SITE_URL` in `config.php` is used for link previews. Change it if the address changes.
