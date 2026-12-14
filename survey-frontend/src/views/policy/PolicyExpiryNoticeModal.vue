<template>
  <AppTeleport v-model="open" title="Policy Expiry Notice" size="xl">
    <div v-if="noticeLoading" class="flex min-h-64 items-center justify-center gap-2 text-sm text-gray-500" role="status">
      <Loader2 class="h-5 w-5 animate-spin" />
      <span>Loading renewal notice...</span>
    </div>
    <div v-else-if="notice" class="space-y-4">
      <div class="grid gap-4 lg:grid-cols-2">
      <div class="min-w-0">
        <p class="mb-3 break-all text-sm text-gray-600 dark:text-gray-300">To: {{ notice.to || 'No client email found' }}</p>
        <AppInput v-model="notice.subject" label="Subject" />
        <label class="mt-3 block text-sm font-medium text-gray-700 dark:text-gray-200">Message</label>
        <textarea v-model="notice.body" rows="12" class="mt-1 w-full rounded-lg border border-gray-300 bg-white p-3 text-sm dark:border-gray-700 dark:bg-gray-800" />
        <label class="mt-3 flex items-center gap-2 text-sm"><input v-model="attach" type="checkbox" class="h-4 w-4" /> Attach the system notice (PDF, {{ notice.language === 'ne' ? 'नेपाली' : 'English' }})</label>
        <div v-if="history.length" class="mt-5 border-t pt-3 dark:border-gray-700">
          <p class="mb-2 text-sm font-semibold">Previous emails</p>
          <button v-for="mail in history" :key="mail.id" type="button" class="mb-2 block w-full break-words rounded bg-gray-50 p-2 text-left text-xs hover:bg-gray-100 dark:bg-gray-800 dark:hover:bg-gray-700" @click="previousMail = mail">{{ mail.sent_at }} · {{ mail.recipient }} · {{ mail.subject }}</button>
        </div>
      </div>
      <div class="min-w-0">
        <div class="mb-2 flex flex-wrap items-center gap-2">
          <AppButton v-for="tab in languageTabs" :key="tab.value" size="sm" :variant="notice.language === tab.value ? 'primary' : 'ghost'" @click="notice.language = tab.value">{{ tab.label }}</AppButton>
          <AppButton class="ml-auto" size="sm" variant="ghost" :loading="pdfLoading" @click="viewPdf">View PDF</AppButton>
        </div>
        <NoticePreview :html="noticeHtml[notice.language]" />
      </div>
      </div>
    </div>
    <template #footer>
      <AppButton variant="ghost" @click="open = false">Cancel</AppButton>
      <AppButton variant="ghost" :loading="saving" :disabled="!notice" @click="saveNotice">Save Changes</AppButton>
      <AppButton variant="primary" :loading="sending" :disabled="!notice?.to" @click="sendNotice">Send New Email</AppButton>
    </template>
  </AppTeleport>
  <AppTeleport v-model="pdfOpen" title="Renewal Notice PDF" size="xl"><iframe v-if="pdfUrl" :src="pdfUrl" title="Renewal notice PDF" class="h-[80vh] w-full rounded border-0" /><template #footer><AppButton variant="ghost" @click="pdfOpen = false">Close</AppButton></template></AppTeleport>
  <AppTeleport v-model="previousOpen" title="Previous Email" size="xl">
    <div v-if="previousMail"><p class="text-sm text-gray-600 dark:text-gray-300">Sent {{ previousMail.sent_at }} to {{ previousMail.recipient }}</p><p class="mt-2 font-semibold">{{ previousMail.subject }}</p><pre class="mt-2 whitespace-pre-wrap rounded bg-gray-50 p-3 text-sm dark:bg-gray-800">{{ previousMail.body }}</pre><template v-if="previousMail.attachment_language"><p class="mb-2 mt-4 text-sm font-semibold">Attached notice ({{ previousMail.attachment_language === 'ne' ? 'नेपाली' : 'English' }})</p><NoticePreview :html="noticeHtml[previousMail.attachment_language]" /></template></div>
    <template #footer><AppButton variant="ghost" @click="previousOpen = false">Close</AppButton></template>
  </AppTeleport>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { Loader2 } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import NoticePreview from './NoticePreview.vue'
import api from '@/lib/axios'

const props = defineProps({ modelValue: Boolean, policyId: [String, Number], renewalPolicyId: [String, Number], clientId: [String, Number] })
const emit = defineEmits(['update:modelValue'])
const open = computed({ get: () => props.modelValue, set: value => emit('update:modelValue', value) })
const notice = ref(null)
const noticeLoading = ref(false)
const history = ref([])
const noticeHtml = ref({ en: '', ne: '' })
const attach = ref(true)
const saving = ref(false)
const sending = ref(false)
const pdfOpen = ref(false)
const pdfUrl = ref('')
const pdfLoading = ref(false)
const previousMail = ref(null)
const previousOpen = computed({ get: () => !!previousMail.value, set: value => { if (!value) previousMail.value = null } })
const languageTabs = [{ value: 'en', label: 'English' }, { value: 'ne', label: 'नेपाली' }]

async function loadNotice() {
  if (!props.policyId) return
  noticeLoading.value = true
  notice.value = null
  try {
    const { data } = await api.get(`/api/policy-expiry/${props.policyId}/notice`, { params: { renewal_policy_id: props.renewalPolicyId } })
    notice.value = data.notice
    noticeHtml.value = data.html
    history.value = data.history || []
    attach.value = true
  } catch (error) { toast.error(error.response?.data?.message || 'Unable to prepare notice') }
  finally { noticeLoading.value = false }
}
watch(() => [props.policyId, props.renewalPolicyId, props.modelValue], ([id, , visible]) => { if (id && visible) loadNotice() }, { immediate: true })

async function saveNotice() {
  saving.value = true
  try { await api.put(`/api/policy-expiry/${props.policyId}/notice`, { subject: notice.value.subject, body: notice.value.body, language: notice.value.language }); toast.success('Notice saved') }
  catch (error) { toast.error(error.response?.data?.message || 'Failed to save notice') }
  finally { saving.value = false }
}
async function viewPdf() {
  pdfLoading.value = true
  try { const { data } = await api.get(`/api/policy-expiry/${props.policyId}/notice/pdf`, { params: { language: notice.value.language, renewal_policy_id: props.renewalPolicyId }, responseType: 'blob' }); if (pdfUrl.value) URL.revokeObjectURL(pdfUrl.value); pdfUrl.value = URL.createObjectURL(data); pdfOpen.value = true }
  catch { toast.error('Unable to load PDF') }
  finally { pdfLoading.value = false }
}
async function sendNotice() {
  sending.value = true
  try { await api.post(`/api/policy-expiry/${props.policyId}/notice`, { subject: notice.value.subject, body: notice.value.body, attach: attach.value, language: notice.value.language, renewal_policy_id: props.renewalPolicyId }); open.value = false; toast.success('Notice sent to client') }
  catch (error) { toast.error(error.response?.data?.message || 'Failed to send notice') }
  finally { sending.value = false }
}
</script>
