<template>
  <AppCard id="system-testing" title="System Testing" subtitle="Run the automated tests for a class and see what is failing.">
    <p v-if="unavailable" class="text-sm text-gray-500">{{ unavailable }}</p>
    <div v-else class="space-y-4 text-sm text-gray-700 dark:text-gray-300">
      <div class="grid gap-3 sm:grid-cols-2">
        <AppSelect :model-value="departmentId" @update:model-value="departmentId = toId($event)" label="Department" :options="departments" option-label="name" option-value="id" />
        <AppSelect :model-value="productId" @update:model-value="productId = toId($event)" label="Class" :options="classOptions" option-label="name" option-value="id" :disabled="!departmentId" />
      </div>

      <p v-if="selected && !selected.has_tests" class="text-gray-500">No tests yet for this class.</p>
      <template v-else-if="selected">
        <label class="flex items-start gap-2">
          <input v-model="keepRecords" type="checkbox" class="mt-0.5" :disabled="active" />
          <span>Keep the test records
            <span class="block text-xs text-gray-500">Off: everything created is undone. On: customers, policies and vouchers stay in the system and use real numbers.</span>
          </span>
        </label>
        <AppButton type="button" :loading="starting || active" :disabled="starting || active" @click="start">
          {{ active ? 'Running…' : history.length ? 'Run again' : 'Run test' }}
        </AppButton>
        <button v-if="active" type="button" :disabled="stopping" class="ml-2 rounded-md bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-60" @click="stop">
          {{ stopping ? 'Stopping…' : 'Stop' }}
        </button>

        <div v-if="history.length" class="flex flex-wrap gap-2">
          <button v-for="item in history" :key="item.id" type="button" class="rounded-md border px-2 py-1 text-xs"
            :class="item.id === run?.id ? 'border-blue-500 bg-blue-50 dark:bg-blue-950/30' : 'border-gray-200 dark:border-gray-700'"
            @click="open(item.id)">
            #{{ item.id }} · {{ when(item.created_at) }} · {{ item.status }}
          </button>
        </div>
        <p v-else-if="loaded" class="text-gray-500">This class has not been tested yet.</p>

        <template v-if="run">
          <div v-if="active" role="status" class="flex items-center gap-2 rounded-md border border-sky-200 bg-sky-50 p-2.5 text-sky-900 dark:border-sky-900/50 dark:bg-sky-950/30 dark:text-sky-200">
            <span class="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" />
            <span>{{ run.step || 'Waiting for the queue worker…' }} ({{ run.summary.checks }} checks done)</span>
          </div>
          <p v-if="run.error" class="whitespace-pre-wrap rounded-md border border-red-200 bg-red-50 p-2.5 text-red-800 dark:border-red-900/50 dark:bg-red-950/30 dark:text-red-200">{{ run.error }}</p>

          <div class="grid grid-cols-2 gap-2 md:grid-cols-3 xl:grid-cols-5">
            <component :is="card.filter === undefined ? 'div' : 'button'" v-for="card in cards" :key="card.label" :type="card.filter === undefined ? undefined : 'button'"
              class="rounded-md border p-2.5 text-left"
              :class="[card.filter !== undefined && view === 'errors' && calculationOnly === card.filter ? 'border-blue-500' : 'border-gray-200 dark:border-gray-700', card.filter === undefined ? '' : 'cursor-pointer hover:border-blue-400']"
              @click="showErrors(card.filter)">
              <div class="text-xl font-semibold" :class="card.value ? card.color : 'text-gray-400'">{{ card.value }}</div>
              <div class="text-xs text-gray-500">{{ card.label }}</div>
            </component>
          </div>

          <div class="flex gap-2">
            <AppButton v-for="tab in tabs" :key="tab.key" type="button" size="sm" :variant="view === tab.key ? 'primary' : 'secondary'" @click="view = tab.key">{{ tab.label }}</AppButton>
            <AppButton v-if="run.results.length" type="button" size="sm" variant="secondary" @click="download">Download .md</AppButton>
          </div>

          <div v-if="view === 'errors'" class="space-y-2">
            <p v-if="calculationOnly" class="text-xs text-gray-500">
              Showing calculation errors only.
              <button type="button" class="text-blue-600 hover:underline dark:text-blue-400" @click="calculationOnly = false">Show all errors</button>
            </p>
            <p v-if="!shown.length && !active && !run.error" class="text-emerald-600">No errors.</p>
            <details v-for="result in shown" :key="result.suite + result.name" class="rounded-md border border-gray-200 p-2.5 dark:border-gray-700">
              <summary class="cursor-pointer font-medium">{{ result.name }} <span class="text-red-600">({{ findingsOf(result).length }})</span></summary>
              <ul class="mt-2 space-y-1.5">
                <li v-for="(finding, i) in findingsOf(result)" :key="i">
                  {{ finding }}
                  <span class="block text-xs text-gray-500">
                    <router-link :to="fixFor(finding).path" target="_blank" class="text-blue-600 hover:underline dark:text-blue-400">{{ fixFor(finding).label }} ↗</router-link>
                    · code: {{ fixFor(finding).file }}
                  </span>
                </li>
              </ul>
              <div v-if="result.detail" class="mt-3 space-y-2">
                <p class="text-xs text-gray-500">
                  <span v-for="(value, key) in result.detail.inputs" :key="key" class="mr-3 inline-block">{{ key }}: <strong>{{ value }}</strong></span>
                </p>
                <div class="overflow-x-auto">
                  <table class="w-full border-collapse text-xs">
                    <thead>
                      <tr class="text-left">
                        <th class="border-b p-1 dark:border-gray-700">Row</th>
                        <th class="border-b p-1 dark:border-gray-700">Particular, formula and values used</th>
                        <th class="border-b p-1 text-right dark:border-gray-700">App result</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="row in result.detail.rows" :key="row.no" class="align-top" :class="mentions(result, row.no) ? 'bg-red-50 dark:bg-red-950/30' : ''">
                        <td class="border-b p-1 dark:border-gray-700">{{ row.no }}</td>
                        <td class="border-b p-1 dark:border-gray-700">
                          {{ row.description }}
                          <code v-if="row.formula" class="block break-all text-gray-500">{{ row.formula }}</code>
                          <code v-if="row.working !== row.formula" class="block break-all">= {{ row.working }}</code>
                        </td>
                        <td class="border-b p-1 text-right font-medium dark:border-gray-700">
                          {{ row.shown.toFixed(2) }}
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
                <div v-if="result.detail.expected.length" class="text-xs">
                  <p class="font-medium">Expected working</p>
                  <p v-for="step in result.detail.expected" :key="step">{{ step }}</p>
                </div>
              </div>

              <router-link v-if="result.policy" target="_blank" class="mt-2 inline-block text-blue-600 hover:underline dark:text-blue-400"
                :to="policyRoute(result.policy)">
                Open test policy {{ result.policy.document_no }} ↗
              </router-link>
              <AppButton v-else-if="result.can_create" type="button" size="sm" variant="secondary" custom-class="mt-2"
                :loading="creating === result.name" :disabled="Boolean(creating)" @click="createCase(result)">Create this case</AppButton>
            </details>
          </div>

          <div v-else-if="view === 'schedule'" class="space-y-2">
            <p class="text-xs text-gray-500">Fields printed blank on the schedule. These are for review and are not counted as errors. Click a field to see where it is blank.</p>
            <p v-if="!blankFields.length && !active" class="text-gray-500">No blank fields.</p>
            <details v-for="blank in blankFields" :key="blank.field" class="rounded-md border border-gray-200 p-2.5 dark:border-gray-700">
              <summary class="cursor-pointer font-medium">{{ blank.field }} <span class="text-gray-500">({{ blank.cases.length }} schedules)</span></summary>
              <ul class="mt-2 space-y-1.5">
                <li v-for="result in blank.cases" :key="result.name" class="flex flex-wrap items-center justify-between gap-2">
                  <span>{{ result.name }}</span>
                  <router-link v-if="policyFor(result)" target="_blank" class="text-blue-600 hover:underline dark:text-blue-400" :to="policyRoute(policyFor(result))">
                    Open test policy {{ policyFor(result).document_no }} ↗
                  </router-link>
                  <AppButton v-else-if="result.can_create" type="button" size="sm" variant="secondary"
                    :loading="creating === result.name" :disabled="Boolean(creating)" @click="createCase(result)">Create this case</AppButton>
                </li>
              </ul>
            </details>
          </div>

          <article v-else class="max-h-[32rem] overflow-auto rounded-md border border-gray-200 p-3 dark:border-gray-700">
            <template v-for="(line, i) in reportLines" :key="i">
              <component :is="line.tag" :class="line.class">{{ line.text }}</component>
            </template>
          </article>
        </template>
      </template>
    </div>
  </AppCard>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import AppCard from '@/components/ui/AppCard.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppButton from '@/components/ui/AppButton.vue'

