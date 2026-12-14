import { expect } from './fixtures.js';
import fs from 'node:fs';

function appendMarkdownProgress(title, lines) {
  const file = 'test-report.md';
  if (!fs.existsSync(file)) fs.writeFileSync(file, '# Test Report\n\n');
  fs.appendFileSync(
    file,
    `\n## Policy Result - ${new Date().toLocaleString()}\n\n### ${title}\n\n**Status:** Completed\n\n${lines}\n`,
  );
}

function appendMarkdownDiagnostic(title, lines) {
  const file = 'test-report.md';
  if (!fs.existsSync(file)) fs.writeFileSync(file, '# Test Report\n\n');
  const combination = title.replace(/^Product Calculation network idle timeout - /, '');
  fs.appendFileSync(
    file,
    `\n## Policy Result - ${new Date().toLocaleString()}\n\n### ${combination}\n\n**Status:** Diagnostic / continued\n\n<details>\n<summary>Technical diagnostic</summary>\n\n${lines}\n\n</details>\n`,
  );
}

function installPageDiagnostics(page) {
  if (page.__surveyDiagnosticsInstalled) return;
  page.__surveyDiagnosticsInstalled = true;
  page.__surveyDiagnostics = [];
  const add = message => {
    page.__surveyDiagnostics.push(`${new Date().toISOString()} ${message}`);
    if (page.__surveyDiagnostics.length > 250) page.__surveyDiagnostics.shift();
  };
  page.on('pageerror', error => add(`[pageerror] ${error.message}`));
  page.on('requestfailed', request => add(`[requestfailed] ${request.method()} ${request.url()} :: ${request.failure()?.errorText || 'unknown'}`));
  page.on('response', response => {
    if (response.status() >= 400 || /api\//i.test(response.url())) {
      add(`[response:${response.status()}] ${response.request().method()} ${response.url()}`);
    }
  });
}

async function writeStallDiagnostic(page, title, context = '') {
  installPageDiagnostics(page);
  const state = await page.evaluate(() => ({
    url: location.href,
    title: document.title,
    bodyText: document.body?.innerText?.slice(-12000) || '',
    visibleButtons: [...document.querySelectorAll('button')]
      .filter(el => el.offsetParent !== null)
      .map(el => ({ text: el.innerText.trim(), disabled: el.disabled })),
    visibleInputs: [...document.querySelectorAll('input, textarea, select')]
      .filter(el => el.offsetParent !== null)
      .map(el => ({ name: el.name, value: el.value, disabled: el.disabled })),
    loaders: [...document.querySelectorAll('.spinner, .loading, [class*="loader"], .animate-pulse')]
      .filter(el => el.offsetParent !== null)
      .map(el => el.className),
  })).catch(error => ({ evaluateError: error.message }));
  const safeTitle = title.replace(/[^a-z0-9_-]+/gi, '_').slice(0, 80);
  fs.mkdirSync('test-results', { recursive: true });
  const screenshot = `test-results/${safeTitle}-${Date.now()}.png`;
  const html = `test-results/${safeTitle}-${Date.now()}.html`;
  await page.screenshot({ path: screenshot, fullPage: true }).catch(() => null);
  fs.writeFileSync(html, await page.content().catch(() => '<content unavailable>'));
  appendMarkdownDiagnostic(title, [
    `**Context:** ${context || '(none)'}`,
    `**URL:** ${state.url || '(unknown)'}`,
    `**Screenshot:** [${screenshot}](${screenshot})`,
    `**HTML snapshot:** [${html}](${html})`,
    '```json',
    JSON.stringify(state, null, 2),
    '```',
    '#### Browser/API events (latest)',
    '```text',
    (page.__surveyDiagnostics || []).join('\n') || '(none captured)',
    '```',
  ].join('\n'));
}

async function waitWithDiagnostic(page, action, title, context = '', timeout = 45000) {
  let timer;
  try {
    return await Promise.race([
      action(),
      new Promise((_, reject) => {
        timer = setTimeout(() => reject(new Error(`Timed out after ${timeout}ms`)), timeout);
      }),
    ]);
  } catch (error) {
    await writeStallDiagnostic(page, title, `${context}\nError: ${error.message}`);
    throw error;
  } finally {
    clearTimeout(timer);
  }
}

