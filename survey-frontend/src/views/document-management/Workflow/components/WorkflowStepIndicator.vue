<template>
    <div class="flex items-center gap-0">
        <div
            v-for="(step, index) in steps"
            :key="step.label"
            class="flex items-center flex-1 last:flex-none">

            <!-- Step circle + label -->
            <div class="flex flex-col items-center gap-1.5 flex-shrink-0">
                <div
                    :class="[
                        'w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold transition-colors',
                        current > index + 1
                            ? 'bg-indigo-600 text-white'
                            : current === index + 1
                                ? 'bg-indigo-100 dark:bg-indigo-900/60 text-indigo-600 dark:text-indigo-400 ring-2 ring-indigo-500/50'
                                : 'bg-gray-100 dark:bg-gray-800 text-gray-400 dark:text-gray-500',
                    ]">
                    <Check v-if="current > index + 1" class="w-4 h-4" />
                    <span v-else>{{ index + 1 }}</span>
                </div>
                <span
                    :class="[
                        'text-xs font-medium whitespace-nowrap hidden sm:block',
                        current === index + 1
                            ? 'text-indigo-600 dark:text-indigo-400'
                            : current > index + 1
                                ? 'text-gray-600 dark:text-gray-400'
                                : 'text-gray-400 dark:text-gray-500',
                    ]">
                    {{ step.label }}
                </span>
            </div>

            <!-- Connector line -->
            <div
                v-if="index < steps.length - 1"
                :class="[
                    'h-0.5 flex-1 mx-2 mb-5 transition-colors',
                    current > index + 1
                        ? 'bg-indigo-500'
                        : 'bg-gray-200 dark:bg-gray-700',
                ]" />
        </div>
    </div>
</template>

<script setup>
import { Check } from 'lucide-vue-next'

defineProps({
    current: {
        type: Number,
        required: true, // 1, 2, or 3
    },
})

const steps = [
    { label: 'Basic Info' },
    { label: 'Steps' },
    { label: 'Transitions' },
]
</script>