<template>
    <div class="rounded-lg border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <h2 class="border-b border-gray-200 px-4 py-3 text-sm font-semibold text-gray-800 dark:border-gray-800 dark:text-gray-100">{{ title }}</h2>
        <div class="grid gap-4 p-3 md:grid-cols-[13rem_minmax(0,1fr)]">
            <nav class="flex gap-1 overflow-x-auto md:flex-col md:overflow-visible" :aria-label="title">
                <button v-for="item in items" :key="item.id" type="button"
                    :aria-current="active.id === item.id ? 'page' : undefined"
                    :class="[
                        'shrink-0 rounded-md px-3 py-2 text-left text-sm transition-colors cursor-pointer',
                        active.id === item.id
                            ? 'bg-indigo-50 font-semibold text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300'
                            : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100',
                    ]" @click="select(item.id)">
                    {{ item.label }}
                </button>
            </nav>
            <div class="min-w-0">
                <slot :item="active" />
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'

/** Titled panel with a side menu; the chosen item is kept in ?section= next to the profile ?tab=. */
const props = defineProps({
    title: { type: String, required: true },
    items: { type: Array, required: true },
})

const route = useRoute()
const router = useRouter()

const active = computed(() => props.items.find(i => i.id === route.query.section) || props.items[0])
const select = (id) => router.replace({ query: { tab: route.query.tab, section: id } })
</script>
