// Add new documentation here. `articles` render as sections; `settings` feed the "Find a setting" index.
// Both are searchable. Block types: p (paragraph), ul (list), ol (ordered list), code (shell/text), note, warn.

export const articles = [
  {
    id: 'permissions',
    title: 'Roles & permissions',
    keywords: 'role permission seeder PermissionSeeder reset sidebar menu super_admin admin access 403 catalog',
    blocks: [
      { p: 'Access is controlled by permissions attached to roles. A user gets the union of the permissions of all their roles. The API enforces every permission; the sidebar and router only hide menus and pages for convenience.' },
      { h: 'Managing a role' },
      { ol: [
        'Open User Management → Roles and edit a role.',
        'Tick permissions. Each module (e.g. Claims, Finance) and each sub-group has its own checkbox that selects everything under it; a half-ticked box means only some are selected.',
        'Save. Users must refresh or log in again to pick up the new permissions.',
      ] },
      { note: 'super_admin always has every permission and is locked in the editor. admin is a normal role: it only gets what is ticked.' },
      { h: 'How the UI uses permissions' },
      { ul: [
        'Sidebar: each menu item needs its permission; a group with no visible items is hidden.',
        'Router: a page without the required permission redirects to the dashboard. Required permissions come from the route meta.permission, or from the central map in src/config/routePermissions.js.',
        'Grouping in the role editor comes from src/config/permissionCatalog.js. Permissions not listed there appear under Other.',
      ] },
      { h: 'Adding a new permission' },
      { ol: [
        'Add the name to PermissionSeeder (survey-api/database/seeders).',
        'Protect the API route with the permission: middleware.',
        'Add it to permissionCatalog.js, and to routePermissions.js / Sidebar.vue if it gates a page.',
        'Run the seeder (below).',
      ] },
      { h: 'Seeding permissions' },
      { p: 'PermissionSeeder is the only permission seeder. It creates every permission and applies the default grants for the system roles (super_admin, admin, branch_office, surveyor, checker, approver, accountant, ...). Roles must already exist.' },
      { code: 'php artisan db:seed --class=PermissionSeeder\n# safe: adds missing permissions and default grants, deletes nothing\n\nPERMISSION_RESET=1 php artisan db:seed --class=PermissionSeeder\n# reset: deletes ALL permissions and assignments, then re-seeds defaults' },
      { warn: 'Reset wipes custom permission changes made through the role editor. Back up the database and use it only when permissions are broken.' },
    ],
  },
  {
    id: 'import-export',
    title: 'Importing & exporting settings',
    keywords: 'backup merge replace preview sync_key json file production',
    blocks: [
      { p: 'Underwriting settings can be copied between environments (production → local, staging, a new server). Use Underwriting Settings → Export All Settings to download a file, and Import All Settings to load it elsewhere.' },
      { h: 'What is exported' },
      { p: 'Everything on the Underwriting Settings page and the Settings page, in dependency order. The file lists this order in meta.import_order and the importer applies it:' },
      { ol: [
        'Fiscal Year, Quarter Management',
        'Currency and exchange rates',
        'Endorsement numbers, Numbering System (formats only, not counters)',
        'Branches',
        'Lookups (types and values)',
        'Departments and products (classes)',
        'Class Information Form, Risk & Premium Rates, Formulas, Templates, department settings',
        'Classwise VAT, Commission & TDS, Sum Insured Limits',
      ] },
      { note: 'Not exported: Target Management (tied to field officers), reinsurance, numbering counters, clients, users and policies.' },
      { h: 'How rows are matched' },
      { p: 'Departments, products, rate rules, templates and lookup values carry an immutable sync_key (UUID). Import matches by this key, never by name or database ID, so renaming a class or fixing a spelling never creates a duplicate or overwrites the wrong row. Other tabs match on natural keys such as fiscal year, currency code or branch code.' },
      { h: 'Merge vs Replace' },
      { ul: [
        'Merge (recommended): adds new rows and updates matching rows. Nothing is deleted.',
        'Replace: same as merge, then deletes settings that are not in the file. Rows still used by policies, clients, VAT, limits, etc. are kept and listed as blocked. You must type REPLACE to confirm.',
      ] },
      { p: 'After choosing a file the dialog runs a preview (nothing is saved) showing new / updated / same / removed / blocked counts per section. Apply stays disabled until the preview has run.' },
      { warn: 'Replace is blocked on production unless ALLOW_SETTINGS_REPLACE=true is set in .env. Before every Replace the server writes a snapshot to storage/app/policy-backups/pre-import-<timestamp>.json.' },
      { note: 'Files exported before this feature (daily backups in the old format) are rejected. Re-export from the updated server.' },
    ],
  },
  {
    id: 'commands',
    title: 'Artisan commands',
    keywords: 'cli terminal settings:export settings:import settings:reset policies:reset dry-run',
    blocks: [
      { code: 'php artisan settings:export prod-settings.json\nphp artisan settings:import prod-settings.json --dry-run\nphp artisan settings:import prod-settings.json            # merge (default)\nphp artisan settings:import prod-settings.json --mode=replace' },
      { ul: [
        'settings:export {file} — writes the ID-free settings file.',
        'settings:import {file} [--mode=merge|replace] [--dry-run] — same engine as the UI; --dry-run saves nothing.',
      ] },
      { h: 'Clearing data (non-production only)' },
      { code: 'php artisan policies:reset --force     # delete policies + documents/approvals/invoices/collections + numbering counters\nphp artisan settings:reset --force     # delete policies AND all settings (departments, products, rates, VAT, limits...)' },
      { warn: 'Both refuse to run when APP_ENV=production. policies:reset keeps all settings, customers and users. settings:reset keeps customers, users, branches, fiscal years and lookups.' },
    ],
  },
  {
    id: 'seeding',
    title: 'Seeding test data',
    keywords: 'seeder policies branches demo testing TestPoliciesSeeder TestBranchesSeeder',
    blocks: [
      { code: 'php artisan db:seed --class=TestPoliciesSeeder\nPER_CLASS=2 php artisan db:seed --class=TestPoliciesSeeder' },
      { ul: [
        'TestBranchesSeeder (runs first) creates Head Office – Kathmandu (101), Pokhara (102), Biratnagar (103), Birgunj (104), Butwal (105), each with a branch_office user branch.<city>@test.local, password "password". The super admin is attached to Head Office.',
        'TestPoliciesSeeder creates draft policies: PER_CLASS (default 1) per enabled class per branch, with an existing customer as insured, dated inside the default fiscal year. Head Office policies are created by the super admin; other branches by their branch user.',
        'No tax invoices, approvals or collections are created, and policy numbers stay empty until approval.',
      ] },
      { note: 'The seeders refuse to run in production, and running again adds more policies (it does not clear first). Use policies:reset to start over.' },
    ],
  },
  {
    id: 'new-server',
    title: 'Setting up a new server or test environment',
    keywords: 'install deploy migrate fresh checklist runbook',
    blocks: [
      { ol: [
        'Deploy the code and run: php artisan migrate --force',
        'Export settings from the source environment (UI or settings:export).',
        'Import the file: php artisan settings:import prod-settings.json',
        'Make sure customers exist (customers are not part of the settings export).',
        'Optional demo data: php artisan db:seed --class=TestPoliciesSeeder',
      ] },
      { note: 'On an existing test environment, run policies:reset first if you want a clean slate, then import the settings again with Merge.' },
    ],
  },
]

