const getPath = (source, path) => path.split('.').reduce((value, key) => value?.[key], source)

const firstValue = (context, sources) => {
  for (const source of sources) {
    const value = getPath(context, source)
    if (value !== undefined && value !== null && value !== '') return value
  }
  return ''
}

const selectedBank = (context) => {
  const selected = firstValue(context, ['policy.bank_finance_id', 'policy.bank_finance'])
  if (!selected) return null

  const normalized = String(selected).trim()
  return (
    (Array.isArray(context.banks) ? context.banks : []).find(
      (bank) =>
        String(bank?.id ?? '').trim() === normalized ||
        String(bank?.bank_name ?? '').trim() === normalized,
    ) ?? null
  )
}

const bankFinanceName = (context, language) => {
  const bank = selectedBank(context)
  const bankClient = context.bankFinanceClient || context.bank_finance_client || {}
  const policy = context.policy || {}
  const nameKey = language === 'ne' ? 'bank_name_np' : 'bank_name'
  const clientNameKey = language === 'ne' ? 'name_np' : 'name_en'
  const policyNameKey = language === 'ne' ? 'bank_finance_name_np' : 'bank_finance_name_en'

  return (
    bank?.[nameKey] ||
    bank?.bank_name ||
    bank?.bank_name_np ||
    firstValue(context, [
      `bankFinanceClient.kyc_detail.${clientNameKey}`,
      `bankFinanceClient.kycDetail.${clientNameKey}`,
      'bankFinanceClient.c_name',
      `policy.${policyNameKey}`,
      'policy.bank_finance',
      'policy.bank_finance_id',
    ])
  )
}

const bankFinanceAddress = (context, language) => {
  const bank = selectedBank(context)
  const bankClient = context.bankFinanceClient || context.bank_finance_client || {}
  const policy = context.policy || {}
  const addressKey = language === 'ne' ? 'address_np' : 'address'
  const clientAddressKey = language === 'ne' ? 'permanentAddressNp' : 'permanentAddressEn'
  const policyAddressKey =
    language === 'ne' ? 'bank_finance_address_np' : 'bank_finance_address'

  return (
    bank?.[addressKey] ||
    bank?.address ||
    bank?.address_np ||
    policy[policyAddressKey] ||
    bankClient[clientAddressKey] ||
    bankClient.c_address ||
    ''
  )
}

const careOfName = (context, language) => {
  const client = context.careOfClient || context.care_of_client || {}
  const kyc = client.kyc_detail || client.kycDetail || {}
  const policyNameKey = language === 'ne' ? 'care_of_name_np' : 'care_of_name_en'

  return (
    (language === 'ne' ? kyc.name_np : kyc.name_en) ||
    kyc.name ||
    client.c_name ||
    firstValue(context, [`policy.${policyNameKey}`, 'policy.care_of'])
  )
}

const careOfAddress = (context, language) => {
  const client = context.careOfClient || context.care_of_client || {}
  const branch = context.careOfBranch || context.care_of_branch || {}
  const policyAddressKey =
    language === 'ne' ? 'care_of_address_np' : 'care_of_address'

  return (
    (language === 'ne' ? branch.branch_address_np : branch.branch_address) ||
    (language === 'ne' ? client.permanentAddressNp : client.permanentAddressEn) ||
    client.c_address ||
    context.policy?.[policyAddressKey] ||
    ''
  )
}

export const scheduleInsuredPartyRelations = (language) => [
  { target: 'bankFinance', resolve: (context) => bankFinanceName(context, language) },
  { target: 'bankFinanceAddress', resolve: (context) => bankFinanceAddress(context, language) },
  { target: 'careOfName', resolve: (context) => careOfName(context, language) },
  { target: 'careOfAddress', resolve: (context) => careOfAddress(context, language) },
]
