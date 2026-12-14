// Last opened step per policy, kept in memory only: returning to a policy tab in the
// underwriting workspace reopens that step, while a page reload starts again at step 1.
const steps = new Map()

export const rememberedPolicyStep = (key) => (key ? steps.get(key) || 0 : 0)

export function rememberPolicyStep(key, step) {
  if (key) steps.set(key, step)
}
