# Field-type formatters shared by warranties and schedules

Status: draft, awaiting approval. Nothing is built yet. Not committed.

## Intent

Policy fields are saved as values (text, numbers, dates, objects such as addresses). Warranty
templates reference them with `@field_key`, and schedules print them. Today each place formats a
value its own way, so the same field can read differently in a warranty and in a schedule, or
print as a raw object or a blank. Address is the worst case: a `@address` in a warranty is blank.

The user wants one formatter per field type, used by the warranties step and by every schedule that
prints that type, so the text always agrees.

## Goals

- One function per field type that turns a saved value into display text, in Nepali or English.
- The warranties step (`@field` in templates) uses those functions.
- Schedules that print a field type use the same functions.
- Lookups needed for names (provinces, districts, municipalities) are loaded by one shared loader.

## Non-goals

- Changing how values are stored or saved.
- Changing schedule layouts, fonts, or print styling.
- Changing what the Settings screen offers.

## Anti-goals

- A schedule whose printed value differs from the warranty text for the same field.
- A formatter that prints raw JSON or `[object Object]`.

## Constraints

- Lookups are asynchronous (districts and municipalities come from the API). Formatting therefore
  waits for the names, or prints the id-free parts only, and never blocks a render.
- Templates are resolved when chosen and the text is saved, so the names must be loaded before a
  template is chosen.
- Existing saved warranty text is not rewritten by this change.

## Field types in scope

From `fieldTypeOptions` in `survey-frontend/src/lib/policyUtils.js`:

text input, text area, numeric input, year, age, dropdown, radio, multiple selection, BS date,
AD date, districts, address, technician, document, property rates, currency and exchange rate,
currency, exchange rate, marine goods, vehicle registration.

Out of scope: the table control (tables don't use warranty templates), section, and remarks.

## Approaches

1. **One formatter per type, shared (chosen).** Each type has one function, used by the warranty
   resolver and by every schedule that prints that type. Schedules keep their own layout.
   - Trade-off: touches each schedule that prints a type. Gives one answer everywhere.
2. Warranties copy one chosen schedule's output. Quicker, but schedules keep their differences.
   - Rejected by the user.

## Design

- New module `survey-frontend/src/lib/fieldValueFormatter.js` with
  `formatFieldValue(control, value, { language, lookups })`. It dispatches on the control type.
- `address` moves to the shared module. `formatAddressParts` in `lib/addressText.js` becomes its
  implementation, and the English address formatter in `components/underwriting/templates/data/englishAddress.js`
  delegates to it.
- `lib/warrantyTemplateText.js` `fieldDisplayValue()` delegates to `formatFieldValue()` instead of
  its own type checks.
- One lookup loader `lib/fieldLookups.js` loads provinces (static), districts, and municipalities for
  the ids a policy uses. Warranties and schedules both call it before formatting.
- Schedules: each schedule that prints a type switches from its own formatting to
  `formatFieldValue()`. Layout code stays where it is.

## Decisions

- Every schedule that prints a field type switches to the shared formatter, not only one per type.
- Table fields are out of scope (tables don't use warranty templates).
- `technician`, `currency_exchange`, and `marine_goods` get a formatter even though no schedule
  was found printing them by name. Their output is defined but unused until a schedule needs it.
- Language follows the warranty language selection for warranties, and the schedule's language
  for schedules.

## Open questions

None. Approved by the user.

## What is left to the builder

- Inventory the schedules: confirm which schedule prints which type. The first pass found address in
  eight English and Nepali schedules, technician and currency-exchange in none by name, and
  property rates and vehicle registration in one and three.
- Write the formatter and its tests, one type at a time, starting with address (already built).
- Switch the chosen schedules and check each one's output against the warranty text.
