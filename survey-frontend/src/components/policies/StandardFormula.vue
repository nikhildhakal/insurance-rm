<script setup>
import { computed } from 'vue'
import { Trash2 } from 'lucide-vue-next'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import { amountTypeOptions, tierRangeLabel } from '@/lib/policyUtils'

const props = defineProps({
    formulaSections: { type: Array, default: () => [] },
    formulaDetailRows: { type: Array, default: () => [] },
    customFormulaRules: { type: Array, default: () => [] },
    linkedFieldOptions: { type: Array, default: () => [] },
    isTravelInsuranceProduct: { type: Boolean, default: false },
    conditionFieldOptions: { type: Array, default: () => [] },
    saveLoading: { type: Boolean, default: false },
})
const emit = defineEmits([
    'open-modal', 'help', 'scroll-to', 'remove-rule',
    'add-tier', 'remove-tier', 'patch-rule', 'patch-config', 'patch-tier',
    'save',
])
const linkedFieldSelectOptions = computed(() =>
    props.linkedFieldOptions.map(({ value, label }) => ({ value, label })),
)
const fieldOption = (field) => props.conditionFieldOptions.find((item) => String(item.value) === String(field)) || props.linkedFieldOptions.find((item) => item.value === field)
const condition = (row, field) => (row.conditions[field] ||= { value: '', min: '', max: '' })
const patchAdvanced = (rule, config) => emit('patch-config', rule, 'conditions', config)
const conditionalOptions = (rule) => fieldOption(rule.formula_config?.conditional_field)?.options || []
const travelTables = (matrix) => matrix?.tables || { Default: { Default: matrix } }
const conditionalTiers = (rule, value) => rule.formula_config?.conditional_tables?.[value] || []
const patchConditionalTier = (rule, value, index, key, input) => {
    const tables = JSON.parse(JSON.stringify(rule.formula_config?.conditional_tables || {}))
    tables[value][index][key] = input
    emit('patch-config', rule, 'conditional_tables', tables)
}
const addConditionalTier = (rule, value) => {
    const tables = JSON.parse(JSON.stringify(rule.formula_config?.conditional_tables || {}))
    ;(tables[value] ||= []).push({ min: '', max: '', amount: '', amount_type: 'percent' })
    emit('patch-config', rule, 'conditional_tables', tables)
}
</script>

