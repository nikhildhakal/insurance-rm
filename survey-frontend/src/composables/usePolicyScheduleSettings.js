import { reactive, ref } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import { schedule4DefaultNotes } from '@/components/policies/data/schedule4PolicyFields'
import { schedule6DefaultNotes } from '@/components/policies/data/schedule6Notes'
import {
  createPolicyFormFieldState,
  serializeVisiblePolicyFormFields,
} from '@/components/policies/data/policyFormFields'

export function usePolicyScheduleSettings(
  rateScope,
  selectedRateProduct,
  setSaveState,
  saveErrorMessage,
) {
  const productScheduleSettings = reactive({
    schedule4_notes: [...schedule4DefaultNotes],
    schedule6_notes: [...schedule6DefaultNotes],
    allow_installment: false,
    allow_endorsement_manual_calculation: true,
    installment_schedule: {
      row_count_field: '',
      premium_source_field: '',
      show_exchange_rate: false,
      type_installment_field: '',
    },
  })
  const policyFormFieldRows = ref([])
  const activeProductScheduleTab = ref('schedule-settings')

  const productScheduleSettingsPayload = () => ({
    policy_form_fields: serializeVisiblePolicyFormFields(policyFormFieldRows.value),
    schedule4_notes: productScheduleSettings.schedule4_notes,
    schedule6_notes: productScheduleSettings.schedule6_notes,
    allow_installment: productScheduleSettings.allow_installment,
    allow_endorsement_manual_calculation: productScheduleSettings.allow_endorsement_manual_calculation,
    installment_schedule: productScheduleSettings.installment_schedule,
  })

  const isScheduleSettingsObject = (settings) =>
    settings && typeof settings === 'object' && !Array.isArray(settings)

  function applyProductScheduleSettings(settings = {}, product = selectedRateProduct.value) {
    productScheduleSettings.schedule4_notes = Array.isArray(settings.schedule4_notes)
      ? settings.schedule4_notes
      : [...schedule4DefaultNotes]
    productScheduleSettings.schedule6_notes = Array.isArray(settings.schedule6_notes)
      ? settings.schedule6_notes
      : [...schedule6DefaultNotes]
    policyFormFieldRows.value = product
      ? createPolicyFormFieldState(product, settings.policy_form_fields)
      : []
    productScheduleSettings.allow_installment = Boolean(settings.allow_installment)
    productScheduleSettings.allow_endorsement_manual_calculation =
      settings.allow_endorsement_manual_calculation !== false
    productScheduleSettings.installment_schedule =
      settings.installment_schedule && typeof settings.installment_schedule === 'object'
        ? {
            row_count_field: '',
            premium_source_field: '',
            show_exchange_rate: false,
            type_installment_field: '',
            ...settings.installment_schedule,
          }
        : { row_count_field: '', columns: [] }
  }

  function updateProductScheduleSetting(key, value) {
    productScheduleSettings[key] = value
  }

  async function loadProductScheduleSettings() {
    if (!rateScope.product_id) {
      applyProductScheduleSettings({})
      return
    }

    const { data } = await api.get('/api/policy/product-schedule-settings', {
      params: { product_id: rateScope.product_id },
    })
    applyProductScheduleSettings(data || {})
  }

  async function saveProductScheduleSettings(showSuccess = true) {
    if (!rateScope.product_id) return toast.error('Select product first.')
    const targetProductId = rateScope.product_id
    setSaveState('schedule', 'saving')
    try {
      const payload = productScheduleSettingsPayload()
      await api.post('/api/policy/product-schedule-settings', {
        product_id: targetProductId,
        ...payload,
      })
      if (rateScope.product_id !== targetProductId) {
        setSaveState('schedule', 'idle')
        return false
      }
      setSaveState('schedule', 'saved')
      if (showSuccess) toast.success('Product schedule settings saved')
      return true
    } catch (error) {
      setSaveState('schedule', 'idle')
      toast.error(saveErrorMessage(error, 'Could not save product schedule settings.'))
      return false
    }
  }

  return {
    productScheduleSettings,
    policyFormFieldRows,
    activeProductScheduleTab,
    productScheduleSettingsPayload,
    isScheduleSettingsObject,
    applyProductScheduleSettings,
    updateProductScheduleSetting,
    loadProductScheduleSettings,
    saveProductScheduleSettings,
  }
}
