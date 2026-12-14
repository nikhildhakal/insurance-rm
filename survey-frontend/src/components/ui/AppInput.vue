<script setup>
import { computed, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import { CalendarDays } from 'lucide-vue-next'
import { formatNepaliNumberForDisplay } from '@/lib/numberFormatter'
import { adDisplayFormat, formatAdDate } from '@/lib/dateFormats'

const props = defineProps({
    modelValue: [String, Number],
    label: String,
    type: { type: String, default: 'text' },
    placeholder: String,
    required: Boolean,
    disabled: Boolean,
    readonly: Boolean,
    error: String,
    hint: String,
    icon: {
        type: [Object, Function],
        default: null
    },
    iconPosition: { type: String, default: 'left' },
    rows: { type: Number, default: 3 },
    size: { type: String, default: 'sm' },
    inputClass: { type: String, default: '' },
    multiple: { type: Boolean, default: false },
    accept: { type: String, default: '' },
    rules: { type: Array, default: () => [] },
    formula: { type: Boolean, default: false },
    nepaliNumber: { type: Boolean, default: false },
    maxLength: { type: [String, Number], default: null },
    min: { type: String, default: '' },
    max: { type: String, default: '' },
    inputMode: { type: String, default: '' },
    // Max digits allowed after the decimal point for number inputs.
    decimals: { type: Number, default: null },
    pattern: { type: String, default: '' },
    // Marks empty required fields with an amber border. Set to false to turn off.
    highlightRequired: { type: Boolean, default: true },
})

function blockFormulaEdit(event) {
    if (!props.formula) return
    event.preventDefault()
    toast.error('This field\'s value is calculated as per formula.')
}

const emit = defineEmits(['update:modelValue', 'change', 'enter', 'focus', 'blur'])
const datePicker = ref(null)
const dateDraft = ref('')

const isContactNumber = computed(() =>
    props.type === 'tel' ||
    /(?:phone|mobile|contact|telephone|fax|(?:^|[^a-z])tel(?:$|[^a-z]))/i.test(String(props.label || '')),
)
const isYearField = computed(() => /(?:^|\s)(?:fiscal\s+)?year(?:$|\s)|वर्ष/i.test(String(props.label || '')))
const shouldFormatNumber = computed(() =>
    !isContactNumber.value && !isYearField.value && (props.nepaliNumber || props.type === 'number' || props.formula),
)
const isPhoneLike = (raw) => /^(97|98)\d{8}$/.test(raw) || /^0\d+$/.test(raw)
const displayValue = computed(() => {
    if (!shouldFormatNumber.value) return props.modelValue
    const raw = String(props.modelValue ?? '').replace(/,/g, '')
    return isPhoneLike(raw) ? raw : formatNepaliNumberForDisplay(raw)
})
const alignRight = computed(() => {
    const raw = String(props.modelValue ?? '').replace(/,/g, '')
    return shouldFormatNumber.value && !isPhoneLike(raw)
})

function isoDate(value) {
    const match = String(value || '').slice(0, 10).match(/^(\d{4})-(\d{2})-(\d{2})$/)
    return match ? `${match[1]}-${match[2]}-${match[3]}` : ''
}

const dateTokens = () => adDisplayFormat().match(/YYYY|MM|DD/g)
const dateSep = () => adDisplayFormat().match(/[/-]/)[0]
const datePlaceholder = computed(() => adDisplayFormat())

function displayDate(value) {
    const date = isoDate(value)
    return date ? formatAdDate(date) : ''
}

function clampDateToBounds(value) {
    if (!value || (!props.min && !props.max)) return value

    const date = new Date(`${value}T00:00:00Z`)
    if (Number.isNaN(date.getTime())) return value

    const minDate = props.min ? new Date(`${props.min}T00:00:00Z`) : null
    const maxDate = props.max ? new Date(`${props.max}T00:00:00Z`) : null

    if (minDate && date < minDate) return props.min
    if (maxDate && date > maxDate) return props.max
    return value
}

function updateDateDraft(value) {
    const digits = String(value || '').replace(/\D/g, '').slice(0, 8)
    const sizes = dateTokens().map(t => (t === 'YYYY' ? 4 : 2))
    const groups = []
    let i = 0
    for (const size of sizes) {
        if (i >= digits.length) break
        groups.push(digits.slice(i, i + size))
        i += size
    }
    let formatted = groups.join(dateSep())
    if (groups.length < 3 && groups.at(-1)?.length === sizes[groups.length - 1]) formatted += dateSep()
    dateDraft.value = formatted
    if (!formatted) {
        emit('update:modelValue', '')
        return
    }

    const parts = formatted.split(/[-/]/)
    if (parts.length !== 3 || parts.some((part, idx) => part.length !== sizes[idx])) return
    const get = token => parts[dateTokens().indexOf(token)]
    const [year, month, day] = [get('YYYY'), get('MM'), get('DD')]
    const date = new Date(Date.UTC(Number(year), Number(month) - 1, Number(day)))
    if (
        date.getUTCFullYear() === Number(year) &&
        date.getUTCMonth() === Number(month) - 1 &&
        date.getUTCDate() === Number(day)
    ) {
        const normalizedValue = clampDateToBounds(`${year}-${month}-${day}`)
        emit('update:modelValue', normalizedValue)
    }
}

function syncDateDraft(value) {
    dateDraft.value = displayDate(value)
}

watch(() => props.modelValue, syncDateDraft, { immediate: true })
watch(datePlaceholder, () => syncDateDraft(props.modelValue))

function rawNumberValue(value) {
    return String(value).replace(/,/g, '')
}

function onTextInput(event) {
    const { value } = event.target
    if (!shouldFormatNumber.value) return emit('update:modelValue', value)

    let raw = rawNumberValue(value)
    const [integer, fraction] = raw.split('.')
    if (props.decimals !== null && fraction?.length > props.decimals) {
        raw = `${integer}.${fraction.slice(0, props.decimals)}`
        // The model may not change here, so reset the visible text directly.
        event.target.value = formatNepaliNumberForDisplay(raw)
    }
    emit('update:modelValue', raw)
}

const localError = computed(() => {
    if (props.error) return props.error
    if (!props.modelValue) return ''
    for (const rule of props.rules) {
        const result = rule(props.modelValue)
        if (result !== true) return result
    }
    return ''
})

const isEmptyRequired = computed(
    () =>
        props.highlightRequired &&
        props.required &&
        props.type !== 'file' &&
        !props.disabled &&
        !props.readonly &&
        (props.modelValue === null || props.modelValue === undefined || props.modelValue === ''),
)

const sizeClasses = computed(() => {
    if (props.type === 'textarea') {
        return props.size === 'sm' ? 'px-2.5 py-1.5 text-[13px]' : 'px-3 py-2 text-sm'
    }
    if (props.type === 'file') {
        return props.size === 'sm' ? 'px-2 py-1 text-[13px]' : 'px-3 py-1.5 text-sm'
    }
    return props.size === 'sm' ? 'h-9 px-2.5 text-sm sm:h-8 sm:text-[13px]' : 'h-10 px-3 text-base sm:h-9 sm:text-sm'
})

const stateClasses = computed(() => {
    if (localError.value) {
        return 'border-red-500 focus:border-red-500 focus:ring-red-500/30 dark:border-red-500/80'
    }
    if (isEmptyRequired.value) {
        return 'border-amber-500/80 hover:border-amber-600 dark:border-amber-500/60 dark:hover:border-amber-400/80'
    }
    return 'border-gray-400 hover:border-gray-500 dark:border-gray-600 dark:hover:border-gray-500'
})

const inputClasses = computed(() => [
    'w-full rounded-md border bg-white text-gray-900 dark:bg-gray-800 dark:text-gray-100',
    'transition-colors duration-150',
    // Focus: muted indigo border + thin ring + soft tinted background
    'focus:outline-none focus:ring-1 focus:ring-indigo-600/40 focus:border-indigo-600 focus:bg-indigo-50/70',
    'dark:focus:ring-indigo-400/30 dark:focus:border-indigo-400 dark:focus:bg-indigo-950/40',
    'placeholder:text-gray-400 dark:placeholder:text-gray-500',
    'disabled:bg-gray-100 disabled:text-gray-400 disabled:border-gray-300 disabled:cursor-not-allowed',
    'dark:disabled:bg-gray-900 dark:disabled:border-gray-700 dark:disabled:text-gray-500',
    stateClasses.value,
    sizeClasses.value,
    props.type === 'textarea' ? 'resize-none' : '',
    props.icon && props.iconPosition === 'left' ? 'pl-7' : '',
    props.icon && props.iconPosition === 'right' ? 'pr-7' : '',
    isYearField.value ? props.inputClass.replace(/\btext-right\b/g, 'text-left') : props.inputClass,
    isYearField.value ? 'text-left' : alignRight.value ? 'text-right' : '',
])
</script>

<template>
    <div class="min-w-0 w-full">
        <label v-if="label" class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-0.5">
            {{ label }}<span v-if="required" class="ml-0.5 font-bold text-red-400">*</span>
        </label>
        <div class="relative">
            <div v-if="icon && iconPosition === 'left'"
                class="absolute inset-y-0 left-0 flex items-center pl-2 pointer-events-none">
                <component :is="icon" class="w-3.5 h-3.5 text-gray-400" />
            </div>
            <textarea v-if="type === 'textarea'" :value="modelValue"
                @input="emit('update:modelValue', $event.target.value)"
                @blur="emit('blur')"
                :placeholder="placeholder" :required="required" :disabled="disabled" :readonly="readonly" :rows="rows"
                :class="inputClasses" />
            <div v-else-if="type === 'date'" class="relative">
                <input :value="dateDraft" type="text" inputmode="numeric" :placeholder="datePlaceholder"
                    maxlength="10"
                    @input="updateDateDraft($event.target.value)"
                    @blur="syncDateDraft(modelValue); emit('blur')"
                    @keydown.enter.prevent="emit('enter')" @keydown="blockFormulaEdit"
                    :required="required" :disabled="disabled" :readonly="readonly || formula"
                    :class="inputClasses" />
                <input ref="datePicker" type="date" :value="isoDate(modelValue)" :min="min" :max="max" :disabled="disabled || readonly || formula"
                    aria-label="Open date picker"
                    class="absolute right-0 top-0 h-full w-9 cursor-pointer opacity-0"
                    @input="emit('update:modelValue', $event.target.value)" />
                <CalendarDays class="pointer-events-none absolute right-2 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500" />
            </div>
            <input v-else-if="type === 'file'" :type="type" :accept="accept" @change="emit('change', $event)"
                :required="required" :disabled="disabled" :multiple="multiple"
                :class="[inputClasses, 'file:mr-2 file:py-0.5 file:px-2 file:rounded file:border-0 file:text-xs file:font-medium file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200 dark:file:bg-gray-700 dark:file:text-gray-200 dark:hover:file:bg-gray-600 file:transition-colors file:cursor-pointer']" />
            <input v-else :type="shouldFormatNumber ? 'text' : type" :value="displayValue" @input="onTextInput"
                @keydown.enter.prevent="emit('enter')"
                @keydown="blockFormulaEdit"
                @paste="blockFormulaEdit"
                @focus="emit('focus')"
                @blur="emit('blur')"
                @wheel="type === 'number' && $event.target.blur()"
                :placeholder="placeholder" :required="required" :disabled="disabled" :readonly="readonly || formula"
                :maxlength="maxLength" :inputmode="inputMode || undefined" :pattern="pattern || undefined"
                :class="inputClasses" />
            <div v-if="icon && iconPosition === 'right'"
                class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none">
                <component :is="icon" class="w-3.5 h-3.5 text-gray-400" />
            </div>
        </div>
        <p v-if="localError" class="mt-0.5 text-xs text-red-600 dark:text-red-400 flex items-center gap-1">
            <AlertCircle class="w-3 h-3 flex-shrink-0" /> {{ localError }}
        </p>
        <p v-else-if="hint" class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ hint }}</p>
    </div>
</template>
<script>
import { AlertCircle } from 'lucide-vue-next'
</script>

<style scoped>
input[type='number']::-webkit-outer-spin-button,
input[type='number']::-webkit-inner-spin-button {
  -webkit-appearance: none;
  margin: 0;
}
input[type='number'] {
  -moz-appearance: textfield;
}
</style>
