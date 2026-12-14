<template>
    <AppForm title="Performa Invoice Details" subtitle="Prefilled from claim, customer, survey visit, and surveyor data."
        submit-label="Save Performa Invoice" :loading="saving" :show-cancel="true" max-width="full"
        @submit="handleSubmit" @cancel="loadInvoice">
        <template #fields>
            <div class="col-span-full space-y-6">
                <!-- Client info -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 text-sm">
                    <div class="flex gap-3 py-0.5"><span class="w-36 shrink-0">Insured</span><span>:</span><span
                            class="font-medium">{{ clientInfo.insured || '—' }}</span></div>
                    <div class="flex gap-3 py-0.5"><span class="w-36 shrink-0">Insurer</span><span>:</span><span
                            class="font-medium">{{ clientInfo.insurer || '—' }}</span></div>
                    <div class="flex gap-3 py-0.5"><span class="w-36 shrink-0">Policy No.</span><span>:</span><span
                            class="font-medium">{{ clientInfo.policy_no || '—' }}</span></div>
                    <div class="flex gap-3 py-0.5"><span class="w-36 shrink-0">Claim No.</span><span>:</span><span
                            class="font-medium">{{ clientInfo.claim_no || '—' }}</span></div>

                    <div class="flex gap-3 py-0.5"><span class="w-36 shrink-0">Address</span><span>:</span><span
                            class="font-medium">{{ clientInfo.address || '—' }}</span></div>
                    <div class="flex gap-3 py-0.5"><span class="w-36 shrink-0">Survey Place</span><span>:</span><span
                            class="font-medium">{{ clientInfo.survey_place || '—' }}</span></div>
                    <div class="flex gap-3 py-0.5"><span class="w-36 shrink-0">Surveyor</span><span>:</span><span
                            class="font-medium">{{ clientInfo.surveyor || '—' }}</span></div>
                    <div class="flex gap-3 py-0.5"><span class="w-36 shrink-0">Surveyor's
                            Station</span><span>:</span><span class="font-medium">{{ clientInfo.surveyor_station || '—'
                            }}</span></div>
                </div>

                <div class="space-y-3">
                    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="w-full min-w-[1060px] text-xs text-left border-collapse">
                            <colgroup>
                                <col style="width:3rem" />
                                <col />
                                <col style="width:5rem" />
                                <col style="width:7rem" />
                                <col style="width:8rem" />
                                <col />
                                <col style="width:12rem" />
                            </colgroup>

                            <!-- ── Summary rows (no header above) ── -->
                            <tbody>
                                <!-- Row 1: cols 1-3 label | col4 gross value | col5 "Fee Payable" | cols 6-7 Report No -->
                                <tr class="bg-white dark:bg-gray-900 text-sm">
                                    <td colspan="3"
                                        class="px-3 py-2 border border-gray-200 dark:border-gray-700 font-medium">
                                        Gross Assessed Amount
                                    </td>
                                    <td
                                        class="px-3 py-2 border border-gray-200 dark:border-gray-700 text-right font-semibold">
                                        {{ money(grossQuotationAmount) }}
                                    </td>
                                    <td
                                        class="px-3 py-2 border border-gray-200 dark:border-gray-700 text-center text-gray-500 dark:text-gray-400">
                                        Fee Payable
                                    </td>
                                    <td colspan="2" class="px-3 py-2 border border-gray-200 dark:border-gray-700">
                                        <AppInput v-model="form.report_no" label="Report No."
                                            placeholder="Enter report name" />
                                    </td>
                                </tr>
                                <!-- Row 2: same col split as row 1 so left borders align -->
                                <tr class="bg-white dark:bg-gray-900 text-sm">
                                    <td colspan="3"
                                        class="px-3 py-2 border border-gray-200 dark:border-gray-700 font-medium">
                                        Applicable Fee Slab
                                    </td>
                                    <td
                                        class="px-3 py-2 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300">
                                        {{ feeSlab }}
                                    </td>
                                    <td
                                        class="px-3 py-2 border border-gray-200 dark:border-gray-700 text-right font-bold">
                                        {{ money(feePayable) }}
                                    </td>
                                    <td colspan="2" class="px-3 py-2 border border-gray-200 dark:border-gray-700">
                                        <p class="text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Invoice
                                            Type</p>
                                        <div class="flex gap-4">
                                            <label
                                                class="flex items-center gap-1.5 text-xs text-gray-700 dark:text-gray-300">
                                                <input v-model="form.invoice_type" type="radio" value="outstation"
                                                    @change="syncRows" /> Outstation
                                            </label>
                                            <label
                                                class="flex items-center gap-1.5 text-xs text-gray-700 dark:text-gray-300">
                                                <input v-model="form.invoice_type" type="radio" value="local"
                                                    @change="syncRows" /> Local
                                            </label>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>

                            <!-- ── Column header — sits BELOW summary rows ── -->
                            <tbody>
                                <tr
                                    class="bg-gray-50 dark:bg-gray-800 text-gray-500 dark:text-gray-400 uppercase font-bold border-y-2 border-gray-300 dark:border-gray-600">
                                    <td class="px-3 py-2 text-center border-r border-gray-200 dark:border-gray-700">
                                        S.No.</td>
                                    <td class="px-3 py-2 border-r border-gray-200 dark:border-gray-700">Particular</td>
                                    <td class="px-3 py-2 text-center border-r border-gray-200 dark:border-gray-700">Qty
                                    </td>
                                    <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700">Rate
                                    </td>
                                    <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700">
                                        Amount</td>
                                    <td class="px-3 py-2 border-r border-gray-200 dark:border-gray-700">Remarks</td>
                                    <td class="px-3 py-2">Bill</td>
                                </tr>
                            </tbody>

                            <!-- ── Data rows ── -->
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">

                                <!-- SECTION A -->
                                <tr class="bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                                    <td colspan="7"
                                        class="px-3 py-2 text-sm font-bold text-gray-800 dark:text-gray-200">A.
                                        Professional Fee</td>
                                </tr>

                                <tr v-for="(row, i) in sectionA" :key="'a-' + i"
                                    class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50 transition-colors">
                                    <td
                                        class="px-3 py-2 text-center text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-gray-700">
                                        {{ i + 1 }}</td>
                                    <td class="px-3 py-2 border-r border-gray-200 dark:border-gray-700">
                                        <span class="font-medium text-gray-900 dark:text-gray-100">{{ row.particular
                                            }}</span>
                                        <p v-if="row.particular === 'With Outstation (50%)'"
                                            class="mt-0.5 text-[11px] text-gray-400 dark:text-gray-500">Subheading</p>
                                    </td>
                                    <td
                                        class="px-3 py-2 border-r border-gray-200 dark:border-gray-700 whitespace-nowrap">
                                        <AppInput v-model="row.qty" type="number" size="sm"
                                            :input-class="editableInputClass('text-center')"
                                            @input="updateAmount(row)" />
                                    </td>
                                    <td
                                        class="px-3 py-2 border-r border-gray-200 dark:border-gray-700 whitespace-nowrap">
                                        <AppInput v-model="row.rate" type="number" size="sm"
                                            :readonly="row.particular === 'Photographs'"
                                            :input-class="row.particular === 'Photographs' ? readonlyInputClass('text-right') : editableInputClass('text-right')"
                                            @input="updateAmount(row)" />
                                    </td>
                                    <td
                                        class="px-3 py-2 border-r border-gray-200 dark:border-gray-700 whitespace-nowrap">
                                        <AppInput :model-value="formatMoney(row.amount)" type="text" size="sm" readonly
                                            :input-class="readonlyInputClass('text-right font-semibold text-indigo-600 dark:text-indigo-400')" />
                                    </td>
                                    <td
                                        class="px-3 py-2 border-r border-gray-200 dark:border-gray-700 whitespace-nowrap">
                                        <AppInput v-model="row.remarks" size="sm"
                                            :input-class="editableInputClass('text-left')" />
                                    </td>
                                    <td class="px-3 py-2"></td>
                                </tr>

                                <tr
                                    class="bg-gray-50 dark:bg-gray-800 font-semibold border-b-2 border-gray-300 dark:border-gray-600">
                                    <td colspan="4"
                                        class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 whitespace-nowrap">
                                        Sub Total (I)</td>
                                    <td
                                        class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 whitespace-nowrap">
                                        {{ money(subTotalA) }}</td>
                                    <td colspan="2"></td>
                                </tr>

                                <!-- SECTION B -->
                                <tr class="bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                                    <td colspan="7"
                                        class="px-3 py-2 text-sm font-bold text-gray-800 dark:text-gray-200">B. Site
                                        &amp; Other Expenditure</td>
                                </tr>

                                <tr v-for="(row, i) in sectionB" :key="'b-' + i"
                                    class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50 transition-colors">
                                    <td
                                        class="px-3 py-2 text-center text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-gray-700">
                                        {{ i + 1 }}</td>
                                    <td
                                        class="px-3 py-2 border-r border-gray-200 dark:border-gray-700 font-medium text-gray-900 dark:text-gray-100">
                                        <div v-if="row.particular === 'Flight (KTM-SIMARA-KTM)'"
                                            class="flex items-center gap-1.5">
                                            <span
                                                class="shrink-0 text-gray-500 dark:text-gray-400 font-semibold">Flight</span>
                                            <AppInput v-model="row.detail" size="sm" placeholder="e.g. KTM-SIMARA-KTM"
                                                :input-class="editableInputClass('text-left')" />
                                        </div>
                                        <div v-else-if="row.particular === 'By Road Travel'"
                                            class="flex items-center gap-1.5">
                                            <span
                                                class="shrink-0 text-gray-500 dark:text-gray-400 font-semibold">Road</span>
                                            <AppInput v-model="row.detail" size="sm"
                                                placeholder="e.g. Kathmandu to Birgunj"
                                                :input-class="editableInputClass('text-left')" />
                                        </div>
                                        <span v-else-if="row.locked_particular">{{ row.particular }}</span>
                                        <AppInput v-else v-model="row.particular" size="sm"
                                            :input-class="editableInputClass('text-left font-medium')" />
                                    </td>
                                    <td
                                        class="px-3 py-2 border-r border-gray-200 dark:border-gray-700 whitespace-nowrap">
                                        <AppInput v-model="row.qty" type="number" size="sm"
                                            :input-class="editableInputClass('text-center')"
                                            @input="updateAmount(row)" />
                                    </td>
                                    <td
                                        class="px-3 py-2 border-r border-gray-200 dark:border-gray-700 whitespace-nowrap">
                                        <AppInput v-model="row.rate" type="number" size="sm"
                                            :readonly="row.particular === 'Photographs'"
                                            :input-class="row.particular === 'Photographs' ? readonlyInputClass('text-right') : editableInputClass('text-right')"
                                            @input="updateAmount(row)" />
                                    </td>
                                    <td
                                        class="px-3 py-2 border-r border-gray-200 dark:border-gray-700 whitespace-nowrap">
                                        <AppInput :model-value="formatMoney(row.amount)" type="text" size="sm" readonly
                                            :input-class="readonlyInputClass('text-right font-semibold text-indigo-600 dark:text-indigo-400')" />
                                    </td>
                                    <td
                                        class="px-3 py-2 border-r border-gray-200 dark:border-gray-700 whitespace-nowrap">
                                        <AppInput v-model="row.remarks" size="sm"
                                            :input-class="editableInputClass('text-left')" />
                                    </td>
                                    <td class="px-3 py-2">
                                        <div v-if="isBillRow(row)" class="space-y-1">
                                            <AppInput type="file" accept=".pdf,image/*" multiple size="sm"
                                                :input-class="editableInputClass('text-left')"
                                                @change="handleBillChange(row, $event)" />
                                            <button v-if="row.bills?.length" type="button"
                                                class="block text-[11px] text-indigo-600 dark:text-indigo-400 hover:underline text-left underline-offset-2"
                                                @click="openBillList(row)">
                                                See files ({{ row.bills.length }})
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <tr
                                    class="bg-gray-50 dark:bg-gray-800 font-semibold border-b-2 border-gray-300 dark:border-gray-600">
                                    <td colspan="4"
                                        class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 whitespace-nowrap">
                                        Sub Total (II)</td>
                                    <td
                                        class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 whitespace-nowrap">
                                        {{ money(subTotalB) }}</td>
                                    <td colspan="2"></td>
                                </tr>

                                <!-- Totals -->
                                <tr class="bg-gray-50 dark:bg-gray-800 font-semibold">
                                    <td colspan="4"
                                        class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 whitespace-nowrap">
                                        Total</td>
                                    <td
                                        class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 whitespace-nowrap">
                                        {{ money(totalBeforeVat) }}</td>
                                    <td colspan="2"></td>
                                </tr>
                                <tr class="bg-gray-50 dark:bg-gray-800 font-semibold">
                                    <td colspan="4"
                                        class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 whitespace-nowrap">
                                        VAT {{ vatRate }}%</td>
                                    <td
                                        class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 whitespace-nowrap">
                                        {{ money(vatAmount) }}</td>
                                    <td colspan="2"></td>
                                </tr>
                                <tr class="bg-indigo-50 dark:bg-indigo-900/10 font-bold">
                                    <td colspan="4"
                                        class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 whitespace-nowrap">
                                        Net Payable Survey Fee</td>
                                    <td
                                        class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 whitespace-nowrap text-indigo-700 dark:text-indigo-300">
                                        {{ money(feePayable) }}</td>
                                    <td colspan="2"></td>
                                </tr>

                            </tbody>
                        </table>
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <button type="button" class="text-sm font-medium text-indigo-600" @click="addRow">+ Add
                            Row</button>
                        <button type="button" class="text-sm font-medium text-red-600" @click="resetRows">Reset
                            Rows</button>
                    </div>

                    <AppInput v-model="form.remarks" type="textarea" label="Remarks" :rows="3"
                        placeholder="Extra remarks" />
                </div>
            </div>
        </template>


        <AppTeleport v-model="showBillModal" :title="selectedBill?.name || 'Uploaded Bills'" size="xl">
            <div class="space-y-4">
                <div v-if="selectedBillRow" class="space-y-3">
                    <div v-if="selectedBill" class="space-y-2">
                        <img v-if="isImageBill(selectedBill)" :src="selectedBill?.data"
                            class="max-w-full max-h-[50vh] mx-auto object-contain rounded-lg border border-gray-200 dark:border-gray-700" />
                        <iframe v-else :src="selectedBill?.data"
                            class="w-full h-[50vh] rounded-lg border border-gray-200 dark:border-gray-700"></iframe>
                    </div>
                    <div class="space-y-2">
                        <div v-for="(file, idx) in selectedBillRow.bills" :key="file.name + idx"
                            class="flex items-center justify-between gap-3 rounded-md border border-gray-200 dark:border-gray-700 px-3 py-2">
                            <button type="button"
                                class="text-sm text-indigo-600 dark:text-indigo-400 underline underline-offset-2 truncate text-left"
                                @click="previewBill(file)">{{ file.name }}</button>
                            <button type="button" class="text-sm text-red-600"
                                @click="removeBill(selectedBillRow, idx)">Delete</button>
                        </div>
                    </div>
                </div>
                <p v-else class="text-sm text-gray-500">No preview available.</p>
            </div>
        </AppTeleport>

    </AppForm>

    <AppTeleport v-model="showBillModal" :title="selectedBill?.name || 'Uploaded Bills'" size="xl">
        <div class="space-y-4">
            <div v-if="selectedBillRow" class="space-y-3">
                <div v-if="selectedBill" class="space-y-2">
                    <img v-if="isImageBill(selectedBill)" :src="selectedBill?.data"
                        class="max-w-full max-h-[50vh] mx-auto object-contain rounded-lg border border-gray-200 dark:border-gray-700" />
                    <iframe v-else :src="selectedBill?.data"
                        class="w-full h-[50vh] rounded-lg border border-gray-200 dark:border-gray-700"></iframe>
                </div>
                <div class="space-y-2">
                    <div v-for="(file, idx) in selectedBillRow.bills" :key="file.name + idx"
                        class="flex items-center justify-between gap-3 rounded-md border border-gray-200 dark:border-gray-700 px-3 py-2">
                        <button type="button"
                            class="text-sm text-indigo-600 dark:text-indigo-400 underline underline-offset-2 truncate text-left"
                            @click="previewBill(file)">{{ file.name }}</button>
                        <button type="button" class="text-sm text-red-600"
                            @click="removeBill(selectedBillRow, idx)">Delete</button>
                    </div>
                </div>
            </div>
            <p v-else class="text-sm text-gray-500">No preview available.</p>
        </div>
    </AppTeleport>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch, nextTick } from 'vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'
