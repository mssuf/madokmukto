import { chromium } from 'playwright';
import fs from 'node:fs/promises';

const configuredBase = process.env.RESPONSIVE_QA_BASE_URL;
if (!configuredBase) {
  throw new Error('RESPONSIVE_QA_BASE_URL is required; refusing to fall back to any live website.');
}
const parsedBase = new URL(configuredBase);
if (!['localhost', '127.0.0.1', '::1'].includes(parsedBase.hostname)) {
  throw new Error(`Responsive QA must target the isolated local CI server, not a live host: ${parsedBase.hostname}`);
}
const base = configuredBase.replace(/\\/$/, '');
const output = process.env.RESPONSIVE_ARTIFACT_DIR || 'responsive-artifacts';
await fs.mkdir(output, { recursive: true });

console.log(`Isolated responsive browser QA target: ${base}`);

async function rejectSecurityVerification(page, label) {
  const diagnostic = await page.evaluate(() => ({
    title: document.title,
    bodyText: (document.body?.innerText || '').slice(0, 500),
  }));
  if (/security verification/i.test(diagnostic.title)
      || /verification could not be completed|complete the checkbox below to verify/i.test(diagnostic.bodyText)) {
    await page.screenshot({ path: `${output}/${label}-security-verification.png`, fullPage: true }).catch(() => {});
    throw new Error(
      `${label}: Hostnin security verification intercepted the read-only browser test. `
      + 'Do not disable hosting security. Configure the approved RESPONSIVE_QA_BASE_URL target '
      + 'for a Hostnin temporary/staging URL, or request a provider-approved QA exception. '
      + JSON.stringify(diagnostic)
    );
  }
}

