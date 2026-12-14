import { computed, reactive, ref } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'

export function usePolicyTemplates(
  rateScope,
  templates,
  loadTemplates,
  setSaveState,
  saveErrorMessage,
) {
  const warranties = reactive({
    general_template: '',
    warranty_template: '',
    risk_and_situation: '',
  })
  const templateForm = reactive({
    field_key: 'general_template',
    // 'ne' or 'en': each template type is kept per language for the matching schedule.
    language: 'ne',
    label: '',
    text: '',
    endorsement_number_ids: [],
  })
  const editingOptionId = ref(null)

  const templateFields = [
    ['general_template', 'General Template'],
    ['warranty_template', 'Warranty Template'],
    ['risk_and_situation', 'Risk And Situation'],
  ]

  const templateFieldOptions = computed(() =>
    templateFields.map(([value, label]) => ({ value, label })),
  )
  const templateColumns = [
    { key: 'field_key', label: 'Template Type', sortable: false },
    { key: 'label', label: 'Template Name', sortable: false },
    { key: 'text', label: 'Template Text', sortable: false },
    { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
  ]

  function opts(field) {
    return templates.value
      .filter((o) => o.field_key === field)
      .map((o) => ({ value: o.id, label: o.label, text: o.text }))
  }

  function selectTemplate(field, value) {
    const selected = opts(field).find((o) => String(o.value) === String(value))
    if (selected) warranties[field] = selected.text || selected.label
  }

  async function saveTemplate() {
    if (!templateForm.field_key || !templateForm.label || !templateForm.text)
      return toast.error('Template name and text are required.')
    if (!rateScope.department_id || !rateScope.product_id)
      return toast.error('Select department and product first.')
    setSaveState('templates', 'saving')
    try {
      const payload = {
        ...templateForm,
        endorsement_number_ids:
          templateForm.field_key === 'warranty_template'
            ? templateForm.endorsement_number_ids
            : [],
        department_id: rateScope.department_id,
        product_id: rateScope.product_id,
      }
      if (editingOptionId.value) {
        await api.put(`/api/policy/templates/${editingOptionId.value}`, payload)
      } else {
        await api.post('/api/policy/templates', payload)
      }
      editingOptionId.value = null
      templateForm.label = ''
      templateForm.text = ''
      templateForm.endorsement_number_ids = []
      await loadTemplates(rateScope.department_id, rateScope.product_id)
      setSaveState('templates', 'idle')
      toast.success('Template saved')
    } catch (error) {
      setSaveState('templates', 'idle')
      toast.error(saveErrorMessage(error, 'Could not save template.'))
    }
  }

  function editTemplate(row) {
    editingOptionId.value = row.id
    templateForm.field_key = row.field_key
    templateForm.language = row.language || 'ne'
    templateForm.label = row.label
    templateForm.text = row.text || ''
    templateForm.endorsement_number_ids = row.endorsement_number_ids || []
  }

  async function deleteOption(row) {
    await api.delete(`/api/policy/templates/${row.id}`)
    await loadTemplates(rateScope.department_id, rateScope.product_id)
    toast.success('Deleted')
  }

  return {
    warranties,
    templateForm,
    editingOptionId,
    templateFields,
    templateFieldOptions,
    templateColumns,
    opts,
    selectTemplate,
    saveTemplate,
    editTemplate,
    deleteOption,
  }
}