import AppForm from '@/components/ui/AppForm.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'

const props = defineProps({ clientId: { type: [String, Number], required: true } })
const emit = defineEmits(['saved'])

const saving = ref(false)
const clientInfo = ref({})
const rowsLocked = ref(true)
const showBillModal = ref(false)
const selectedBillRow = ref(null)
const selectedBill = ref(null)
const surveyorRegistrationType = ref('pan')
const isLoading = ref(false)

const form = reactive({
    invoice_type: 'outstation',
    report_no: '',
    subtotal: '', vat_amount: '', total: '', fee_payable: '',
    items: [],
    remarks: '',
})

// ── Row factory ──────────────────────────────────────────────────────────────
// `detail` holds the user-editable suffix for Flight / Road rows
const blankRow = (particular = '', locked_particular = false) => ({
    particular,
    locked_particular,
    qty: '',
    rate: particular === 'Photographs' ? 25 : '',
    amount: '',
    remarks: '',
    detail: '',        // ← user-typed detail for Flight / Road
    bill_name: '',
    bill_data: '',
    bills: [],
})

const defaults = (type = 'outstation') =>
    type === 'local'
        ? [
            blankRow('Professional Fee (Location)', true),
            blankRow('By Road Travel'),
            blankRow('Photographs', true),
            blankRow('DSA'),
        ]
        : [
            blankRow('Professional Fee (Outstation)', true),
            blankRow('With Outstation (50%)', true),
            blankRow('Flight (KTM-SIMARA-KTM)', true),
            blankRow('By Road Travel'),
            blankRow('Photographs', true),
            blankRow('Hotel Cost'),
            blankRow('DSA'),
        ]