export async function selectDropdownOption(page, triggerSelector, searchText, apiUrlPart = '', inputSelector = null) {
  const inputSel = inputSelector || triggerSelector;

  await page.locator(triggerSelector).click();

  const responsePromise = page.waitForResponse(
    resp =>
      (apiUrlPart ? resp.url().toLowerCase().includes(apiUrlPart.toLowerCase()) : true) &&
      resp.status() === 200,
    { timeout: 15000 }
  ).catch(() => null);

  await page.locator(inputSel).pressSequentially(searchText, { delay: 100 });
  await responsePromise;

  const option = page.getByRole('option', { name: new RegExp(searchText, 'i') }).first();
  const fallbackOption = page.getByText(new RegExp(searchText, 'i')).first();
  const errorState = page.getByText(/error|failed|no results|not found/i).first();

  await Promise.race([
    option.waitFor({ state: 'visible', timeout: 15000 }),
    fallbackOption.waitFor({ state: 'visible', timeout: 15000 }),
    errorState.waitFor({ state: 'visible', timeout: 15000 }).then(async () => {
      const msg = await errorState.textContent().catch(() => 'unknown error');
      throw new Error(`Dropdown search for "${searchText}" failed: ${msg}`);
    }),
  ]);

  const target = (await option.count()) > 0 ? option : fallbackOption;
  await target.click();

  await expect(target).toHaveCount(0, { timeout: 5000 }).catch(() => null);
}

export async function checkAllDropdownOptionsHaveData(page, triggerSelector) {
  await page.locator(triggerSelector).click();
  await page.waitForTimeout(500);

  let options = page.getByRole('option');
  let count = await options.count();

  if (count === 0) {
    options = page.locator('[role="listbox"] > *, .dropdown-option, li');
    count = await options.count();
  }

  console.log(`\n🔍 Checking dropdown "${triggerSelector}" — ${count} option(s) found`);

  const results = [];
  const emptyIndexes = [];

  // Go through options ONE AT A TIME, in order
  for (let i = 0; i < count; i++) {
    const text = (await options.nth(i).textContent())?.trim();
    results.push(text);
    const status = text && text.length > 0 ? '✅' : '❌ EMPTY';
    console.log(`  Option ${i + 1}/${count}: "${text}" ${status}`);
    if (!text || text.length === 0) emptyIndexes.push(i + 1);
  }

  if (emptyIndexes.length > 0) {
    console.log(`⚠️ Dropdown "${triggerSelector}" has ${emptyIndexes.length} empty option(s) at position(s): ${emptyIndexes.join(', ')}`);
  } else {
    console.log(`✅ All ${count} options in "${triggerSelector}" have data`);
  }

  // Close this dropdown before moving to next action/dropdown
  await page.keyboard.press('Escape').catch(() => null);
  await page.waitForTimeout(300);

  return { total: count, empty: emptyIndexes, values: results };
}

export async function expectSuccessToast(page, pattern = /saved|created|success|added|updated/i, timeout = 10000) {
  const start = Date.now();
  while (Date.now() - start < timeout) {
    const toasts = await page.evaluate(() => window.__capturedToasts || []);
    if (toasts.some(t => pattern.test(t))) return;
    await page.waitForTimeout(200);
  }
  const finalToasts = await page.evaluate(() => window.__capturedToasts || []);
  throw new Error(`No success toast matched ${pattern}. Captured toasts: ${JSON.stringify(finalToasts)}`);
}

export async function checkDropdownOptions(page, triggerSelector) {
  await page.locator(triggerSelector).click();

  let options = page.getByRole('option');

  // Wait for at least one option to actually appear (up to 10s), instead of a fixed delay
  try {
    await options.first().waitFor({ state: 'visible', timeout: 10000 });
  } catch {
    // fallback selector if app doesn't use role="option"
    options = page.locator('[role="listbox"] > *, .dropdown-option, li');
    await options.first().waitFor({ state: 'visible', timeout: 10000 }).catch(() => null);
  }

  const count = await options.count();
  const results = [];
  for (let i = 0; i < count; i++) {
    results.push((await options.nth(i).textContent())?.trim());
  }
  console.log(`🔽 ${triggerSelector}: ${count} option(s):`, results);
  const empty = results.map((t, i) => (!t ? i : null)).filter(i => i !== null);
  if (empty.length) console.log(`⚠️ ${triggerSelector}: empty at index ${empty.join(', ')}`);
  return { options, results };
}

