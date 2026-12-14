<template>
    <div class="rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <!-- Card Header -->
        <div v-if="header !== 'none' && (title || subtitle || buttons || $slots.buttons || back)"
            class="flex min-w-0 flex-col gap-2 border-b border-gray-200 px-3 py-2 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between sm:px-4">
            <div v-if="back" class="flex items-center gap-1">
                <AppButton variant="ghost" size="sm" @click="$emit('back')">
                    <ChevronLeft class="w-4 h-4" />
                    {{ backLabel }}
                </AppButton>
                <slot name="back-actions" />
            </div>
            <!-- Left side: Title and subtitle -->
            <div class="min-w-0 flex-1" :class="back ? 'sm:text-right' : ''">
                <h3 v-if="title" class="text-base font-semibold text-gray-900 dark:text-gray-100" :class="inlineSubtitle ? 'inline' : ''">
                    {{ title }}
                </h3>
                <p v-if="subtitle" class="text-xs text-gray-500 dark:text-gray-400" :class="inlineSubtitle ? 'inline ml-1' : (compactSubtitle ? 'mt-0' : 'mt-0.5')">
                    {{ subtitle }}
                </p>
            </div>

            <!-- Right side: Buttons section -->
            <div v-if="buttons" class="flex w-full flex-wrap items-center gap-2 sm:w-auto sm:justify-end">
                <slot name="buttons" />
            </div>
        </div>

        <!-- Card Content -->
        <div class="p-3 sm:p-4" :class="noPadBottom ? 'pb-0 sm:pb-0' : ''">
            <slot />
        </div>
    </div>
</template>

<script setup>
import { ChevronLeft } from 'lucide-vue-next'
import AppButton from './AppButton.vue'

defineProps({
    header: {
        type: String,
        default: ''
    },
    title: {
        type: String,
        default: ''
    },
    subtitle: {
        type: String,
        default: ''
    },
    buttons: {
        type: Boolean,
        default: false
    },
    back: {
        type: Boolean,
        default: false
    },
    backLabel: {
        type: String,
        default: 'Back'
    },
    compactSubtitle: { type: Boolean, default: false },
    inlineSubtitle: { type: Boolean, default: false },
    noPadBottom: { type: Boolean, default: false }
})

defineEmits(['back'])
</script>
