import { test, expect } from './fixtures.js';
import { verifyFormulaAcrossPages } from './helpers.js';
import path from 'node:path';

test.use({ storageState: 'auth.json' });

test('test', async ({ page }, testInfo) => {
  const page1Nav = async (p) => {
    await p.goto('http://localhost:5173/underwriting-settings', {
      waitUntil: 'domcontentloaded',
      timeout: 0,
    });
    await expect(p).toHaveURL(/\/underwriting-settings$/, { timeout: 0 });
  };
  const page2Nav = async (p) => {
    await p.goto('http://localhost:5173/underwriting/policy', {
      waitUntil: 'domcontentloaded',
      timeout: 0,
    });
    await expect(p).toHaveURL(/\/underwriting\/policy$/, { timeout: 0 });
  };

  await verifyFormulaAcrossPages(
    page,
    page1Nav,
    page2Nav,
    '#v1-select-1-input',
    '#v1-select-2-trigger',
    testInfo,
    'div:has(> label:text-is("Department")) .app-select-control',
    'div:has(> label:text-is("Class")) .app-select-control',
    path.resolve('new-test-checkpoint.json'),
  );
});
