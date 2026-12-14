# Fresh Policy Schedule Language Toggle Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Every fresh (non-endorsement) policy schedule in Step 5 can be previewed and downloaded as a PDF in both English and Nepali, the same way endorsement schedules already can.

**Architecture:** Each class keeps its current template (its *native* language) and gets one *alternate* template in the other language, filled with values from the other language. Step 5 gets one shared toolbar (Download PDF + English/नेपाली toggle) used by every branch. Each alternate template gets its own PDF target (`<key>English` or `<key>Nepali`). Alternate data comes from the class's existing builder plus a shared overlay that swaps the common identity fields and the digits.

**Tech Stack:** Vue 3 `<script setup>`, Pinia (`siteSettings.scheduleLanguageFor`), vitest (`npx vitest run <file>`), server PDF (`generateServerPDF`) and client PDF (`generatePDF`).

**Spec:** No separate spec. The reference implementation is the endorsement toggle:
`src/components/policies/steps/PolicyScheduleStep.vue:247-270, 947-1011` (toggle and slots),
`src/components/underwriting/templates/EndorsementSchedule.vue` (Nepali), `MarineEndorsementSchedule.vue` (English),
`src/composables/usePolicySchedulePdf.js:680-748` (`endorsement` / `marineEndorsement` PDF targets).

Execution: no commits unless asked (same as earlier plans). All paths below are under `survey-frontend/src/` unless absolute.

## Global Constraints

