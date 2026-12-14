<template>
  <AppLayout>
    <AppCard title="Discharge Voucher" subtitle="Discharge Voucher sent and received" :buttons="true">
      <template #buttons>
        <div class="flex flex-wrap gap-2">
          <AppButton :variant="activeTab === 'ongoing' ? 'primary' : 'secondary'" size="md" @click="setTab('ongoing')">
            Ongoing Cases
          </AppButton>
          <AppButton :variant="activeTab === 'settled' ? 'primary' : 'secondary'" size="md" @click="setTab('settled')">
            Settled Cases
          </AppButton>
        </div>
      </template>

      <AppTable :columns="columns" :rows="rows" :loading="loading" :show-date-filter="false" :default-page-size="20"
        :onRowClick="selectClient" rowClickExclude="actions">
        <template #actions="{ row }">
          <div class="flex items-center gap-2 no-print">
            <AppButton variant="outline" size="xs" :loading="dvLoading && selectedClient?.claim_id === row.claim_id"
              @click.stop="openDvVoucher(row)">
              Download DV
            </AppButton>
            <AppButton variant="outline" color="green" size="xs" @click.stop="openUpload(row)">
              Upload Signed DV
            </AppButton>
          </div>
        </template>
      </AppTable>
    </AppCard>

    <AppTeleport v-model="showDvVoucher" title="Discharge Voucher" size="lg" @close="resetDvData">
      <div v-if="dvLoading" class="flex min-h-[320px] items-center justify-center">
        <div class="flex items-center gap-3 text-gray-600 dark:text-gray-300">
          <Loader2 class="h-5 w-5 animate-spin" />
          <span>Loading DV data...</span>
        </div>
      </div>
      <DvReport v-else-if="claim && bank && authority" :claim="claim" :bank="bank" :authority="authority"
        :clientId="dvClientId" @dv-sent="fetchDvCases" />
      <div v-else class="flex min-h-[320px] items-center justify-center text-sm text-gray-500">
        No DV data available.
      </div>
    </AppTeleport>
  </AppLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useReloadOnReturn } from '@/composables/useReloadOnReturn'
import { useRouter } from 'vue-router'
import { Loader2 } from 'lucide-vue-next'
import AppCard from '../ui/AppCard.vue'
import AppButton from '../ui/AppButton.vue'
import AppTable from '../ui/AppTable.vue'
import AppTeleport from '../ui/AppTeleport.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import api from '@/lib/axios'
import DvReport from '../reports/DvReport.vue'
import { toast } from 'vue-sonner'

const rows = ref([])
const loading = ref(true)
const activeTab = ref('ongoing')
const showDvVoucher = ref(false)
const selectedClient = ref(null)
const dvLoading = ref(false)
const dvClientId = ref(null)
const dvRequestId = ref(0)
const claim = ref(null)
const bank = ref(null)
const authority = ref(null)
const router = useRouter()

const columns = [
  { key: 'claim_id', label: 'Claim ID', align: 'center', width: '80px' },
  { key: 'client_name', label: 'Customer Name', align: 'left' },
  { key: 'surveyor', label: 'Surveyor', align: 'left' },
  { key: 'phone', label: 'Phone', align: 'left' },
  { key: 'insurer', label: 'Insurer', align: 'left' },
  { key: 'damage', label: 'Damage', align: 'left' },
  { key: 'actions', label: 'Actions', align: 'center', sortable: false, width: '260px' },
]

const fetchDvCases = async () => {
  loading.value = true
  try {
    const response = await api.get('/api/doc/dv-cases', {
      params: {
        status: activeTab.value,
        // You can add pagination params later if needed:
        // page: 1,
        // per_page: 20
      },
    })

    // IMPORTANT: Extract the actual array from Laravel pagination
    rows.value = response.data.data || response.data

    // Set first row as selected (optional)
    if (rows.value.length > 0) {
      selectedClient.value = rows.value[0]
    } else {
      selectedClient.value = null
    }
  } catch (error) {
    console.error('Error fetching DV cases:', error)
    toast.error('Failed to load discharge voucher cases')
    rows.value = []
  } finally {
    loading.value = false
  }
}

const setTab = async (tab) => {
  if (activeTab.value === tab) return
  activeTab.value = tab
  await fetchDvCases()
}

useReloadOnReturn(() => fetchDvCases())
onMounted(fetchDvCases)

const selectClient = (row) => {
  selectedClient.value = row
}

const resetDvData = () => {
  dvRequestId.value += 1
  dvLoading.value = false
  dvClientId.value = null
  claim.value = null
  bank.value = null
  authority.value = null
}

const fetchDvData = async (client) => {
  const { data } = await api.get(`/api/dv-voucher/${client?.claim_id}`)
  return data
}

const openDvVoucher = async (row) => {
  const client = row || selectedClient.value
  if (!client?.claim_id) {
    toast.error('Select a customer first')
    return
  }

  selectedClient.value = client
  dvClientId.value = client.claim_id
  claim.value = null
  bank.value = null
  authority.value = null
  showDvVoucher.value = true
  dvLoading.value = true
  const requestId = ++dvRequestId.value

  try {
    const data = await fetchDvData(client)
    if (requestId !== dvRequestId.value) return
    claim.value = data.claim || null
    bank.value = data.bank || null
    authority.value = data.authority || null
  } catch (error) {
    if (requestId !== dvRequestId.value) return
    toast.error(error.response?.data?.message || 'Failed to load DV data')
    showDvVoucher.value = false
    resetDvData()
  } finally {
    if (requestId === dvRequestId.value) {
      dvLoading.value = false
    }
  }
}

const openUpload = (row) => {
  const client = row || selectedClient.value
  if (!client) return toast.error('Select a customer first')
  router.push({
    path: '/dv-upload',
    query: { client_id: client.claim_id, client_name: client.client_name },
  })
}
</script>
