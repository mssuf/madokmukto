# Installation on Hostnin cPanel

## Current version
This first release is a PHP 8+ bilingual public information website. It does not require a database yet.

## Deploy
1. In cPanel, open **Git Version Control** and clone `https://github.com/mssuf/madokmukto.git`.
2. Set the deployment directory to the domain document root (usually `public_html`) after checking that it is empty or backed up.
3. Deploy the `main` branch. Ensure `index.php`, `.htaccess`, `assets/` and `config/` are in the document root.
4. Visit the domain over HTTPS and test the বাংলা / English switch and mobile navigation.

## Before launch
- Confirm the public email address and domain ownership.
- Add the foundation's approved phone number and official social links.
- Use a current supported PHP version and enable HTTPS.
- Keep private configuration files and credentials out of Git.
- Take a hosting backup before changing an existing live website.

## Next development phase
A secure admin area, database-backed content management, verified contact form and activity/news publishing can be added after hosting and database details are confirmed.