<template>
    <section class="space-y-4">
        <div class="flex items-center justify-between gap-3">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Formula Builder</p>
            <div class="flex items-center gap-2">
                <AppButton variant="ghost" @click="emit('help')">How to create formula</AppButton>
                <AppButton variant="success" @click="emit('open-modal')">Add Formula Section</AppButton>
            </div>
        </div>

        <div v-if="!formulaSections.length && !customFormulaRules.length" class="rounded-xl border border-dashed border-gray-300 bg-white/70 p-6 text-center text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-950/40 dark:text-gray-400">
            No formula sections yet. Use the help guide, then add the first formula section for this product.
        </div>

        <div v-else class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
            <table class="min-w-full border-collapse bg-white text-sm dark:bg-gray-900">
                <thead class="bg-gray-100 text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    <tr>
                        <th class="border px-3 py-2 text-left dark:border-gray-700">Formula Heading</th>
                        <th class="border px-3 py-2 text-left dark:border-gray-700">Linked Field</th>
                        <th class="border px-3 py-2 text-left dark:border-gray-700">Type</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="formula in formulaDetailRows.filter(f => !/^goods_rate/.test(f.key))" :key="formula.key" class="cursor-pointer even:bg-gray-50 hover:bg-sky-50 dark:even:bg-gray-800/40 dark:hover:bg-sky-950/40" @click="emit('scroll-to', formula.key)">
                        <td class="border px-3 py-2 font-medium dark:border-gray-700">{{ formula.heading }}</td>
                        <td class="border px-3 py-2 dark:border-gray-700">{{ formula.linked }}</td>
                        <td class="border px-3 py-2 dark:border-gray-700">{{ formula.type }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <div v-for="section in formulaSections" :id="`formula-${section.key}`" :key="section.key" class="scroll-mt-24 space-y-3 rounded-xl border border-gray-200 bg-white/80 p-4 dark:border-gray-800 dark:bg-gray-950/40">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-gray-800 dark:text-gray-200">{{ section.title }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ section.note }}</p>
                    </div>
                    <AppButton type="button" variant="icon-danger" @click="emit('remove-rule', section.rule)">
                        <Trash2 class="h-4 w-4" />
                    </AppButton>
                </div>

                <div v-if="section.key === 'cc_of_motorcycle'" class="overflow-x-auto">
                    <table class="min-w-full border-collapse bg-white text-sm dark:bg-gray-900">
                        <thead class="bg-gray-100 text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                            <tr>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">Min CC</th>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">Max CC</th>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">Applies To</th>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">Premium Amount</th>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">Premium Rate</th>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">Type</th>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(tier, tierIndex) in section.rule?.formula_config?.tiers || []" :key="tierIndex" class="even:bg-gray-50 dark:even:bg-gray-800/40">
                                <td class="border p-0 dark:border-gray-700"><input v-model="tier.min" type="number" placeholder="No min" class="w-full bg-transparent px-3 py-2 outline-none" /></td>
                                <td class="border p-0 dark:border-gray-700"><input v-model="tier.max" type="number" placeholder="No max" class="w-full bg-transparent px-3 py-2 outline-none" /></td>
                                <td class="border px-3 py-2 text-xs font-medium text-sky-700 dark:text-sky-300 dark:border-gray-700">{{ tierRangeLabel(section.rule.formula_config.tiers, tierIndex) }}</td>
                                <td class="border p-0 dark:border-gray-700"><input v-model="tier.amount" type="number" class="w-full bg-transparent px-3 py-2 outline-none" /></td>
                                <td class="border p-0 dark:border-gray-700"><input v-model="tier.premium_rate" type="number" step="0.01" class="w-full bg-transparent px-3 py-2 outline-none" /></td>
                                <td class="border p-0 dark:border-gray-700"><AppSelect v-model="tier.amount_type" :options="amountTypeOptions" /></td>
                                <td class="border p-0 text-center dark:border-gray-700">
                                    <AppButton type="button" variant="icon-danger" @click="emit('remove-tier', section.rule, tierIndex)">
                                        <Trash2 class="h-4 w-4" />
                                    </AppButton>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="flex justify-end pt-3">
                        <AppButton type="button" variant="secondary" @click="emit('add-tier', section.rule)">Add Row</AppButton>
                    </div>
                </div>

                <div v-else-if="section.key === 'additional_premium_for_vehicle_years_old'" class="overflow-x-auto">
                    <table class="min-w-full border-collapse bg-white text-sm dark:bg-gray-900">
                        <thead class="bg-gray-100 text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                            <tr>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">From Age</th>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">To Age</th>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">Applies To</th>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">Loading %</th>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">Type</th>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(tier, tierIndex) in section.rule?.formula_config?.tiers || []" :key="tierIndex" class="even:bg-gray-50 dark:even:bg-gray-800/40">
                                <td class="border p-0 dark:border-gray-700"><input v-model="tier.min" type="number" placeholder="No min" class="w-full bg-transparent px-3 py-2 outline-none" /></td>
                                <td class="border p-0 dark:border-gray-700"><input v-model="tier.max" type="number" placeholder="No max" class="w-full bg-transparent px-3 py-2 outline-none" /></td>
                                <td class="border px-3 py-2 text-xs font-medium text-sky-700 dark:text-sky-300 dark:border-gray-700">{{ tierRangeLabel(section.rule.formula_config.tiers, tierIndex) }}</td>
                                <td class="border p-0 dark:border-gray-700"><input v-model="tier.premium_rate" type="number" step="0.01" class="w-full bg-transparent px-3 py-2 outline-none" /></td>
                                <td class="border p-0 dark:border-gray-700"><AppSelect v-model="tier.amount_type" :options="amountTypeOptions" /></td>
                                <td class="border p-0 text-center dark:border-gray-700">
                                    <AppButton type="button" variant="icon-danger" @click="emit('remove-tier', section.rule, tierIndex)">
                                        <Trash2 class="h-4 w-4" />
                                    </AppButton>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="flex justify-end pt-3">
                        <AppButton type="button" variant="secondary" @click="emit('add-tier', section.rule)">Add Row</AppButton>
                    </div>
                </div>

                <div v-else-if="section.key === 'discount_on_voluntary_excess'" class="overflow-x-auto">
                    <table class="min-w-full border-collapse bg-white text-sm dark:bg-gray-900">
                        <thead class="bg-gray-100 text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                            <tr>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">Voluntary Excess</th>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">Discount %</th>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">Type</th>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(tier, tierIndex) in section.rule?.formula_config?.tiers || []" :key="tierIndex" class="even:bg-gray-50 dark:even:bg-gray-800/40">
                                <td class="border p-0 dark:border-gray-700"><input v-model="tier.min" type="number" placeholder="Amount" class="w-full bg-transparent px-3 py-2 outline-none" /></td>
                                <td class="border p-0 dark:border-gray-700"><input v-model="tier.premium_rate" type="number" step="0.01" class="w-full bg-transparent px-3 py-2 outline-none" /></td>
                                <td class="border p-0 dark:border-gray-700"><AppSelect v-model="tier.amount_type" :options="amountTypeOptions" /></td>
                                <td class="border p-0 text-center dark:border-gray-700">
                                    <AppButton type="button" variant="icon-danger" @click="emit('remove-tier', section.rule, tierIndex)">
                                        <Trash2 class="h-4 w-4" />
                                    </AppButton>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="flex justify-end pt-3">
                        <AppButton type="button" variant="secondary" @click="emit('add-tier', section.rule)">Add Row</AppButton>
                    </div>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full border-collapse bg-white text-sm dark:bg-gray-900">
                        <thead class="bg-gray-100 text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                            <tr>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">No Claim Year</th>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">Discount %</th>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">Type</th>
                                <th class="border px-3 py-2 text-left dark:border-gray-700">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(tier, tierIndex) in section.rule?.formula_config?.tiers || []" :key="tierIndex" class="even:bg-gray-50 dark:even:bg-gray-800/40">
                                <td class="border p-0 dark:border-gray-700"><input v-model="tier.min" type="number" placeholder="Year" class="w-full bg-transparent px-3 py-2 outline-none" /></td>
                                <td class="border p-0 dark:border-gray-700"><input v-model="tier.premium_rate" type="number" step="0.01" class="w-full bg-transparent px-3 py-2 outline-none" /></td>
                                <td class="border p-0 dark:border-gray-700"><AppSelect v-model="tier.amount_type" :options="amountTypeOptions" /></td>
                                <td class="border p-0 text-center dark:border-gray-700">
                                    <AppButton type="button" variant="icon-danger" @click="emit('remove-tier', section.rule, tierIndex)">
                                        <Trash2 class="h-4 w-4" />
                                    </AppButton>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="flex justify-end pt-3">
                        <AppButton type="button" variant="secondary" @click="emit('add-tier', section.rule)">Add Row</AppButton>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="customFormulaRules.length" class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Custom Formula Sections</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Sections created in the popup can be edited here.</p>
            </div>
            <div v-for="rule in customFormulaRules" :id="`formula-${rule.field_key}`" :key="rule.field_key" class="scroll-mt-24 space-y-4 rounded-xl border border-dashed border-gray-300 bg-white/70 p-4 dark:border-gray-700 dark:bg-gray-950/40">
                <div class="flex items-start justify-between gap-3">
                    <div class="grid flex-1 grid-cols-1 gap-3 md:grid-cols-2">
                        <AppInput :model-value="rule.particular" label="Formula Heading" @update:model-value="emit('patch-rule', rule, 'particular', $event)" />
                        <AppSelect v-if="!(isTravelInsuranceProduct && rule.formula_config?.travel_matrix)" :model-value="rule.input_key" label="Linked Field" :options="linkedFieldSelectOptions" placeholder="Select field" @update:model-value="emit('patch-rule', rule, 'input_key', $event)" />
                        <AppSelect :model-value="rule.rule_type" label="Rule Type" :options="[{ value: 'tier', label: 'Range' }, { value: 'multi_condition', label: 'Multiple Conditions' }, { value: 'fixed', label: 'Direct Value' }]" @update:model-value="emit('patch-rule', rule, 'rule_type', $event)" />
                    </div>
                    <AppButton type="button" variant="icon-danger" @click="emit('remove-rule', rule)">
                        <Trash2 class="h-4 w-4" />
                    </AppButton>
                </div>

                <div v-if="rule.rule_type === 'tier' && rule.formula_config?.conditional_field" class="space-y-4">
                    <div v-for="option in conditionalOptions(rule)" :key="option.value" class="space-y-2 rounded-lg border border-sky-200 p-3 dark:border-sky-900">
                        <p class="font-semibold">{{ option.label }}</p>
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-3"><AppInput :model-value="rule.formula_config?.column_labels?.min || 'Min'" label="Min Heading" @update:model-value="emit('patch-config', rule, 'column_labels', { ...(rule.formula_config?.column_labels || {}), min: $event })" /><AppInput :model-value="rule.formula_config?.column_labels?.max || 'Max'" label="Max Heading" @update:model-value="emit('patch-config', rule, 'column_labels', { ...(rule.formula_config?.column_labels || {}), max: $event })" /><AppInput :model-value="rule.formula_config?.column_labels?.amount || 'Premium Amount'" label="Premium Amount Heading" @update:model-value="emit('patch-config', rule, 'column_labels', { ...(rule.formula_config?.column_labels || {}), amount: $event })" /></div>
                        <table class="min-w-full border-collapse bg-white text-sm dark:bg-gray-900"><thead><tr><th class="border p-2 text-left">Min</th><th class="border p-2 text-left">Max</th><th class="border p-2 text-left">Applies To</th><th class="border p-2 text-left">Premium Amount</th><th class="border p-2">Type</th><th class="border p-2">Action</th></tr></thead><tbody><tr v-for="(tier, index) in conditionalTiers(rule, option.value)" :key="index"><td class="border p-1"><input :value="tier.min" type="number" class="w-full bg-transparent p-1" @input="patchConditionalTier(rule, option.value, index, 'min', $event.target.value)" /></td><td class="border p-1"><input :value="tier.max" type="number" class="w-full bg-transparent p-1" @input="patchConditionalTier(rule, option.value, index, 'max', $event.target.value)" /></td><td class="border p-2 text-sky-600">{{ tierRangeLabel(conditionalTiers(rule, option.value), index) }}</td><td class="border p-1"><input :value="tier.amount" type="number" class="w-full bg-transparent p-1" @input="patchConditionalTier(rule, option.value, index, 'amount', $event.target.value)" /></td><td class="border p-1"><AppSelect :model-value="tier.amount_type || 'percent'" :options="amountTypeOptions" @update:model-value="patchConditionalTier(rule, option.value, index, 'amount_type', $event)" /></td><td class="border p-1"><AppButton type="button" variant="icon-danger" @click="emit('patch-config', rule, 'conditional_tables', { ...rule.formula_config.conditional_tables, [option.value]: conditionalTiers(rule, option.value).filter((_, i) => i !== index) })"><Trash2 class="h-4 w-4" /></AppButton></td></tr></tbody></table><AppButton type="button" variant="secondary" @click="addConditionalTier(rule, option.value)">Add Tier</AppButton>
                    </div>
                </div>
                <div v-else-if="rule.rule_type === 'multi_condition' && rule.formula_config?.travel_matrix" class="space-y-3">
                    <p class="text-sm text-gray-600 dark:text-gray-300">Travel premium matrix</p><div class="grid grid-cols-1 gap-3 md:grid-cols-3"><AppSelect v-model="rule.formula_config.travel_matrix.age_field" label="Age field" :options="linkedFieldSelectOptions" /><AppSelect v-model="rule.formula_config.travel_matrix.days_field" label="Policy period days field" :options="linkedFieldSelectOptions" /><AppSelect v-model="rule.formula_config.travel_matrix.currency" label="Premium currency" :options="[{ value: 'USD', label: 'USD' }, { value: 'EUR', label: 'EUR' }, { value: 'NPR', label: 'NPR' }]" /></div>
                    <div v-for="(areas, plan) in travelTables(rule.formula_config.travel_matrix)" :key="plan" class="space-y-2"><p class="font-semibold">Plan: {{ plan }}</p><div v-for="(table, area) in areas" :key="area" class="overflow-x-auto"><p class="mb-1 text-sm">Area: {{ area }}</p><table class="min-w-full border-collapse bg-white text-sm dark:bg-gray-900"><thead><tr><th class="border px-2 py-2 text-left">Period</th><th v-for="(band, index) in table.age_bands" :key="index" class="border px-2 py-2 text-center"><div>{{ band.min }} - {{ band.max }}</div><div class="text-xs">Premium ({{ rule.formula_config.travel_matrix.currency || 'USD' }})</div></th></tr></thead><tbody><tr v-for="(period, rowIndex) in table.periods" :key="rowIndex"><td class="border p-1 text-center">{{ period.min }} - {{ period.max }}</td><td v-for="(_, bandIndex) in table.age_bands" :key="bandIndex" class="border p-1 text-center"><input v-model="period.amounts[bandIndex]" type="number" class="w-full bg-transparent text-center" /></td></tr></tbody></table></div></div>
                </div>
                <div v-else-if="rule.rule_type === 'multi_condition'" class="space-y-3">
                    <div class="flex flex-wrap gap-2"><AppSelect :model-value="''" :options="linkedFieldSelectOptions.filter(f => !(rule.formula_config?.dimensions || []).includes(f.value))" placeholder="Add linked field" @update:model-value="emit('patch-config', rule, 'dimensions', [...(rule.formula_config?.dimensions || []), $event])" /><AppButton variant="secondary" @click="patchAdvanced(rule, [...(rule.formula_config?.conditions || []), { amount: '', amount_type: 'percent', conditions: {} }])">Add Rate Row</AppButton></div>
                    <div v-for="field in rule.formula_config?.dimensions || []" :key="field" class="text-xs text-sky-700">{{ fieldOption(field)?.label || field }}</div>
                    <div class="overflow-x-auto"><table class="min-w-full border-collapse bg-white text-sm dark:bg-gray-900"><thead><tr><th v-for="field in rule.formula_config?.dimensions || []" :key="field" class="border px-2 py-2 text-left">{{ fieldOption(field)?.label || field }}</th><th class="border px-2 py-2">Amount</th><th class="border px-2 py-2">Type</th></tr></thead><tbody><tr v-for="(row, rowIndex) in rule.formula_config?.conditions || []" :key="rowIndex"><td v-for="field in rule.formula_config?.dimensions || []" :key="field" class="border p-1"><AppSelect v-if="fieldOption(field)?.options?.length" :model-value="condition(row, field).value" :options="fieldOption(field).options" placeholder="Any" @update:model-value="condition(row, field).value = $event" /><div v-else class="flex gap-1"><input v-model="condition(row, field).min" type="number" placeholder="Min" class="w-20 bg-transparent px-1 py-1" /><input v-model="condition(row, field).max" type="number" placeholder="Max" class="w-20 bg-transparent px-1 py-1" /></div></td><td class="border p-1"><input v-model="row.amount" type="number" class="w-24 bg-transparent px-2 py-1" /></td><td class="border p-1"><AppSelect v-model="row.amount_type" :options="amountTypeOptions" /></td></tr></tbody></table></div>
                </div>
                <div v-else-if="rule.rule_type === 'tier' && !rule.formula_config?.conditional_field" class="space-y-3">
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                        <AppInput :model-value="rule.formula_config?.column_labels?.min || 'Min'" label="Min Heading" @update:model-value="emit('patch-config', rule, 'column_labels', { ...(rule.formula_config?.column_labels || {}), min: $event })" />
                        <AppInput :model-value="rule.formula_config?.column_labels?.max || 'Max'" label="Max Heading" @update:model-value="emit('patch-config', rule, 'column_labels', { ...(rule.formula_config?.column_labels || {}), max: $event })" />
                        <AppInput :model-value="rule.formula_config?.column_labels?.amount || 'Premium Amount'" label="Premium Amount Heading" @update:model-value="emit('patch-config', rule, 'column_labels', { ...(rule.formula_config?.column_labels || {}), amount: $event })" />
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full border-collapse bg-white text-sm dark:bg-gray-900">
                            <thead class="bg-gray-100 text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                <tr>
                                    <th class="border px-3 py-2 text-left dark:border-gray-700">{{ rule.formula_config?.column_labels?.min || 'Min' }}</th>
                                    <th class="border px-3 py-2 text-left dark:border-gray-700">{{ rule.formula_config?.column_labels?.max || 'Max' }}</th>
                                    <th class="border px-3 py-2 text-left dark:border-gray-700">Applies To</th>
                                    <th class="border px-3 py-2 text-left dark:border-gray-700">{{ rule.formula_config?.column_labels?.amount || 'Premium Amount' }}</th>
                                   <th class="border px-3 py-2 text-left dark:border-gray-700">
    <div class="flex items-center gap-1">
        <span>Type</span>
        <AppSelect
            :model-value="''"
            :options="amountTypeOptions"
            placeholder="Set all"
            class="w-20"
            @update:model-value="emit('patch-config', rule, 'tiers', (rule.formula_config?.tiers || []).map((item) => ({ ...item, amount_type: $event })))"
        />
    </div>
</th>
                                    <th class="border px-3 py-2 text-left dark:border-gray-700">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(tier, tierIndex) in rule.formula_config?.tiers || []" :key="tierIndex" class="even:bg-gray-50 dark:even:bg-gray-800/40">
                                    <td class="border p-0 dark:border-gray-700"><input :value="tier.min" type="number" class="w-full bg-transparent px-3 py-2 outline-none" @input="emit('patch-tier', rule, tierIndex, 'min', $event.target.value)" /></td>
                                    <td class="border p-0 dark:border-gray-700"><input :value="tier.max" type="number" class="w-full bg-transparent px-3 py-2 outline-none" @input="emit('patch-tier', rule, tierIndex, 'max', $event.target.value)" /></td>
                                    <td class="border px-3 py-2 text-xs font-medium text-sky-700 dark:text-sky-300 dark:border-gray-700">{{ tierRangeLabel(rule.formula_config.tiers, tierIndex) }}</td>
                                    <td class="border p-0 dark:border-gray-700"><input :value="tier.amount" type="number" class="w-full bg-transparent px-3 py-2 outline-none" @input="emit('patch-tier', rule, tierIndex, 'amount', $event.target.value)" /></td>
                                    <td class="border p-0 dark:border-gray-700"><AppSelect :model-value="tier.amount_type || 'number'" :options="amountTypeOptions" @update:model-value="emit('patch-tier', rule, tierIndex, 'amount_type', $event)" /></td>
                                    <td class="border p-0 dark:border-gray-700 text-center">
                                        <AppButton type="button" variant="icon-danger" @click="emit('remove-tier', rule, tierIndex)">
                                            <Trash2 class="h-4 w-4" />
                                        </AppButton>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="flex justify-end">
                        <AppButton variant="secondary" @click="emit('add-tier', rule)">Add Tier</AppButton>
                    </div>
                </div>

                <div v-else class="space-y-4">
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <AppInput :model-value="rule.formula_config?.direct_value_labels?.value || 'Value'" label="Value Heading" @update:model-value="emit('patch-config', rule, 'direct_value_labels', { ...(rule.formula_config?.direct_value_labels || {}), value: $event })" />
                        <AppInput :model-value="rule.formula_config?.direct_value_labels?.amount || 'Premium Amount'" label="Premium Amount Heading" @update:model-value="emit('patch-config', rule, 'direct_value_labels', { ...(rule.formula_config?.direct_value_labels || {}), amount: $event })" />
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full border-collapse bg-white text-sm dark:bg-gray-900">
                            <thead class="bg-gray-100 text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                <tr>
                                    <th class="border px-3 py-2 text-left dark:border-gray-700">{{ rule.formula_config?.direct_value_labels?.value || 'Value' }}</th>
                                    <th class="border px-3 py-2 text-left dark:border-gray-700">{{ rule.formula_config?.direct_value_labels?.amount || 'Premium Amount' }}</th>
                                    <th class="border px-3 py-2 text-left dark:border-gray-700">
                                        <div class="flex items-center gap-1">
                                            <span>Type</span>
                                            <AppSelect
                                                :model-value="''"
                                                :options="amountTypeOptions"
                                                placeholder="Set all"
                                                class="w-20"
                                                @update:model-value="emit('patch-config', rule, 'direct_values', (rule.formula_config?.direct_values || []).map((item) => ({ ...item, amount_type: $event })))"
                                            />
                                        </div>
                                    </th>
                                    <th class="border px-3 py-2 text-left dark:border-gray-700">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(valueRow, valueIndex) in rule.formula_config?.direct_values || []" :key="valueIndex" class="even:bg-gray-50 dark:even:bg-gray-800/40">
                                    <td class="border p-0 dark:border-gray-700"><input :value="valueRow.value" type="text" class="w-full bg-transparent px-3 py-2 outline-none" @input="emit('patch-config', rule, 'direct_values', (rule.formula_config?.direct_values || []).map((item, index) => index === valueIndex ? { ...item, value: $event.target.value } : item))" /></td>
                                    <td class="border p-0 dark:border-gray-700"><input :value="valueRow.amount" type="text" class="w-full bg-transparent px-3 py-2 outline-none" @input="emit('patch-config', rule, 'direct_values', (rule.formula_config?.direct_values || []).map((item, index) => index === valueIndex ? { ...item, amount: $event.target.value } : item))" /></td>
                                    <td class="border p-0 dark:border-gray-700"><AppSelect :model-value="valueRow.amount_type || 'number'" :options="amountTypeOptions" @update:model-value="emit('patch-config', rule, 'direct_values', (rule.formula_config?.direct_values || []).map((item, index) => index === valueIndex ? { ...item, amount_type: $event } : item))" /></td>
                                    <td class="border p-0 text-center dark:border-gray-700">
                                        <AppButton type="button" variant="icon-danger" @click="emit('patch-config', rule, 'direct_values', (rule.formula_config?.direct_values || []).filter((_, index) => index !== valueIndex))">
                                            <Trash2 class="h-4 w-4" />
                                        </AppButton>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="flex justify-end">
                        <AppButton type="button" variant="secondary" @click="emit('patch-config', rule, 'direct_values', [...(rule.formula_config?.direct_values || []), { value: '', amount: '', amount_type: 'number' }])">Add Row</AppButton>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <AppButton class="fixed bottom-5 right-5 z-50 shadow-lg" variant="primary" :loading="saveLoading" @click="emit('save')">Save Formula</AppButton>
        </div>
    </section>
</template>