// path = where to find it in the app. exported = included in the settings export file.
export const settings = [
  { name: 'Class Information Form', path: '/underwriting-settings', where: 'Underwriting Settings → Class Information Form tab', what: 'Fields shown on the policy form for each department/class.', exported: true },
  { name: 'Risk & Premium Rates', path: '/underwriting-settings', where: 'Underwriting Settings → Risk & Premium Rate tab', what: 'Rate rows, groups and rate formulas per class.', exported: true },
  { name: 'Formula Builder', path: '/underwriting-settings', where: 'Underwriting Settings → Formula tab', what: 'Premium calculation rules per class.', exported: true },
  { name: 'Templates (warranties / endorsements)', path: '/underwriting-settings', where: 'Underwriting Settings → Templates tab', what: 'Warranty and clause templates with endorsement-number links.', exported: true },
  { name: 'Schedule settings', path: '/underwriting-settings', where: 'Underwriting Settings → Schedule tab', what: 'Schedule layout and notes per class.', exported: true },
  { name: 'Departments & Classes (products)', path: '/products', where: 'Product Management', what: 'Departments and the classes under them, with codes and availability.', exported: true },
  { name: 'Target Management', path: '/underwriting/settings', where: 'Settings → Target Management', what: 'Field officer targets per fiscal year.', exported: false },
  { name: 'Currency & Exchange Rates', path: '/underwriting/settings', where: 'Settings → Currency & Exchange Rates', what: 'Currencies and default exchange rates.', exported: true },
  { name: 'Fiscal Year', path: '/underwriting/settings', where: 'Settings → Fiscal Year', what: 'Fiscal year dates and the default fiscal year used for new policies.', exported: true },
  { name: 'Quarter Management', path: '/underwriting/settings', where: 'Settings → Quarter Management', what: 'Quarter date ranges per fiscal year.', exported: true },
  { name: 'Classwise VAT Setup', path: '/underwriting/settings', where: 'Settings → Classwise VAT Setup', what: 'VAT percentage per fiscal year, department and class.', exported: true },
  { name: 'Commission & TDS Setup', path: '/underwriting/settings', where: 'Settings → Commission & TDS Setup', what: 'Commission and TDS percentages by agency type.', exported: true },
  { name: 'Sum Insured Limits', path: '/underwriting/settings', where: 'Settings → Sum Insured Limits', what: 'Maximum sum insured per branch, class and fiscal year.', exported: true },
  { name: 'Set Lookups', path: '/underwriting/settings', where: 'Settings → Set Lookups', what: 'Dropdown lists (customer type, occupation, vehicle registration, etc.) and department lookup values.', exported: true },
  { name: 'Numbering System', path: '/underwriting/settings', where: 'Settings → Numbering System', what: 'Document / policy number formats and codes (counters are not exported).', exported: true },
  { name: 'Database backups', path: '/backup-data', where: 'Backup Data page', what: 'Daily server backups of policy settings.', exported: false },
]
