const present = (value) => value !== undefined && value !== null && String(value).trim() !== ''

const firstPresent = (...values) => values.find(present) ?? ''

const policyFor = (context) =>
  context?.policy && typeof context.policy === 'object' ? context.policy : {}

export const selectedScheduleAgent = (context) => {
  const policy = policyFor(context)
  const selected = firstPresent(policy.agency, policy.agency_id)
  const normalized = String(selected).trim()
  if (!normalized) return null

  return (
    (Array.isArray(context?.agents) ? context.agents : []).find(
      (agent) =>
        String(agent?.id ?? '').trim() === normalized ||
        String(agent?.name ?? '').trim() === normalized ||
        String(agent?.nepali_name ?? '').trim() === normalized,
    ) || null
  )
}

const omittedHonours = new Set(['none', 'n/a', 'na', 'छैन', 'कुनै छैन'])

const visibleHonour = (value, englishValue = '') => {
  const honour = String(value ?? '').trim()
  const englishHonour = String(englishValue ?? '').trim()
  if (!honour || omittedHonours.has(honour.toLowerCase())) return ''
  if (englishHonour && omittedHonours.has(englishHonour.toLowerCase())) return ''
  return honour
}

const legacySelectedName = (context, language) => {
  const selected = String(firstPresent(policyFor(context).agency, policyFor(context).agency_id)).trim()
  if (!selected || /^\d+$/.test(selected)) return ''
  const containsNepali = /[\u0900-\u097f]/u.test(selected)
  return language === 'np' ? (containsNepali ? selected : '') : containsNepali ? '' : selected
}

export const resolveScheduleAgentName = (context, language = 'np') => {
  const policy = policyFor(context)
  const agent = selectedScheduleAgent(context)

  const englishHonour = firstPresent(policy.agency_honour, agent?.honour)
  const honour =
    language === 'np'
      ? visibleHonour(firstPresent(policy.agency_honour_np, agent?.honour_np), englishHonour)
      : visibleHonour(englishHonour, englishHonour)
  const name =
    language === 'np'
      ? firstPresent(
          policy.agency_nepali_name,
          agent?.nepali_name,
          policy.agency_name,
          agent?.name,
          legacySelectedName(context, 'np'),
        )
      : firstPresent(
          policy.agency_name,
          policy.agent_name,
          policy.insurance_agent_details,
          agent?.name,
          legacySelectedName(context, 'en'),
        )

  return name ? [honour, name].filter(Boolean).join(' ') : ''
}

export const resolveScheduleAgentCode = (context) => {
  const policy = policyFor(context)
  const agent = selectedScheduleAgent(context)
  return String(
    firstPresent(
      policy.agency_code,
      agent?.code,
      policy.agent_license_no,
      agent?.license_no,
      policy.agent_no,
    ),
  ).trim()
}

export const resolveScheduleAgentLicenseNo = (context) => {
  const policy = policyFor(context)
  const agent = selectedScheduleAgent(context)
  return String(
    firstPresent(policy.agent_license_no, agent?.license_no, policy.agent_no),
  ).trim()
}

export const resolveScheduleAgentRegistrationNo = (context) => {
  const policy = policyFor(context)
  const agent = selectedScheduleAgent(context)
  return String(
    firstPresent(policy.agent_registration_no, agent?.agent_registration_no),
  ).trim()
}

export const resolveScheduleAgentMarketingCode = (context) => {
  const policy = policyFor(context)
  const agent = selectedScheduleAgent(context)
  return String(
    firstPresent(policy.agent_marketing_code, agent?.agent_marketing_code),
  ).trim()
}

export const resolveScheduleAgentDetails = (context, language = 'np') =>
  [resolveScheduleAgentName(context, language), resolveScheduleAgentCode(context)]
    .filter(Boolean)
    .join(' - ')

export const selectedScheduleDevOfficer = (context) => {
  const policy = policyFor(context)
  const selected = String(firstPresent(policy.development_officer_id, policy.development_officer)).trim()
  if (!selected) return null
  return (
    (Array.isArray(context?.developmentOfficers) ? context.developmentOfficers : []).find(
      (officer) => String(officer?.id ?? '').trim() === selected,
    ) || null
  )
}

export const resolveScheduleDevOfficerMarketingCode = (context) => {
  const policy = policyFor(context)
  const officer = selectedScheduleDevOfficer(context)
  return String(
    firstPresent(
      officer?.agent_marketing_code,
      officer?.marketing_code,
      policy.development_officer_marketing_code,
      officer?.code,
    ),
  ).trim()
}

// "Agent / D.O." value printed on every schedule: the agent licence no and the development
// officer's marketing code (the agent's own marketing code when the officer has none), each only
// when present, separated by a slash.
export const resolveScheduleAgentDoCodes = (context) => {
  const parts = [
    resolveScheduleAgentLicenseNo(context),
    resolveScheduleDevOfficerMarketingCode(context) || resolveScheduleAgentMarketingCode(context),
  ].filter(Boolean)
  return [...new Set(parts)].join(' / ')
}