export async function selectDropdownOptionDirect(page, triggerSelector, matchText = null) {
  const { options, results } = await checkDropdownOptions(page, triggerSelector);
  let idx = 0;
  if (matchText) {
    const found = results.findIndex(t => t?.toLowerCase().includes(matchText.toLowerCase()));
    if (found !== -1) idx = found;
  }
  await options.nth(idx).click();
  await page.waitForTimeout(300);
}

export async function verifyAllDropdownOptions(page, triggerSelector) {
  await page.locator(triggerSelector).click();
  let options = page.getByRole('option');
  try {
    await options.first().waitFor({ state: 'visible', timeout: 10000 });
  } catch {
    options = page.locator('[role="listbox"] > *, .dropdown-option, li');
    await options.first().waitFor({ state: 'visible', timeout: 10000 }).catch(() => null);
  }
  const count = await options.count();
  const optionTexts = [];
  for (let i = 0; i < count; i++) {
    optionTexts.push((await options.nth(i).textContent())?.trim());
  }
  console.log(`🔽 ${triggerSelector}: ${count} option(s) found:`, optionTexts);
  await page.keyboard.press('Escape').catch(() => null);

  for (let i = 0; i < count; i++) {
    await page.locator(triggerSelector).click();
    let currentOptions = page.getByRole('option');
    if ((await currentOptions.count()) === 0) {
      currentOptions = page.locator('[role="listbox"] > *, .dropdown-option, li');
    }
    await currentOptions.first().waitFor({ state: 'visible', timeout: 8000 }).catch(() => null);

    const text = optionTexts[i];
    if (!text) {
      console.log(`⚠️ Option ${i} is empty — skipping`);
      await page.keyboard.press('Escape').catch(() => null);
      continue;
    }

    const responsePromise = page.waitForResponse(resp => resp.status() === 200, { timeout: 8000 }).catch(() => null);
    await currentOptions.nth(i).click();
    await responsePromise;
    console.log(`✅ Selected option ${i}: "${text}"`);
    await page.waitForTimeout(300);
  }
  return optionTexts;
}

