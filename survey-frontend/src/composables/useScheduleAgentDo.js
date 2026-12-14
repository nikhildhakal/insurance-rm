import { computed, inject, provide, unref } from 'vue'

const SCHEDULE_AGENT_DO_KEY = 'scheduleAgentDo'

// Step 5 provides the policy's "Agent / D.O." value once; every schedule template reads it here
// and falls back to its own data when nothing is provided (tests, standalone previews).
export const provideScheduleAgentDo = (source) => provide(SCHEDULE_AGENT_DO_KEY, source)

export const useScheduleAgentDo = (fallback = () => '') => {
  const injected = inject(SCHEDULE_AGENT_DO_KEY, null)
  return computed(() => String(unref(injected) ?? '').trim() || String(fallback() ?? '').trim())
}
