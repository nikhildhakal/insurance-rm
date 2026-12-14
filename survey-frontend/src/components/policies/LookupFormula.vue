<template>
    <div class="space-y-4">
        <div class="rounded-xl border border-dashed border-gray-300 bg-white/70 p-4 dark:border-gray-700 dark:bg-gray-950/40 space-y-3">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Add Goods Rate Lookup</p>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                <AppInput v-model="draft.particular" label="Formula Heading" placeholder="e.g. Goods Rate" />
                <AppSelect v-model="draft.match_field" label="Goods Field" :options="selectableFields" placeholder="Select field" />
                <AppSelect :model-value="draft.column_field" label="Risk Covered Field" :options="selectableFields" placeholder="Select field" @update:model-value="setColumnField" />
            </div>
            <div v-if="columnFieldOptions.length" class="space-y-2 rounded-lg border border-sky-200 bg-sky-50/40 p-3 dark:border-sky-900/40 dark:bg-sky-950/20">
                <p class="text-xs font-medium text-gray-600 dark:text-gray-400">Map each option to a rate column</p>
                <div v-for="opt in columnFieldOptions" :key="opt.value" class="flex items-center gap-2">
                    <span class="w-40 text-sm text-gray-700 dark:text-gray-300">{{ opt.label || opt.value }}</span>
                    <AppSelect :model-value="draft.column_map[opt.value] || ''" :options="rateColumns" placeholder="Select column" @update:model-value="draft.column_map[opt.value] = $event" />
                </div>
            </div>
            <div v-if="draftRows.length" class="space-y-2">
                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-800">
                    <table class="min-w-full text-xs">
                        <thead class="bg-gray-100 dark:bg-gray-800"><tr><th class="border px-2 py-1 text-left dark:border-gray-700">Item</th><th class="border px-2 py-1 dark:border-gray-700">All Risk</th><th class="border px-2 py-1 dark:border-gray-700">Basic</th><th class="border px-2 py-1 dark:border-gray-700">Minimum</th></tr></thead>
                        <tbody>
                            <tr v-for="(row, index) in draftRows" :key="row.id || index">
                                <td class="border p-0 dark:border-gray-700"><input v-model="row.item" class="w-full bg-transparent px-2 py-1 outline-none" /></td>
                                <td v-for="key in ['all_risk', 'basic', 'minimum']" :key="key" class="border p-0 dark:border-gray-700"><input v-model="row[key]" class="w-full bg-transparent px-2 py-1 outline-none" /></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="flex justify-end"><AppButton variant="secondary" @click="addDraftRow">Add Row</AppButton></div>
            </div>
            <div class="flex justify-end">
                <AppButton variant="success" @click="addRule">Add Lookup Formula</AppButton>
            </div>
        </div>
    
        <div v-for="rule in rules" :key="rule.field_key" class="rounded-xl border border-gray-200 bg-white/80 p-4 dark:border-gray-800 dark:bg-gray-950/40 space-y-2">
            <div class="flex items-center justify-between gap-3">
                <AppInput :model-value="rule.particular" label="Formula Heading" @update:model-value="emit('rename', rule, $event)" />
                <AppButton type="button" variant="icon-danger" @click="emit('remove', rule)"><Trash2 class="h-4 w-4" /></AppButton>
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                Match: {{ selectableFields.find(f => f.value === rule.formula_config?.match_field)?.label || rule.formula_config?.match_field }}
                · Column: {{ selectableFields.find(f => f.value === rule.formula_config?.column_field)?.label || rule.formula_config?.column_field }}
            </p>
            <div v-for="opt in columnOptionsFor(rule)" :key="opt.value" class="flex items-center gap-2">
                <span class="w-40 text-sm text-gray-700 dark:text-gray-300">{{ opt.label || opt.value }}</span>
                <AppSelect
                    :model-value="rule.formula_config?.column_map?.[opt.value] || ''"
                    :options="rateColumns"
                    placeholder="Select column"
                    @update:model-value="emit('patch-config', rule, { ...rule.formula_config, column_map: { ...rule.formula_config.column_map, [opt.value]: $event } })"
                />
            </div>
            <!-- Preview table for this rule showing actual rates per goods -->
            <div v-if="goodsOptionsFor(rule).length || rule.formula_config?.rows?.length" class="mt-3 space-y-3">
                <div class="flex items-center gap-3">
                    <AppInput v-model="searchQuery" label="Search Goods" placeholder="Type to search goods..." class="flex-1" />
                    <AppButton variant="secondary" @click="showAll = !showAll" class="mt-6">
                        {{ showAll ? 'Show Less' : 'Show All' }}
                    </AppButton>
                </div>
                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-800">
                    <table class="min-w-full text-xs">
                        <thead class="bg-gray-100 dark:bg-gray-800">
                            <tr>
                                <th class="border px-2 py-1 text-left dark:border-gray-700">Item</th>
                                <th class="border px-2 py-1 dark:border-gray-700">All Risk</th>
                                <th class="border px-2 py-1 dark:border-gray-700">Basic</th>
                                <th class="border px-2 py-1 dark:border-gray-700">Minimum</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(row, idx) in tableRows(rule)" :key="row.id || row.item || idx">
                                <td class="border px-2 py-1 dark:border-gray-700">
                                    <input :value="row.item" class="w-full bg-transparent p-1 text-xs outline-none" @input="patchRuleRow(rule, row, 'item', $event.target.value)" />
                                </td>
                                <td v-for="key in ['all_risk', 'basic', 'minimum']" :key="key" class="border p-0 dark:border-gray-700"><input :value="row[key]" class="w-full bg-transparent p-1 text-xs" @input="patchRuleRow(rule, row, key, $event.target.value)" /></td>
                            </tr>
                            <tr v-if="!tableRows(rule).length">
                                <td colspan="4" class="border px-2 py-4 text-center text-gray-500 dark:border-gray-700">
                                    No goods found matching "{{ searchQuery }}"
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div v-if="!showAll && tableRows(rule).length > 3" class="border-t border-gray-200 px-3 py-2 text-xs text-gray-500 dark:border-gray-700">Showing {{ Math.min(3, tableRows(rule).length) }} of {{ tableRows(rule).length }} items</div>
                </div>
                <div class="flex gap-2 mt-2">
                    <AppButton variant="secondary" @click="addRuleRow(rule)">Add Row</AppButton>
                </div>
            </div>
            <div v-else class="flex gap-2 mt-2">
                <AppButton variant="secondary" @click="addRuleRow(rule)">Add Row</AppButton>
            </div>
        </div>
    </div>
    <div v-if="rules.length" class="flex justify-end"><AppButton variant="primary" @click="emit('save')">Save Formula</AppButton></div>
