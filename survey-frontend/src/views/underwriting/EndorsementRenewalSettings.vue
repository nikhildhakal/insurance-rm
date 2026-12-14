<template>
  <AppCard title="Endorsement & Renewal" subtitle="How each field behaves at renewal. Additional policies add and refund policies deduct; you only choose the behaviour.">
    <div class="grid gap-3 md:grid-cols-2">
      <AppSelect v-model="departmentId" label="Department" :options="departments" placeholder="Select department" />
      <AppSelect v-model="productId" label="Class" :options="classOptions" placeholder="Select class" :disabled="!departmentId" />
    </div>

    <template v-if="detail">
      <div class="my-3 flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm">
          Status: <strong>{{ statusLabels[detail.status] }}</strong><span v-if="detail.version"> (version {{ detail.version }})</span>
          <span v-if="detail.status === 'draft'" class="ml-2 text-amber-600">The draft applies only after you publish it.</span>
        </p>
        <div class="flex gap-2">
          <AppButton variant="ghost" :loading="saving === 'draft'" @click="save(false)">Save Draft</AppButton>
          <AppButton variant="primary" :loading="saving === 'publish'" @click="save(true)">Publish</AppButton>
        </div>
      </div>

      <AppInput v-model="search" class="mb-2 max-w-md" label="Search Field" placeholder="Field or table name" />
      <label class="mb-2 flex items-center gap-2 text-sm"><input v-model="showAll" type="checkbox" /> Show all fields</label>
      <div class="overflow-x-auto">
        <p v-if="!visibleFields.length" class="py-4 text-center text-sm text-gray-500">No fields found.</p>
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-200 text-left dark:border-gray-700">
              <th class="py-2 pr-3">Field</th><th class="py-2 pr-3">Behaviour</th><th class="py-2">Show on expiry page</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="field in visibleFields" :key="`${field.table_key}|${field.field_key}`" class="border-b border-gray-100 align-top dark:border-gray-800">
              <td class="py-1.5 pr-3">
                <span :class="field.calculated ? 'font-semibold' : ''">{{ field.label }}</span>
                <span v-if="field.table_label" class="ml-1 text-xs text-gray-500">in table {{ field.table_label }}</span>
                <p v-if="field.formula" class="text-xs text-gray-500">= {{ field.formula }}</p>
              </td>
              <td class="py-1.5 pr-3">
                <span v-if="field.calculated" class="text-gray-500">Calculated (locked)</span>
                <AppSelect v-else v-model="field.rule" size="sm" class="w-44" :options="ruleOptions" :searchable="false" />
              </td>
              <td class="py-1.5"><input v-if="!field.table_key" v-model="field.show_on_expiry" type="checkbox" :aria-label="`Show ${field.label} on expiry page`" /></td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="mt-4 rounded-lg border border-gray-200 p-3 dark:border-gray-700">
        <p class="mb-2 text-sm font-semibold">Preview with a real policy</p>
        <div class="flex flex-wrap items-end gap-2">
          <AppSelect v-model="previewPolicyId" class="w-96" label="Policy" :options="policyOptions" placeholder="Select an approved policy" />
          <AppButton variant="ghost" :disabled="!previewPolicyId" :loading="previewing" @click="runPreview">Preview</AppButton>
        </div>
        <template v-if="preview">
          <div class="mt-3 overflow-x-auto">
            <table class="min-w-max text-sm">
              <thead>
                <tr class="text-left">
                  <th class="pr-4">Field</th>
                  <th v-for="document in preview.documents" :key="document.id" class="pr-4">{{ typeLabel(document.type) }}</th>
                  <th>Renewal</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="value in preview.values" :key="value.label">
                  <td class="pr-4">{{ value.label }}</td>
                  <td v-for="(amount, index) in value.documents" :key="index" class="pr-4 font-mono">{{ amount ?? '-' }}</td>
                  <td class="font-mono font-semibold">{{ value.renewal ?? '-' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <p v-for="warning in preview.warnings" :key="warning" class="mt-1 text-sm text-amber-600">{{ warning }}</p>
        </template>
      </div>
    </template>
  </AppCard>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppInput from '@/components/ui/AppInput.vue'
import api from '@/lib/axios'

const ruleOptions = [{ value: 'add_deduct', label: 'Add / Deduct' }, { value: 'keep', label: 'Keep original' }, { value: 'latest', label: 'Use latest' }]
const statusLabels = { draft: 'Draft', published: 'Published' }
const departments = ref([]), classes = ref([]), departmentId = ref(''), productId = ref('')
const detail = ref(null), showAll = ref(false), saving = ref(''), search = ref('')
const previewPolicyId = ref(''), preview = ref(null), previewing = ref(false)
const message = error => error.response?.data?.message || 'Request failed'

const classOptions = computed(() => classes.value.map(item => ({ value: item.id, label: `${item.name} (${statusLabels[item.status]})` })))
const policyOptions = computed(() => (detail.value?.sample_policies || []).map(item => ({ value: item.id, label: item.policy_number || `Policy ${item.id}` })))
// Default view: sum insured fields and the inputs that feed them.
const visibleFields = computed(() => {
  const fields = detail.value?.fields || []
  // A search looks through every field, not only the default view.
  const needle = search.value.trim().toLowerCase()
  if (needle) return fields.filter(field => `${field.label} ${field.table_label || ''}`.toLowerCase().includes(needle))
  if (showAll.value) return fields
  const inputs = new Set(fields.filter(field => field.calculated && field.sum_insured).flatMap(field => field.inputs))
  return fields.filter(field => field.sum_insured || field.show_on_expiry || field.rule === 'add_deduct' || inputs.has(field.field_key))
})
const typeLabel = type => String(type || 'fresh_policy').replace('_policy', '').replaceAll('_', ' ')
const payload = () => detail.value.fields.map(({ field_key, table_key, rule, show_on_expiry }) => ({ field_key, table_key, rule, show_on_expiry }))

async function loadClasses() {
  if (!departmentId.value) return
  const { data } = await api.get('/api/policy-rollup/classes', { params: { department_id: departmentId.value } })
  classes.value = data
}
async function loadDetail() {
  detail.value = null
  search.value = ''
  preview.value = null
  previewPolicyId.value = ''
  const id = productId.value
  if (!id) return
  try {
    const { data } = await api.get(`/api/policy-rollup/${id}`)
    if (id === productId.value) detail.value = data
  } catch (error) { toast.error(message(error)) }
}
async function save(publish) {
  saving.value = publish ? 'publish' : 'draft'
  try {
    const { data } = await api.put(`/api/policy-rollup/${productId.value}`, { rules: payload(), publish })
    toast.success(data.message)
    await Promise.all([loadDetail(), loadClasses()])
  } catch (error) { toast.error(message(error)) } finally { saving.value = '' }
}
async function runPreview() {
  previewing.value = true
  try {
    const { data } = await api.post(`/api/policy-rollup/${productId.value}/preview`, { policy_id: previewPolicyId.value, rules: payload() })
    preview.value = data
  } catch (error) { toast.error(message(error)) } finally { previewing.value = false }
}
watch(departmentId, async () => {
  productId.value = ''
  classes.value = []
  try { await loadClasses() } catch (error) { toast.error(message(error)) }
})
watch(productId, loadDetail)
onMounted(async () => {
  try {
    const { data } = await api.get('/api/policy-expiry/filters')
    departments.value = data.departments.map(item => ({ value: item.id, label: item.name }))
  } catch (error) { toast.error(message(error)) }
})
</script>