const classes = ref([])
const unavailable = ref('')
const departmentId = ref(null)
const productId = ref(null)
const keepRecords = ref(false)
const history = ref([])
const run = ref(null)
const loaded = ref(false)
const starting = ref(false)
const stopping = ref(false)
const view = ref('errors')
const tabs = [{ key: 'errors', label: 'Errors' }, { key: 'schedule', label: 'Schedule blanks' }, { key: 'report', label: 'Report' }]

// AppSelect returns ids as text; they are compared as numbers.
const toId = (value) => Number(value) || null

const departments = computed(() => [...new Map(classes.value.map((c) => [c.department_id, { id: c.department_id, name: c.department_name }])).values()])
const classOptions = computed(() => classes.value.filter((c) => c.department_id === departmentId.value))
const selected = computed(() => classes.value.find((c) => c.id === productId.value))
const active = computed(() => ['queued', 'running'].includes(run.value?.status))
const failed = computed(() => (run.value?.results || []).filter((r) => !r.passed))
const cards = computed(() => {
  const s = run.value?.summary || {}
  return [
    { label: 'Passed', value: s.passed || 0, color: 'text-emerald-600' },
    { label: 'Failed', value: s.failed || 0, color: 'text-red-600' },
    { label: 'Errors found', value: s.errors || 0, color: 'text-red-600', filter: false },
    { label: 'Calculation errors', value: s.calculation_errors || 0, color: 'text-amber-600', filter: true },
    { label: 'Blank schedule fields', value: s.empty_fields || 0, color: 'text-sky-600' },
  ]
})

