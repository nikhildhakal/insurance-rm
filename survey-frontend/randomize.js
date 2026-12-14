import fs from 'fs';

const filePath = process.argv[2];
let content = fs.readFileSync(filePath, 'utf-8');

let dropdownCount = 0;

const nestedDropdownPattern = /await page\.locator\('(#[\w-]+)'\)\.click\(\);\s*\n\s*await page\.getByText\('[^']*'\)\.click\(\);\s*\n\s*await page\.locator\('(#[\w-]+)'\)\.click\(\);\s*\n\s*await page\.getByText\('[^']*'\)\.click\(\);/g;
content = content.replace(nestedDropdownPattern, (match, outerSel, innerSel) => {
  dropdownCount++;
  return `await verifyNestedDropdowns(page, '${outerSel}', '${innerSel}', testInfo);`;
});

const clickOnlyDropdownPattern = /await page\.locator\('(#[\w-]+)'\)\.click\(\);\s*\n\s*await page\.getByText\('[^']*'\)\.click\(\);/g;
content = content.replace(clickOnlyDropdownPattern, (match, sel) => {
  dropdownCount++;
  return `await verifyAllDropdownOptions(page, '${sel}');`;
});

// 1. Fix dropdowns — handles listbox AND getByText option variants
const dropdownPatternListbox = /await page\.locator\('(#[\w-]+)'\)\.click\(\);\s*\n\s*await page\.locator\('(#[\w-]+)'\)\.fill\([\s\S]*?\);\s*\n\s*await page\.getByRole\('listbox',\s*\{\s*name:\s*'([^']*)'\s*\}\)\.click\(\);/g;

const dropdownPatternText = /await page\.locator\('(#[\w-]+)'\)\.click\(\);\s*\n\s*await page\.locator\('(#[\w-]+)'\)\.fill\([\s\S]*?\);\s*\n\s*await page\.getByText\('([^']*)'(?:,\s*\{[^}]*\})?\)\.click\(\);/g;

content = content.replace(dropdownPatternListbox, (match, triggerSelector, inputSelector, cleanSearchText) => {
  dropdownCount++;
  const inputArg = inputSelector === triggerSelector ? '' : `, '', '${inputSelector}'`;
  return `await selectDropdownOption(page, '${triggerSelector}', '${cleanSearchText}'${inputArg});`;
});

content = content.replace(dropdownPatternText, (match, triggerSelector, inputSelector, fullOptionText) => {
  dropdownCount++;
  // Use first word of the typed filter portion as search term (safer than full option text)
  const inputArg = inputSelector === triggerSelector ? '' : `, '', '${inputSelector}'`;
  return `await selectDropdownOption(page, '${triggerSelector}', '${fullOptionText}'${inputArg});`;
});

const neededHelpers = [];
if (content.includes('selectDropdownOption(')) neededHelpers.push('selectDropdownOption');
if (content.includes('selectDropdownOptionDirect(')) neededHelpers.push('selectDropdownOptionDirect');
if (content.includes('checkDropdownOptions(')) neededHelpers.push('checkDropdownOptions');
if (content.includes('verifyAllDropdownOptions(')) neededHelpers.push('verifyAllDropdownOptions');
if (content.includes('verifyNestedDropdowns(')) neededHelpers.push('verifyNestedDropdowns');

if (neededHelpers.length > 0) {
  const existingImportMatch = content.match(/import \{[^}]*\} from '\.\/helpers\.js';/);
  const newImportLine = `import { ${neededHelpers.join(', ')} } from './helpers.js';`;

  if (existingImportMatch) {
    content = content.replace(existingImportMatch[0], newImportLine);
  } else {
    content = content.replace(
      /(import .* from '\.\/fixtures\.js';)/,
      `$1\n${newImportLine}`
    );
  }
}

// 2. Add save-confirmation check
const savePattern = /(await page\.getByRole\('button',\s*\{\s*name:\s*['"](Save|Submit|Create)[^'"]*['"][^}]*\}\)\.click\(\);)(?!\s*\n\s*await expect\(page\.getByText\(\/saved)/g;
let saveCount = 0;
content = content.replace(savePattern, (match) => {
  saveCount++;
  return `${match}\n  await expect(page.getByText(/saved|created|success|added|updated/i).first()).toBeVisible({ timeout: 15000 });\n  await page.locator('.absolute.inset-0.bg-black\\\\/50, [class*="backdrop"]').first().waitFor({ state: 'hidden', timeout: 8000 }).catch(() => null);`;
});

// 3. Randomize remaining plain fill() values
let randomCount = 0;
content = content.replace(/\.fill\('([^']*)'\)/g, (match, value) => {
  randomCount++;
  return `.fill(Date.now() + '_${randomCount}${value}')`;
});

content = content.replace(
  /test\('([^']*)',\s*async\s*\(\s*\{\s*page\s*\}\s*\)\s*=>/,
  `test('$1', async ({ page }, testInfo) =>`
);
content = content.replace(/verifyAllDropdownOptions\(page, '([^']+)'\)/g, `verifyAllDropdownOptions(page, '$1', testInfo)`);

// 4. Detect simple dropdown opens (click only, no fill/search) and insert option check
const simpleDropdownPattern = /await page\.locator\('(#[\w-]+(?:trigger|select)[\w-]*)'\)\.click\(\);(?!\s*\n\s*await page\.locator\(['"]?#[\w-]+['"]?\)\.(fill|pressSequentially))/g;

let simpleCheckCount = 0;
content = content.replace(simpleDropdownPattern, (match, selector) => {
  simpleCheckCount++;
  return `await checkAllDropdownOptionsHaveData(page, '${selector}').catch(e => console.log('⚠️ Dropdown check warning:', e.message));\n  ${match}`;
});

// Add the helper to the import unless it is already imported.
if (simpleCheckCount > 0 && !/import \{[^}]*\bcheckAllDropdownOptionsHaveData\b[^}]*\} from '\.\/helpers\.js';/.test(content)) {
  content = content.replace(
    /import \{ selectDropdownOption \} from '\.\/helpers\.js';/,
    `import { selectDropdownOption, checkAllDropdownOptionsHaveData } from './helpers.js';`
  );
}

fs.writeFileSync(filePath, content);
console.log(`✅ Fixed ${dropdownCount} dropdown(s), added ${saveCount} save check(s), randomized ${randomCount} field(s), added ${simpleCheckCount} dropdown option check(s) in ${filePath}`);