</template>

<script setup>
import { reactive, computed, watch, ref } from 'vue'
import { Trash2 } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'

const props = defineProps({
    rules: { type: Array, default: () => [] },
    builderFields: { type: Array, default: () => [] },
    marineGoodsOptions: { type: Array, default: () => [] },
})
const emit = defineEmits(['add', 'patch-config', 'rename', 'remove', 'save'])

const searchQuery = ref('')
const showAll = ref(false)

const selectableFields = computed(() => {
    return props.builderFields
        .filter(f => ['select', 'marine_goods', 'radio'].includes(f.control))
        .map(f => ({ value: f.value, label: f.label, fieldOptions: f.options || [] }))
})

const rateColumns = [
    { value: 'all_risk', label: 'All Risk' },
    { value: 'basic', label: 'Basic' },
    { value: 'minimum', label: 'Minimum' },
]

const draft = reactive({ particular: '', match_field: '', column_field: '', column_map: {} })
const draftRows = ref([])

function columnOptionsFor(rule) {
    return selectableFields.value.find(f => f.value === rule.formula_config?.column_field)?.fieldOptions || []
}

function resetDraft() {
    Object.assign(draft, { particular: '', match_field: '', column_field: '', column_map: {} })
    draftRows.value = []
}

function setColumnField(value) {
    draft.column_field = value
    draft.column_map = {}
}