- **Marine and Aviation departments are English-only** (owner decision, 2026-12-01). Their fresh schedules get no Nepali version and no toggle (`ScheduleToolbar` with `:show-language="false"`). Step 5 decides this with `isEnglishOnlyDepartment = /marine|aviation/i.test(departmentName)`. Endorsement and ownership-transfer schedules keep their current toggle.
- The label `अभिकर्ता / वि. अ.` is `Agent / D.O.` on every English schedule (owner decision). Place of Issue uses `branch_name_english` on English schedules and `branch_name_nepali` on Nepali ones.
- Risk / premium calculation rows (rate-rule descriptions and group labels from the product's calculation setup) print as stored in both languages for now (owner decision, 2026-12-02). Not translated, and not counted as a Nepali leak.
- Default language = `siteSettings.scheduleLanguageFor({ id: department_id, name: departmentName })` (Company Settings; marine / aviation → `en`, otherwise `ne`). Users can switch per preview, but the choice is not saved.
- Toggle labels exactly `English` / `नेपाली`, in that order, the same as the endorsement toggle.
- The toggle is disabled while any PDF is downloading (`!!downloadingSchedule`).
- English schedules print Latin digits and English values (`name_en`, `c_name`, `branch_name_english`, `label`, `value_en`). If no English value exists, they fall back to the Nepali value, never to blank.
- Nepali schedules print Devanagari digits through `toNepaliDigits` / `display()` and Nepali values (`*_np`, `label_np`, `value_np`). If no Nepali value exists, they fall back to the English value.
- Policy numbers, endorsement numbers, chassis and engine numbers stay in Latin digits in both languages (`toEnglishDigits`, as `EndorsementSchedule.vue:17` does).
- Warranty / template text uses `warrantyText(warranties, key, language)` with the active language.
- Alternate templates copy the native template's page size, margins, `SPECIMEN COPY` watermark behaviour and root class name with a suffix of `-en` or `-ne` (e.g. `.cattle-insurance-schedule-en`), so PDF selectors stay unique.
- Do not change native templates' printed output, except for adding a `language` prop to shared sub-sections where Task 0.5 says so.
- Endorsement and ownership-transfer behaviour must not change.
- Numbers use lakh / crore grouping (`1,00,000.00`) on every schedule, English and Nepali (owner decision, 2026-12-03).
- Keep "PeoplePro" out of code comments (user memory rule).

## Review Focus

1. **Client with no English KYC name/address** (Nepali-only KYC): the English schedule shows the Nepali value instead of a blank. Pinned in Task 0.2 test `falls back to native value when English source is empty`.
2. **Amounts already formatted with Devanagari digits** (`formatNepaliAmount` output in the class builder): the English schedule shows `1,23,456.00` in Latin digits. Pinned in Task 0.2 test `converts Devanagari digits deep in arrays and objects`.
3. **Switching language right after the preview renders, then downloading**: the PDF matches the visible language. Pinned in Task 0.3: the download key comes from `variantPdfKey`, and the test `variantPdfKey returns alternate key only for non-native language` covers it.
4. **Auto-print from the policy list (`body.auto-print-mode`)** prints the department default language, never both. Task 0.4 renders only one language slot at a time (`v-if`/`v-else`), and its verify step checks this.
5. **Multi-page schedules (property item list annex, agriculture dynamic tables)** split into pages in the alternate language the same way as in the native one. Task 0.3 copies `pageClasses`/`pdfOptions` from the base target, and the test `languageVariantTarget copies base options and suffixes filename/label/selector` covers it.

---

## Inventory (all fresh-policy schedule classes)

Native language = the language the current template prints in. "Shared" = one template serves several classes.

| Group | Classes (Step 5 download key) | Native | Template(s) | Data builder |
|---|---|---|---|---|
| A. Agriculture / livestock (shared layout) | banana, cardamom, coffee, dragonFruit, fish, fruits, ginger, goat, grassland, honeyBee, horse, junarOrange, kiwi, lemon, lentil, mango, mentha, mushroom, orange, ostrich, paddy, pheasantKalij, pig, potato, poultry, seedProduction, sugarcane, tea, timur, turmeric, vegetables, walnut, cattle (33) | ne | `<Crop>InsuranceSchedule.vue` → `AgricultureInsuranceScheduleLayout.vue` → `OwnerInfoSection`, `LocationInfoSection`, `PolicyInfoSection`, `BeneficiaryInstitutionSection`, `InstitutionInfoSection`, `ScheduleInfoRow` | `data/<crop>…Relations.js` (own, not common) |
| B. Miscellaneous, Nepali | moneyInsurance, cashInTransit, burglaryHouseBreaking, depositorInsurance, bankersBlanketIndemnity, personalAccident, sportInsurance, groupPersonalAccident (wraps Sport), healthMicroInsurance, personalAccidentMicroInsurance, householdMicroInsurance, propertyMicroInsurance (Household `variant="property"`) | ne | own templates; CIT and Burglary share `DynamicScheduleAttachment.vue` | `commonMiscellaneousScheduleRelations` based |
| C. Miscellaneous, English | fidelityGuarantee, travelInsurance, trekkingInsurance, professionalIndemnity, publicLiability, productLiability (wraps PublicLiability) | en | own templates | `commonEnglishMiscellaneousScheduleRelations` based |
| D. Engineering | contractorsAllRisk, miscellaneousAllRisk, electronicEquipment, machineryLossOfProfit, machineryInsurance, contractorsPlantMachinery, erectionAllRisk | en | own templates (400-640 lines each) | own builders |
| E. Marine | marine | en | `MarineInsuranceSchedule.vue` | `marineScheduleRelations` |
| F. Motor | motorcycle (all motor classes), schedule6, schedule4 | ne | `MotorcycleInsuranceSchedule.vue`, `Schedule6.vue`, `Schedule4.vue` | `motorcycleScheduleRelations`, `schedule4Relations` |
| G. Property (complex) | schedule7 (house: `Schedule7`; other property + floating: `Schedule7Property`) | ne (item list annex is en) | `Schedule7.vue`, `Schedule7Property.vue`, `Schedule7BasicDetails.vue`, `Schedule7PropertyItemList.vue` | `schedule7Relations.js` (1182 lines), `propertyItemListRelations.js` |

Out of scope: `EndorsementSchedule` / `MarineEndorsementSchedule` / ownership transfer (already done), `TaxInvoice.vue` (invoice step), `Schedule5.vue` (proposal form, its own view).

**Decision for review:** Schedule 4 (अनुसूची-४, the regulator's motor certificate) and Schedule 6 (premium calculation table) are Nepali regulatory forms. The plan keeps them Nepali-only: when the toggle is on English, they still render in Nepali under the English motor schedule. Change Task F.2 if you want English copies of them too.

---

## Phase 0 — Shared foundation (every class depends on this)

### Task 0.1: Language helpers

**Files:**
- Create: `lib/scheduleLanguage.js`
- Test: `lib/scheduleLanguage.test.js`

**Interfaces:**
- Produces:
  - `SCHEDULE_LANGUAGE_OPTIONS: Array<{value:'en'|'ne', label:string}>` = `[{value:'en',label:'English'},{value:'ne',label:'नेपाली'}]`
  - `variantPdfKey(baseKey: string, language: 'en'|'ne', nativeLanguage: 'en'|'ne') -> string`: returns `baseKey` when `language === nativeLanguage`, else `` `${baseKey}English` `` or `` `${baseKey}Nepali` ``.
  - `languageVariantTarget(base: PdfTarget, language: 'en'|'ne') -> PdfTarget`: copies `ref`, `pageClasses`, `pdfOptions`, `serverPdf`; selectors get the `-en`/`-ne` suffix on each class selector; filename gets `_English`/`_Nepali`; label gets ` (English)`/` (नेपाली)`.

- [ ] **Step 1: Write failing tests** (`import { test, expect } from 'vitest'`)
  - `variantPdfKey returns alternate key only for non-native language`: `('cattle','ne','ne')→'cattle'`, `('cattle','en','ne')→'cattleEnglish'`, `('marine','ne','en')→'marineNepali'`.
  - `languageVariantTarget copies base options and suffixes filename/label/selector`: a base `{selectors:['.schedule-seven'], filename:'Schedule_7', label:'Schedule 7', pageClasses:['x'], pdfOptions:{a:1}}` with `'en'` gives selectors `['.schedule-seven-en']`, filename `'Schedule_7_English'`, label `'Schedule 7 (English)'`, and the same `pageClasses`/`pdfOptions`.
- [ ] **Step 2:** `npx vitest run src/lib/scheduleLanguage.test.js` → FAIL (module missing)
- [ ] **Step 3:** Implement `lib/scheduleLanguage.js`.
- [ ] **Step 4:** Re-run → PASS

### Task 0.2: Alternate-language data overlay

**Files:**
- Create: `components/underwriting/templates/data/scheduleLanguageData.js`
- Test: `components/underwriting/templates/data/scheduleLanguageData.test.js`

**Interfaces:**
- Consumes: `buildEnglishMiscellaneousScheduleData(context, commonEnglishMiscellaneousScheduleRelations)`, `buildMiscellaneousScheduleData(context, commonMiscellaneousScheduleRelations)`, `toEnglishDigits`, `toNepaliDigits` from `@/lib/nepaliNumbers`.
- Produces:
  - `latinDigitsDeep(value: any) -> any`: walks strings, arrays and plain objects, and converts Devanagari digits ०-९ to 0-9. Non-string scalars and refs pass through unchanged.
  - `toEnglishScheduleData(data: object, context: object, extra?: Array<Relation>) -> object`: `latinDigitsDeep(data)`, then overwrites every target from `commonEnglishMiscellaneousScheduleRelations` (plus `extra`) whose English value is non-empty. Targets with an empty English value keep the native value.
  - `toNepaliScheduleData(data: object, context: object, extra?: Array<Relation>) -> object`: overwrites every target from `commonMiscellaneousScheduleRelations` (plus `extra`) whose Nepali value is non-empty. Digits stay as they are: Nepali templates convert them at render through `display()`.
  - *(Added after review)* `OVERLAY_EXCLUDED_TARGETS = ['totalSumInsured','issueDate','periodFrom','periodTo']`: common relations for these class-computed amounts/dates are skipped by both overlays (English still gets Latin digits on the native value). Relations in `extra` are never skipped, so a class opts back in through `extra`. A 4th parameter `{ omit = [] } = {}` skips further common targets. Final signatures: `toEnglishScheduleData(data, context, extra = [], { omit = [] } = {})`, `toNepaliScheduleData(data, context, extra = [], { omit = [] } = {})`.
  - `context` is the same object each class builder receives (`{ policy, client, insurer, … }`). Read it from the builder call in `composables/usePolicySchedulePdf.js` and do not invent a new shape.

- [ ] **Step 1: Write failing tests**
  - `converts Devanagari digits deep in arrays and objects`: `latinDigitsDeep({a:'रु १,२३,४५६.००', rows:[{amount:'५'}], n:5})` → `{a:'रु 1,23,456.00', rows:[{amount:'5'}], n:5}`.
  - `overlays English insured name and address`: context with `client.kyc_detail.name_np:'राम'` and `client.c_name:'Ram'`. `toEnglishScheduleData({insuredName:'राम'}, ctx).insuredName === 'Ram'`.
  - `falls back to native value when English source is empty`: context with no English name. `insuredName` stays `'राम'`.
  - `extra relations override class-specific fields`: `extra=[{target:'cropName', sources:['policy.crop_name_en']}]` sets `cropName`.
  - `toNepaliScheduleData overlays Nepali company name`: `insurer.name_np` wins over the English `companyName`.
- [ ] **Step 2:** `npx vitest run src/components/underwriting/templates/data/scheduleLanguageData.test.js` → FAIL
- [ ] **Step 3:** Implement. Read the two common relation files for each target's exact source list instead of copying them.
- [ ] **Step 4:** Re-run → PASS

### Task 0.3: PDF targets for alternate languages

**Files:**
- Modify: `composables/usePolicySchedulePdf.js` (`schedulePdfTargets` ~L367, `downloadSchedulePdf` L831-879)

**Interfaces:**
- Consumes: `languageVariantTarget`, `variantPdfKey` (Task 0.1).
- Produces:
  - Every base target gets `serverPdf: true` where its key is currently in the `if (key === …)` chain at L836-876. The chain becomes `if (target.serverPdf)`.
  - `registerLanguageVariant(baseKey: string, language: 'en'|'ne')`: adds `schedulePdfTargets[variantPdfKey(baseKey, language, other)] = languageVariantTarget(schedulePdfTargets[baseKey], language)`. Each class task calls it once for its alternate language, in one block right after `schedulePdfTargets` (search for the `// Language variants` comment).

- [ ] **Step 1:** Add a test to `lib/scheduleLanguage.test.js` if any logic moves there. Otherwise this task is covered by the 0.1 tests plus Step 3.
- [ ] **Step 2:** Implement the `serverPdf` flag, the variant registry and the `// Language variants` block. Leave the block empty for now.
- [ ] **Step 3: Verify no regression:** `npm run build` succeeds. In the browser, Step 5 for an existing Money policy and an existing Marine policy still downloads PDFs.

### Task 0.4: Step 5 shared toolbar and language state

**Files:**
- Create: `components/policies/steps/ScheduleToolbar.vue`
- Modify: `components/policies/steps/PolicyScheduleStep.vue`

**Interfaces:**
- `ScheduleToolbar.vue` props: `downloadKey: string`, `downloadingSchedule: string`, `language: 'en'|'ne'`, `showLanguage: boolean = true`. Emits `download(key)` and `update:language(lang)`. Markup = the endorsement block at `PolicyScheduleStep.vue:949-981` (button + toggle, `aria-label="Schedule language"`, toggle disabled while downloading).
- In `PolicyScheduleStep.vue`: rename `endorsementLanguage` → `scheduleLanguage`, `defaultEndorsementLanguage` → `defaultScheduleLanguage`, `endorsementLanguageOptions` → `SCHEDULE_LANGUAGE_OPTIONS` (import). Add `const isEnglish = computed(() => scheduleLanguage.value === 'en')`.
- New prop `alternateScheduleData: Function` (`(key) => object`), from Task 0.5.

- [ ] **Step 1:** Create `ScheduleToolbar.vue`. Switch the endorsement branch to use it with no visible change.
- [ ] **Step 2: Verify:** `npm run build`. Endorsement preview: toggle, preview and both PDFs behave as before.
- [ ] **Step 3: Verify auto-print:** print from the policy list prints only the default-language slot (Review Focus 4).

### Task 0.5: Alternate data plumbing

**Files:**
- Create: `composables/useAlternateScheduleData.js`
- Modify: `composables/usePolicySchedulePdf.js` (return it), `components/policies/PolicyManagement.vue` (pass it at L3645 as `:alternate-schedule-data`)

**Interfaces:**
- *(Revised before execution: the original interface had no way to know each key's native language.)* `useAlternateScheduleData({ sources: Record<string, { data: Ref<object>, native: 'en'|'ne', build?: (data, ctx) => object }>, context: Ref<object> }) -> (key: string) => object`.
  - For each key, it caches one `computed` that is created the first time the key is asked for, so classes that are not shown cost nothing.
  - With `build`, the result is `build(data.value, context.value)`. Without it, `toEnglishScheduleData(data.value, context.value)` for `native: 'ne'` and `toNepaliScheduleData(data.value, context.value)` for `native: 'en'`.
  - An unregistered key returns `{}`.
  - `context` is a new `scheduleContext` computed in `usePolicySchedulePdf.js` with the shape the miscellaneous builders receive (`policy, calculationData, riskPremium, calculations, client, insurer, agents, productionFields`, read from the Money builder call). A class whose builder needs a different context passes it through `build`.
- Each class task adds its entry to the `sources` object in `usePolicySchedulePdf.js`, under the `// Alternate-language sources` comment.

- [ ] **Step 1:** Test `composables/useAlternateScheduleData.test.js`:
  - `uses toEnglishScheduleData for native ne`;
  - `uses toNepaliScheduleData for native en`;
  - `uses build when given`;
  - `returns {} for an unregistered key`;
  - `caches per key` (the same key twice calls `build` once while the data is unchanged);
  - `recomputes when the source data changes`.
- [ ] **Step 2:** Implement the composable, add `scheduleContext` plus the empty `sources` object, return the function from `usePolicySchedulePdf`, and pass it in `PolicyManagement.vue` as `:alternate-schedule-data`.
- [ ] **Step 3:** `npm run build` → OK. The tests pass.

---

## Per-class rollout pattern (every class task below follows it)

For a class with key `K`, native language `N`, alternate language `A`:

1. **Template:** create the alternate template next to the native one, named `<Native>English.vue` or `<Native>Nepali.vue`. Copy the layout and translate the fixed labels. Root class `<native-root>-en` / `-ne`, and `lang="en"` / `lang="ne"`. English templates format with `toEnglishDigits` and `formatEnglishAmount`. Nepali templates use `display()` = `toNepaliDigits`, as `EndorsementSchedule.vue:159`.
2. **Data:** if the generic overlay leaves class-specific Nepali/English values (`label_np` option labels, crop/animal names, risk-table headings), add `build<K>AlternateScheduleData(data, context)` in that class's `data/…Relations.js`. It calls `toEnglishScheduleData` / `toNepaliScheduleData` with `extra` relations, and is registered in the `builders` map (Task 0.5).
3. **PDF:** `registerLanguageVariant('K', A)` (Task 0.3).
4. **Step 5 branch:** replace the branch's hand-written `AppButton` with
   `<ScheduleToolbar :download-key="variantPdfKey('K', scheduleLanguage, N)" v-model:language="scheduleLanguage" …/>`, and render the native template `v-if="scheduleLanguage === N"` and the alternate template `v-else`, both inside the same `:ref` div with `:key="scheduleLanguage"`.
5. **Verify:** `npm run build`. Then in the browser on an existing policy of that class: the toggle switches the preview, both PDFs download, each PDF matches its preview, the English PDF has no Devanagari digits, and the Nepali PDF has no Latin amounts.

A todo line below is done only after step 5 passes for that class.

---

## Phase 1 — Pilots (Nepali → English on classes that have dev policies)

*(Revised 2026-12-01: the original pilots, Money and Fidelity Guarantee, have no dev policies, so the pilots are classes that can be checked in the browser: Health Micro (policy 646) and Motorcycle (policy 638). Money is back in Phase 2, and the English → Nepali direction is first proven by Task 3.1.)*

### Task 1.1: Health Micro English schedule (pilot)

**Files:**
- Create: `components/underwriting/templates/HealthMicroInsuranceScheduleEnglish.vue`
- Modify: `composables/usePolicySchedulePdf.js` (`// Language variants` block, `// Alternate-language sources`), `components/policies/steps/PolicyScheduleStep.vue` (the `showHealthMicroInsuranceSchedule` branch, plus `isEnglishOnlyDepartment`)
- Possibly modify: `components/underwriting/templates/data/healthMicroInsuranceScheduleRelations.js` (only if the generic overlay leaves Nepali-only values)

**Interfaces:**
- Consumes:
  - `registerLanguageVariant('healthMicroInsurance', 'en')` adds the PDF key `healthMicroInsuranceEnglish` with selector `.health-micro-schedule-en`;
  - `alternateScheduleSources.healthMicroInsurance = { data: healthMicroInsuranceScheduleData, native: 'ne' }`, with `build` only if needed;
  - `alternateScheduleData('healthMicroInsurance')` in Step 5;
  - `ScheduleToolbar`, `variantPdfKey`, `scheduleLanguage`.
- Produces:
  - in Step 5, `const isEnglishOnlyDepartment = computed(() => /marine|aviation/i.test(departmentName.value) || props.isMarineInsuranceClass)`, which later tasks use for `:show-language`;
  - the pattern every later class follows.

- [ ] **Step 1:** Create the English template. It copies `HealthMicroInsuranceSchedule.vue`'s layout, with English labels, `lang="en"`, and root class `health-micro-schedule-en watermarked-schedule`. Amounts and digits are printed as given (the data is already Latin from the overlay). It must contain no Devanagari.
- [ ] **Step 2:** Register the PDF variant and the alternate source.
- [ ] **Step 3:** Switch the Step 5 branch to `ScheduleToolbar`:
  - `:download-key="variantPdfKey('healthMicroInsurance', scheduleLanguage, 'ne')"`;
  - `:show-language="!isEnglishOnlyDepartment"`;
  - the native template renders `v-if="scheduleLanguage === 'ne'"` and the English one `v-else` with `:data="alternateScheduleData('healthMicroInsurance')"`, both inside the existing `:ref` div with `:key="scheduleLanguage"`;
  - use `isEnglish` if it fits, or remove it if nothing uses it.
- [ ] **Step 4:** Check data: if the English preview still shows Nepali text that comes from data (option labels, plan names, `label_np`), add `build: (data, ctx) => toEnglishScheduleData(data, ctx, extra)` with the `extra` relations needed, in the relations file.
- [ ] **Step 5: Verify:**
  - `npm run build`, plus eslint on the touched files: no errors, including the two from Phase 0;
  - the 22 tests;
  - browser on policy 646 (client 119): the toggle switches the preview, both PDFs download, the English preview and PDF show no Devanagari, and the Nepali output is unchanged.

### Task 1.2: Motorcycle English schedule (pilot)

**Files:**
- Create: `components/underwriting/templates/MotorcycleInsuranceScheduleEnglish.vue`
- Modify: `composables/usePolicySchedulePdf.js`, `components/policies/steps/PolicyScheduleStep.vue` (the final `v-else` motor branch), `components/underwriting/templates/data/motorcycleScheduleRelations.js`

**Interfaces:**
- Consumes: the same as Task 1.1. Key `motorcycle`, giving the PDF key `motorcycleEnglish` with selector `.motorcycle-schedule-en`.
- Produces: `buildMotorcycleEnglishScheduleData(data, context) -> object` in `motorcycleScheduleRelations.js`, registered as `build`.

- [ ] **Step 1:** Create the English template. Reuse the field layout of `OwnershipTransferScheduleEnglish.vue` (Marine* helpers) for the shared parts. Root class `motorcycle-schedule-en`, `lang="en"`, no Devanagari.
- [ ] **Step 2:** `buildMotorcycleEnglishScheduleData`: start from `toEnglishScheduleData(data, ctx, extra)`, then add English sources for insured, owner and bank (`bank_name`, `address`), vehicle option `label` instead of `label_np` (around L189 and L217), and occupation `value_en`. The motor builder's own context shape (careOfClient, careOfBranch, premiumCollection, …) differs from `scheduleContext`, so `build` must read what it needs from `data` or a matching context. Read the builder call in `usePolicySchedulePdf.js` first.
- [ ] **Step 3:** Register the PDF variant and the source. Switch only the motor schedule block of the `v-else` branch to `ScheduleToolbar` with the language slots. Schedule 6 and Schedule 4 stay Nepali and unchanged.
- [ ] **Step 4: Verify:** build, eslint and tests. In the browser on policy 638 (client 119): toggle, both PDFs, no Devanagari in the English version, Nepali unchanged. Also confirm a marine policy (642) shows no toggle.

## Phase 2 — Group B: Miscellaneous, Nepali-native → English

- [x] **Task 2.1 Shared attachment:** add a `language` prop (`'ne'` default) to `DynamicScheduleAttachment.vue` with an internal label map. Native callers pass nothing, so their output does not change.
- [x] 2.2 Cash in Transit → `CashInTransitInsuranceScheduleEnglish.vue` (passes `language="en"` to the attachment)
- [x] 2.3 Burglary / House Breaking → `BurglaryHouseBreakingInsuranceScheduleEnglish.vue` (same)
- [x] 2.4 Depositor → `DepositorInsuranceScheduleEnglish.vue`
- [x] 2.5 Bankers Blanket Indemnity → `BankersBlanketIndemnityScheduleEnglish.vue`
- [x] 2.6 Personal Accident → `PersonalAccidentInsuranceScheduleEnglish.vue`
- [x] 2.7 Sport → `SportInsuranceScheduleEnglish.vue`, with the same props as Sport (`scheduleTitle`, `protectedPersonsHeading`, `groupPolicy`)
- [x] 2.8 Group Personal Accident → `GroupPersonalAccidentInsuranceScheduleEnglish.vue`, which wraps `SportInsuranceScheduleEnglish` with English title and heading
- [x] 2.0 Money Insurance → `MoneyInsuranceScheduleEnglish.vue` (moved from the pilots)
- [x] 2.9 Health Micro: done as pilot Task 1.1
- [x] 2.10 (code reviewed 2026-12-02; browser check pending) Personal Accident Micro → `PersonalAccidentMicroInsuranceScheduleEnglish.vue`
- [x] 2.11 (code reviewed 2026-12-02; browser check pending) Household Micro → `HouseholdMicroInsuranceScheduleEnglish.vue`, which keeps the `variant` prop
- [x] 2.12 (code reviewed 2026-12-02; browser check pending) Property Micro → the same English template with `variant="property"`. PDF key `propertyMicroInsuranceEnglish`.

## Phase 3 — Group C: Miscellaneous, English-native → Nepali

- [x] 3.1 (code, test, lint, build done 2026-12-02; browser check pending, no dev policy) Travel → `TravelInsuranceScheduleNepali.vue`
- [x] 3.2 (code, tests, lint, build done 2026-12-02; browser check pending) Trekking → `TrekkingInsuranceScheduleNepali.vue` (the native one already has 8 Devanagari lines; keep their wording)
- [x] 3.3 (code, tests, lint, build done 2026-12-02; browser check pending; shared labels in `data/liabilityNepaliLabels.js` for 3.4/3.5) Professional Indemnity → `ProfessionalIndemnityInsuranceScheduleNepali.vue`
- [x] 3.4 (code, tests, lint, build done 2026-12-02; browser check pending; component has `title` / `businessLabel` props with Nepali defaults) Public Liability → `PublicLiabilityInsuranceScheduleNepali.vue`, with the same `title` / `businessLabel` props
- [x] 3.5 (code, lint, build done 2026-12-02; browser check pending) Product Liability → `ProductLiabilityInsuranceScheduleNepali.vue`, which wraps 3.4 with Nepali title and label

## Phase 4 — Group A: Agriculture / livestock (shared layout, 33 classes)

One English layout plus a config file instead of 33 English wrapper files.

### Task 4.1: English layout and sections
- [x] (done 2026-12-02; `ScheduleInfoRow` also got `language`) Add a `language` prop (`'ne'` default) with label maps to `OwnerInfoSection`, `LocationInfoSection`, `PolicyInfoSection`, `BeneficiaryInstitutionSection`, `InstitutionInfoSection`. Native output does not change.
- [x] (done 2026-12-02) Create `AgricultureInsuranceScheduleLayoutEnglish.vue`: a copy of the 1064-line layout with English labels that passes `language="en"` to the sections. Root class keeps the per-crop `schedule-class` prop with `-en` appended.
- [x] (done 2026-12-02) Create `AgricultureInsuranceScheduleEnglish.vue`: props `scheduleKey: string`, `data`, `selectedProduct`. It looks up `agricultureEnglishScheduleConfig[scheduleKey]` and renders the English layout with those props.
- [x] (done 2026-12-02; dynamic sentences are functions of `data`) Create `data/agricultureEnglishScheduleConfig.js`: `Record<key, { scheduleClass, fallbackTitle, ownerNameLabel, locationTitle, locationTailLabel, cropName, varietyValue, flags: {showDynamicTables, showVariety, showTerms, ownerShowEmail, compactAuthorization, …}, locationFields: {address, province, district, municipality, wardNumber, tole, tail} (data field names), policyExtraRows(data) -> rows, policyExtraParagraphs: string[] }`. Each entry mirrors the props its Nepali `<Crop>InsuranceSchedule.vue` passes.
- [x] (done 2026-12-02) Test `data/agricultureEnglishScheduleConfig.test.js`: `every agriculture key has a config entry` (iterate over the 33 keys listed below) and `no config label contains Devanagari` (regex `/[ऀ-ॿ]/`).
- [x] (done 2026-12-02: one `activeAgricultureSchedule` branch replaced the 33 branches; it also registers the 33 `<key>English` PDF variants and default alternate sources, so 4.2 only needs per-class data/config checks) Step 5: one shared helper branch, `agricultureNativeKeys` set, so all 33 branches use the same toolbar markup.

### Task 4.2: Per-class config + verify (done 2026-12-02 except per-class browser/PDF checks, left open by decision; `agricultureEnglishScheduleBuilders.test.js` checks every class's config fields against its Nepali builder output and that English data has no Devanagari digits) (each: config entry, `registerLanguageVariant`, Step 5 branch, browser check)
Crops:
- [x] banana (browser-checked 2026-12-02 on policy AGRICU/DRAFT/103/000001/2083-084: toggle, English preview, no Devanagari except calculation rows; both PDFs generated 2026-12-02 and checked as images: 2 pages each)
- [x] cardamom (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] coffee (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] dragonFruit (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] fruits (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] ginger (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] grassland (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] junarOrange (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] kiwi (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] lemon (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] lentil (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] mango (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] mentha (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] mushroom (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] orange (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] paddy (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] potato (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] seedProduction (config, data and tests done 2026-12-02; browser and PDF checks pending) (has its own extra `ScheduleInfoRow` usage; mirror it in config)
- [x] sugarcane (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] tea (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] timur (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] turmeric (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] vegetables (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] walnut (config, data and tests done 2026-12-02; browser and PDF checks pending)

Livestock / animal (check animal tag / breed labels in each data builder for `label_np` sources; add `extra` relations where needed):
- [x] cattle (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] goat (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] horse (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] pig (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] poultry (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] ostrich (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] pheasantKalij (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] fish (config, data and tests done 2026-12-02; browser and PDF checks pending)
- [x] honeyBee (config, data and tests done 2026-12-02; browser and PDF checks pending)

## Phase 5 — Group D: Engineering, English-native → Nepali

Nepali engineering wording (section headings, "Contract Works", "Third Party Liability", and so on) must come from the business. Get the label list approved before building these. **Blocking input: a Nepali label sheet per class.**

- [x] 5.1 (code, tests, lint, build done 2026-12-02; Nepali wording drafted by Claude, see Phase 10; browser check pending) Contractors All Risk → `ContractorsAllRiskInsuranceScheduleNepali.vue`
- [x] 5.2 (code, test, lint, build done 2026-12-02; its Step 5 branch now has the toolbar with loading state; browser check pending) Miscellaneous All Risk → `MiscellaneousAllRiskInsuranceScheduleNepali.vue` (also give its Step 5 branch the loading state the other branches have; today its download button has none)
- [x] 5.3 (code, test, lint, build done 2026-12-02; columns carry `labelNp`; browser check pending) Electronic Equipment → `ElectronicEquipmentInsuranceScheduleNepali.vue`
- [x] 5.4 (code, test, lint, build done 2026-12-02; columns carry `labelNp`; browser check pending) Machinery Breakdown → `MachineryInsuranceScheduleNepali.vue`
- [x] 5.5 (code, test, lint, build done 2026-12-02; browser check pending) Machinery Loss of Profit → `MachineryLossOfProfitInsuranceScheduleNepali.vue`
- [x] 5.6 (code, test, lint, build done 2026-12-02; columns carry `labelNp`; browser check pending) Contractors Plant & Machinery → `ContractorsPlantMachineryInsuranceScheduleNepali.vue`
- [x] 5.7 (code, test, lint, build done 2026-12-02; browser check pending) Erection All Risk → `ErectionAllRiskInsuranceScheduleNepali.vue`

## Phase 6 — Group E: Marine

- [x] 6.1 (done 2026-12-02: marine branch uses `ScheduleToolbar` with `:show-language="false"`; no aviation schedule template exists in the code, so nothing to change there; browser check pending) Marine: **English-only, no Nepali version** (owner decision). Switch the marine branch to `ScheduleToolbar` with `:show-language="false"` so it matches the other branches, and change nothing else. Any Aviation class schedule gets the same treatment.

## Phase 7 — Group F: Motor

- [x] 7.1 Motor schedule: done as pilot Task 1.2. Original note: → `MotorcycleInsuranceScheduleEnglish.vue`. Reuse the field layout of `OwnershipTransferScheduleEnglish.vue` (Marine* helpers). Builder `buildMotorcycleEnglishScheduleData` in `motorcycleScheduleRelations.js`: insured / owner / bank English sources (`bank_name`, `address`), vehicle option `label` instead of `label_np` (L189, L217), occupation `value_en`. PDF key `motorcycleEnglish`.
- [x] 7.2 (done 2026-12-02: both now use `ScheduleToolbar` with `:show-language="false"`, so the language toggle only appears on the motor schedule above them) Schedule 6 and Schedule 4: stay Nepali-only (see the decision above). Render them under both languages with no toggle (`showLanguage=false`). Update this line if the decision changes.
- [x] 7.3 (partly verified 2026-12-02: the dev database has 12 motor products but policies only for the motorcycle product (policies 638, 640, 644); the other 11 products use the same template, the same schedule form-field catalog and the same builder, differing only in their policy fields (driver, passenger and conductor sums, loading capacity, trailer value, horse power). Open: render one policy of each other motor product once they exist) Verify every motor product (motorcycle, private car, commercial, tractor, …) that falls into the `v-else` branch.

## Phase 8 — Group G: Property (complex, do last)

- [x] **8.1 Item list** (done 2026-12-03: `language` prop defaulting to `'en'` so the printed annex is unchanged; the header number and date come from the existing `itemListHeader`, with Nepali digits for the date in `'ne'`; nothing passes `'ne'` yet, and column headings come from the product's item-list setup, which stores no Nepali label):** `Schedule7PropertyItemList.vue` is already English. Add a `language` prop for its headings and the annex header (`itemListAnnexHeader` in `PolicyScheduleStep.vue:914`, which needs an English and a Nepali version), plus a Nepali label map.
- [x] **8.2 Basic details** (done 2026-12-03; items 1-21 mirror the Nepali form; not rendered yet, it is used by `Schedule7English.vue` in 8.4): `Schedule7BasicDetailsEnglish.vue` (English copy of the 90-line Nepali block).
- [x] **8.3 Data** (done 2026-12-03: `riskNatureLabelFor(id, 'en')`, `buildSchedule7EnglishData` and the `schedule7` alternate source; `getRiskNatureOptions` unchanged because no schedule prints it; the per-location rows that `Schedule7Property.vue` builds itself still need English handling in 8.5): `buildSchedule7EnglishData(data, context)` in `schedule7Relations.js`: the overlay plus English sources for the house-owner fields (`houseOwnerFieldPrefixes`), risk nature labels (`riskNatureLabelFor` needs an English label, `getRiskNatureOptions`), property rate labels, and building premises (`extractPremisesItem`). Tests in `data/schedule7Relations.test.js`: `riskNatureLabelFor returns English label when language en` and `buildSchedule7EnglishData has no Devanagari digits in premium rows`.
- [x] **8.4 House** (done 2026-12-03: `Schedule7English.vue` generated from `Schedule7.vue`, root `schedule-seven-en`, no Devanagari in the template; server-render tested with 8.5, it is wired in Step 5 with 8.6, which must pass an `itemListHeader` built from the English data): `Schedule7English.vue` (product `property-insurance-house-insurance`).
- [x] **8.5 Other property + floating** (done 2026-12-03: `Schedule7PropertyEnglish.vue`, root `schedule-seven-en`, with the same per-location logic and English text; `isFloatingProperty` is kept, but neither template prints anything floating-specific. Both English Schedule 7 templates pass a server-render test with no Devanagari, `schedule7English.render.test.js`): `Schedule7PropertyEnglish.vue`, which keeps the `isFloatingProperty` prop. Check floating-specific sections.
- [x] **8.6 PDF** (done 2026-12-03: `schedule7English` target registered; the property branch uses `ScheduleToolbar` and renders the English templates with a header built from the English data. The PDF itself and the long item-list page split are NOT checked: the dev server was not running; do them in 8.7): `registerLanguageVariant('schedule7','en')`. Check that `pageClasses` page splitting works for a long item list in English (Review Focus 5).
- [x] **8.7 Verify** (done 2026-12-03: general property policy 651 and floating policy 652 with 3 locations, preview and PDF in both languages; policy 652 with a 63-row item list: groups split across pages without being cut, in the same places in both languages. The house schedule is the single-property case per the owner, so no separate house policy was rendered; PDF page counts with the list are 5 Nepali and 6 English): house, fire/property, floating. Each has a multi-page item list in both languages.

## Phase 9 — Wrap-up

- [x] **3.6 Fidelity Guarantee** (done 2026-12-03: template, builder, PDF variant, toolbar, builder and render tests; Nepali wording drafted by Claude; browser check pending, no dev policy) → `FidelityGuaranteeInsuranceScheduleNepali.vue`** (found missing 2026-12-03: it is in the Group C inventory but was never listed as a Phase 3 task)

- [x] 9.1 (met 2026-12-03 after task 3.6: every download goes through `ScheduleToolbar`) Every branch of `PolicyScheduleStep.vue` uses `ScheduleToolbar`. `grep -n "emit('download'" src/components/policies/steps/PolicyScheduleStep.vue` finds only the toolbar.
- [x] 9.2 (met 2026-12-03 after task 3.6; `marine`, `schedule4` and `schedule6` have no alternate target by decision) Every key in `scheduleRefs` (PolicyManagement.vue:481) has its alternate PDF target. Run a one-off check in the console: `Object.keys(schedulePdfTargets)`.
- [x] 9.3 (done 2026-12-03 by unit test `stores/siteSettings.test.js`; Company Settings was not changed in the running app) Company Settings: the per-department default language still picks the initial toggle state for fresh policies (test with one `en` and one `ne` department).
- [x] 9.4 (done 2026-12-03: build clean, 200 tests pass; `npm run lint` still reports errors, 43 from ESLint and 4 from oxlint, none in schedule files and the ESLint count unchanged from before this work) `npm run lint` and `npm run build` are clean. `npx vitest run src/lib/scheduleLanguage.test.js src/components/underwriting/templates/data` passes.

## Phase 10 — Existing schedule issues (TODO, after the language work)

Problems found in the existing (native) schedules while building their English twins. They are not fixed during the per-class tasks: each English twin translates the data its native schedule shows, as it is today. Owner decision (2026-12-02): collect them here and handle them after the language work. Each line names the file and what is wrong.

**Wording / typos in Nepali schedules**
- [x] Burglary (`BurglaryHouseBreakingInsuranceSchedule.vue`): corrected the risk-location exclusion to "मूल परिसरसँग जोडिएको वा नजोडिएको", matching "whether or not connected" in the English wording.
- [x] Cash in Transit (`CashInTransitInsuranceSchedule.vue`): rewrote the intro and definitions in clear Nepali, preserving the scope of the English schedule wording.
- [x] Personal Accident (`PersonalAccidentInsuranceSchedule.vue`): rewrote the intro sentence in clear Nepali to match the English schedule wording.
- [x] Personal Accident: confirmed "अक्षरेपी" is correct and retained the existing sum-insured label.

**Data shown wrongly / missing**
- [x] Personal Accident: changed the proposer address relation to use `proposerClient.*` fields in both Nepali and English schedules, with the policy proposer address as fallback.
- [x] Sport: removed the hardcoded `0.00` rate from the fallback total row in both Nepali and English schedules.
- [x] Sport: mapped stored Stamp Duty, VAT, and Total Premium labels to Nepali in the Nepali schedule.
- [x] Sport: updated `np()` to display Nepali option labels as well as address objects.
- [x] Group PA: removed bill-number fallback from receipt number in both language builders.
- [x] Group PA: removed general remarks from coverage-description sources in both language builders.
- [x] Depositor: the sum insured row always printed blank (`data.sumInsured` was never set). Fixed 2026-12-02 in both languages (`sumInsured` falls back to `totalSumInsured`).
- [x] Place of Issue on existing English schedules (Travel, Trekking, Professional Indemnity, Public Liability, Fidelity Guarantee, engineering) printed the Nepali branch name first. Fixed 2026-12-02.

**Not translated by decision**
- Risk / premium calculation rows (rate-rule descriptions, group labels) print as stored in both languages (owner decision 2026-12-02). Revisit if an English description field is added to the rate setup.

**Found while reviewing 2.10-2.12 (2026-12-02)**
- [x] (fixed 2026-12-02: test now uses `risk_description` and asserts remarks are ignored) `groupPersonalAccidentScheduleRelations.test.js` test `reads the Group PA specific sources and the remarks fallback` fails: it still expects `remarks` as the coverage-description fallback, which the Phase 10 Group PA fix removed. Update the test (drop the remarks expectation).
- [x] (2026-12-03: now uses `useEnglishAddressFormatter`) Personal Accident Micro English template prints `insuredAddress` / `proposerAddress` / `policyholderAddress` directly, while Household Micro English formats addresses with `useEnglishAddressFormatter`. Check on a policy that an address object never prints as raw text; align if it does.

**Found while building 3.1 (2026-12-02)**
- [x] (fixed 2026-12-02 by the Agent / D.O. sweep below) Travel English (`TravelInsuranceSchedule.vue`) labels the agent row `DO/Agent NO`, but the owner decision says every English schedule prints `Agent / D.O.`. The Nepali twin already uses `अभिकर्ता / वि. अ.`. Check the other English-native schedules for the same label (3.2-3.5, Phase 5).
- [x] (2026-12-03: both twins print a dotted blank when the insurer record has no name) Travel English hardcodes the company-name fallback `Prabhu Insurance Limited`. The Nepali twin hardcodes the Nepali equivalent in the same place; both should come from the insurer record only.

**Found while building 3.2 (2026-12-02)**
- [x] (fixed 2026-12-02 by the Agent / D.O. sweep below) Trekking English (`TrekkingInsuranceSchedule.vue`) has separate `D.O` and `Agent` rows, not the owner-decided `Agent / D.O.` label. The Nepali twin mirrors the two rows (`वि. अ.`, `अभिकर्ता`). Decide whether both English and Nepali should become one row.
- [x] (2026-12-03: dotted blank instead) Trekking English hardcodes the company-name fallback `Prabhu Insurance Limited` (same as Travel); the Nepali twin hardcodes the Nepali equivalent.
- [x] Trekking English labels `Total Sum Insured` / `Benefits Covered` etc. print `Rs` amounts with Latin digits while its attachment page is Devanagari. The Nepali twin prints both in Devanagari. Confirm that is intended.

**Found while building 3.3 (2026-12-02)**
- [x] (fixed 2026-12-02 by the Agent / D.O. sweep below) Professional Indemnity English labels the agent row `DO/Agent`, not the owner-decided `Agent / D.O.`. Public Liability uses the same label, so 3.4 will hit it too.
- [x] (2026-12-03: dotted blank instead) Professional Indemnity English hardcodes the company-name fallback `Prabhu Insurance Limited`; the Nepali twin hardcodes the Nepali equivalent.

**Found while building 3.4 (2026-12-02)**
- [x] (fixed 2026-12-02 by the Agent / D.O. sweep below) Public Liability English labels the agent row `DO/Agent` (same as Professional Indemnity), not `Agent / D.O.`, and hardcodes the `Prabhu Insurance Limited` fallback.

**Found while building 4.1 (2026-12-02)**
- [x] (2026-12-03: all crops now print `प्रदेश`) The Nepali agriculture layout prints the province label as `अञ्चल` (old zone) for most crops, while the data is a province. The English twin uses `Province`.
- [x] (2026-12-03: one sentence everywhere, the `जोखिम समेत` form; English likewise) Several Nepali crop wrappers repeat the same accident-cover sentence with small wording differences (`कृषकको` / `कृषक को`, `...जोखिम समेत...` / `...समेत...`). Pick one wording.
- [ ] English layout and config are unverified against real policies: premium rows from the calculation setup print as stored, and `product_name` is used for the title only if it has no Devanagari.

**Found while testing banana (2026-12-02)**
- [x] Banana Nepali schedule printed premium values with floating-point tails (`१,९४४.१४९९९९९९९९९९६`). Fixed 2026-12-02: the agriculture layouts (Nepali and English) round premium values to at most 2 decimals. Other classes with their own premium formatting may have the same problem.
- [x] (2026-12-03: a fraction always prints with 2 decimals) Banana premium rows print one decimal when stored that way (`७,७७६.६`) next to two-decimal rows. Consider padding to 2 decimals.
- [ ] Calculation rows (`premiumCalculationRows`) are the only Devanagari left on the English banana schedule (stored labels, by the 2026-12-02 decision). Revisit if an English description is added to the rate setup.
- [x] (2026-12-03: now `Risk insurance of banana farming (area: 1235) …` on every crop) English banana terms intro reads `Risk insurance of 1235 banana farming ...` because the Nepali sentence puts the area before the crop name. Reword once the unit is known.

**Found in the banana PDF (2026-12-02), fixed**
- [x] The terms box printed with no borders in the server PDF. Cause: the PDF style extractor reads `rule.cssText`, and the browser writes a rule that has `border: 1px solid var(--rule)` plus `border-top: 0` as empty longhands (`border-right-color: ;`), so the borders were lost. Fixed in both agriculture layouts by using `#111` in that rule. Any other template with a `var()` shorthand next to a longhand override loses it the same way; search for that pattern when a PDF is missing borders.
- [x] The banana PDF had a blank last page. Cause: two 297mm pages plus print padding on the wrapper article overflowed the second page. Fixed with a 295mm print minimum height, a page break before the table page, and no print padding on multi-page articles (both layouts). Other crops with dynamic tables use the same layout, so they get the fix too; the single-page crops are unaffected.
- [ ] PDF check of the other 32 agriculture classes (blank page, borders) is still open.

**Found while finishing 4.2 (2026-12-02)**
- [x] (2026-12-03: option objects now print their English label; unit-tested, not seen on a real policy) The English agriculture overlay assumes policy option fields are plain strings or `English (नेपाली)` text. Fields stored as option objects (`label` / `label_np`) would print unresolved. Check in the browser per class (banana was fine).
- [ ] Free-text policy fields (location, variety, fish and bee descriptions, beneficiary and institution names) print as typed in both languages; there is no English source for them.

**Found while building 5.1 (2026-12-02)**
- [x] (fixed 2026-12-02 by the Agent / D.O. sweep below) Contractors All Risk English labels the agent row `DO/Agent No`, not `Agent / D.O.`. The Nepali twin uses `अभिकर्ता / वि. अ. नं.`.
- [ ] CAR premium lines (from the calculation setup) and the stored `endorsements` / `foreignDebrisNote` fields print as stored in both languages.

**Found while building 5.2 (2026-12-02)**
- [x] (fixed 2026-12-02 by the Agent / D.O. sweep below) Miscellaneous All Risk English labels the agent row `DO/Agency`, not `Agent / D.O.`, and falls back to `Prabhu Insurance Limited` in the footer; the Nepali twin hardcodes the Nepali equivalent.
- [x] (2026-12-03: owner chose lakh grouping; every schedule, builder and marine field helper now formats with `en-IN`, including marine, endorsement and ownership transfer) The English schedule prints `Ward` and `Rs` inline and formats numbers with en-US grouping, while the Nepali twin uses Indian (lakh) grouping. Decide on one grouping for English money.

**Found while building 5.3 (2026-12-02)**
- [x] (fixed 2026-12-02 by the Agent / D.O. sweep below) Electronic Equipment English labels the agent row `DO/Agent No`, not `Agent / D.O.`, and hardcodes `........................ Insurance Limited` fallbacks.
- [x] (marked done by owner 2026-12-03) Equipment table column labels come from the product's table setup; the Nepali twin uses `label_np` when the setup has it and otherwise prints the English label.

**Found while building 5.4 (2026-12-02)**
- [x] (fixed 2026-12-02 by the Agent / D.O. sweep below) Machinery English labels the agent row `DO/Agent No` (not `Agent / D.O.`) and uses `---------- Insurance Limited` fallbacks. The Nepali twin mirrors the fallback structure.

**Found while building 5.5 (2026-12-02)**
- [x] (fixed 2026-12-02 by the Agent / D.O. sweep below) Machinery Loss of Profit English labels the agent row `DO/Agent No` (not `Agent / D.O.`) and uses `---------- Insurance Limited` fallbacks.
- [x] (2026-12-03: replaced the colour in the rules that matched the losing pattern (CAR, ERA, MLOP); PDFs not re-checked) The English MLOP stylesheet uses `border: 2px solid var(--rule)`, the pattern that lost borders in the server PDF for banana. Check its PDF for missing borders; the Nepali twin uses plain `#111` colours. The same holds for the other engineering English templates (Contractors, Electronic, Machinery) that use `var(--rule)`.

**Found while building 5.6 (2026-12-02)**
- [x] (fixed 2026-12-02 by the Agent / D.O. sweep below) Contractors Plant & Machinery English labels the agent row `DO/Agent No` (not `Agent / D.O.`) and uses `---------- Insurance Limited` fallbacks. Its stylesheet also uses `var(--rule)` borders (see the 5.5 note on PDF borders).

**Found while building 5.7 (2026-12-02)**
- [x] (fixed 2026-12-02 by the Agent / D.O. sweep below) Erection All Risk English labels the agent row `DO/Agent No` (not `Agent / D.O.`), uses `---------- Insurance Limited` fallbacks, and its stylesheet uses `var(--rule)` borders (see the 5.5 note on PDF borders).

**Agent / D.O. sweep (2026-12-02)**
- [x] Every schedule row about the agent or development officer is now labelled `Agent / D.O.` (English) and `अभिकर्ता / वि. अ.` (Nepali) and prints the agent licence no and the development officer's marketing code (the agent's own marketing code when the officer has none), each only when present, separated by ` / `. The value comes from `resolveScheduleAgentDoCodes` (`agentScheduleIdentity.js`), computed once in `usePolicySchedulePdf.js`, passed to Step 5 as `scheduleAgentDoCodes` and read in each template through `useScheduleAgentDo` (falls back to the template's old value when nothing is provided).
- [x] Templates changed: Contractors All Risk, Contractors Plant & Machinery, Electronic Equipment, Machinery, Machinery Loss of Profit, Erection All Risk, Miscellaneous All Risk, Fidelity Guarantee, Professional Indemnity, Public Liability, Travel, Trekking, Money, Bankers Blanket, Burglary, Cash in Transit, Depositor, Health Micro, Household Micro, Personal Accident Micro, Personal Accident, Sport, Motorcycle, Marine, Marine Endorsement, Ownership Transfer and the agriculture `PolicyInfoSection` (all in both languages where a twin exists).
- [x] Rows that used to print the agent name (Money, Bankers Blanket, Burglary, Cash in Transit, Depositor, Professional Indemnity, Public Liability, Travel, Fidelity, Health Micro) now print only the codes. Confirm the agent name is not needed there.
- [x] (decided 2026-12-02: use the DO marketing code) The development officer's marketing code is the `agent_marketing_code` of the user stored in `policy.development_officer`, looked up in the dev officer list that `PolicyManagement.vue` already loads (`devOfficers`, passed to `usePolicySchedulePdf` and into `scheduleContext.developmentOfficers`). None of the dev database's dev officers has a marketing code yet, so the value could not be seen on a real policy.
- [x] Left unchanged on purpose: Schedule 7 basic details (numbered form items 16-19 already list name, licence, registration and marketing code separately), the tax invoice and Schedule 5.
- [x] No dev policy has agent, officer or marketing codes, so the value was only checked by unit tests (`useScheduleAgentDo.test.js`); the labels were checked in the browser on banana.

**Found while building 8.3 (2026-12-03)**
- [x] The Nepali Schedule 7 shows `अ.प्र.` for missing agent details; the English builder prints `N/A`. Confirm the wording.
- [ ] English agent fields (items 16-19) are rebuilt from the agent record; free-text fields such as institution names, premises usage and remarks print as typed.

**Found while building 8.4 (2026-12-03)**
- [x] (2026-12-03: designation, branch and seal now read their own fields in all four templates; the data currently supplies none of them, so the block still prints blank) The Nepali Schedule 7 authorisation block fills the designation row from `authorizedStamp`, and the branch and seal rows both from `authorizedDesignation`. The English twin mirrors it.
- [x] (2026-12-03: checked in 8.7, the English PDFs render correctly) The server PDF stylesheet styles `.schedule-seven` and `.schedule-page`; the English root is `.schedule-seven-en`, so check the PDF in 8.6.

**Found while building 8.5 (2026-12-03)**
- [ ] `isFloatingProperty` is declared on `Schedule7Property.vue` but nothing in the template uses it, so floating policies print like other property policies. Confirm that is intended.

**Found while verifying 8.7 on policy 651 (2026-12-03)**
- [x] `stripNepaliParenthetical` cut the bracket text off Nepali-only options (`भवन (आवासीय वा अन्य)` printed as `भवन` on the English schedule). Fixed: a value that is still Nepali without its brackets is kept whole.
- [ ] The property product's `Type of Property Insurance` and `Mode of Occupancy` options are stored in Nepali only, so the English schedule prints them in Nepali (the agreed fallback). Add English text to the product setup, e.g. `General Property Policy (सामान्य सम्पत्ति बीमालेख)`.
- [ ] The risk nature's English name is spelled `High Hazardious Risk` in the setup data.
- [ ] In the English PDF, section (C) moves to page 2 and leaves page 1 about a third empty, because its table is kept together and the English labels wrap more.

**Found while verifying 8.7 on floating policy 652 (2026-12-03)**
- [x] Nested Nepali brackets left a stray `)` in English property names (`Work-in-progress)`). Fixed in `stripNepaliParenthetical`, which now removes whole bracket groups.
- [ ] The English PDF is one page longer than the Nepali one (4 against 3) because English labels wrap more and each table is kept together.

**Found while verifying the item list (2026-12-03)**
- [x] English item-list group titles printed `Premises (परीसर)`. Fixed: the English schedules pass `english-only` to `Schedule7PropertyItemList`, which drops the Nepali part; the annex under the Nepali schedule is unchanged.

**Found while building 3.6 (2026-12-03)**
- [x] (2026-12-03: dotted blank instead) Fidelity Guarantee English hardcodes the `Prabhu Insurance Limited` fallback, as Travel and Trekking do.

**Electronic Equipment dynamic tables (2026-12-03, owner request)**
- [x] Both Electronic Equipment schedules show the product's table fields (up to 3, product order) stacked with a gap: title, header, rows, then a total under the last sum-insured column. They replace the single equipment table and its `Section 1 - Material Damage` heading; a product with no table fields still prints the old table. New component `ScheduleDynamicTables.vue`; data in `dynamicTables`. Checked in the browser on policy 653 (no row values entered); PDF not checked.
- [x] The tables never appeared for a saved policy because the builder was given an empty field list; it now falls back to the saved or product form fields.
- [ ] Other builders in `usePolicySchedulePdf.js` are still passed `productionFields.value` with no fallback, so their saved policies may show no dynamic table data either (for example the other engineering classes).
- [x] The old default deductible text is not applied to the dynamic tables' `Deductibles/Excess` column.

**Visual checks needed (no dev policy to render)**
- [x] Sport English: label columns are wider than the native ones (policy-meta, period-row, receipt-row). Check that it still fits one A4 page with a long policy.
