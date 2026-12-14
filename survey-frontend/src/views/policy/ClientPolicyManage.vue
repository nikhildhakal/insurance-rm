<template>
  <AppCard
    :title="viewingTitle"
    :subtitle="viewingSubtitle"
    inline-subtitle
  >
    <Policy
      v-if="products.length"
      :key="route.query.document_no || 'latest-policy'"
      embedded
      :client-id="route.params.clientId"
      :client-name="clientName"
      :client-code="clientCode"
      :product-code="route.params.productCode"
      :initial-policy-id="route.query.policy_id"
      :products="products"
      :initial-document-no="route.query.document_no"
      :show-expiry-notice="!!noticePolicyId"
      @policy-loaded="handlePolicyLoaded"
      @open-expiry-notice="noticeOpen = true"
    />
  </AppCard>

  <PolicyExpiryNoticeModal v-if="noticePolicyId" v-model="noticeOpen" :policy-id="noticePolicyId" :renewal-policy-id="renewalPolicyId" :client-id="route.params.clientId" />

  <AppTeleport v-model="showSaveBeforeSearch" title="Unsaved changes" size="sm">
    <p class="text-sm text-gray-600 dark:text-gray-300">
      This policy has unsaved changes. Save them before opening document
      <strong>{{ pendingDocumentNo }}</strong>?
    </p>
    <template #footer>
      <AppButton variant="secondary" @click="cancelDocumentSearch">Cancel</AppButton>
      <AppButton variant="success" :loading="savingBeforeSearch" @click="saveAndSearchDocument">
        Save &amp; Search
      </AppButton>
    </template>
  </AppTeleport>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import Policy from '@/components/policies/Policy.vue'
import PolicyExpiryNoticeModal from './PolicyExpiryNoticeModal.vue'
import { useTabsStore } from '@/stores/tabs'
import { useClientKycStore } from '@/stores/clientKyc'
import { usePolicyLookups } from '@/composables/usePolicyLookups'

defineOptions({ name: '/underwriting/clients/:clientId/policy/:productCode' })
const route = useRoute()
const router = useRouter()
const tabsStore = useTabsStore()
const clientStore = useClientKycStore(route.params.clientId)
const tabPath = route.fullPath
const clientName = ref(tabsStore.activeTab?.clientName || '')
const clientCode = ref('')
const branchName = ref('')
const branchCode = ref('')
const policyType = ref('')
const documentSearch = ref('')
const pendingDocumentNo = ref('')
const showSaveBeforeSearch = ref(false)
const searchingDocument = ref(false)
const savingBeforeSearch = ref(false)
const noticeOpen = ref(false)
const loadedPolicyId = ref(null)
const loadedParentPolicyId = ref(null)
const loadedPolicyType = ref('')
const loadedPolicyApproved = ref(false)
const noticePolicyId = computed(() => loadedPolicyType.value === 'renewal_policy' && !loadedPolicyApproved.value
  ? (route.query.expiry_notice_policy_id || loadedParentPolicyId.value)
  : null)
const renewalPolicyId = computed(() => route.query.policy_id || (noticePolicyId.value ? loadedPolicyId.value : null))
const shortClientName = computed(() => clientName.value.trim().split(/\s+/).slice(0, 2).join(' '))
const branchDisplayName = computed(() => branchCode.value
  ? `${branchName.value} (${branchCode.value})`
  : branchName.value)
const { products, loadProducts } = usePolicyLookups()

const resolvedProduct = computed(() => {
  if (!route.params.productCode) return null
  return products.value.find(product =>
  String(product.product_code ?? product.code ?? product.id) === String(route.params.productCode)
) || null
})

const subTitle = computed(() => resolvedProduct.value?.product_name || '')
const viewingTitle = computed(() => ` ${clientName.value.trim()} -`)
const viewingSubtitle = computed(() =>
  [subTitle.value.trim(), branchDisplayName.value].filter(Boolean).join(' - '),
)

function applyDocumentSearch(documentNo) {
  router.replace({
    path: route.path,
    query: { ...route.query, document_no: documentNo },
  })
}

function cancelDocumentSearch() {
  showSaveBeforeSearch.value = false
  pendingDocumentNo.value = ''
  documentSearch.value = ''
}

async function saveAndSearchDocument() {
  if (!pendingDocumentNo.value) return
  savingBeforeSearch.value = true
  try {
    const saved = await tabsStore.runSave(route.path)
    if (!saved) return
    showSaveBeforeSearch.value = false
    const documentNo = pendingDocumentNo.value
    pendingDocumentNo.value = ''
    searchingDocument.value = true
    applyDocumentSearch(documentNo)
  } finally {
    savingBeforeSearch.value = false
    searchingDocument.value = false
  }
}

function handlePolicyLoaded(policy) {
  loadedPolicyId.value = policy?.id || null
  loadedParentPolicyId.value = policy?.parentPolicyId || null
  loadedPolicyType.value = policy?.policyType || ''
  loadedPolicyApproved.value = !!policy?.approved
  branchName.value = policy?.branchName || ''
  branchCode.value = policy?.branchCode || ''
  policyType.value = policy?.policyType || ''
  tabsStore.setTabApproved(tabPath, !!policy?.approved)
}

onMounted(async () => {
  await Promise.all([
    loadProducts(),
    loadClientName(),
  ])
})

async function loadClientName() {
  if (String(clientStore.clientId) !== String(route.params.clientId) || !clientStore.client?.c_name) {
    await clientStore.load(route.params.clientId)
  }
  clientName.value = clientStore.kyc?.name_en || clientStore.client?.c_name || clientName.value
}

watch([shortClientName, resolvedProduct, policyType], ([name, product, type]) => {
  if (!name) return
  const shortForm = product?.short_form
  const tag = {
    renewal_policy: 'renewal', additional_policy: 'add', endorsement: 'add', refund_policy: 'refund',
    cancellation_policy: 'cancel', nil_endorsement: 'nil', ownership_transfer: 'transfer',
  }[type]
  const suffix = tag ? ` (${tag})` : ''
  tabsStore.updateTabLabel(tabPath, shortForm ? `${name} - ${shortForm}${suffix}` : `${name} Policy${suffix}`)
}, { immediate: true })
</script>
