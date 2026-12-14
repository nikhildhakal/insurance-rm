<script setup>
import { reactive, ref, watch } from 'vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'
import { useDistricts } from '@/composables/useDistricts'
import { parseAddressValue } from '@/lib/addressText'
import { resolveTemplateText, templateReferenceSignature, warrantyKey } from '@/lib/warrantyTemplateText'
import { useSiteSettingsStore } from '@/stores/siteSettings'

const props = defineProps({
    departmentId: { type: [String, Number], default: null },
    productId: { type: [String, Number], default: null },
    warranties: { type: Object, required: true },
    opts: { type: Function, default: null },
    fields: { type: Array, default: () => [] },
    policy: { type: Object, default: null },
    // Language shown first: English for marine / aviation, Nepali for other classes.
    defaultLanguage: { type: String, default: 'ne' },
})
const emit = defineEmits(['select-template'])

const languages = ['ne', 'en']
const languageOptions = [
    { value: 'en', label: 'English' },
    { value: 'ne', label: 'नेपाली' },
]
const language = ref(props.defaultLanguage)
watch(() => props.defaultLanguage, (value) => { language.value = value })

// Picked template per language and field.
const selected = reactive(Object.fromEntries(languages.map((lang) => [lang, {
    general_template: '',
    warranty_template: '',
    risk_and_situation: '',
}])))

const textFields = [
    ['general_template', 'General Template'],
    ['warranty_template', 'Warranty Template'],
    ['risk_and_situation', 'Risk And Situation'],
]

const availableTemplates = reactive([])

// Names for the policy's address parts (province, district, local level), so @address reads as text.
const { districts, provinces, load: loadDistricts } = useDistricts()
const addressLookups = reactive({ provinces: [], districts: [], municipalities: [] })
async function loadAddressLookups() {
    const addresses = props.fields
        .filter((field) => field.control === 'address')
        .map((field) => parseAddressValue(props.policy?.[field.value]))
        .filter(Boolean)
    if (!addresses.length) return
    try {
        if (!districts.value.length) await loadDistricts()
        addressLookups.provinces = provinces
        addressLookups.districts = districts.value
        const ids = [...new Set(addresses.map((address) => String(address.district_id ?? '')).filter(Boolean))]
        const rows = await Promise.all(ids.map((id) =>
            api.get('/api/municipalities', { params: { district_id: id } }).then(({ data }) => (Array.isArray(data) ? data : [])).catch(() => []),
        ))
        addressLookups.municipalities = rows.flat()
    } catch {
        // Without names the address keeps only its text parts (tole, ward, house no).
    }
}

async function loadTemplates() {
    if (!props.departmentId || !props.productId) {
        availableTemplates.splice(0, availableTemplates.length)
        return
    }

    try {
        await loadAddressLookups()
        const { data } = await api.get('/api/policy/templates', {
            params: {
                department_id: props.departmentId,
                product_id: props.productId,
            },
        })
        availableTemplates.splice(0, availableTemplates.length, ...(Array.isArray(data) ? data : []))
    } catch {
        availableTemplates.splice(0, availableTemplates.length)
    }
}

function templateOptions(field, lang) {
    const apiOptions = availableTemplates
        .filter((template) => template.field_key === field && (template.language || 'ne') === lang)
        .map((template) => ({
            value: template.id,
            label: template.label,
            text: template.text,
            endorsement_numbers: template.endorsement_numbers || [],
        }))

    if (apiOptions.length || availableTemplates.length) return apiOptions

    // Older fallback list (no language): Nepali only.
    if (lang === 'ne' && typeof props.opts === 'function') return props.opts(field)

    return []
}

function selectedEndorsementNumbers(lang) {
    const option = templateOptions('warranty_template', lang)
        .find((item) => String(item.value) === String(selected[lang].warranty_template))

    return option?.endorsement_numbers || []
}

const siteSettings = useSiteSettingsStore()

// Fills @field_key references with this policy's values (see lib/warrantyTemplateText.js).
function templateText(option, lang = language.value) {
    return resolveTemplateText(option.text || option.label, {
        fields: props.fields,
        policy: props.policy || {},
        defaultStampDuty: siteSettings.defaultStampDuty,
        lookups: addressLookups,
        language: lang,
    })
}

// Per language and text field: the template the text was filled from, the policy values its
// @references printed then, and the text, so the text is filled in again when those values change.
const filled = {}
const filledKey = (lang, field) => `${lang}:${field}`
const referenceSignature = (option) => templateReferenceSignature(option.text || option.label, props.policy || {})

function rememberFilled(lang, field, option) {
    filled[filledKey(lang, field)] = {
        id: option.value,
        signature: referenceSignature(option),
        text: props.warranties[warrantyKey(field, lang)] ?? '',
    }
}

function fillTemplate(lang, field, option) {
    props.warranties[warrantyKey(field, lang)] = templateText(option, lang)
    rememberFilled(lang, field, option)
}

function rememberWarrantyTemplate(lang, option) {
    props.warranties[warrantyKey('warranty_template_id', lang)] = option.value
    props.warranties[warrantyKey('warranty_template_endorsement_codes', lang)] =
        (option.endorsement_numbers ?? []).map((endorsement) => endorsement.code)
}

function selectTemplate(field, lang, value, notify = true) {
    const chosen = templateOptions(field, lang).find((option) => String(option.value) === String(value))
    selected[lang][field] = chosen?.value ?? ''
    if (!chosen) return

    fillTemplate(lang, field, chosen)
    if (field === 'warranty_template') rememberWarrantyTemplate(lang, chosen)
    if (notify) emit('select-template', field, chosen.value)
}

