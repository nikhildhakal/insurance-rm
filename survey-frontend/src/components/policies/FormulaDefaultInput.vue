<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { validateFormula } from '@/lib/formulaValidator'
const props = defineProps({ 
    modelValue: { type: String, default: '' }, 
    options: { type: Array, default: () => [] },
    formulaOptions: { type: Array, default: () => [] },
    readonly: Boolean,
    placeholder: { type: String, default: '' },
    maxRow: { type: Number, default: 0 },
    // Off for plain text that only embeds @field references (e.g. warranty templates).
    validate: { type: Boolean, default: true },
    minRows: { type: Number, default: 1 },
    maxHeight: { type: Number, default: 200 },
})
const emit = defineEmits(['update:modelValue'])

const inputRef = ref(null)
const showDropdown = ref(false)
const query = ref('')
const cursorPos = ref(0)
let isResizing = false
let resizeTimeout = null

const optionMarker = computed(() =>
    detectActiveToken(String(props.modelValue || ''), cursorPos.value)?.[0] || '@',
)
const filteredOptions = computed(() => {
    const options = optionMarker.value === '#' ? props.formulaOptions : props.options
    if (!query.value) return options
    const q = query.value.toLowerCase()
    return options.filter(o => `${o.label || ''} ${o.particular || ''} ${o.value || ''} ${o.field_key || ''}`.toLowerCase().includes(q))
})
const issues = computed(() => {
    const text = String(props.modelValue || '')
    // Only validate when it looks like a formula; plain default values stay unchecked.
    if (!props.validate) return []
    if (!text.includes('@') && !text.includes('#') && !text.includes('$')) return []
    if (showDropdown.value && detectActiveToken(text, cursorPos.value)) return []
    return validateFormula(text, {
        fieldKeys: new Set(props.options.map(o => o.value)),
        formulaKeys: new Set(props.formulaOptions.map(o => o.field_key || o.value)),
        maxRow: props.maxRow || undefined,
    })
})
function resize() {
    const el = inputRef.value
    if (!el) return
    el.style.height = 'auto'
    el.style.height = `${Math.min(el.scrollHeight, props.maxHeight)}px`
    el.style.overflowY = el.scrollHeight > props.maxHeight ? 'auto' : 'hidden'
}

function detectActiveToken(text, caretPosition) {
    const beforeCursor = text.slice(0, caretPosition)
    const tokenMatch = beforeCursor.match(/(?:^|[\s(=+\-*/?:!<>|&\x5B,])([@#])([a-zA-Z0-9_]*)$/)
    if (!tokenMatch) return null

    const prefix = tokenMatch[1]
    const token = tokenMatch[2]

    if (token === '' && beforeCursor.endsWith(prefix)) {
        return prefix
    }

    return `${prefix}${token}`
}

function handleInput(e) {
    if (props.readonly) return
    const value = e.target.value
    cursorPos.value = e.target.selectionStart
    emit('update:modelValue', value)

    const activeToken = detectActiveToken(value, cursorPos.value)
    if (activeToken) {
        const tokenText = activeToken.replace(/^[@#]/, '')
        query.value = tokenText
        showDropdown.value = true
    } else {
        query.value = ''
        showDropdown.value = false
    }
    nextTick(resize)
}

function selectOption(option) {
    if (props.readonly) return
    const value = props.modelValue || ''
    const beforeText = value.slice(0, cursorPos.value)
    const activeToken = detectActiveToken(value, cursorPos.value)
    const markerIndex = activeToken ? cursorPos.value - activeToken.length : -1
    const prefix = activeToken?.[0] || '@'
    const optionValue = prefix === '#' ? option.field_key || option.value : option.value
    const before = markerIndex >= 0
        ? beforeText.slice(0, markerIndex) + `${prefix}${optionValue} `
        : `${prefix}${optionValue} `
    const after = value.slice(cursorPos.value)
    emit('update:modelValue', before + after)
    showDropdown.value = false
    nextTick(() => {
        inputRef.value?.focus()
        inputRef.value?.setSelectionRange(before.length, before.length)
        resize()
    })
}

function handleBlur() { 
    setTimeout(() => { 
        showDropdown.value = false 
    }, 150) 
}
function displayLabel(value) {
  const text = String(value || '')
  const base = text.replace(/_\d{10,}$/, '')
  const options = optionMarker.value === '#' ? props.formulaOptions : props.options
  const isDuplicate = options.some(o => {
    const optionValue = String(optionMarker.value === '#' ? o.field_key || o.value : o.value || '')
    return optionValue !== text && optionValue.replace(/_\d{10,}$/, '') === base
  })
  return isDuplicate ? text : base
}
// ✅ FIXED: Use a flag to prevent recursive updates
watch(() => props.modelValue, () => {
    if (isResizing) return
    isResizing = true
    // Clear any pending timeout
    if (resizeTimeout) clearTimeout(resizeTimeout)
   resizeTimeout = setTimeout(() => {
    nextTick(() => requestAnimationFrame(() => {
        resize()
        isResizing = false
        resizeTimeout = null
    }))
}, 10)
}, { immediate: true })

onMounted(() => {
  nextTick(() => requestAnimationFrame(resize))
})</script>

<template>
    <div class="relative">
       <textarea 
            ref="inputRef" 
            :value="modelValue" 
            :rows="minRows" 
            :placeholder="placeholder"
            :readonly="readonly"
            class="w-full resize-none overflow-hidden rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm leading-6 outline-none focus:border-sky-500 dark:border-gray-700 dark:bg-gray-900"
            style="box-sizing: border-box;"
            @input="handleInput" 
            @blur="handleBlur" 
        />
        <div v-if="!readonly && showDropdown && filteredOptions.length" class="absolute z-20 mt-1 max-h-48 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900">
            <button 
                v-for="option in filteredOptions" 
                :key="option.value" 
                type="button"
                class="block w-full px-3 py-2 text-left text-sm hover:bg-sky-50 dark:hover:bg-sky-950/40"
                @mousedown.prevent="selectOption(option)"
            >
{{ option.label || option.particular }} <span class="text-xs text-gray-400">{{ optionMarker }}{{ displayLabel(optionMarker === '#' ? option.field_key || option.value : option.value) }}</span>
            </button>
        </div>
                <p v-for="issue in issues" :key="issue" class="mt-1 text-xs text-red-600">{{ issue }}</p>
    </div>
</template>
