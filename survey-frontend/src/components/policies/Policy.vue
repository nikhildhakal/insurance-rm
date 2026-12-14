<script setup>
import { defineAsyncComponent, h } from 'vue'
import { Loader2 } from 'lucide-vue-next'
const Loading = () => h('div', { class: 'flex min-h-64 items-center justify-center' },
  [h(Loader2, { class: 'h-7 w-7 animate-spin text-indigo-600' })])
const lazy = (loader) => defineAsyncComponent({ loader, loadingComponent: Loading, delay: 0 })
defineOptions({ name: '/underwriting-settings' })
// Use defineAsyncComponent for lazy loading to break circular dependencies
const PolicyManagement = lazy(() => import('@/components/policies/PolicyManagement.vue'))

const PolicySettings = lazy(() => import('@/components/policies/PolicySettings.vue'))

const props = defineProps({
    embedded: { type: Boolean, default: false },
    clientId: { type: [String, Number], default: null },
    productCode: { type: [String, Number], default: null },
    clientName: { type: String, default: '' },
    clientCode: { type: String, default: '' },
    products: { type: Array, default: null },
    createMode: { type: Boolean, default: false },
    initialDepartmentId: { type: [String, Number], default: null },
    initialProductId: { type: [String, Number], default: null },
    initialBranchId: { type: [String, Number], default: null },
    initialFiscalYearId: { type: [String, Number], default: null },
    initialPolicyNumber: { type: String, default: '' },
    initialDocumentNo: { type: String, default: '' },
    initialPolicyId: { type: [String, Number], default: null },
    showExpiryNotice: { type: Boolean, default: false },
})

const emit = defineEmits(['client-selected', 'created', 'processing', 'policy-loaded', 'open-expiry-notice'])
</script>

<template>
    <PolicyManagement
        v-if="props.embedded"
        embedded
        :client-id="props.clientId"
        :client-name="props.clientName"
        :client-code="props.clientCode"
        :product-code="props.productCode"
        :products="props.products"
        :create-mode="props.createMode"
        :initial-department-id="props.initialDepartmentId"
        :initial-product-id="props.initialProductId"
        :initial-branch-id="props.initialBranchId"
        :initial-fiscal-year-id="props.initialFiscalYearId"
        :initial-policy-number="props.initialPolicyNumber"
        :initial-policy-id="props.initialPolicyId"
        :initial-document-no="props.initialDocumentNo"
        :show-expiry-notice="props.showExpiryNotice"
        @client-selected="emit('client-selected', $event)"
        @created="emit('created', $event)"
        @processing="emit('processing', $event)"
        @policy-loaded="emit('policy-loaded', $event)"
        @open-expiry-notice="emit('open-expiry-notice')"
    />
    <PolicySettings v-else />
</template>