// ── Computed sections ────────────────────────────────────────────────────────
const SECTION_A_KEYS = ['Professional Fee (Outstation)', 'Professional Fee (Location)', 'With Outstation (50%)']

const sectionA = computed(() => form.items.filter(r => SECTION_A_KEYS.includes(r.particular)))
const sectionB = computed(() => form.items.filter(r => !SECTION_A_KEYS.includes(r.particular)))

const subTotalA = computed(() => sectionA.value.reduce((s, r) => s + (parseFloat(r.amount) || 0), 0))
const subTotalB = computed(() => sectionB.value.reduce((s, r) => s + (parseFloat(r.amount) || 0), 0))
const totalBeforeVat = computed(() => subTotalA.value + subTotalB.value)
const grossAssessedAmount = computed(() => totalBeforeVat.value)
const vatRate = computed(() => surveyorRegistrationType.value === 'vat' ? 13 : 0)
const vatAmount = computed(() => totalBeforeVat.value * (vatRate.value / 100))
const netPayable = computed(() => totalBeforeVat.value + vatAmount.value)
const feePayable = computed(() => parseFloat(form.fee_payable) || 0)
const grossQuotationAmount = computed(() => parseFloat(form.gross_assessed_amount) || grossAssessedAmount.value)
const feeSlab = computed(() => form.fee_slab || '—')

