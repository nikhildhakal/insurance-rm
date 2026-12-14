<script setup>
import { computed, ref } from 'vue'
import { hasRole } from '@/lib/permissions'
import { toast } from 'vue-sonner'
import { Printer } from 'lucide-vue-next'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppButton from '@/components/ui/AppButton.vue'
import TaxInvoice from '@/components/underwriting/templates/TaxInvoice.vue'

const props = defineProps({
    policy: { type: Object, required: true },
    saving: { type: Boolean, default: false },
    downloadingSchedule: { type: String, default: '' },
    taxInvoiceData: { type: Object, default: () => ({}) },
    policyId: { type: [Number, String], default: null },
    clientId: { type: [Number, String], default: null },
    // Remove this prop - we'll use a local ref instead
    // taxInvoiceRef: { type: Object, required: true },
})

const emit = defineEmits(['save', 'prev', 'download-invoice', 'invoice-el', 'approved'])

const auth = useAuthStore()
const isSuperAdmin = computed(() => hasRole(auth.user, 'super_admin'))
const premium = computed(() => Number(props.policy.policy_summary?.premium_total?.amount || 0))
const canApprove = computed(() => isSuperAdmin.value || Number(auth.user?.approval_limit || 0) >= premium.value)
const actionBusy = ref(false)
const clientModal = ref(false)
const clientOptions = ref([])
const pickedClient = ref(null)

const loadClients = async () => {
    if (clientOptions.value.length) return
    const { data } = await api.get('/api/policy/clients', { params: { per_page: 1000 } })
    clientOptions.value = (data.data || data).map(c => ({ value: c.id, label: `${c.c_name || c.kyc_name_en || ''}${c.code ? ' (' + c.code + ')' : ''}` }))
}

const runApproval = async (clientId = null) => {
    if (!props.policyId) return toast.error('Save the draft first.')
    actionBusy.value = true
    try {
        if (!canApprove.value) {
            const { data } = await api.post(`/api/policies/${props.policyId}/request-approval`)
            toast.success(data.message || 'Approval request sent.')
        } else {
            const { data } = await api.post(`/api/policies/${props.policyId}/approve`, { client_id: clientId || props.clientId || undefined })
            toast.success(`Policy approved. Policy no: ${data.policy_number}`)
            clientModal.value = false
            emit('approved', { clientId: data.client_id })
        }
    } catch (error) {
        if (error.response?.data?.code === 'client_required') {
            await loadClients()
            clientModal.value = true
        } else {
            toast.error(error.response?.data?.message || 'Action failed')
        }
    } finally {
        actionBusy.value = false
    }
}


// Create a local ref instead of using a prop
const taxInvoiceRef = ref(null)

// Expose the ref to parent component if needed
defineExpose({
    taxInvoiceRef
})
</script>

<template>
    <section class="rounded-lg border border-sky-200 bg-sky-50/30 p-4 dark:border-sky-900/50 dark:bg-sky-950/10">
        <div class="mb-4 flex items-center justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Invoices</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Preview the tax invoice and receipt. Each page prints separately.</p>
            </div>
            <div class="flex items-center gap-2">
                <AppButton type="button" variant="primary" :loading="saving" @click="emit('save')">Save Invoice Details</AppButton>
                <AppButton type="button" variant="secondary" @click="emit('prev')">Back</AppButton>
            </div>
        </div>

        <div class="overflow-x-auto rounded-lg bg-gray-200 p-3 dark:bg-gray-950">
            <!-- Use the local ref directly -->
            <div :ref="el => emit('invoice-el', el)" class="mx-auto w-[210mm] bg-white text-gray-950 shadow-lg">
                <TaxInvoice :data="taxInvoiceData" />
            </div>
        </div>

        <button type="button" title="Print debit note"
            class="fixed bottom-6 right-6 z-50 flex h-14 w-14 items-center justify-center rounded-full bg-indigo-600 text-white shadow-xl hover:bg-indigo-700"
            @click="emit('download-invoice')">
            <Printer class="h-6 w-6" />
        </button>

        <AppTeleport v-model="clientModal" title="Select Customer" size="sm">
            <AppSelect v-model="pickedClient" label="Customer" :options="clientOptions" placeholder="Select customer" />
            <template #footer>
                <AppButton variant="ghost" @click="clientModal = false">Cancel</AppButton>
                <AppButton variant="primary" :loading="actionBusy" :disabled="!pickedClient" @click="runApproval(pickedClient)">
                    Approve Policy
                </AppButton>
            </template>
        </AppTeleport>
    </section>
</template>