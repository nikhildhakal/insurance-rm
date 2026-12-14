<script setup>
import { ChevronRight } from 'lucide-vue-next'

defineProps({
    steps: {
        type: Array,
        required: true,
    },
    currentStep: {
        type: Number,
        required: true,
    },
})

const emit = defineEmits(['go'])
</script>

<template>
    <div class="sticky top-[42px] z-40 bg-white/95 py-1 backdrop-blur dark:bg-slate-950/95">
        <div class="overflow-x-auto scrollbar-thin">
            <div class="flex min-w-max items-center gap-1 rounded-lg border border-gray-200 bg-gray-50/80 p-1 dark:border-gray-800 dark:bg-gray-950/40 sm:min-w-0 sm:justify-between">
            <template
                v-for="(step, idx) in steps"
                :key="idx"
            >
                <button
                    type="button"
                    @click="emit('go', idx + 1)"
                    :class="[
                        'flex shrink-0 cursor-pointer items-center gap-1.5 rounded-md px-2 py-1 text-xs font-semibold transition-colors sm:text-sm',
                        idx + 1 === currentStep
                            ? 'bg-white text-sky-700 shadow-sm ring-1 ring-sky-200 dark:bg-gray-900 dark:text-sky-300 dark:ring-sky-900/60'
                            : 'text-gray-500 hover:bg-white/70 dark:text-gray-400 dark:hover:bg-gray-900/70',
                    ]"
                >
                    <span
                        :class="[
                            'flex h-4 w-4 shrink-0 items-center justify-center rounded-full text-[9px]',
                            idx + 1 === currentStep
                                ? 'bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300'
                                : 'bg-gray-200 text-gray-600 dark:bg-gray-800 dark:text-gray-300',
                        ]"
                    >
                        {{ idx + 1 }}
                    </span>

                    <span class="whitespace-nowrap">
                        {{ step.label }}
                    </span>
                </button>

                <!-- Connector -->
                <ChevronRight
                    v-if="idx < steps.length - 1"
                    class="h-4 w-4 shrink-0 text-gray-300 dark:text-gray-700"
                />
            </template>
            </div>
        </div>
    </div>
</template>