function addRule() {
    if (!draft.particular || !draft.match_field || !draft.column_field) {
        toast.error('Formula Heading, Goods Field and Risk Covered Field are required.')
        return
    }
    emit('add', {
        particular: draft.particular,
        match_field: draft.match_field,
        column_field: draft.column_field,
        column_map: { ...draft.column_map },
        rows: draftRows.value.map(({ item, all_risk, basic, minimum }) => ({ item, all_risk, basic, minimum }))
    })
    resetDraft()
}

const columnFieldOptions = computed(() =>
    selectableFields.value.find(f => f.value === draft.column_field)?.fieldOptions || []
)

watch(() => draft.match_field, (fieldKey) => {
    const field = selectableFields.value.find(f => f.value === fieldKey)
    const goods = field?.fieldOptions?.length ? field.fieldOptions : props.marineGoodsOptions
    draftRows.value = goods.map((value) => {
        const item = option(value)
        return { id: rowId(), item: item.value, all_risk: '', basic: '', minimum: '' }
    })
})

watch(() => props.marineGoodsOptions, () => {
    if (!draft.match_field || draftRows.value.length) return
    const field = selectableFields.value.find(f => f.value === draft.match_field)
    draftRows.value = (field?.fieldOptions?.length ? field.fieldOptions : props.marineGoodsOptions).map((value) => ({ id: rowId(), item: option(value).value, all_risk: '', basic: '', minimum: '' }))
}, { deep: true })

function addDraftRow() {
    draftRows.value.push({ id: rowId(), item: '', all_risk: '', basic: '', minimum: '' })
}

function rowId() { return `${Date.now()}_${Math.random().toString(36).slice(2, 7)}` }
function option(value) {
    return typeof value === 'string' ? { value, label: value } : { value: value.value, label: value.label || value.value, _rate: value._rate }
}
function goodsOptionsFor(rule) {
    const field = selectableFields.value.find(f => f.value === rule.formula_config?.match_field)
    return (props.marineGoodsOptions.length ? props.marineGoodsOptions : field?.fieldOptions || []).map(option)
}
function tableRows(rule) {
    const configured = rule.formula_config?.rows || []
    const byItem = new Map(configured.filter(r => r.item).map(r => [r.item, r]))
    const base = goodsOptionsFor(rule).map(g => ({ ...g, ...byItem.get(g.value), item: byItem.get(g.value)?.item || g.value, all_risk: byItem.get(g.value)?.all_risk ?? g._rate?.all_risk ?? '', basic: byItem.get(g.value)?.basic ?? g._rate?.basic ?? '', minimum: byItem.get(g.value)?.minimum ?? g._rate?.minimum ?? '', _sourceItem: g.value }))
    const extras = configured.filter(r => !r.item || !base.some(g => g.value === r.item))
    const rows = [...base, ...extras].filter(r => !searchQuery.value || String(r.item || r.label).toLowerCase().includes(searchQuery.value.toLowerCase()))
    return showAll.value ? rows : [...rows.slice(0, 3), ...rows.slice(3).filter(r => extras.includes(r))]
}
function patchRuleRow(rule, row, key, value) {
    const rows = [...(rule.formula_config?.rows || [])]
    const index = rows.findIndex(r => (row.id && r.id === row.id) || r.item === row._sourceItem || r.item === row.item)
    const next = { item: row.item || '', all_risk: row.all_risk || '', basic: row.basic || '', minimum: row.minimum || '', ...(index >= 0 ? rows[index] : {}), [key]: value }
    if (index >= 0) rows[index] = next
    else rows.push(next)
    emit('patch-config', rule, { ...rule.formula_config, rows })
}

// ensure imported rows have stable ids
watch(() => props.rules, (newRules) => {
    newRules?.forEach(rule => {
        const rows = rule.formula_config?.rows
        if (Array.isArray(rows)) {
            rows.forEach(r => {
                if (!r.id) r.id = `${Date.now()}_${Math.random().toString(36).slice(2,7)}`
            })
        }
    })
}, { immediate: true, deep: true })

function addRuleRow(rule) {
    const rows = rule.formula_config?.rows || []
    const newRow = { id: rowId(), item: '', all_risk: '', basic: '', minimum: '' }
    const cfg = { ...rule.formula_config, rows: [...rows, newRow] }
    emit('patch-config', rule, cfg)
}
</script>
