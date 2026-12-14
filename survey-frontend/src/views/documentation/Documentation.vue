<template>
  <AppLayout>
    <AppCard title="Documentation" subtitle="Super admin guide: settings, import/export, seeding, permissions." :buttons="true">
      <template #buttons>
        <div class="w-full sm:w-80"><AppInput v-model="query" placeholder="Search docs or find a setting…" /></div>
      </template>
      <div class="grid gap-4 lg:grid-cols-[14rem_1fr]">
        <nav class="hidden lg:block">
          <ul class="sticky top-2 space-y-1 text-sm">
            <li v-for="a in articles" :key="a.id">
              <a :href="'#' + a.id" class="block rounded px-2 py-1 text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">{{ a.title }}</a>
            </li>
            <li><a href="#settings-index" class="block rounded px-2 py-1 text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">Find a setting</a></li>
          </ul>
        </nav>

        <div class="min-w-0 space-y-4">
          <AppCard v-for="a in shownArticles" :id="a.id" :key="a.id" :title="a.title">
            <div class="space-y-3 text-sm text-gray-700 dark:text-gray-300">
              <template v-for="(b, i) in a.blocks" :key="i">
                <h3 v-if="b.h" class="pt-1 font-semibold text-gray-900 dark:text-gray-100" v-html="hl(b.h)" />
                <p v-else-if="b.p" v-html="hl(b.p)" />
                <ul v-else-if="b.ul" class="list-disc space-y-1 pl-5"><li v-for="(li, j) in b.ul" :key="j" v-html="hl(li)" /></ul>
                <ol v-else-if="b.ol" class="list-decimal space-y-1 pl-5"><li v-for="(li, j) in b.ol" :key="j" v-html="hl(li)" /></ol>
                <pre v-else-if="b.code" class="overflow-x-auto rounded-md border border-gray-200 bg-gray-50 p-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200" v-html="hl(b.code)" />
                <p v-else-if="b.note" class="rounded-md border border-sky-200 bg-sky-50 p-2.5 text-sky-900 dark:border-sky-900/50 dark:bg-sky-950/30 dark:text-sky-200" v-html="hl(b.note)" />
                <p v-else-if="b.warn" class="rounded-md border border-amber-200 bg-amber-50 p-2.5 text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-200" v-html="hl(b.warn)" />
              </template>
            </div>
          </AppCard>

          <AppCard id="settings-index" title="Find a setting">
            <p class="mb-3 text-sm text-gray-500 dark:text-gray-400">Where each setting lives and whether it is included in the settings export.</p>
            <AppTable :columns="settingColumns" :rows="shownSettings" :scroll="false" :show-search="false" :paginate="false">
              <template #name="{ row }"><router-link :to="row.path" class="font-medium text-blue-600 hover:underline dark:text-blue-400">{{ row.name }}</router-link></template>
              <template #exported="{ row }">
                <span class="rounded-full px-2 py-0.5 text-xs"
                  :class="row.exported ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400'">{{ row.exported ? 'In export' : 'Not exported' }}</span>
              </template>
            </AppTable>
          </AppCard>

          <p v-if="query && !shownArticles.length && !shownSettings.length" class="text-sm text-gray-500">Nothing found for "{{ query }}".</p>
        </div>
      </div>
    </AppCard>
  </AppLayout>
</template>

<script setup>
import { computed, ref } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppInput from '@/components/ui/AppInput.vue'
import { articles, settings } from './docsContent'

const query = ref('')
const settingColumns = [
  { key: 'name', label: 'Setting', align: 'left' },
  { key: 'where', label: 'Where', align: 'left' },
  { key: 'what', label: 'What it does', align: 'left' },
  { key: 'exported', label: 'Export', align: 'center', width: '120px' },
]
const term = computed(() => query.value.trim().toLowerCase())

const flat = (v) => (Array.isArray(v) ? v.join(' ') : String(v ?? ''))
const articleText = (a) =>
  [a.title, a.keywords, ...a.blocks.flatMap((b) => Object.values(b).map(flat))].join(' ').toLowerCase()
const settingText = (s) => [s.name, s.where, s.what].join(' ').toLowerCase()

const shownArticles = computed(() => (term.value ? articles.filter((a) => articleText(a).includes(term.value)) : articles))
const shownSettings = computed(() => (term.value ? settings.filter((s) => settingText(s).includes(term.value)) : settings))

const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c])
function hl(text) {
  const safe = esc(text)
  if (!term.value) return safe
  const re = new RegExp('(' + esc(term.value).replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi')
  return safe.replace(re, '<mark class="rounded bg-yellow-200 px-0.5 dark:bg-yellow-600/60 dark:text-white">$1</mark>')
}
</script>