export async function verifyNestedDropdowns(page, outerTrigger, innerTrigger, testInfo = null) {
  const getOptions = async (trigger) => {
    await page.locator(trigger).click();
    let options = page.getByRole('option');
    try {
      await options.first().waitFor({ state: 'visible', timeout: 10000 });
    } catch {
      options = page.locator('[role="listbox"] > *, .dropdown-option, li');
      await options.first().waitFor({ state: 'visible', timeout: 10000 }).catch(() => null);
    }
    const count = await options.count();
    const texts = [];
    for (let i = 0; i < count; i++) texts.push((await options.nth(i).textContent())?.trim());
    await page.keyboard.press('Escape').catch(() => null);
    return texts;
  };

  const outerTexts = await getOptions(outerTrigger);
  console.log(`🔽 OUTER ${outerTrigger}: ${outerTexts.length} option(s):`, outerTexts);

  const allResults = [];

  for (let i = 0; i < outerTexts.length; i++) {
    if (!outerTexts[i] || page.isClosed()) continue;

    try {
      await page.locator(outerTrigger).click();
      let outerOptions = page.getByRole('option');
      if ((await outerOptions.count()) === 0) outerOptions = page.locator('[role="listbox"] > *, .dropdown-option, li');
      await outerOptions.first().waitFor({ state: 'visible', timeout: 8000 }).catch(() => null);
      await outerOptions.nth(i).click();
      await page.locator('.spinner, .loading, [class*="loader"]').first().waitFor({ state: 'hidden', timeout: 8000 }).catch(() => null);
      await page.waitForLoadState('networkidle', { timeout: 8000 }).catch(() => null);
      await page.waitForTimeout(300);
      console.log(`➡️ Outer selected: "${outerTexts[i]}"`);

      const innerTexts = await getOptions(innerTrigger);
      console.log(`  🔽 INNER ${innerTrigger}: ${innerTexts.length} option(s):`, innerTexts);

      for (let j = 0; j < innerTexts.length; j++) {
        if (!innerTexts[j] || page.isClosed()) continue;

        try {
          await page.locator(innerTrigger).click();
          let innerOptions = page.getByRole('option');
          if ((await innerOptions.count()) === 0) innerOptions = page.locator('[role="listbox"] > *, .dropdown-option, li');
          await innerOptions.first().waitFor({ state: 'visible', timeout: 8000 }).catch(() => null);

          let responseStatus = 'no response captured';
          const responsePromise = page.waitForResponse(resp => resp.status() >= 200, { timeout: 8000 })
            .then(resp => { responseStatus = `${resp.status()}`; }).catch(() => {});

          await innerOptions.nth(j).click();
          await responsePromise;
          await page.locator('.spinner, .loading, [class*="loader"]').first().waitFor({ state: 'hidden', timeout: 8000 }).catch(() => null);
          await page.waitForLoadState('networkidle', { timeout: 8000 }).catch(() => null);

          const numericFields = await listNumericInputFields(page);
          if (numericFields.length) {
            numericFields.forEach(f => {
              allResults.push(`${outerTexts[i]} → ${innerTexts[j]} → Field: "${f.fieldName}" | Default Value: "${f.savedValue}"`);
            });
          }

          console.log(`  ✅ [${outerTexts[i]}] → [${innerTexts[j]}] → ${responseStatus}`);
          allResults.push(`${outerTexts[i]} → ${innerTexts[j]} [${responseStatus}]`);
          await page.waitForTimeout(300);
        } catch (innerErr) {
          console.log(`  ❌ Inner option "${innerTexts[j]}" failed: ${innerErr.message}`);
          allResults.push(`${outerTexts[i]} → ${innerTexts[j]} [ERROR: ${innerErr.message.split('\n')[0]}]`);
          if (page.isClosed()) break;
        }
      }
    } catch (outerErr) {
      console.log(`❌ Outer option "${outerTexts[i]}" failed: ${outerErr.message}`);
      allResults.push(`${outerTexts[i]} → [ERROR: ${outerErr.message.split('\n')[0]}]`);
      if (page.isClosed()) break;
    }
  }

  if (testInfo) {
    testInfo.annotations.push({
      type: 'dropdown-result',
      description: `${outerTrigger} × ${innerTrigger}:\n` + allResults.join('\n'),
    });
  }

  return allResults;
}

export async function listNumericInputFields(page) {
  const results = await page.evaluate(() => {
    // Each field card is identified by its "Field Label" heading's outer container
    const fieldLabels = [...document.querySelectorAll('label')]
      .filter(l => l.textContent.trim() === 'Field Label');

    const found = [];
        const all = [];
    fieldLabels.forEach(labelEl => {
      // Walk up to the card container (adjust levels if needed)
      let card = labelEl.parentElement;
      while (card && card !== document.body) {
        const ts = [...card.querySelectorAll('label')].map(x => x.textContent.trim());
        if (ts.filter(t => t === 'Field Label').length === 1 && ts.includes('Field Key') && ts.includes('Field Type')) break;
        card = card.parentElement;
      }
      card = card || document;

      const nameInput = labelEl.closest('div').querySelector('input');
      const fieldName = nameInput?.value?.trim() || '(no label)';

      const keyLabel = [...card.querySelectorAll('label')]
        .find(l => l.textContent.trim() === 'Field Key');
      const fieldKey = keyLabel?.closest('div')?.querySelector('input')?.value?.trim() || '';
            all.push({ fieldName, fieldKey });

      // Find Field Type within THIS card only
      const typeLabel = [...card.querySelectorAll('label')]
        .find(l => l.textContent.trim() === 'Field Type');
      const typeVal = typeLabel?.closest('div')?.querySelector('input, [role="combobox"]')?.value
        || typeLabel?.closest('div')?.querySelector('[class*="select"]')?.textContent?.trim()
        || '';

      if (/numeric input/i.test(typeVal)) {
        // Find Default Value / Formula within THIS SAME card
        const defaultLabel = [...card.querySelectorAll('label')]
          .find(l => /default value/i.test(l.textContent));
        const defaultField = defaultLabel?.closest('div')?.querySelector('textarea, input');
        const savedValue = defaultField?.value?.trim() || '(empty)';

        found.push({ fieldName, fieldKey, savedValue, formula: savedValue === '(empty)' ? '' : savedValue });
      }
    });
    return { found, all };
  });

  const list = results.found;
  list.all = results.all;
  console.log(`🔢 Numeric Input fields:`, list);
  return list;
}