// ── Formatting helpers ───────────────────────────────────────────────────────
const money = (v) => (parseFloat(v) || 0).toFixed(2)
const formatMoney = (v) => (parseFloat(v) || 0).toFixed(2)

const editableInputClass = (align = 'text-left') => [
    'bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-md px-2 py-1',
    'focus:outline-none focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500',
    'text-xs text-gray-900 dark:text-gray-100 w-full',
    align,
    'appearance-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none',
].join(' ')

const readonlyInputClass = (align = 'text-left') =>
    `bg-gray-100 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-md px-2 py-1 text-xs w-full ${align}`

// ── Row normalisation ────────────────────────────────────────────────────────
const LOCKED_NAMES = [
    'Professional Fee (Outstation)',
    'Professional Fee (Location)',
    'With Outstation (50%)',
    'Flight (KTM-SIMARA-KTM)',
    'Photographs',
]

const normalizeRows = (items = [], type = 'outstation') => {
    const source = items.length ? items : defaults(type)
    return source.map((row) => ({
        ...blankRow(row.particular, LOCKED_NAMES.includes(row.particular)),
        ...row,
        locked_particular: LOCKED_NAMES.includes(row.particular),
        bills: Array.isArray(row.bills) ? row.bills : (row.bill_name ? [{
            name: row.bill_name,
            type: row.bill_type || '',
            data: row.bill_data || '',
        }] : []),
    }))
}

