<template>
  <AppCard title="Policy Expiry Notice" subtitle="Notify the policy's branch office users and super admins before a policy expires. Notices are checked every 15 minutes.">
    <div class="mb-3 flex justify-end">
      <AppButton variant="primary" @click="add">Add Notice</AppButton>
    </div>
    <p class="mb-3 text-xs text-gray-500">Placeholders: {client} {policy_no} {expiry_date} {days} {branch}</p>
    <p v-if="!rules.length" class="py-6 text-center text-sm text-gray-500">{{ loading ? 'Loading…' : 'No notices set up.' }}</p>
    <div v-for="(rule, index) in rules" :key="rule.id ?? `new-${index}`" class="mb-3 grid gap-3 rounded-lg border border-gray-200 p-3 dark:border-gray-700 md:grid-cols-12">
      <AppInput v-model.number="rule.days_before" class="md:col-span-2" type="number" min="0" max="365" label="Days before expiry" />
      <AppInput v-model="rule.title" class="md:col-span-3" label="Title" />
      <AppInput v-model="rule.message" class="md:col-span-5" label="Message" />
      <div class="flex items-end gap-2 md:col-span-2">
        <label class="flex items-center gap-1 pb-2 text-sm"><input v-model="rule.enabled" type="checkbox" /> On</label>
        <AppButton v-if="changed(rule)" size="sm" variant="success" :loading="busy === rule" @click="save(rule)">Save</AppButton>
        <AppButton size="sm" variant="danger" @click="remove(rule, index)">Delete</AppButton>
      </div>
    </div>
  </AppCard>
</template>

<script setup>
import { onMounted, ref, shallowRef } from 'vue'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import api from '@/lib/axios'

const URL = '/api/policy-expiry/notification-rules'
const rules = ref([])
const loading = ref(false)
const busy = shallowRef(null)
const snapshot = rule => JSON.stringify([Number(rule.days_before), rule.title, rule.message, !!rule.enabled])
// New notices, and saved ones with an edited field, can be saved.
const changed = rule => !rule.id || snapshot(rule) !== rule.saved
const fromServer = data => {
  const rule = { ...data, enabled: !!data.enabled }
  return { ...rule, saved: snapshot(rule) }
}
const message = error => error.response?.data?.message || 'Request failed'

// Start a new notice on a number of days that is still free.
const freeDays = () => [7, 3, 1, 45, 60, 90].find(days => !rules.value.some(rule => Number(rule.days_before) === days)) ?? ''
const add = () => rules.value.push({ days_before: freeDays(), title: 'Policy expiring soon', message: '{client}: policy {policy_no} expires on {expiry_date} ({days} days left).', enabled: true })

async function save(rule) {
  const clash = rules.value.find(other => other !== rule && Number(other.days_before) === Number(rule.days_before))
  if (clash) return toast.error(`There is already a ${rule.days_before}-day notice (“${clash.title}”). Edit that one, or use a different number of days.`)
  busy.value = rule
  const payload = { days_before: rule.days_before, title: rule.title, message: rule.message, enabled: !!rule.enabled }
  try {
    const { data } = rule.id ? await api.put(`${URL}/${rule.id}`, payload) : await api.post(URL, payload)
    Object.assign(rule, fromServer(data))
    toast.success('Notice saved')
  } catch (error) { toast.error(message(error)) } finally { busy.value = null }
}
async function remove(rule, index) {
  if (rule.id && !window.confirm(`Delete the ${rule.days_before}-day notice?`)) return
  try {
    if (rule.id) await api.delete(`${URL}/${rule.id}`)
    rules.value.splice(index, 1)
  } catch (error) { toast.error(message(error)) }
}
onMounted(async () => {
  loading.value = true
  try {
    const { data } = await api.get(URL)
    rules.value = data.map(fromServer)
  } catch (error) { toast.error(message(error)) } finally { loading.value = false }
})
</script>