function evaluateTestFormula(formula, values) {
  let expression = String(formula || '').replace(/\s+/g, ' ');
  expression = expression.replace(/@([A-Za-z0-9_]+)/g, (_, key) => String(Number(values[key] ?? 0)));
  expression = expression.replace(/(\([^()]*\)|\d+(?:\.\d+)?)\s*%/g, '($1/100)');
  if (!/^[0-9+*/%().\s-]+$/.test(expression)) return null;
  try {
    const result = Function(`"use strict"; return (${expression})`)();
    return Number.isFinite(result) ? result : null;
  } catch {
    return null;
  }
}

async function readDisplayedNumericFields(page) {
  const res = await page.evaluate(() => {
    const found = [...document.querySelectorAll('label')].map(label => {
      let node = label;
      for (let i = 0; i < 5 && node; i++, node = node.parentElement) {
        const input = [...node.querySelectorAll('input, textarea')].find(el => el.value?.trim() !== '');
        if (input) return { fieldName: label.textContent.trim(), value: input.value?.trim() || '' };
      }
      return null;
    }).filter(Boolean);

    document.querySelectorAll('table tbody tr').forEach(row => {
      const cells = [...row.querySelectorAll('td')];
      const fieldName = cells[0]?.textContent?.trim();
      const inputs = [...row.querySelectorAll('input, textarea')];
      const input = inputs.reverse().find(el => el.value?.trim() !== '');
      if (fieldName && input) found.push({ fieldName, value: input.value.trim() });
    });
            const rows = [];
    document.querySelectorAll('table').forEach(t => {
      const heads = [...t.querySelectorAll('th')].map(h => h.textContent.trim());
      t.querySelectorAll('tbody tr').forEach(row => {
        const r = {};
        [...row.querySelectorAll('td')].forEach((td, i) => {
          const el = td.querySelector('input, textarea');
          if (heads[i] && el && el.value?.trim() !== '') r[heads[i]] = el.value.trim();
        });
        if (Object.keys(r).length) rows.push(r);
      });
    });
    if (rows[0]) Object.entries(rows[0]).forEach(([k, v]) => found.push({ fieldName: k, value: v }));
    return { found, rows };
  });
  res.found.rows = res.rows;
  return res.found;
}

