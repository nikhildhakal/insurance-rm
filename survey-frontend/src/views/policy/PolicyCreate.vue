<template>
  <div>
    <AppCard
      title="Create Policy"
      subtitle="Select the insured customer, then complete the policy details."
      inline-subtitle
    >
      <Policy
        v-if="products.length"
        embedded
        create-mode
        :client-id="clientId"
        :client-name="clientName"
        :product-code="route.params.productCode"
        :products="products"
        :initial-department-id="route.query.department_id"
        :initial-product-id="route.query.product_id"
        :initial-branch-id="route.query.branch_id"
        :initial-fiscal-year-id="route.query.fiscal_year_id"
        :initial-policy-number="route.query.policy_number"
        :initial-document-no="route.query.document_no"
        @client-selected="handleClientSelected"
        @created="handleCreated"
        @processing="processing = $event"
      />
    </AppCard>

    <div
      v-if="processing"
      class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/45 px-4 backdrop-blur-[1px]"
      role="status"
      aria-live="polite"
    >
      <div
        class="flex min-w-64 flex-col items-center gap-3 rounded-xl bg-white p-6 text-center shadow-2xl dark:bg-slate-900"
      >
        <Loader2 class="h-8 w-8 animate-spin text-indigo-600" />
        <div>
          <p class="font-semibold text-slate-900 dark:text-slate-100">
            Creating draft, please wait...
          </p>
          <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
            The policy page will open shortly.
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { Loader2 } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import { useRoute, useRouter } from 'vue-router'
import AppCard from '@/components/ui/AppCard.vue'
import Policy from '@/components/policies/Policy.vue'
import { usePolicyLookups } from '@/composables/usePolicyLookups'
import { useTabsStore } from '@/stores/tabs'

defineOptions({ name: '/underwriting/policy/create/:productCode' })

const route = useRoute()
const router = useRouter()
const tabsStore = useTabsStore()
const { products, loadProducts } = usePolicyLookups()
const clientName = ref('')
const processing = ref(false)
const clientId = computed(() => route.query.client_id || null)

function handleClientSelected(payload) {
  clientName.value = payload?.clientName || ''
  const query = { ...route.query }

  if (payload?.clientId) query.client_id = payload.clientId
  else delete query.client_id

  router.replace({ path: route.path, query })
}

async function handleCreated(payload) {
  if (!payload?.clientId) {
    processing.value = false
    return
  }

  const stateKey = `policyEmbeddedState_${payload.clientId}`
  let existingState
  try {
    existingState = JSON.parse(localStorage.getItem(stateKey) || '{}')
  } catch {
    existingState = {}
  }

  try {
    localStorage.setItem(
      stateKey,
      JSON.stringify({
        ...existingState,
        department_id: payload.departmentId,
        product_id: payload.productId,
        activeStep: payload.activeStep || 1,
      }),
    )
  } catch {
    // Navigation should still continue when browser storage is unavailable.
  }

  const creationPath = route.path
  try {
    await router.replace({
      path: `/underwriting/clients/${payload.clientId}/policy/${encodeURIComponent(payload.productCode || route.params.productCode)}`,
      query: { ...(payload.clientName ? { clientName: payload.clientName } : {}), ...(payload.documentNo ? { document_no: payload.documentNo } : {}) },
    })
    tabsStore.closeTab(creationPath)
  } catch {
    processing.value = false
    toast.error('Policy was saved, but the policy page could not be opened.')
  }
}

onMounted(loadProducts)
</script>
