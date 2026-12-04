// Headless smoke check for the Evolution CRM WordPress plugin (local build).
// Verifies that the standalone app auto-enters (no Supabase), renders the
// dashboard shell, and produces no console/page errors.
//
// Usage: APP_URL="http://localhost:8080/?evolution_crm=1" node tests/smoke.js
// (run from a tree where `playwright` is installed, e.g. the main repo root).
const { chromium } = require('playwright');

(async () => {
  const url = process.env.APP_URL || process.argv[2] || 'http://localhost:8080/?evolution_crm=1';
  const shot = process.env.SHOT || '';
  const browser = await chromium.launch();
  const context = await browser.newContext();
  const page = await context.newPage();

  const errors = [];
  page.on('console', m => { if (m.type() === 'error') errors.push('[console] ' + m.text()); });
  page.on('pageerror', e => errors.push('[pageerror] ' + e.message));

  await page.goto(url, { waitUntil: 'networkidle' });
  await page.waitForTimeout(3000);

  const metrics = await page.evaluate(() => ({
    appVisible: !!document.getElementById('app-shell') &&
      getComputedStyle(document.getElementById('app-shell')).display !== 'none',
    loginHidden: !document.getElementById('login-screen') ||
      getComputedStyle(document.getElementById('login-screen')).display === 'none',
    pageContentFilled: (document.getElementById('page-content') || {}).childElementCount > 0,
    hasAddCompany: typeof window.openAddCompanyModal === 'function',
    companies: (typeof state !== 'undefined' && Array.isArray(state.companies)) ? state.companies.length : -1,
    title: document.title,
  }));

  if (shot) await page.screenshot({ path: shot, fullPage: false });

  // Persistence: add a company via the app's own state + saveData(), reload,
  // and confirm it survives (local build keeps data in localStorage).
  await page.evaluate(() => {
    state.companies.push({
      id: Date.now(), name: 'Smoke Test Srl', employeeName: 'Test User',
      contractType: 'Tempo determinato', startDate: '2026-01-01', endDate: '2027-01-01',
      renewable: true, renewMonths: 12, renewType: 'Senza causale', renewNotice: 30,
      renewCount: 0, adminEmail: '', companyEmail: '', notes: '', cantieri: []
    });
    saveData();
  });
  await page.reload({ waitUntil: 'networkidle' });
  await page.waitForTimeout(2500);
  const persisted = await page.evaluate(() =>
    (typeof state !== 'undefined' && state.companies ? state.companies.length : 0) >= 1 &&
    document.body.innerText.includes('Smoke Test Srl')
  );
  // Clean up so repeated runs start fresh.
  await page.evaluate(() => { try { Object.keys(localStorage).filter(k => k.indexOf('cm2_') === 0).forEach(k => localStorage.removeItem(k)); } catch (e) {} });

  await browser.close();

  const problems = [];
  if (!metrics.appVisible) problems.push('app-shell not visible (did not auto-enter)');
  if (!metrics.loginHidden) problems.push('login screen still visible');
  if (!metrics.pageContentFilled) problems.push('page-content not rendered');
  if (!metrics.hasAddCompany) problems.push('engine not loaded (openAddCompanyModal missing)');
  if (!persisted) problems.push('data did not persist across reload');
  if (errors.length) problems.push('console/page errors:\n  ' + errors.join('\n  '));

  console.log('Metrics:', JSON.stringify(metrics, null, 2));
  console.log('Persisted across reload:', persisted);
  if (problems.length) {
    console.error('\nSMOKE FAILED:\n- ' + problems.join('\n- '));
    process.exitCode = 1;
  } else {
    console.log('\nSMOKE OK: dashboard auto-entered with a clean console.');
  }
})();
