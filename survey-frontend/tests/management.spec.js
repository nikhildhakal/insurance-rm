// import { test, expect } from '@playwright/test';
import { test } from './fixtures.js';
import { verifyFormulaAcrossPages, verifyNestedDropdowns } from './helpers.js';

test.use({ storageState: 'auth.json' });

test('underwriting settings dropdowns', async ({ page }, testInfo) => {
  await page.goto('http://localhost:5173/dashboard');
  await page.getByRole('button', { name: 'Underwriting' }).click();
  await page.getByRole('link', { name: 'Underwriting Settings' }).click();
  await verifyNestedDropdowns(page, '#v1-select-1-input', '#v1-select-2-input', testInfo);
});

test('policy management dropdowns', async ({ page }, testInfo) => {
  await page.goto('http://localhost:5173/dashboard');
  await page.getByRole('button', { name: 'Underwriting' }).click();
  await page.getByRole('link', { name: 'Policy Management' }).click();
  await verifyNestedDropdowns(page, '#v1-select-1-trigger', '#v1-select-2-input', testInfo);
  await page.getByRole('button', { name: 'Open' }).click();
  await page.getByRole('button', { name: 'Product Calculation' }).click();
});


test('formula matches calculated value on page 2', async ({ page }, testInfo) => {
  const page1Nav = async (p) => {
    await p.goto('http://localhost:5173/dashboard');
    await p.getByRole('button', { name: 'Underwriting' }).click();
    await p.getByRole('link', { name: 'Underwriting Settings' }).click();
  };
  const page2Nav = async (p) => {
    await p.goto('http://localhost:5173/dashboard');
    await p.getByRole('button', { name: 'Underwriting' }).click();
    await p.getByRole('link', { name: 'Policy Management' }).click();
  };

  await verifyFormulaAcrossPages(page, page1Nav, page2Nav, '#v1-select-1-input', '#v1-select-2-input', testInfo);
});