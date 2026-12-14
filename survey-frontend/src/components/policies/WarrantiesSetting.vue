<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { Edit, Trash2 } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTable from '@/components/ui/AppTable.vue'
import FormulaDefaultInput from '@/components/policies/FormulaDefaultInput.vue'

const props = defineProps({
    templateForm: { type: Object, required: true },
    templateFieldOptions: { type: Array, default: () => [] },
    templates: { type: Array, default: () => [] },
    templateColumns: { type: Array, required: true },
    fieldOptions: { type: Array, default: () => [] },
    defaultLanguage: { type: String, default: 'ne' },
    saving: { type: Boolean, default: false },
    sectionClass: { type: String, default: '' },
})
const emit = defineEmits(['save', 'edit', 'delete'])
const endorsementNumberOptions = ref([])

const languageOptions = [
    { value: 'en', label: 'English' },
    { value: 'ne', label: 'नेपाली' },
]

// The list shows the templates of the language being edited.
const languageTemplates = computed(() => props.templates.filter(
    (template) => (template.language || 'ne') === props.templateForm.language,
))

// Follow the product's default language unless a template is open for editing.
watch(() => props.defaultLanguage, (language) => {
    if (!props.templateForm.label && !props.templateForm.text) props.templateForm.language = language
}, { immediate: true })
const loadingEndorsementNumbers = ref(false)
const formSection = ref(null)

// Policy fields offered after typing "@" in the template text (the same list formulas use).
// Table columns, department settings and lookups are left out: they have no value on the policy.
const textFieldOptions = computed(() => {
    const seen = new Set()
    return props.fieldOptions.filter((field) => {
        if (!field?.value || field.table_column || field.department_setting || field.control === 'table') return false
        if (field.fixed_lookup || String(field.value).startsWith('lookup_')) return false
        if (seen.has(field.value)) return false
        seen.add(field.value)
        return true
    }).map((field) => ({ value: field.value, label: field.label || field.value }))
})

async function editTemplate(row) {
    emit('edit', row)
    await nextTick()
    formSection.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

async function loadEndorsementNumbers() {
    loadingEndorsementNumbers.value = true
    try {
        const { data } = await api.get('/api/policy/endorsement-numbers')
        endorsementNumberOptions.value = data
    } catch (error) {
        toast.error(error.response?.data?.message || 'Could not load endorsement numbers.')
    } finally {
        loadingEndorsementNumbers.value = false
    }
}

watch(() => props.templateForm.field_key, (fieldKey) => {
    if (fieldKey !== 'warranty_template') props.templateForm.endorsement_number_ids = []
})

onMounted(loadEndorsementNumbers)
</script>

<template>
        <section ref="formSection" :class="sectionClass" class="scroll-mt-4">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Warranties and Endorsement Templates</p>
                <div
                    class="flex w-fit gap-1 rounded-lg bg-gray-100 p-1 dark:bg-gray-900"
                    role="group"
                    aria-label="Template language"
                >
                    <button
                        v-for="option in languageOptions"
                        :key="option.value"
                        type="button"
                        class="rounded-md px-3 py-1 text-xs font-semibold transition"
                        :class="templateForm.language === option.value
                            ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-800 dark:text-sky-300'
                            : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                        :aria-pressed="templateForm.language === option.value"
                        @click="templateForm.language = option.value"
                    >
                        {{ option.label }}
                    </button>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <AppSelect v-model="templateForm.field_key" label="Template Type" :options="templateFieldOptions" />
                <AppInput v-model="templateForm.label" label="Template Name" />
                <AppSelect
                    v-if="templateForm.field_key === 'warranty_template'"
                    v-model="templateForm.endorsement_number_ids"
                    label="Endorsement Numbers"
                    :options="endorsementNumberOptions"
                    :loading="loadingEndorsementNumbers"
                    placeholder="Select endorsement numbers"
                    :multiple="true"
                />
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Template Text</label>
                    <FormulaDefaultInput
                        v-model="templateForm.text"
                        :options="textFieldOptions"
                        :validate="false"
                        :min-rows="8"
                        :max-height="600"
                        placeholder="Type text; use @ to insert a policy field"
                    />
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Type @ to insert a policy field. On the policy, it is replaced with that field's value.
                    </p>
                </div>
            </div>
            <div class="mt-4 flex items-center justify-end gap-3">
                <AppButton variant="primary" :loading="saving" @click="emit('save')">
                    Save Template
                </AppButton>
            </div>
        </section>
        <AppTable :columns="templateColumns" :rows="languageTemplates" :show-search="true" :paginate="true">
            <template #actions="{ row }">
                <div class="flex justify-end gap-2">
                    <AppButton variant="icon-primary" @click="editTemplate(row)"><Edit class="h-4 w-4" /></AppButton>
                    <AppButton variant="icon-danger" @click="emit('delete', row)"><Trash2 class="h-4 w-4" /></AppButton>
                </div>
            </template>
        </AppTable>
</template>