export async function verifyFormulaAcrossPages(
  page,
  page1Nav,
  page2Nav,
  outerTrigger,
  innerTrigger,
  testInfo = null,
  page2OuterTrigger = outerTrigger,
  page2InnerTrigger = innerTrigger,
  checkpointPath = null,
) {
  installPageDiagnostics(page);
  let checkpoint = null;
  if (checkpointPath && fs.existsSync(checkpointPath)) {
    try { checkpoint = JSON.parse(fs.readFileSync(checkpointPath, 'utf8')); }
    catch { checkpoint = null; }
  }
  const saveCheckpoint = (outerIndex, innerIndex) => {
    if (checkpointPath) fs.writeFileSync(checkpointPath, JSON.stringify({ outerIndex, innerIndex }, null, 2));
  };
  const waitForLoad = async () => {
    await page.locator('.spinner, .loading, [class*="loader"]').first().waitFor({ state: 'hidden', timeout: 0 }).catch(() => null);
    await page.waitForLoadState('load', { timeout: 0 }).catch(() => null);
  };

  const getOptions = async (trigger) => {
    await page.locator(trigger).click();
    let options = page.locator('[role="option"]:visible');
    try { await options.first().waitFor({ state: 'visible', timeout: 0 }); }
    catch { options = page.locator('[role="listbox"]:visible > *, li:visible'); await options.first().waitFor({ state: 'visible', timeout: 0 }).catch(() => null); }
    const count = await options.count();
    const texts = [];
    for (let i = 0; i < count; i++) texts.push((await options.nth(i).textContent())?.trim());
    await page.keyboard.press('Escape').catch(() => null);
    return texts;
  };

  const selectExactVisibleOption = async (value) => {
    const options = page.locator('[role="option"]:visible');
    await options.first().waitFor({ state: 'visible', timeout: 0 });
    const texts = await options.allTextContents();
    const index = texts.findIndex(text => text.trim() === value.trim());
    if (index !== -1) {
      await options.nth(index).click();
      return;
    }
    const fallback = page.getByText(value, { exact: true }).first();
    await fallback.waitFor({ state: 'visible', timeout: 0 });
    await fallback.click();
  };

  await page1Nav(page);
  const outerTexts = await getOptions(outerTrigger);
  const allResults = [];

  for (let i = 0; i < outerTexts.length; i++) {
    if (!outerTexts[i]) continue;
    if (checkpoint && i < checkpoint.outerIndex) continue;
    await page.locator(outerTrigger).click();
    let outerOpts = page.locator('[role="option"]:visible');
    await outerOpts.first().waitFor({ state: 'visible', timeout: 0 });
    await outerOpts.nth(i).click();
    await waitForLoad();

    const innerTexts = await getOptions(innerTrigger);
    for (let j = 0; j < innerTexts.length; j++) {
      if (!innerTexts[j]) continue;
      if (checkpoint && i === checkpoint.outerIndex && j <= checkpoint.innerIndex) continue;
      await page.locator(innerTrigger).click();
      let innerOpts = page.locator('[role="option"]:visible');
      await innerOpts.first().waitFor({ state: 'visible', timeout: 0 });
      await innerOpts.nth(j).click();
      await waitForLoad();

      const numericFields = await listNumericInputFields(page);

      // --- Page 2: same combo, row 1 only ---
      await page2Nav(page);
      let allowPolicyRequest = false;
      await page.route('**/api/policies**', async route => {
        const requestPath = new URL(route.request().url()).pathname;
        if (!allowPolicyRequest && requestPath === '/api/policies') {
          // PolicyList watchers submit while dropdowns change. Ignore those
          // intermediate requests; the explicit Filter click submits once.
          await route.fulfill({
            status: 200,
            contentType: 'application/json',
            body: JSON.stringify({ data: [], total: 0, current_page: 1, per_page: 10 }),
          });
          return;
        }
        await route.continue();
      });
      await page.locator(page2OuterTrigger).click();
      await selectExactVisibleOption(outerTexts[i]);
      await waitForLoad();

      await page.locator(page2InnerTrigger).click();
      await selectExactVisibleOption(innerTexts[j]);
      await waitForLoad();

      // Policy Management loads rows only after both filters are selected
      // and the Filter button is submitted.
      const policyResponse = page.waitForResponse(
        response => response.url().includes('/api/policies') && response.request().method() === 'GET',
        { timeout: 30000 },
      );
      // Submit the selected pair exactly once, after both dropdowns are set.
      allowPolicyRequest = true;
      const filterButton = page.locator('button').filter({ hasText: /^Filter$/ }).first();
      await filterButton.click({ clickCount: 1 });
      const policyPayload = await (await policyResponse).json().catch(() => ({}));
      await page.unroute('**/api/policies**');
      await waitForLoad();

      // The API can finish before Vue renders the table. Wait for the
      // rendered result indefinitely, using the API response to choose the
      // correct state and avoiding stale results from the previous option.
      const apiRows = Array.isArray(policyPayload?.data)
        ? policyPayload.data
        : Array.isArray(policyPayload) ? policyPayload : [];
      if (apiRows.length > 0) {
        await page.locator('table tbody tr')
          .filter({ hasNotText: /no data available/i })
          .first()
          .waitFor({ state: 'visible', timeout: 0 });
      } else {
        await page.getByText(/no data available|0 of 0/i).first()
          .waitFor({ state: 'visible', timeout: 0 });
      }

      // A valid API response may still return no policy rows. Skip this
      // combination and continue with the next Underwriting option.
      const noPolicyData = page.getByText(/no data available|0 of 0/i).first();
      if (await noPolicyData.isVisible().catch(() => false)) {
        const noPolicyResult = `${outerTexts[i]} / ${innerTexts[j]} | NO POLICY ROWS | Numeric input fields: ${numericFields.length || 'none'}`;
        allResults.push(noPolicyResult);
        appendMarkdownProgress(`${outerTexts[i]} / ${innerTexts[j]}`, noPolicyResult);
        console.log(`  ℹ️ [${outerTexts[i]}] → [${innerTexts[j]}] has no policy data; skipping`);
        allResults.push(`${outerTexts[i]} → ${innerTexts[j]} [NO DATA]`);
        saveCheckpoint(i, j);
        await waitWithDiagnostic(
          page,
          () => page1Nav(page),
          `Return to Underwriting Settings stalled - ${outerTexts[i]} / ${innerTexts[j]}`,
          page.url(),
        );
        await waitForLoad();
        continue;
      }

      const filteredRows = page.locator('table tbody tr').filter({ hasNotText: /no data available/i });
      await filteredRows.first().waitFor({ state: 'visible', timeout: 0 });
      const openedPolicyRow = filteredRows.first();
      const openButton = openedPolicyRow.getByRole('button', { name: 'Open', exact: true });
      const openedPolicyDetails = await openedPolicyRow.innerText().catch(() => '(row details unavailable)');

      if (!numericFields.length) {
        const noNumericResult = `${outerTexts[i]} / ${innerTexts[j]} | Opened policy row: ${openedPolicyDetails.replace(/\s+/g, ' ').trim()} | NO NUMERIC INPUT FIELDS`;
        allResults.push(noNumericResult);
        appendMarkdownProgress(`${outerTexts[i]} / ${innerTexts[j]}`, noNumericResult);
        saveCheckpoint(i, j);
        await waitWithDiagnostic(
          page,
          () => page1Nav(page),
          `Return to Underwriting Settings stalled - ${outerTexts[i]} / ${innerTexts[j]}`,
          page.url(),
        );
        await waitForLoad();
        continue;
      }

      // The client page is an SPA: wait for its own policy request instead of
      // reloading the URL, then open the calculation tab before reading data.
      const clientPolicyResponse = page.waitForResponse(
        response => response.url().includes('/api/policies/latest') && response.request().method() === 'GET',
        { timeout: 0 },
      ).catch(() => null);
      await openButton.click();
      await expect(page).toHaveURL(/\/underwriting\/clients\/\d+\/policy\//, { timeout: 30000 });
      await clientPolicyResponse;
      await waitForLoad();
      // The client page loads its first tab asynchronously. Wait for the
      // actual tab content before switching to Product Calculation.
      await page.getByText('Customer & Associated', { exact: true }).last()
        .waitFor({ state: 'visible', timeout: 0 });
      const openedPolicyUrl = page.url();
      const openedResult = `${outerTexts[i]} → ${innerTexts[j]} | Opened policy row: ${openedPolicyDetails.replace(/\s+/g, ' ').trim()} | URL: ${openedPolicyUrl}`;
      allResults.push(openedResult);

      await waitWithDiagnostic(
        page,
        () => page.getByRole('button', { name: 'Product Calculation' }).click(),
        `Product Calculation click - ${outerTexts[i]} / ${innerTexts[j]}`,
        openedPolicyUrl,
      );
      // Do not wait for networkidle here: the app polls notifications, so
      // networkidle may never occur although Product Calculation is ready.
      // Product Calculation is lazy-loaded; its heading is rendered only
      // after the calculation data and fields are ready.
      await waitWithDiagnostic(
        page,
        () => page.getByText(/^Product Information(?:\s*\(.+\))?$/, { exact: false }).last()
          .waitFor({ state: 'visible', timeout: 45000 }),
        `Product Calculation content did not render - ${outerTexts[i]} / ${innerTexts[j]}`,
        openedPolicyUrl,
      );
      // Check all visible skeletons. Checking only `.first()` can miss a
      // later skeleton while the test is already navigating away.
      await waitWithDiagnostic(
        page,
        () => expect(page.locator('.animate-pulse:visible')).toHaveCount(0, { timeout: 45000 }),
        `Product Calculation skeleton still visible - ${outerTexts[i]} / ${innerTexts[j]}`,
        openedPolicyUrl,
      );
      await waitWithDiagnostic(
        page,
        () => page.locator('.spinner:visible, .loading:visible, [class*="loader"]:visible')
          .first().waitFor({ state: 'hidden', timeout: 45000 }),
        `Product Calculation loader did not finish - ${outerTexts[i]} / ${innerTexts[j]}`,
        openedPolicyUrl,
      );
      // Do not block on the extracted label text. Some valid clients render
      // the value input but use a different/wrapped label DOM node. The
      // visible-input check above is the reliable readiness signal.
      await waitWithDiagnostic(
        page,
        () => page.locator('input:visible, textarea:visible').first()
          .waitFor({ state: 'visible', timeout: 45000 }),
        `Product values did not become readable - ${outerTexts[i]} / ${innerTexts[j]}`,
        openedPolicyUrl,
      );
      const displayedFields = await readDisplayedNumericFields(page);
      const displayedValue = fieldName => displayedFields.find(field => field.fieldName === fieldName)?.value ?? '';
      const sourceValues = Object.fromEntries((numericFields.all || numericFields)
        .filter(field => field.fieldKey)
        .map(field => [field.fieldKey, Number(String(displayedValue(field.fieldName)).replace(/,/g, ''))]));
      const formulaResults = numericFields
        .filter(field => /@/.test(field.formula))
        .map(field => {
          const expected = evaluateTestFormula(field.formula, sourceValues);
          const actualText = displayedValue(field.fieldName);
          const actual = Number(String(actualText).replace(/,/g, ''));
          const correct = expected !== null && Number.isFinite(actual) && Math.abs(expected - actual) < 0.000001;
          const resolvedFormula = field.formula.replace(/@([A-Za-z0-9_]+)/g, (_, key) => String(sourceValues[key] ?? 0));
          const inputs = [...field.formula.matchAll(/@([A-Za-z0-9_]+)/g)]
            .map(([, key]) => `${(numericFields.all || numericFields).find(source => source.fieldKey === key)?.fieldName || key}=${sourceValues[key] ?? 0}`)
            .join(', ');
          return `${field.fieldName} | Inputs: ${inputs || '(none)'} | Formula: ${field.formula} | Resolved: ${resolvedFormula} | Expected: ${expected ?? 'INVALID'} | Actual: ${actualText || '(empty)'} | ${correct ? 'CORRECT' : 'INCORRECT'}`;
        });
      if (formulaResults.length) {
        allResults.push(`${outerTexts[i]} → ${innerTexts[j]}\n${formulaResults.join('\n')}`);
      }

      const firstRowValues = await page.locator('table tbody tr').first().locator('td').allTextContents();
      const numericFieldSections = numericFields.map(field => {
        const formulaResult = formulaResults.find(result => result.startsWith(`${field.fieldName} |`));
        return `#### ${field.fieldName}\nField Key: ${field.fieldKey || '(none)'}\nFormula: ${field.formula || '(none)'}\n${formulaResult || `Policy value: ${displayedValue(field.fieldName) || '(empty)'}`}`;
      });

      numericFields.forEach(f => {
        allResults.push(`${outerTexts[i]} → ${innerTexts[j]} → Field "${f.fieldName}" formula "${f.savedValue}" → Row1: ${firstRowValues.join(' | ')}`);
      });

      appendMarkdownProgress(
        `${outerTexts[i]} → ${innerTexts[j]}`,
        [
          openedResult,
          ...numericFieldSections,
          `Values shown in policy: ${firstRowValues.join(' | ') || '(none)'}`,
        ].join('\n'),
      );

      saveCheckpoint(i, j);
      await waitWithDiagnostic(
        page,
        () => page1Nav(page),
        `Return to Underwriting Settings stalled - ${outerTexts[i]} / ${innerTexts[j]}`,
        page.url(),
      );
      await waitForLoad();
    }
  }

  if (testInfo) {
    testInfo.annotations.push({ type: 'dropdown-result', description: allResults.join('\n') });
    testInfo.annotations.push({
      type: 'formula-result',
      description: allResults.filter(result => result.includes('Formula:')).join('\n\n'),
    });
  }
  if (checkpointPath && fs.existsSync(checkpointPath)) fs.unlinkSync(checkpointPath);
  return allResults;
}