const blankFields = computed(() => {
  const fields = new Map()
  for (const result of run.value?.results || []) {
    for (const field of new Set(result.blanks || [])) fields.set(field, [...(fields.get(field) || []), result])
  }
  return [...fields].map(([field, cases]) => ({ field, cases }))
})
// A blank is found by the schedule check; the saved record for the same case comes from the workflow check.
const policyFor = (result) =>
  result.policy ||
  run.value.results.find((r) => r.policy && (r.name === result.name || r.name === `policy ${result.name}`))?.policy
const policyRoute = (policy) => ({
  path: `/underwriting/clients/${policy.client_id}/policy/${policy.product_code}`,
  query: { document_no: policy.document_no },
})

// The "Calculation errors" card narrows the list to the same kinds it counts.
const calculationOnly = ref(false)
const findingsOf = (result) =>
  calculationOnly.value ? result.findings.filter((f) => /^\[(formula|summary|config|endorsement)\]/.test(f)) : result.findings
const shown = computed(() => failed.value.filter((result) => findingsOf(result).length))
function showErrors(onlyCalculation) {
  if (onlyCalculation === undefined) return
  calculationOnly.value = onlyCalculation
  view.value = 'errors'
}

// Where each kind of finding is configured, and the code that produces it.
const fixes = [
  [/^\[(formula|summary|config|empty-input)\]/, 'Premium settings', '/underwriting-settings', 'useCalculationSheet.js'],
  [/^\[(schedule-mismatch|schedule-render|endorsement-schedule)\]/, 'Schedule settings', '/underwriting-settings', 'motorcycleScheduleRelations.js, the motorcycle or endorsement schedule template'],
  [/^\[clause\]/, 'Clause templates', '/underwriting-settings', 'MotorcycleInsuranceSchedule.vue'],
  [/^\[credit note\]/, 'Voucher head mapping', '/underwriting/settings', 'PolicyController::generateCreditNote'],
  [/./, 'Class settings', '/underwriting-settings', 'PolicyController, MotorcycleWorkflowTest.php'],
]
const fixFor = (finding) => {
  const [, label, path, file] = fixes.find(([pattern]) => pattern.test(finding))
  return { label, path, file }
}