// ── API ──────────────────────────────────────────────────────────────────────
const loadInvoice = async () => {
    isLoading.value = true
    try {
        const [{ data }, { data: enclosureData }] = await Promise.all([
            api.get(`/api/performa-invoice/${props.clientId}`),
            api.get(`/api/enclosure/${props.clientId}`).catch(() => ({ data: {} }))
        ])
        const items = normalizeRows(data.items, data.invoice_type)
        
        // Sync number of pictures from enclosure
        const photosRow = items.find(r => r.particular === 'Photographs')
        if (photosRow) {
            photosRow.rate = 25
            if (enclosureData?.number_of_pictures !== undefined && enclosureData?.number_of_pictures !== null && enclosureData?.number_of_pictures !== '') {
                photosRow.qty = enclosureData.number_of_pictures
            }
            updateAmount(photosRow)
        }
        
        Object.assign(form, data, { items })
        clientInfo.value = data.client_info || {}
        surveyorRegistrationType.value = data.registration_type || 'pan'
        rowsLocked.value = true
    } catch (error) {
        console.error('Failed to load invoice', error)
    } finally {
        await nextTick()
        isLoading.value = false
    }
}

const syncRows = () => {
    const currentItems = Array.isArray(form.items) ? form.items : []
    const defaultsForType = defaults(form.invoice_type)

    const preservedRows = defaultsForType.map((defaultRow) => {
        const existingRow = currentItems.find((row) => row.particular === defaultRow.particular)
        if (!existingRow) return { ...defaultRow }

        const normalized = normalizeRows([existingRow], form.invoice_type)[0]
        return {
            ...normalized,
            qty: existingRow.qty ?? normalized.qty,
            rate: existingRow.rate ?? normalized.rate,
            amount: existingRow.amount ?? normalized.amount,
            remarks: existingRow.remarks ?? normalized.remarks,
            detail: existingRow.detail ?? normalized.detail,
            bills: Array.isArray(existingRow.bills) ? existingRow.bills : normalized.bills,
        }
    })

    const customRows = currentItems.filter(
        (row) => !defaultsForType.some((defaultRow) => defaultRow.particular === row.particular)
    )

    form.items = [
        ...preservedRows,
        ...customRows.map((row) => ({
            ...blankRow(row.particular, false),
            ...row,
            locked_particular: false,
            bills: Array.isArray(row.bills) ? row.bills : [],
        })),
    ]
    rowsLocked.value = true
}

