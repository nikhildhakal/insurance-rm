<template>
    <component :is="to ? RouterLink : 'div'" :to="to || undefined"
        :class="['block h-full', to && 'group rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500']">
    <AppCard header="none" :class="['h-full', to && 'transition-shadow group-hover:shadow-md group-hover:ring-1 group-hover:ring-indigo-200 dark:group-hover:ring-indigo-800']">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ label }}</p>
                <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-gray-100 truncate">
                    {{ value }}
                </p>
                <p v-if="subtext" class="mt-1 text-xs text-gray-500 dark:text-gray-400 truncate">
                    {{ subtext }}
                </p>
                <p v-if="secondSubtext" class="mt-1 text-xs text-gray-500 dark:text-gray-400 truncate">
                    {{ secondSubtext }}
                </p>

                <div v-if="trendPct !== null && trendPct !== undefined" class="mt-2 flex items-center gap-1 text-xs font-medium"
                    :class="trendPct >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400'">
                    <component :is="trendPct >= 0 ? ArrowUpRight : ArrowDownRight" class="w-3.5 h-3.5" />
                    <span>{{ Math.abs(trendPct) }}% vs last period</span>
                </div>

                <div v-else-if="badgeText" class="mt-2 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium"
                    :class="badgeTone === 'danger'
                        ? 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-400'
                        : badgeTone === 'success'
                            ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400'
                            : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400'">
                    {{ badgeText }}
                </div>
            </div>

            <div class="flex-shrink-0 w-11 h-11 rounded-xl flex items-center justify-center"
                :class="iconToneClass">
                <component :is="icon" class="w-5 h-5" />
            </div>
        </div>
        <p v-if="to && linkText" class="mt-3 flex items-center gap-1 text-xs font-medium text-indigo-600 dark:text-indigo-400">
            {{ linkText }} <ArrowRight class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" />
        </p>
    </AppCard>
    </component>
</template>

<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { ArrowUpRight, ArrowDownRight, ArrowRight } from 'lucide-vue-next'
import AppCard from './AppCard.vue'

const props = defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], required: true },
    subtext: { type: String, default: '' },
    secondSubtext: { type: String, default: '' },
    trendPct: { type: Number, default: null },
    badgeText: { type: String, default: '' },
    badgeTone: { type: String, default: 'neutral' }, // 'neutral' | 'success' | 'danger'
    icon: { type: [Object, Function], required: true },
    tone: { type: String, default: 'indigo' }, // icon background color
    // Optional route: the whole card becomes a link, with `linkText` as its call to action.
    to: { type: [String, Object], default: null },
    linkText: { type: String, default: '' },
})

const toneMap = {
    indigo: 'bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-400',
    emerald: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400',
    amber: 'bg-amber-50 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400',
    red: 'bg-red-50 text-red-600 dark:bg-red-900/30 dark:text-red-400',
    sky: 'bg-sky-50 text-sky-600 dark:bg-sky-900/30 dark:text-sky-400',
}

const iconToneClass = computed(() => toneMap[props.tone] || toneMap.indigo)
</script>