// The report only uses headings and bullet lines, shown as text (never as HTML).
const styles = [
  ['### ', 'h4', 'mt-2 font-medium'],
  ['## ', 'h3', 'mt-4 text-base font-semibold'],
  ['# ', 'h2', 'text-lg font-semibold'],
  ['- ', 'p', 'pl-4 before:mr-1 before:content-["•"]'],
  ['', 'p', ''],
]
const reportLines = computed(() =>
  (run.value?.report || '').split('\n').map((line) => {
    const [prefix, tag, style] = styles.find(([p]) => line.startsWith(p))
    const text = line.slice(prefix.length)
    const status = text.startsWith('FAIL ') ? ' text-red-600' : text.startsWith('PASS ') ? ' text-emerald-600' : ''
    return { tag, text, class: style + status }
  }),
)

const when = (value) => new Date(value).toLocaleString()
const message = (error) => error.response?.data?.message || 'Request failed.'

let timer = null
async function open(id) {
  clearTimeout(timer)
  try {
    const { data } = await api.get(`/api/system-testing/runs/${id}`)
    if (Number(data.product_id) !== productId.value) return
    const wasActive = run.value?.id === id && active.value
    run.value = data
    if (active.value) timer = setTimeout(() => open(id), 2000)
    else if (wasActive) await loadHistory(false)
  } catch (error) {
    toast.error(message(error))
    if (active.value) timer = setTimeout(() => open(id), 5000)
  }
}
async function loadHistory(openLatest = true) {
  const id = productId.value
  const { data } = await api.get('/api/system-testing/runs', { params: { product_id: id } })
  if (id !== productId.value) return
  history.value = data
  loaded.value = true
  if (openLatest && data.length) await open(data[0].id)
}
async function start() {
  starting.value = true
  try {
    const { data } = await api.post('/api/system-testing/runs', { product_id: productId.value, keep_records: keepRecords.value })
    await loadHistory(false)
    await open(data.id)
  } catch (error) {
    toast.error(message(error))
  } finally {
    starting.value = false
  }
}
async function stop() {
  stopping.value = true
  try {
    // A 409 on start means another class's run is active; this stops the one shown here.
    await api.post(`/api/system-testing/runs/${run.value.id}/stop`)
    await open(run.value.id)
    await loadHistory(false)
  } catch (error) {
    toast.error(message(error))
  } finally {
    stopping.value = false
  }
}
const creating = ref('')
// Only the row whose result is wrong is highlighted, not the rows it is calculated from.
const mentions = (result, no) =>
  result.findings.some((finding) => new RegExp(`^\\[formula\\] (row ${no} =|[^(]*\\(row ${no}[,)])`).test(finding))
async function createCase(result) {
  if (!window.confirm(`Create "${result.name}" as real records? They stay in the system and use real numbers.`)) return
  creating.value = result.name
  try {
    const { data } = await api.post(`/api/system-testing/runs/${run.value.id}/cases`, { name: result.name })
    result.policy = data
    toast.success(`Created ${data.document_no}`)
  } catch (error) {
    toast.error(message(error))
  } finally {
    creating.value = ''
  }
}
function download() {
  const link = document.createElement('a')
  link.href = URL.createObjectURL(new Blob([run.value.report], { type: 'text/markdown' }))
  link.download = `system-test-${run.value.id}.md`
  link.click()
  URL.revokeObjectURL(link.href)
}

watch(departmentId, () => (productId.value = null))
watch(productId, async (id) => {
  clearTimeout(timer)
  history.value = []
  run.value = null
  loaded.value = false
  if (id && selected.value?.has_tests) await loadHistory().catch((error) => toast.error(message(error)))
})
onMounted(async () => {
  try {
    const { data } = await api.get('/api/system-testing/classes')
    classes.value = data.map((c) => ({ ...c, id: Number(c.id), department_id: Number(c.department_id) }))
    // Open the first class that has tests (motorcycle) straight away.
    const first = classes.value.find((c) => c.has_tests)
    if (first) {
      departmentId.value = first.department_id
      await nextTick()
      productId.value = first.id
    }
  } catch (error) {
    unavailable.value = message(error)
  }
})
onBeforeUnmount(() => clearTimeout(timer))
</script>