const resetRows = () => syncRows()

const addRow = () => {
    rowsLocked.value = false
    form.items.push(blankRow())
}


// ── Bill helpers ─────────────────────────────────────────────────────────────
const isBillRow = (row) => ['Flight (KTM-SIMARA-KTM)', 'By Road Travel', 'Hotel Cost'].includes(row.particular)
const isImageBill = (item) => String(item?.data || '').startsWith('data:image/')
const openBillList = (row) => { selectedBillRow.value = row; showBillModal.value = true; selectedBill.value = null }
const previewBill = (item) => { selectedBill.value = item }
const removeBill = (row, index) => {
    const removed = row.bills[index]
    row.bills.splice(index, 1)
    if (selectedBill.value === removed) selectedBill.value = null
}

// ── Amount calculation ───────────────────────────────────────────────────────
const calcAmount = (qty, rate) => ((parseFloat(qty) || 0) * (parseFloat(rate) || 0)).toFixed(2)
const updateAmount = (row) => { row.amount = calcAmount(row.qty, row.rate) }

const handleBillChange = (row, event) => {
    const files = Array.from(event?.target?.files || [])
    if (!files.length) return
    files.forEach((file) => {
        const reader = new FileReader()
        reader.onload = () => {
            row.bills.push({ name: file.name, type: file.type, data: String(reader.result || '') })
        }
        reader.readAsDataURL(file)
    })
    event.target.value = ''
}

// ── Watchers ─────────────────────────────────────────────────────────────────
watch(() => form.invoice_type, () => {
    if (isLoading.value) return
    if (rowsLocked.value) syncRows()
})

watch(() => feePayable.value, (newVal) => {
    const profFeeRow = form.items.find(r => r.particular === 'Professional Fee (Outstation)')
    if (profFeeRow) {
        profFeeRow.rate = newVal
        updateAmount(profFeeRow)
    }
})

// ── Submit ────────────────────────────────────────────────────────────────────
const handleSubmit = async () => {
    saving.value = true
    try {
        await api.post(`/api/performa-invoice/${props.clientId}`, {
            ...form,
            subtotal: totalBeforeVat.value,
            vat_amount: vatAmount.value,
            total: netPayable.value,
        })
        
        // Sync to enclosure
        const photosRow = form.items.find(r => r.particular === 'Photographs')
        if (photosRow && photosRow.qty) {
            const enclosurePayload = new FormData()
            enclosurePayload.append('number_of_pictures', photosRow.qty)
            await api.post(`/api/enclosure/${props.clientId}`, enclosurePayload, {
                headers: { 'Content-Type': 'multipart/form-data' },
            }).catch(() => {})
        }
        
        toast.success('Performa invoice saved')
        await loadInvoice()
        emit('saved')
    } catch {
        toast.error('Failed to save invoice')
    } finally {
        saving.value = false
    }
}

onMounted(loadInvoice)
</script>