const browser = await chromium.launch({ headless: true });
const failures = [];
try {
  const checks = [
    { name: 'mobile', width: 360, height: 800 },
    { name: 'tablet', width: 768, height: 1024 },
    { name: 'desktop', width: 1440, height: 900 },
  ];

  for (const viewport of checks) {
    const page = await browser.newPage({ viewport: { width: viewport.width, height: viewport.height }, deviceScaleFactor: 1 });
    const assetFailures = [];
    page.on('response', response => {
      const request = response.request();
      if (new URL(response.url()).origin === base && ['stylesheet', 'script'].includes(request.resourceType()) && response.status() >= 400) {
        assetFailures.push({ url: response.url(), status: response.status() });
      }
    });
    page.on('pageerror', error => failures.push(`${viewport.name}: browser error: ${error.message}`));

    const home = await page.goto(base + '/', { waitUntil: 'domcontentloaded', timeout: 45000 });
    await rejectSecurityVerification(page, `homepage-${viewport.name}`);
    if (!home || home.status() !== 200) failures.push(`${viewport.name}: homepage HTTP ${home?.status() ?? 'no response'}`);
    try {
      await page.locator('header.site-header').waitFor({ state: 'visible', timeout: 15000 });
      await page.locator('.main-nav').waitFor({ state: 'attached', timeout: 10000 });
    } catch (error) {
      const diagnostic = await page.evaluate(() => ({
        url: location.href,
        title: document.title,
        htmlLang: document.documentElement.lang,
        bodyText: (document.body?.innerText || '').slice(0, 700),
        bodyStart: (document.body?.innerHTML || '').slice(0, 1200),
        headers: Array.from(document.querySelectorAll('header')).map(node => ({ className: node.className, display: getComputedStyle(node).display, visibility: getComputedStyle(node).visibility })),
      }));
      await page.screenshot({ path: `${output}/homepage-${viewport.name}-diagnostic.png`, fullPage: true }).catch(() => {});
      throw new Error(`${viewport.name}: expected public header/navigation missing; ${JSON.stringify(diagnostic)}; original=${error.message}`);
    }

    const overflow = await page.evaluate(() => ({
      viewport: window.innerWidth,
      document: document.documentElement.scrollWidth,
      body: document.body.scrollWidth,
    }));
    if (overflow.document > overflow.viewport + 1 || overflow.body > overflow.viewport + 1) {
      failures.push(`${viewport.name}: homepage horizontal overflow ${JSON.stringify(overflow)}`);
    }

    if (viewport.width <= 640) {
      const toggle = page.locator('.menu-toggle');
      const nav = page.locator('.main-nav');
      if (!(await toggle.isVisible())) failures.push('mobile: navigation toggle is not visible');
      else {
        await toggle.click();
        if ((await toggle.getAttribute('aria-expanded')) !== 'true' || !(await nav.isVisible())) {
          failures.push('mobile: navigation did not open accessibly');
        }
        await toggle.click();
        if ((await toggle.getAttribute('aria-expanded')) !== 'false') failures.push('mobile: navigation did not close');
      }
    }

    if (assetFailures.length) failures.push(`${viewport.name}: failed same-origin assets ${JSON.stringify(assetFailures)}`);
    await page.screenshot({ path: `${output}/homepage-${viewport.name}.png`, fullPage: true });
    console.log(`PASS: public homepage ${viewport.name} (${viewport.width}px), responsive overflow and local asset checks`);
    await page.close();
  }


  for (const viewport of checks) {
    const page = await browser.newPage({ viewport: { width: viewport.width, height: viewport.height }, deviceScaleFactor: 1 });
    const assetFailures = [];
    page.on('response', response => {
      const request = response.request();
      if (new URL(response.url()).origin === base && ['stylesheet', 'script'].includes(request.resourceType()) && response.status() >= 400) {
        assetFailures.push({ url: response.url(), status: response.status() });
      }
    });
    page.on('pageerror', error => failures.push(`founder ${viewport.name}: browser error: ${error.message}`));
    const response = await page.goto(base + '/founder/founder.php', { waitUntil: 'domcontentloaded', timeout: 45000 });
    await rejectSecurityVerification(page, `founder-${viewport.name}`);
    if (!response || response.status() !== 200) {
      failures.push(`founder ${viewport.name}: HTTP ${response?.status() ?? 'no response'}`);
    } else {
      const checks = await page.evaluate(() => ({
        canonical: document.querySelector('link[rel="canonical"]')?.href || '',
        language: document.documentElement.lang,
        sections: ['founder-home', 'founder-profile', 'founder-mission', 'founder-journey', 'founder-contact']
          .map(id => ({ id, present: !!document.getElementById(id) })),
        viewport: innerWidth,
        document: document.documentElement.scrollWidth,
        body: document.body.scrollWidth
      }));
      if (!checks.canonical.endsWith('/founder/founder.php')) failures.push(`founder ${viewport.name}: canonical URL missing or incorrect`);
      if (!['bn', 'en'].includes(checks.language)) failures.push(`founder ${viewport.name}: unexpected document language ${checks.language}`);
      for (const section of checks.sections) if (!section.present) failures.push(`founder ${viewport.name}: missing #${section.id}`);
      if (checks.document > checks.viewport + 1 || checks.body > checks.viewport + 1) {
        failures.push(`founder ${viewport.name}: horizontal overflow ${JSON.stringify(checks)}`);
      }
    }
    if (assetFailures.length) failures.push(`founder ${viewport.name}: failed same-origin assets ${JSON.stringify(assetFailures)}`);
    await page.screenshot({ path: `${output}/founder-profile-${viewport.name}.png`, fullPage: true });
    console.log(`PASS: Founder profile ${viewport.name} (${viewport.width}px), canonical, section anchors and responsive overflow checks`);
    await page.close();
  }

  for (const viewport of checks) {
    const page = await browser.newPage({ viewport: { width: viewport.width, height: viewport.height } });
    const assetFailures = [];
    page.on('response', response => {
      if (new URL(response.url()).origin === base && ['stylesheet', 'script'].includes(response.request().resourceType()) && response.status() >= 400) {
        assetFailures.push({ url: response.url(), status: response.status() });
      }
    });
    page.on('pageerror', error => failures.push(`admin ${viewport.name}: browser error: ${error.message}`));
    const response = await page.goto(base + '/admin/index.php', { waitUntil: 'domcontentloaded', timeout: 45000 });
    await rejectSecurityVerification(page, `admin-login-${viewport.name}`);
    if (!response || response.status() !== 200) failures.push(`admin ${viewport.name}: login page HTTP ${response?.status() ?? 'no response'}`);
    await page.locator('input[type="password"]').waitFor({ state: 'visible', timeout: 15000 });
    const overflow = await page.evaluate(() => ({ viewport: innerWidth, document: document.documentElement.scrollWidth, body: document.body.scrollWidth }));
    if (overflow.document > overflow.viewport + 1 || overflow.body > overflow.viewport + 1) {
      failures.push(`admin ${viewport.name}: horizontal overflow ${JSON.stringify(overflow)}`);
    }
    if (assetFailures.length) failures.push(`admin ${viewport.name}: failed same-origin assets ${JSON.stringify(assetFailures)}`);
    await page.screenshot({ path: `${output}/admin-login-${viewport.name}.png`, fullPage: true });
    console.log(`PASS: Admin login ${viewport.name} (${viewport.width}px), responsive overflow and local asset checks`);
    await page.close();
  }
} finally {
  await browser.close();
}

if (failures.length) {
  for (const failure of failures) console.error('FAIL: ' + failure);
  process.exitCode = 1;
} else {
  console.log('PASS: isolated responsive browser QA across mobile, tablet and desktop; no login or production data was submitted.');
}
