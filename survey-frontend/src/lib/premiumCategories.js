// Premium categories for summary rows; keys match AccountHeadMapping::PREMIUM_CATEGORIES in the API.
// Accounts map each category per class (department) to a ledger head.
export const PREMIUM_CATEGORIES = [
  { value: 'premium', label: 'Premium' },
  { value: 'third_party', label: 'Third Party' },
  { value: 'rsd_md_st', label: 'RSD/MD/ST' },
  { value: 'pa', label: 'PA' },
  { value: 'other_income', label: 'Other Income' },
]
