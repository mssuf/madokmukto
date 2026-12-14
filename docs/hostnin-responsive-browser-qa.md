# Hostnin-compatible responsive browser QA

## Purpose

The production browser test is read-only. It checks the public homepage and the Admin login screen at mobile, tablet, and desktop widths. It does not submit credentials, upload files, or change application data.

Hostnin documents a temporary URL for checking a hosted website before relying on its public domain. The temporary URL is useful as an alternate browser-QA target when the public hostname returns a hosting security-verification page to GitHub Actions.

## Configure the approved QA target

1. Obtain the site's current Hostnin temporary URL from the hosting account owner/support. Do not guess or construct the URL.
2. In the GitHub repository, add an Actions **repository variable** named `RESPONSIVE_QA_BASE_URL` and set its value to that exact HTTPS temporary URL.
3. Re-run the pull-request workflow. The browser test uses this variable; if it is absent, it falls back to `https://madokmuktofoundation.com`.
4. Check the uploaded `production-responsive-qa-screenshots` artifact and the workflow log for all six viewport checks.

Do not store a URL containing credentials, tokens, or other secrets in this variable. Do not add a bypass header, disable ModSecurity/hosting security, or weaken the production security policy to make the test pass.

## Important limitation

Hostnin's own temporary-link guide explains that a temporary URL is not a separate staging environment: changes are reflected immediately. Treat it as a read-only browser target only. Do not run upload, edit, publish, trash, restore, login-submit, migration, or other write tests against it. Those lifecycle tests must continue to use isolated CI fixtures or a separately provisioned disposable staging database.

## Security-verification outcome

If the selected target still returns a Hostnin security-verification page, the browser job deliberately fails with a clear diagnostic and screenshot. That is a QA access blocker, not a responsive-design pass. Request a provider-approved route for the CI browser runner; never disable the site's security controls just to satisfy CI.
