# Google Search Console setup and SEO operations

Website: https://madokmuktofoundation.com/

## Implemented in the repository

- The supplied Google verification meta tag is present in the public PHP page heads.
- robots.txt advertises https://madokmuktofoundation.com/sitemap.php.
- sitemap.php emits published public pages and news, with Bengali/English alternate links for translated content.
- Public pages include canonical URLs and page-specific descriptions.
- News pages emit NewsArticle JSON-LD; dynamic information pages emit WebPage JSON-LD; the homepage emits NGO structured data.
- CI checks the verification token, canonical/hreflang metadata and sitemap contracts.
- A weekly GitHub Actions SEO health workflow checks live homepage metadata, robots.txt, sitemap XML and URLs listed in the sitemap.

## Ownership verification: important distinction

The supplied HTML meta tag verifies a URL-prefix property, not a Domain property.

### URL-prefix property

1. Sign in to the Google account that should own the website property.
2. Open https://search.google.com/search-console.
3. Add or select the URL-prefix property: https://madokmuktofoundation.com/.
4. Choose HTML tag as the ownership verification method.
5. Confirm the wizard displays the same token as the tag committed in index.php.
6. Open the live homepage, use View Page Source, and search for google-site-verification.
7. Return to Search Console and click Verify.
8. Keep the tag in the homepage head. Google periodically checks that the token remains present.

If the Search Console wizard shows a different token, do not replace the existing token blindly. Confirm which Google account and property are being verified first.

### Domain property

A Domain property is entered as madokmuktofoundation.com without https:// or a path. Google requires DNS verification for Domain properties. The HTML meta tag above does not verify a Domain property.

1. Add the Domain property in Search Console.
2. Copy the exact TXT record supplied by Google's verification wizard.
3. Add that TXT record at the authoritative DNS provider for the domain.
4. Wait for DNS propagation, then click Verify in Search Console.
5. Do not guess a TXT host/name or value. Use only the exact record shown by Google.

## Sitemap submission

After URL-prefix ownership is verified:

1. Open the verified property.
2. Open Sitemaps.
3. Submit sitemap.php (full URL: https://madokmuktofoundation.com/sitemap.php).
4. Check the submitted sitemap status and discovered URL count.
5. If Google reports an error, retain the exact error and inspect the live sitemap response before changing it.

## URL inspection and monitoring

- Inspect the homepage and representative published news/content URLs.
- Use Test Live URL before requesting indexing.
- Review Page indexing, Core Web Vitals, HTTPS, Manual actions and Security issues reports.
- Review Search results performance after Google has collected enough data.
- Search Console reports are delayed; a successful live test does not mean a URL is already indexed.
- Do not request indexing repeatedly for unchanged pages.

## Bing

Bing Webmaster Tools can be configured separately. If Google Search Console ownership is verified, use Bing's supported import flow if available, or complete its own ownership check. Google verification does not automatically prove Bing ownership.

## Access boundary

Repository changes can prepare the site and automate technical checks. They cannot click Verify, add DNS records, submit a sitemap inside a private Search Console account, inspect private reports, or confirm indexing without authorized access to the relevant account. No Google account password or verification secret should be pasted into source code or chat.

## Official Google documentation

- Verify site ownership: https://support.google.com/webmasters/answer/9008080
- Add a Search Console property: https://support.google.com/webmasters/answer/34592
- Submit a sitemap: https://developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap
