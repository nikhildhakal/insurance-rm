<script setup>
import { computed, ref } from 'vue'

const props = defineProps({
    title: String,
    subtitle: String,
    submitLabel: { type: String, default: 'Submit' },
    cancelLabel: { type: String, default: 'Cancel' },
    loading: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    showCancel: { type: Boolean, default: true },
    maxWidth: { type: String, default: '2xl' },
    columns: { type: Number, default: 1 },
    variant: { type: String, default: 'card' },
    validate: { type: Function, default: null },
})

const emit = defineEmits(['submit', 'cancel'])

const formError = ref('')

const maxWidthClasses = {
    sm: 'max-w-2xl', md: 'max-w-3xl', lg: 'max-w-4xl',
    xl: 'max-w-5xl', '2xl': 'max-w-6xl', full: 'max-w-full',
}

const containerClass = computed(() => maxWidthClasses[props.maxWidth] || 'max-w-full')
const gridClass = computed(() =>
    props.columns === 2
        ? 'grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4'
        : 'space-y-4'
)

const handleSubmit = () => {
    formError.value = ''

    if (props.validate) {
        const result = props.validate()
        if (result === false) {
            return
        }
        if (typeof result === 'string') {
            formError.value = result
            return
        }
    }

    emit('submit')
}

const setFormError = (error) => {
    formError.value = error
}

defineExpose({ setFormError })
</script>

<template>
    <div :class="[
        'w-full flex flex-col',
        variant === 'card' && 'bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800',
    ]">
        <form class="flex flex-col min-h-0 flex-1" @submit.prevent.stop="handleSubmit">

            <!-- Header — always visible -->
            <div v-if="title || subtitle" class="shrink-0 px-5 pt-4 pb-3 border-b border-gray-200 dark:border-gray-800">
                <h2 v-if="title" class="text-base font-bold text-gray-900 dark:text-white">{{ title }}</h2>
                <p v-if="subtitle" class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ subtitle }}</p>
            </div>

            <!-- Form Error — global validation error -->
            <div v-if="formError"
                class="shrink-0 mx-4 mt-4 px-4 py-3 rounded-lg border border-red-200 bg-red-50 text-sm text-red-700">
                {{ formError }}
            </div>

            <!-- Fields — this is the ONLY thing that scrolls -->
            <div class="flex-1 overflow-y-auto">
                <div :class="[containerClass, gridClass === 'space-y-4' ? '' : '']" class="mx-auto px-4 py-4 md:px-5">
                    <div :class="gridClass">
                        <slot name="fields" />
                    </div>
                </div>
            </div>

            <!-- Footer — always visible -->
            <div
                class="shrink-0 px-4 md:px-5 py-3 border-t border-gray-200 dark:border-gray-800 flex flex-wrap justify-end gap-2 bg-white dark:bg-gray-900">
                <slot name="before-cancel" />
                <AppButton v-if="showCancel" type="button" variant="secondary" size="md" @click="emit('cancel')">
                    <slot name="cancel-label">{{ cancelLabel }}</slot>
                </AppButton>
                <AppButton type="submit" variant="primary" size="md" :loading="loading" :disabled="disabled">
                    <slot name="submit-icon" />
                    {{ submitLabel }}
                </AppButton>
            </div>

        </form>
    </div>
</template>
