<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { ChevronDown, X } from 'lucide-vue-next'

const props = defineProps({
    modelValue: [String, Number],
    label: String,
    placeholder: String,
    required: Boolean,
    disabled: Boolean,
    readonly: Boolean,
    error: String,
    hint: String,
    options: {
        type: Array,
        default: () => []
    },
    optionLabel: {
        type: String,
        default: 'label'
    },
    optionValue: {
        type: String,
        default: 'value'
    },
    listId: {
        type: String,
        required: true
    },
    size: {
        type: String,
        default: 'sm'
    }
})

const emit = defineEmits(['update:modelValue'])

const containerRef = ref(null)
const inputRef = ref(null)
const isOpen = ref(false)
const highlightedIndex = ref(-1)

const getOptionLabel = (opt) => {
    if (opt === null || opt === undefined) return ''
    if (typeof opt === 'object') {
        return opt[props.optionLabel] ?? ''
    }
    return String(opt)
}

const getOptionValue = (opt) => {
    if (opt === null || opt === undefined) return ''
    if (typeof opt === 'object') {
        return opt[props.optionValue] ?? ''
    }
    return String(opt)
}

const filteredOptions = computed(() => {
    const query = String(props.modelValue || '').toLowerCase().trim()
    if (!query) return props.options
    return props.options.filter(opt => {
        const label = getOptionLabel(opt).toLowerCase()
        return label.includes(query)
    })
})

const inputClasses = computed(() => [
    'w-full rounded-xl border bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100',
    'transition-colors focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent',
    'placeholder:text-gray-400 dark:placeholder:text-gray-500',
    'disabled:bg-gray-50 dark:disabled:bg-gray-900 disabled:text-gray-400 disabled:cursor-not-allowed',
    props.error
        ? 'border-red-400 dark:border-red-600 focus:ring-red-500'
        : 'border-gray-300 dark:border-gray-700',
    props.size === 'sm' ? 'px-3 py-2 text-sm pr-10' : 'px-4 py-2.5 text-sm pr-10',
])

const handleInput = (event) => {
    if (props.disabled || props.readonly) return
    emit('update:modelValue', event.target.value)
    isOpen.value = true
}

const handleFocus = () => {
    if (props.disabled || props.readonly) return
    isOpen.value = true
}

const selectOption = (opt) => {
    const val = getOptionValue(opt)
    emit('update:modelValue', val)
    isOpen.value = false
}

const clearInput = () => {
    emit('update:modelValue', '')
    isOpen.value = true
    inputRef.value?.focus()
}

const handleClickOutside = (event) => {
    if (containerRef.value && !containerRef.value.contains(event.target)) {
        isOpen.value = false
    }
}

onMounted(() => {
    document.addEventListener('mousedown', handleClickOutside)
})

onUnmounted(() => {
    document.removeEventListener('mousedown', handleClickOutside)
})

watch(isOpen, (newVal) => {
    if (!newVal) {
        highlightedIndex.value = -1
    }
})

watch(filteredOptions, () => {
    highlightedIndex.value = -1
})

const onKeyDownDown = () => {
    if (!isOpen.value) {
        isOpen.value = true
        return
    }
    if (filteredOptions.value.length > 0) {
        highlightedIndex.value = (highlightedIndex.value + 1) % filteredOptions.value.length
    }
}

const onKeyDownUp = () => {
    if (!isOpen.value) {
        isOpen.value = true
        return
    }
    if (filteredOptions.value.length > 0) {
        highlightedIndex.value = (highlightedIndex.value - 1 + filteredOptions.value.length) % filteredOptions.value.length
    }
}

const onKeyDownEnter = (event) => {
    if (isOpen.value && highlightedIndex.value >= 0 && highlightedIndex.value < filteredOptions.value.length) {
        event.preventDefault()
        selectOption(filteredOptions.value[highlightedIndex.value])
    }
}
</script>

<template>
    <div ref="containerRef" class="w-full relative">
        <label v-if="label" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">
            {{ label }}<span v-if="required" class="ml-0.5 text-red-500">*</span>
        </label>
        <div class="relative">
            <input
                ref="inputRef"
                :value="modelValue"
                :placeholder="placeholder"
                :required="required"
                :disabled="disabled"
                :readonly="readonly"
                :class="inputClasses"
                @input="handleInput"
                @focus="handleFocus"
                @keydown.down.prevent="onKeyDownDown"
                @keydown.up.prevent="onKeyDownUp"
                @keydown.enter="onKeyDownEnter"
                @keydown.esc="isOpen = false"
                @keydown.tab="isOpen = false"
            />
            
            <button
                v-if="modelValue && !disabled && !readonly"
                type="button"
                @click="clearInput"
                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors p-1"
            >
                <X class="w-3.5 h-3.5" />
            </button>
            <ChevronDown
                v-else
                class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none"
            />
        </div>

        <!-- Custom Dropdown Menu -->
        <transition
            enter-active-class="transition duration-100 ease-out"
            enter-from-class="transform scale-95 opacity-0"
            enter-to-class="transform scale-100 opacity-100"
            leave-active-class="transition duration-75 ease-in"
            leave-from-class="transform scale-100 opacity-100"
            leave-to-class="transform scale-95 opacity-0"
        >
            <div
                v-if="isOpen && (filteredOptions.length > 0 || (modelValue && filteredOptions.length === 0))"
                class="absolute z-50 mt-1 max-h-60 w-full overflow-auto rounded-xl border border-gray-200 dark:border-gray-700 bg-white/95 dark:bg-gray-800/95 backdrop-blur-md py-1 text-sm shadow-xl focus:outline-none"
            >
                <template v-if="filteredOptions.length > 0">
                    <div
                        v-for="(opt, idx) in filteredOptions"
                        :key="getOptionValue(opt) ?? getOptionLabel(opt) ?? idx"
                        :class="[
                            'cursor-pointer select-none relative px-4 py-2 transition-colors',
                            idx === highlightedIndex
                                ? 'bg-indigo-600 text-white dark:bg-indigo-600'
                                : 'text-gray-900 dark:text-gray-100 hover:bg-indigo-50 dark:hover:bg-indigo-900/40 hover:text-indigo-900 dark:hover:text-indigo-200',
                            getOptionValue(opt) === modelValue
                                ? 'font-semibold bg-indigo-50/50 dark:bg-indigo-900/20'
                                : ''
                        ]"
                        @click="selectOption(opt)"
                    >
                        {{ getOptionLabel(opt) }}
                    </div>
                </template>
                <div
                    v-else
                    class="py-3 px-4 text-sm text-gray-500 dark:text-gray-400 italic"
                >
                    No matches found
                </div>
            </div>
        </transition>

        <p v-if="error" class="mt-1 text-xs text-red-500 dark:text-red-400">{{ error }}</p>
        <p v-else-if="hint" class="mt-1 text-xs text-gray-400 dark:text-gray-500">{{ hint }}</p>
    </div>
</template>