// Keep dropdown selections aligned with data loaded asynchronously and saved form values.
watch(
    () => [props.departmentId, props.productId],
    () => loadTemplates(),
    { immediate: true },
)
// Address names change when the policy's address changes; the templates are already loaded.
watch(
    () => props.fields.filter((field) => field.control === 'address').map((field) => JSON.stringify(props.policy?.[field.value] ?? '')).join('|'),
    () => loadAddressLookups(),
)

watch(
    () => [
        ...availableTemplates.map((template) => `${template.field_key}:${template.language}:${template.id}`),
        ...languages.flatMap((lang) => textFields.map(([field]) => `${lang}:${field}:${props.warranties[warrantyKey(field, lang)] ?? ''}`)),
        props.warranties.warranty_template_id,
        props.warranties.warranty_template_id_en,
    ],
    () => {
        for (const lang of languages) {
            for (const [field] of textFields) {
                const key = warrantyKey(field, lang)
                const options = templateOptions(field, lang)
                if (!options.length) {
                    selected[lang][field] = ''
                    continue
                }

                // Prefer persisted ID, then persisted template text, then a sole available option.
                let match = field === 'warranty_template'
                    ? options.find((opt) => String(opt.value) === String(props.warranties[warrantyKey('warranty_template_id', lang)]))
                    : null
                if (!match && props.warranties[key]) {
                    const value = String(props.warranties[key]).trim()
                    match = options.find((opt) =>
                        String(opt.text || '').trim() === value ||
                        String(opt.label || '').trim() === value ||
                        templateText(opt, lang).trim() === value,
                    )
                }
                if (!match && options.length === 1 && !props.warranties[key]) {
                    match = options[0]
                }
                if (!match) {
                    selected[lang][field] = ''
                    continue
                }

                selected[lang][field] = match.value
                if (!props.warranties[key]) fillTemplate(lang, field, match)
                // Text loaded or typed since the last fill: its values are the starting point for refills.
                const last = filled[filledKey(lang, field)]
                if (!last || String(last.id) !== String(match.value) || last.text !== (props.warranties[key] ?? '')) {
                    rememberFilled(lang, field, match)
                }
                if (field === 'warranty_template') rememberWarrantyTemplate(lang, match)
            }
        }
    },
    { immediate: true },
)

// Fill each picked template in again when a policy value it references changes (e.g. the address
// changed in step 2 after the template was picked), replacing the text. Declared after the watch
// above, which runs first and takes saved text loaded with the policy as the starting point.
watch(
    () => languages.flatMap((lang) => textFields.map(([field]) => {
        const option = templateOptions(field, lang).find((item) => String(item.value) === String(selected[lang][field]))
        return option ? `${lang}:${field}:${option.value}:${referenceSignature(option)}` : ''
    })).join('|'),
    async () => {
        await loadAddressLookups()
        for (const lang of languages) {
            for (const [field] of textFields) {
                const option = templateOptions(field, lang).find((item) => String(item.value) === String(selected[lang][field]))
                const last = filled[filledKey(lang, field)]
                if (!option || !last || String(last.id) !== String(option.value)) continue
                if (last.signature !== referenceSignature(option)) fillTemplate(lang, field, option)
            }
        }
    },
)
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-gray-500 dark:text-gray-400">
                English text prints on the English schedule, Nepali text on the Nepali schedule.
            </p>
            <!-- Not <button>s: approved policies wrap this step in a disabled <fieldset>, which would
                 disable buttons, but switching the language only changes what is shown. -->
            <div
                class="flex w-fit gap-1 rounded-lg bg-gray-100 p-1 dark:bg-gray-900"
                role="radiogroup"
                aria-label="Warranties language"
            >
                <span
                    v-for="option in languageOptions"
                    :key="option.value"
                    role="radio"
                    tabindex="0"
                    class="cursor-pointer select-none rounded-md px-3 py-1 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500"
                    :class="language === option.value
                        ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-800 dark:text-sky-300'
                        : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                    :aria-checked="language === option.value"
                    @click="language = option.value"
                    @keydown.enter.prevent="language = option.value"
                    @keydown.space.prevent="language = option.value"
                >
                    {{ option.label }}
                </span>
            </div>
        </div>

        <div v-for="[field, label] in textFields" :key="`${language}-${field}`">
            <AppSelect
                :model-value="selected[language][field]"
                :label="label"
                :options="templateOptions(field, language)"
                placeholder="Load Template"
                @update:model-value="(val) => selectTemplate(field, language, val)"
            />
            <div
                v-if="field === 'warranty_template' && selected[language][field] && selectedEndorsementNumbers(language).length"
                class="mt-2 rounded-md border border-indigo-200 bg-indigo-50 px-3 py-2 dark:border-indigo-900 dark:bg-indigo-950/30"
            >
                <p class="mb-1 text-xs font-semibold text-indigo-800 dark:text-indigo-300">
                    Endorsement Numbers
                </p>
                <ul class="flex flex-wrap gap-2">
                    <li
                        v-for="endorsement in selectedEndorsementNumbers(language)"
                        :key="endorsement.id"
                        class="rounded-full bg-white px-2.5 py-1 text-xs text-gray-700 dark:bg-gray-800 dark:text-gray-200"
                    >
                        {{ endorsement.code }} - {{ endorsement.name }}
                    </li>
                </ul>
            </div>
            <AppInput v-model="warranties[warrantyKey(field, language)]" type="textarea" :rows="8" class="mt-2" />
        </div>
    </div>
</template>
