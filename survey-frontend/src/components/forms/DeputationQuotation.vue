<template>
    <div class="space-y-6">


        <div v-if="loading" class="flex justify-center py-12">
            <Loader2 class="w-8 h-8 animate-spin text-indigo-600" />
        </div>

        <form v-else @submit.prevent="handleSubmit" class="space-y-6">
            <!-- OD TAB -->
            <div v-if="activeSubTab === 'OD'" class="space-y-6" :key="'od-section'">
                <div class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6">
                    <h4 class="text-sm font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider mb-4">
                        Workshop Details (OD)
                    </h4>

                    <!-- Quotation Form Rows OD -->
                    <div class="space-y-4 mb-8">
                        <template v-for="(qRow, index) in quotationFormRowsOd" :key="'q_od_' + qRow.id">
                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                                <div>
                                    <label
                                        class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Name
                                        of Workshop (Quotation)</label>
                                    <div class="relative">
                                        <input v-model="qRow.workshop_name" type="text" autocomplete="off"
                                            spellcheck="false" placeholder="Workshop name" :class="workshopInputClass"
                                            @focus="openWorkshopSuggestions(qRow)"
                                            @input="syncQuotationWorkshop(qRow); openWorkshopSuggestions(qRow)"
                                            @blur="closeWorkshopSuggestions(qRow)"
                                            @change="syncQuotationWorkshop(qRow)" />
                                        <div v-if="qRow._showWorkshopSuggestions && quotationWorkshopMatches(qRow.workshop_name).length"
                                            class="absolute z-20 mt-1 w-full overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-lg">
                                            <button v-for="opt in quotationWorkshopMatches(qRow.workshop_name)"
                                                :key="opt.value" type="button"
                                                class="block w-full px-3 py-2 text-left text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800"
                                                @mousedown.prevent="selectWorkshop(qRow, opt)">{{ opt.label }}</button>
                                        </div>
                                    </div>
                                    <p v-if="errors[`q_od_name_${qRow.id}`]"
                                        class="mt-1 text-xs text-red-500 dark:text-red-400">{{
                                            errors[`q_od_name_${qRow.id}`] }}</p>
                                </div>
                                <div>
                                    <label
                                        class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Location</label>
                                    <AppInput v-model="qRow.workshop_location" type="text" placeholder="Location"
                                        :error="errors[`q_od_location_${qRow.id}`]" />
                                </div>
                                <div>
                                    <label
                                        class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Quotation
                                        Amount</label>
                                    <AppInput v-model="qRow.quotation_amount" type="number" placeholder="0"
                                        :error="errors[`q_od_amount_${qRow.id}`]" />
                                </div>
                                <div>
                                    <label
                                        class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Type</label>
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1">
                                            <AppSelect v-model="qRow.workshop_type" placeholder="Select type"
                                                :options="workshopTypeOptions"
                                                :error="errors[`q_od_type_${qRow.id}`]" />
                                        </div>
                                        <AppButton v-if="index === 0" type="button" variant="success" size="sm"
                                            @click="addQuotationRowAfter('od', index)">Add More</AppButton>

                                        <AppButton v-else type="button" variant="danger" size="sm"
                                            @click="removeQuotationFormRow('od', index)">-</AppButton>

                                        <AppButton v-if="index === quotationFormRowsOd.length - 1" type="submit"
                                            variant="primary" size="sm">
                                            <Save class="w-3 h-3" /> Save
                                        </AppButton>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Invoice Form Rows OD -->
                    <div class="space-y-4 pt-4 border-t border-gray-200 dark:border-gray-800">
                        <p v-if="!hasQuotationSource('od')" class="text-sm text-amber-600 dark:text-amber-400 mb-4">
                            Please add quotation
                            first</p>
                        <template v-for="(iRow, index) in invoiceFormRowsOd" :key="'i_od_' + iRow.id">
                            <div class="grid grid-cols-1 sm:grid-cols-6 gap-4 items-end">
                                <div class="sm:col-span-2">
                                    <label
                                        class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Name
                                        of Workshop (Invoiced)</label>
                                    <AppSelect v-model="iRow.workshop_name" placeholder="Select workshop"
                                        :options="invoiceWorkshopOptionsOd" :disabled="!hasQuotationSource('od')"
                                        :error="errors[`i_od_name_${iRow.id}`]"
                                        @update:modelValue="syncInvoiceWorkshop(iRow, 'od', $event)" />
                                </div>
                                <div class="sm:col-span-1">
                                    <label
                                        class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Location</label>
                                    <AppInput v-model="iRow.workshop_location" type="text" placeholder="Location"
                                        disabled :error="errors[`i_od_location_${iRow.id}`]" />
                                </div>
                                <div class="sm:col-span-1">
                                    <label
                                        class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Invoice
                                        Amount</label>
                                    <AppInput v-model="iRow.invoice_amount" type="number" placeholder="0"
                                        :error="errors[`i_od_amount_${iRow.id}`]" />
                                </div>
                                <div class="sm:col-span-2">
                                    <div>
                                        <label
                                            class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Type</label>
                                        <div class="flex items-center gap-2">
                                            <div class="flex-1">
                                                <AppSelect v-model="iRow.workshop_type" placeholder="Select type"
                                                    :options="workshopTypeOptions" disabled
                                                    :error="errors[`i_od_type_${iRow.id}`]" />
                                            </div>
                                            <AppButton type="button"
                                                :variant="iRow.vat_pan_verified ? 'success' : 'outline'"
                                                :color="iRow.vat_pan_verified ? undefined : 'blue'" size="sm"
                                                @click="openVatPanModal(iRow, 'od')">
                                                {{ iRow.vat_pan_verified ? '✓ Check Details' : 'Verify' }}
                                            </AppButton>
                                            <AppButton v-if="index === 0" type="button" variant="success" size="sm"
                                                @click="addInvoiceRowAfter('od', index)">Add More</AppButton>

                                            <AppButton v-else type="button" variant="danger" size="sm"
                                                @click="removeInvoiceFormRow('od', index)">-</AppButton>



                                            <AppButton v-if="index === invoiceFormRowsOd.length - 1" type="submit"
                                                variant="primary" size="sm">
                                                <Save class="w-3 h-3" /> Save
                                            </AppButton>
                                        </div>

                                    </div>

                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- OD Saved Tables -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Quotations (OD)</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Total: {{ formatAmount(quotationTotalOd)
                                }}</p>
                        </div>
                        <div
                            class="rounded-lg border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 overflow-hidden">
                            <AppTable :columns="quotationColumns" :rows="quotationRowsOd" :paginate="false"
                                :show-search="false" :show-date-filter="false" :scroll="false">
                                <template #sn="{ row }">{{ snForRows(quotationRowsOd, row) }}</template>
                                <template #action="{ row }">
                                    <div class="flex items-center gap-2 justify-center">
                                        <AppButton type="button" variant="icon-primary"
                                            @click="editQuotationRow(row, 'od')">
                                            <Pencil class="w-3.5 h-3.5" />
                                        </AppButton>

                                        <AppButton type="button" variant="icon-danger" @click="deleteQuotationRow(row)">
                                            <Trash2 class="w-3.5 h-3.5" />
                                        </AppButton>
                                    </div>
                                </template>
                            </AppTable>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Invoices (OD)</h3>
                        <div
                            class="rounded-lg border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 overflow-hidden">
                            <AppTable :columns="invoiceColumns" :rows="invoiceRowsOd" :paginate="false"
                                :show-search="false" :show-date-filter="false" :scroll="false">
                                <template #sn="{ row }">{{ snForRows(invoiceRowsOd, row) }}</template>
                                <template #vat_pan_verified="{ row }">
                                    <span
                                        :class="row.vat_pan_verified ? 'text-green-600 font-semibold' : 'text-red-500'">
                                        {{ row.vat_pan_verified ? 'Yes' : 'No' }}
                                    </span>
                                </template>
                                <template #action="{ row }">
                                    <div class="flex items-center gap-2 justify-center">
                                        <AppButton type="button" variant="icon-primary"
                                            @click="editInvoiceRow(row, 'od')">
                                            <Pencil class="w-3.5 h-3.5" />
                                        </AppButton>

                                        <AppButton type="button" variant="icon-danger" @click="deleteInvoiceRow(row)">
                                            <Trash2 class="w-3.5 h-3.5" />
                                        </AppButton>
                                    </div>
                                </template>
                            </AppTable>
                        </div>
                    </div>
                </div>


            </div>

            <!-- TP TAB -->
            <div v-else class="space-y-6" :key="'tp-section'">
                <div
                    class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-900/60 px-4 py-3">
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">TP Entries</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Add one block per TP record.</p>
                    </div>
                    <button type="button" @click="createTpVehicleEntry"
                        class="flex items-center gap-2 px-4 py-2 bg-emerald-500 text-white rounded-lg text-xs font-bold hover:bg-emerald-600 transition-colors">
                        + TP Entry
                    </button>
                </div>

                <div v-if="!tpVehicleEntries.length"
                    class="rounded-xl border border-dashed border-gray-300 dark:border-gray-700 p-6 text-center text-sm text-gray-500 dark:text-gray-400">
                    No TP vehicle entries yet. Use <span class="font-semibold">+ TP Entry</span> to add one.
                </div>

                <div v-for="(entry, index) in tpVehicleEntries" :key="entry.id"
                    class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6 space-y-6">
                    <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-4">
                        <h4 class="text-sm font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider">
                            For TP ({{ tpEntryLabel(entry, index) }})
                        </h4>
                        <span class="text-xs text-gray-500 dark:text-gray-400">Vehicle entry #{{ index + 1 }}</span>
                    </div>

                    <!-- Quotation Form Rows TP -->
                    <div class="space-y-4">
                        <h5 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase">Quotations</h5>
                        <template v-for="(qRow, qIndex) in quotationFormRowsTpMap[entry.id]" :key="'q_tp_' + qRow.id">
                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                                <div>
                                    <label
                                        class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Name
                                        of Workshop (Quotation)</label>
                                    <div class="relative">
                                        <input v-model="qRow.workshop_name" type="text" autocomplete="off"
                                            spellcheck="false" placeholder="Workshop name" :class="workshopInputClass"
                                            @focus="openWorkshopSuggestions(qRow)"
                                            @input="syncQuotationWorkshop(qRow); openWorkshopSuggestions(qRow)"
                                            @blur="closeWorkshopSuggestions(qRow)"
                                            @change="syncQuotationWorkshop(qRow)" />
                                        <div v-if="qRow._showWorkshopSuggestions && quotationWorkshopMatches(qRow.workshop_name).length"
                                            class="absolute z-20 mt-1 w-full overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-lg">
                                            <button v-for="opt in quotationWorkshopMatches(qRow.workshop_name)"
                                                :key="opt.value" type="button"
                                                class="block w-full px-3 py-2 text-left text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800"
                                                @mousedown.prevent="selectWorkshop(qRow, opt)">{{ opt.label }}</button>
                                        </div>
                                    </div>
                                    <p v-if="errors[`q_tp_name_${qRow.id}`]"
                                        class="mt-1 text-xs text-red-500 dark:text-red-400">{{
                                            errors[`q_tp_name_${qRow.id}`] }}</p>
                                </div>
                                <div>
                                    <label
                                        class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Location</label>
                                    <AppInput v-model="qRow.workshop_location" type="text" placeholder="Location"
                                        :error="errors[`q_tp_location_${qRow.id}`]" />
                                </div>
                                <div>
                                    <label
                                        class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Quotation
                                        Amount</label>
                                    <AppInput v-model="qRow.quotation_amount" type="number" placeholder="0"
                                        :error="errors[`q_tp_amount_${qRow.id}`]" />
                                </div>
                                <div>
                                    <label
                                        class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Type</label>
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1">
                                            <AppSelect v-model="qRow.workshop_type" placeholder="Select type"
                                                :options="workshopTypeOptions"
                                                :error="errors[`q_tp_type_${qRow.id}`]" />
                                        </div>
                                        <AppButton v-if="qIndex === 0" type="button" variant="success" size="sm"
                                            @click="addQuotationRowAfterTp(entry.id, qIndex)">add more</AppButton>

                                        <AppButton v-else type="button" variant="danger" size="sm"
                                            @click="removeQuotationFormRowTp(entry.id, qIndex)">-</AppButton>

                                        <AppButton v-if="qIndex === quotationFormRowsTpMap[entry.id].length - 1"
                                            type="submit" variant="primary" size="sm">
                                            <Save class="w-3 h-3" /> Save
                                        </AppButton>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Invoice Form Rows TP -->
                    <div class="space-y-4 pt-4 border-t border-gray-100 dark:border-gray-800">
                        <h5 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase">Invoices</h5>
                        <p v-if="!hasQuotationSourceTp(entry.id)"
                            class="text-sm text-amber-600 dark:text-amber-400 mb-4">Please add
                            quotation first</p>
                        <template v-for="(iRow, iIndex) in invoiceFormRowsTpMap[entry.id]" :key="'i_tp_' + iRow.id">
                            <div class="grid grid-cols-1 sm:grid-cols-6 gap-4 items-end">
                                <div class="sm:col-span-2">
                                    <label
                                        class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Name
                                        of Workshop (Invoiced)</label>
                                    <AppSelect v-model="iRow.workshop_name" placeholder="Select workshop"
                                        :options="invoiceWorkshopOptionsTpMap[entry.id]"
                                        :disabled="!hasQuotationSourceTp(entry.id)"
                                        :error="errors[`i_tp_name_${iRow.id}`]"
                                        @update:modelValue="syncInvoiceWorkshopTp(entry.id, iRow, $event)" />
                                </div>
                                <div class="sm:col-span-1">
                                    <label
                                        class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Location</label>
                                    <AppInput v-model="iRow.workshop_location" type="text" placeholder="Location"
                                        disabled :error="errors[`i_tp_location_${iRow.id}`]" />
                                </div>
                                <div class="sm:col-span-1">
                                    <label
                                        class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Invoice
                                        Amount</label>
                                    <AppInput v-model="iRow.invoice_amount" type="number" placeholder="0"
                                        :error="errors[`i_tp_amount_${iRow.id}`]" />
                                </div>
                                <div class="sm:col-span-2">
                                    <div>
                                        <label
                                            class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Type</label>
                                        <div class="flex items-center gap-2">
                                            <div class="flex-1">
                                                <AppSelect v-model="iRow.workshop_type" placeholder="Select type"
                                                    :options="workshopTypeOptions" disabled
                                                    :error="errors[`i_tp_type_${iRow.id}`]" />
                                            </div>
                                            <AppButton type="button"
                                                :variant="iRow.vat_pan_verified ? 'success' : 'outline'"
                                                :color="iRow.vat_pan_verified ? undefined : 'blue'" size="sm"
                                                @click="openVatPanModal(iRow, 'tp', entry.id)">
                                                {{ iRow.vat_pan_verified ? '✓ Check Details' : 'Verify' }}
                                            </AppButton>
                                            <AppButton v-if="iIndex === 0" type="button" variant="success" size="sm"
                                                @click="addInvoiceRowAfterTp(entry.id, iIndex)">+</AppButton>

                                            <AppButton v-else type="button" variant="danger" size="sm"
                                                @click="removeInvoiceFormRowTp(entry.id, iIndex)">-</AppButton>

                                            <AppButton v-if="iIndex === invoiceFormRowsTpMap[entry.id].length - 1"
                                                type="submit" variant="primary" size="sm">
                                                <Save class="w-3 h-3" /> Save
                                            </AppButton>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- TP Saved Tables -->
                    <div
                        class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6 pt-6 border-t border-gray-100 dark:border-gray-800">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Saved Quotations</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Total: {{
                                    formatAmount(quotationTotalTpMap[entry.id] || 0) }}</p>
                            </div>
                            <div
                                class="rounded-lg border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 overflow-hidden">
                                <AppTable :columns="quotationColumns" :rows="quotationRowsTpMap[entry.id]"
                                    :paginate="false" :show-search="false" :show-date-filter="false" :scroll="false">
                                    <template #sn="{ row }">{{ snForRows(quotationRowsTpMap[entry.id], row)
                                        }}</template>
                                    <template #action="{ row }">
                                        <div class="flex items-center gap-2 justify-center">
                                            <button type="button" @click="editQuotationRow(row, 'tp', entry.id)"
                                                class="w-8 h-8 rounded-full bg-indigo-500 hover:bg-indigo-600 text-white flex items-center justify-center">
                                                <Pencil class="w-3.5 h-3.5" />
                                            </button>
                                            <button type="button" @click="deleteQuotationRow(row)"
                                                class="w-8 h-8 rounded-full bg-red-500 hover:bg-red-600 text-white flex items-center justify-center">
                                                <Trash2 class="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                    </template>
                                </AppTable>
                            </div>
                        </div>
                        <div class="space-y-2">
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Saved Invoices</h3>
                            <div
                                class="rounded-lg border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 overflow-hidden">
                                <AppTable :columns="invoiceColumns" :rows="invoiceRowsTpMap[entry.id]" :paginate="false"
                                    :show-search="false" :show-date-filter="false" :scroll="false">
                                    <template #sn="{ row }">{{ snForRows(invoiceRowsTpMap[entry.id], row) }}</template>
                                    <template #vat_pan_verified="{ row }">
                                        <span
                                            :class="row.vat_pan_verified ? 'text-green-600 font-semibold' : 'text-red-500'">
                                            {{ row.vat_pan_verified ? 'Yes' : 'No' }}
                                        </span>
                                    </template>
                                    <template #action="{ row }">
                                        <div class="flex items-center gap-2 justify-center">
                                            <button type="button" @click="editInvoiceRow(row, 'tp', entry.id)"
                                                class="w-8 h-8 rounded-full bg-indigo-500 hover:bg-indigo-600 text-white flex items-center justify-center">
                                                <Pencil class="w-3.5 h-3.5" />
                                            </button>
                                            <button type="button" @click="deleteInvoiceRow(row)"
                                                class="w-8 h-8 rounded-full bg-red-500 hover:bg-red-600 text-white flex items-center justify-center">
                                                <Trash2 class="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                    </template>
                                </AppTable>
                            </div>
                        </div>
                    </div>
                </div>


            </div>
        </form>
    </div>
    <Teleport to="body">
        <div v-if="vatPanModal.visible" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50" @click="vatPanModal.visible = false" />
            <div
                class="relative bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-800 flex flex-col w-full max-w-lg max-h-[90vh]">
                <div
                    class="shrink-0 border-b border-gray-200 dark:border-gray-800 px-6 py-4 flex items-center justify-between">
                    <h2 class="font-semibold text-base">Verify VAT/PAN — {{ vatPanModal.workshopName }}</h2>
                    <button @click="vatPanModal.visible = false" class="text-gray-400 hover:text-gray-600">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto min-h-0 px-6 py-4 space-y-4">
                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-400">VAT/PAN Number</label>
                        <div class="flex gap-2">
                            <input v-model="vatPanModal.panInput" type="text" placeholder="e.g. 117490855" maxlength="9"
                                @keyup.enter="searchVatPan"
                                class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100" />
                            <AppButton type="button" variant="primary" size="sm" :loading="vatPanModal.loading"
                                @click="searchVatPan">
                                {{ vatPanModal.loading ? 'Checking...' : 'Check on IRD' }}
                            </AppButton>
                        </div>
                    </div>
                    <p v-if="vatPanModal.loading" class="text-indigo-600 text-sm">Please wait, this might take a few
                        seconds...</p>
                    <div v-if="vatPanModal.result?.panDetails?.length"
                        class="p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg space-y-4">
                        <p class="font-medium text-green-700 dark:text-green-300">✓ PAN Found</p>

                        <!-- PAN DETAILS -->
                        <div class="space-y-2">
                            <h4 class="text-xs font-bold text-gray-600 dark:text-gray-400 uppercase">PAN Detail</h4>
                            <table class="w-full text-sm">
                                <tbody>
                                    <tr class="border-b">
                                        <td class="py-1 text-gray-600 w-1/3">PAN</td>
                                        <td class="py-1 font-semibold">{{ vatPanModal.result.panDetails[0].pan }}</td>
                                    </tr>
                                    <tr class="border-b">
                                        <td class="py-1 text-gray-600">Name (English)</td>
                                        <td class="py-1 font-semibold">{{ vatPanModal.result.panDetails[0].nameEng }}
                                        </td>
                                    </tr>
                                    <tr class="border-b">
                                        <td class="py-1 text-gray-600">Name (Nepali)</td>
                                        <td class="py-1">{{ vatPanModal.result.panDetails[0].nameNep }}</td>
                                    </tr>
                                    <tr class="border-b">
                                        <td class="py-1 text-gray-600">Address</td>
                                        <td class="py-1">{{ vatPanModal.result.panDetails[0].address }}</td>
                                    </tr>
                                    <tr class="border-b">
                                        <td class="py-1 text-gray-600">Ward</td>
                                        <td class="py-1">{{ vatPanModal.result.panDetails[0].ward }}</td>
                                    </tr>
                                    <tr class="border-b">
                                        <td class="py-1 text-gray-600">Office</td>
                                        <td class="py-1 text-xs">{{ vatPanModal.result.panDetails[0].office }}</td>
                                    </tr>
                                    <tr>
                                        <td class="py-1 text-gray-600">Registration Date</td>
                                        <td class="py-1">{{ vatPanModal.result.panDetails[0].effectiveRegistrationDate
                                            }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- BUSINESS DETAILS -->
                        <div v-if="vatPanModal.result.businessDetail?.length"
                            class="space-y-2 pt-3 border-t border-green-200 dark:border-green-700">
                            <h4 class="text-xs font-bold text-gray-600 dark:text-gray-400 uppercase">Business Details
                            </h4>
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="bg-green-100 dark:bg-green-900/30">

                                        <th class="py-1 px-2 text-left text-gray-700 dark:text-gray-300 font-semibold">
                                            Trade
                                            Name (Eng)</th>
                                        <th class="py-1 px-2 text-left text-gray-700 dark:text-gray-300 font-semibold">
                                            Trade
                                            Name (Nep)</th>
                                        <th class="py-1 px-2 text-left text-gray-700 dark:text-gray-300 font-semibold">
                                            Main
                                            Business</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(biz, idx) in vatPanModal.result.businessDetail" :key="idx"
                                        class="border-b">
                                        <td class="py-1 px-2 text-xs">{{ biz.trade_Name_Eng }}</td>
                                        <td class="py-1 px-2 text-xs">{{ biz.trade_Name_Nep }}</td>
                                        <td class="py-1 px-2 text-xs">{{ biz.main_Business === 'Y' ? '✓ Yes' : 'No' }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- REGISTRATION DETAILS -->
                        <div v-if="vatPanModal.result.panRegistrationDetail?.length"
                            class="space-y-2 pt-3 border-t border-green-200 dark:border-green-700">
                            <h4 class="text-xs font-bold text-gray-600 dark:text-gray-400 uppercase">Registration
                                Details
                            </h4>
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="bg-green-100 dark:bg-green-900/30">
                                        <th class="py-1 px-2 text-left text-gray-700 dark:text-gray-300 font-semibold">
                                            Account Type</th>
                                        <th class="py-1 px-2 text-left text-gray-700 dark:text-gray-300 font-semibold">
                                            Reg.
                                            Date</th>
                                        <th class="py-1 px-2 text-left text-gray-700 dark:text-gray-300 font-semibold">
                                            Filing Period</th>
                                        <th class="py-1 px-2 text-left text-gray-700 dark:text-gray-300 font-semibold">
                                            Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(reg, idx) in vatPanModal.result.panRegistrationDetail" :key="idx"
                                        class="border-b">
                                        <td class="py-1 px-2 text-xs">{{ reg.acctType }}</td>
                                        <td class="py-1 px-2 text-xs">{{ reg.registrationDate }}</td>
                                        <td class="py-1 px-2 text-xs">{{ reg.filing_Period }}</td>
                                        <td class="py-1 px-2 text-xs">
                                            <span
                                                :class="reg.accountStatus === 'Active' ? 'text-green-600 font-semibold' : 'text-red-500'">
                                                {{ reg.accountStatus }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- TAX CLEARANCE -->
                        <div v-if="vatPanModal.result.panTaxClearance?.length"
                            class="space-y-2 pt-3 border-t border-green-200 dark:border-green-700">
                            <h4 class="text-xs font-bold text-gray-600 dark:text-gray-400 uppercase">Tax Clearance</h4>
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="bg-green-100 dark:bg-green-900/30">
                                        <th class="py-1 px-2 text-left text-gray-700 dark:text-gray-300 font-semibold">
                                            Fiscal Year</th>
                                        <th class="py-1 px-2 text-left text-gray-700 dark:text-gray-300 font-semibold">
                                            Return Verified Date</th>
                                        <th class="py-1 px-2 text-left text-gray-700 dark:text-gray-300 font-semibold">
                                            Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(tax, idx) in vatPanModal.result.panTaxClearance" :key="idx"
                                        class="border-b">
                                        <td class="py-1 px-2 text-xs">{{ tax.fiscalYear }}</td>
                                        <td class="py-1 px-2 text-xs">{{ tax.returnVerifiedDate }}</td>
                                        <td class="py-1 px-2 text-xs">
                                            <span
                                                :class="tax.status === 'Cleared' ? 'text-green-600 font-semibold' : 'text-amber-600'">
                                                {{ tax.status }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div v-else-if="vatPanModal.error"
                        class="p-3 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg">
                        <p class="text-red-600 text-sm mb-2">⚠ {{ vatPanModal.error }}</p>
                        <a href="https://ird.gov.np/pan-search/" target="_blank"
                            class="text-sm font-medium text-indigo-600 hover:underline">🔗 Open IRD PAN Search</a>
                    </div>
                    <label
                        class="flex items-center gap-2 cursor-pointer pt-2 border-t border-gray-200 dark:border-gray-700">
                        <input id="vat_pan_checkbox" type="checkbox" v-model="vatPanModal.nameVerified"
                            class="w-4 h-4 text-indigo-600 rounded border-gray-300 cursor-pointer" />
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            VAT/PAN belongs to <strong>{{ vatPanModal.workshopName }} and latest fiscal year tax
                                cleared</strong>?
                        </span>
                    </label>
                </div>

                <div class="shrink-0 border-t border-gray-200 dark:border-gray-800 px-6 py-4 flex justify-end gap-3">
                    <button @click="vatPanModal.visible = false"
                        class="px-4 py-2 text-sm border border-gray-300 rounded-lg hover:bg-gray-50">Cancel</button>
                    <button @click="saveVatPan"
                        class="px-4 py-2 text-sm bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg">Save</button>
                </div>
            </div>
        </div>
    </Teleport>
    <AppTeleport v-model="deleteModal.visible" title="Confirm Delete" size="sm">
        <p class="text-sm text-gray-700 dark:text-gray-300">
            Are you sure you want to delete <strong>{{ deleteModal.label }}</strong>? This cannot be undone.
        </p>
        <template #footer>
            <button @click="deleteModal.visible = false"
                class="px-4 py-2 text-sm border border-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800">Cancel</button>
            <button @click="confirmDelete"
                class="px-4 py-2 text-sm bg-red-600 hover:bg-red-700 text-white rounded-lg">Delete</button>
        </template>
    </AppTeleport>
</template>

<script setup>
import { ref, reactive, onMounted, computed, watch } from 'vue'
import { Pencil, Trash2, Save, Loader2 } from 'lucide-vue-next'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppTeleport from '../ui/AppTeleport.vue'

// ─── Props ─────────────────────────────────────────────────────────────────────
const props = defineProps({
    clientId: { type: [String, Number], required: true },
    damageType: { type: String, default: 'OD' }
})
const emit = defineEmits(['saved'])

const normalizedDamageType = computed(() => String(props.damageType || '').trim().toLowerCase().replace(/\s+/g, '_'))
const showOD = computed(() => ['od', 'od_tp', 'od_&_tp'].includes(normalizedDamageType.value))
const canAccessTP = computed(() => ['tp', 'od_tp', 'od_&_tp', 'ot'].includes(normalizedDamageType.value))
const showTypeTabs = computed(() => ['od_tp', 'od_&_tp'].includes(normalizedDamageType.value))
const activeSubTab = ref(showOD.value ? 'OD' : 'TP')

watch(normalizedDamageType, (newVal) => {
    if (newVal === 'tp' && activeSubTab.value !== 'TP') {
        activeSubTab.value = 'TP'
    } else if (newVal === 'od' && activeSubTab.value !== 'OD') {
        activeSubTab.value = 'OD'
    }
})

// ─── State ─────────────────────────────────────────────────────────────────────
const loading = ref(false)
const errors = ref({})
const workshops = ref([])
const vatPanModal = ref({ visible: false, workshopName: '', panInput: '', loading: false, error: '', result: null, nameVerified: false, targetRow: null, targetType: null, targetTpId: null })
const deleteModal = ref({ visible: false, type: null, row: null, label: '' })
const workshopLoading = ref(false)

const tpVehicleEntries = ref([])

// Preserve the date fields fetched from the backend so we don't null them out
const hiddenDatesForm = reactive({
    deputation_date: '',
    document_received_date: '',
    report_submission_date: '',
    reason_of_delay: '',
    remarks: '',
})

const normalizeClaimType = (value) => {
    if (!value) return 'od'
    const v = String(value).toLowerCase()
    if (v === 'ot') return 'tp'
    if (v === 'tp') return 'tp'
    return 'od'
}
const normalizeWorkshopType = (value) => {
    const v = String(value || '').toLowerCase()
    if (v === 'authorized' || v === 'authorize') return 'authorize'
    if (v === 'local') return 'local'
    return ''
}

const snForRows = (rows, row) => rows.indexOf(row) + 1
const formatAmount = (value) => new Intl.NumberFormat('en-IN', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
}).format(Number(value || 0))

const workshopTypeOptions = [
    { label: 'Authorize', value: 'authorize' },
    { label: 'Local', value: 'local' },
]
const workshopInputClass = 'w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 transition-colors focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent px-3 py-2 text-sm placeholder:text-gray-400 dark:placeholder:text-gray-500 disabled:bg-gray-50 dark:disabled:bg-gray-900 disabled:text-gray-400 disabled:cursor-not-allowed'

const quotationColumns = [
    { key: 'sn', label: 'S.N', align: 'center', width: '60px', sortable: false },
    { key: 'workshop_name', label: 'Workshop Name', align: 'left' },
    { key: 'workshop_location', label: 'Location', align: 'left' },
    { key: 'quotation_amount', label: 'Amount', align: 'left' },
    { key: 'workshop_type', label: 'Type', align: 'left' },
    { key: 'action', label: 'Action', align: 'center', sortable: false },
]

const invoiceColumns = [
    { key: 'sn', label: 'S.N', align: 'center', width: '60px', sortable: false },
    { key: 'workshop_name', label: 'Workshop Name', align: 'left' },
    { key: 'workshop_location', label: 'Location', align: 'left' },
    { key: 'invoice_amount', label: 'Amount', align: 'left' },
    { key: 'workshop_type', label: 'Type', align: 'left' },
    { key: 'action', label: 'Action', align: 'center', sortable: false },
    { key: 'vat_pan_verified', label: 'VAT/PAN Verified', align: 'center', sortable: false },

]

// ─── Table data ───────────────────────────────────────────
const quotationRows = ref([])
const invoiceRows = ref([])

const quotationRowsOd = computed(() => quotationRows.value.filter(r => normalizeClaimType(r.claim_type) === 'od'))
const invoiceRowsOd = computed(() => invoiceRows.value.filter(r => normalizeClaimType(r.claim_type) === 'od'))

const quotationTotalOd = computed(() => quotationRowsOd.value.reduce((sum, row) => sum + (parseFloat(row.quotation_amount) || 0), 0))
const quotationRowsTpMap = computed(() => {
    const map = {}
    tpVehicleEntries.value.forEach(e => map[e.id] = [])
    quotationRows.value.forEach(r => {
        if (normalizeClaimType(r.claim_type) === 'tp' && r.tp_vehicle_particular_id) {
            if (!map[r.tp_vehicle_particular_id]) map[r.tp_vehicle_particular_id] = []
            map[r.tp_vehicle_particular_id].push(r)
        }
    })
    return map
})

const quotationTotalTpMap = computed(() => {
    const map = {}
    tpVehicleEntries.value.forEach(entry => {
        map[entry.id] = (quotationRowsTpMap.value[entry.id] || []).reduce((sum, row) => sum + (parseFloat(row.quotation_amount) || 0), 0)
    })
    return map
})

const invoiceRowsTpMap = computed(() => {
    const map = {}
    tpVehicleEntries.value.forEach(e => map[e.id] = [])
    invoiceRows.value.forEach(r => {
        if (normalizeClaimType(r.claim_type) === 'tp' && r.tp_vehicle_particular_id) {
            if (!map[r.tp_vehicle_particular_id]) map[r.tp_vehicle_particular_id] = []
            map[r.tp_vehicle_particular_id].push(r)
        }
    })
    return map
})

const workshopOptions = computed(() => workshops.value
    .map(w => ({ label: w.name, value: w.name, type: w.type, location: w.location }))
    .sort((a, b) => a.label.localeCompare(b.label)))

const findWorkshopType = (name, pool = workshopOptions.value) => {
    const match = pool.find(option => option.value.toLowerCase() === String(name || '').trim().toLowerCase())
    return match?.type || ''
}

const findWorkshopLocation = (name, pool = workshopOptions.value) => {
    const match = pool.find(option => option.value.toLowerCase() === String(name || '').trim().toLowerCase())
    return match?.location || ''
}

const quotationWorkshopMatches = (query) => {
    const q = String(query || '').trim().toLowerCase()
    const list = q ? workshopOptions.value.filter(w => w.label.toLowerCase().includes(q)) : workshopOptions.value
    return list.slice(0, 8)
}

function uniqueWorkshopOptions(rows, requireType = false) {
    const seen = new Set()
    return rows
        .filter(row => row.workshop_name && row.workshop_name.trim() && (!requireType || row.workshop_type))
        .map(row => ({
            label: row.workshop_name,
            value: row.workshop_name,
            type: row.workshop_type,
            location: row.workshop_location,
        }))
        .filter(option => {
            const key = option.value.toLowerCase()
            if (seen.has(key)) return false
            seen.add(key)
            return true
        })
}

// ─── Forms OD ──────────────────────────────────────────────────
let nextQId = 1
const makeQRow = () => ({ id: nextQId++, workshop_name: '', workshop_location: '', quotation_amount: '', workshop_type: '', _editId: null, _editIndex: null, _showWorkshopSuggestions: false })

let nextIId = 1
const makeIRow = () => ({ id: nextIId++, workshop_name: '', workshop_location: '', invoice_amount: '', workshop_type: '', vat_pan_no: '', vat_pan_verified: false, _editId: null, _editIndex: null })
const quotationFormRowsOd = ref([makeQRow()])
const invoiceFormRowsOd = ref([makeIRow()])

const invoiceWorkshopOptionsOd = computed(() => uniqueWorkshopOptions([...quotationRowsOd.value, ...quotationFormRowsOd.value], true))

const addQuotationRowAfter = (claimType, index) => {
    quotationFormRowsOd.value.splice(index + 1, 0, makeQRow())
}
const removeQuotationFormRow = (claimType, index) => {
    quotationFormRowsOd.value.splice(index, 1)
}
const hasQuotationSource = () => invoiceWorkshopOptionsOd.value.length > 0
const addInvoiceRowAfter = (claimType, index) => {
    if (!hasQuotationSource('od')) return toast.error('Please add quotation first')
    invoiceFormRowsOd.value.splice(index + 1, 0, makeIRow())
}
const removeInvoiceFormRow = (claimType, index) => {
    invoiceFormRowsOd.value.splice(index, 1)
}

// ─── Forms TP ──────────────────────────────────────────────────
const quotationFormRowsTpMap = ref({})
const invoiceFormRowsTpMap = ref({})

const initTpMaps = () => {
    tpVehicleEntries.value.forEach(entry => {
        if (!quotationFormRowsTpMap.value[entry.id]) {
            quotationFormRowsTpMap.value[entry.id] = [makeQRow()]
        }
        if (!invoiceFormRowsTpMap.value[entry.id]) {
            invoiceFormRowsTpMap.value[entry.id] = [makeIRow()]
        }
    })
}

const invoiceWorkshopOptionsTpMap = computed(() => {
    const map = {}
    tpVehicleEntries.value.forEach(e => {
        map[e.id] = uniqueWorkshopOptions([...(quotationRowsTpMap.value[e.id] || []), ...(quotationFormRowsTpMap.value[e.id] || [])], true)
    })
    return map
})

const hasQuotationSourceTp = (id) => (invoiceWorkshopOptionsTpMap.value[id] || []).length > 0

const addQuotationRowAfterTp = (id, index) => {
    quotationFormRowsTpMap.value[id].splice(index + 1, 0, makeQRow())
}
const removeQuotationFormRowTp = (id, index) => {
    quotationFormRowsTpMap.value[id].splice(index, 1)
}
const addInvoiceRowAfterTp = (id, index) => {
    if (!hasQuotationSourceTp(id)) return toast.error('Please add quotation first')
    invoiceFormRowsTpMap.value[id].splice(index + 1, 0, makeIRow())
}
const removeInvoiceFormRowTp = (id, index) => {
    invoiceFormRowsTpMap.value[id].splice(index, 1)
}

const syncQuotationWorkshop = (row) => {
    row.workshop_type = normalizeWorkshopType(findWorkshopType(row.workshop_name))
    row.workshop_location = findWorkshopLocation(row.workshop_name)
}
const openWorkshopSuggestions = (row) => { row._showWorkshopSuggestions = true }
const closeWorkshopSuggestions = (row) => { setTimeout(() => { row._showWorkshopSuggestions = false }, 120) }

const openVatPanModal = async (row, type, tpId = null) => {
    if (!row.workshop_name || !row.workshop_name.trim()) {
        toast.error('Please select a workshop first')
        return
    }
    vatPanModal.value = { visible: true, workshopName: row.workshop_name, panInput: row.vat_pan_no || '', nameVerified: row.vat_pan_verified || false, loading: false, error: '', result: null, targetRow: row, targetType: type, targetTpId: tpId }

    // If already verified, load from database instead of searching
    if (row.vat_pan_verified && row.vat_pan_no) {
        await loadSavedPanDetails(row.workshop_name)
    } else if (vatPanModal.value.panInput.trim()) {
        await searchVatPan()
    }
}
const searchVatPan = async () => {
    if (!vatPanModal.value.panInput?.trim()) { vatPanModal.value.error = 'Please enter a VAT/PAN number.'; return }
    vatPanModal.value.loading = true; vatPanModal.value.error = ''; vatPanModal.value.result = null
    try {
        const res = await api.post('/api/pan-search', { pan: vatPanModal.value.panInput.trim() })
        vatPanModal.value.result = res.data?.data || res.data
    } catch { vatPanModal.value.error = 'Could not fetch details. Please verify manually on IRD website.' }
    finally { vatPanModal.value.loading = false }
}
const loadSavedPanDetails = async (workshopName) => {
    vatPanModal.value.loading = true
    vatPanModal.value.error = ''
    try {
        const workshop = workshops.value.find(w => w.name.toLowerCase() === workshopName.trim().toLowerCase())
        if (!workshop) throw new Error('Workshop not found')

        const res = await api.get(`/api/workshop-pan/${workshop.id}`)
        if (res.data?.success) {
            vatPanModal.value.result = res.data?.data
        } else {
            vatPanModal.value.error = res.data?.message || 'Could not load saved details'
        }
    } catch (error) {
        vatPanModal.value.error = 'Failed to load saved details. ' + (error.response?.data?.message || error.message)
    } finally {
        vatPanModal.value.loading = false
    }
}
const saveVatPan = async () => {
    try {
        await api.patch(`/api/deputation-quotation/${props.clientId}/vat-pan`, {
            workshop_name: vatPanModal.value.workshopName,
            vat_pan_no: vatPanModal.value.panInput,
            vat_pan_verified: vatPanModal.value.nameVerified,
            pan_api_response: vatPanModal.value.result, // Send full API response
        })
        const row = vatPanModal.value.targetRow
        if (row) {
            row.vat_pan_no = vatPanModal.value.panInput
            row.vat_pan_verified = vatPanModal.value.nameVerified
        }

        const normalizedName = vatPanModal.value.workshopName.trim().toLowerCase()
        invoiceRows.value.forEach(r => {
            if ((r.workshop_name || '').trim().toLowerCase() === normalizedName) {
                r.vat_pan_no = vatPanModal.value.panInput
                r.vat_pan_verified = vatPanModal.value.nameVerified
            }
        })

        toast.success('VAT/PAN and details saved successfully')
        vatPanModal.value.visible = false
    } catch {
        toast.error('Failed to save VAT/PAN')
    }
}
const selectWorkshop = (row, workshop) => {
    row.workshop_name = workshop.label
    row.workshop_type = normalizeWorkshopType(workshop.type)
    row.workshop_location = workshop.location || ''
    row._showWorkshopSuggestions = false
}

const syncInvoiceWorkshop = async (row, claimType, name = row.workshop_name) => {
    const pool = invoiceWorkshopOptionsOd.value
    row.workshop_name = name
    row.workshop_type = normalizeWorkshopType(findWorkshopType(name, pool))
    row.workshop_location = findWorkshopLocation(name, pool)

    // Auto-load verified details from DB if they exist
    await loadVerifiedWorkshopDetails(name, row)
}

const loadVerifiedWorkshopDetails = async (workshopName, row) => {
    try {
        const workshop = workshops.value.find(w => w.name.toLowerCase() === workshopName.trim().toLowerCase())
        if (!workshop) return

        const res = await api.get(`/api/workshop-pan/${workshop.id}`)
        if (res.data?.success && res.data?.data) {
            row.vat_pan_no = res.data.data.panDetails?.[0]?.pan || ''
            row.vat_pan_verified = true
        }
    } catch {
        // No saved details, that's fine
    }
}
const syncInvoiceWorkshopTp = async (id, row, name = row.workshop_name) => {
    const pool = invoiceWorkshopOptionsTpMap.value[id] || []
    row.workshop_name = name
    row.workshop_type = normalizeWorkshopType(findWorkshopType(name, pool))
    row.workshop_location = findWorkshopLocation(name, pool)

    // Auto-load verified details from DB if they exist
    await loadVerifiedWorkshopDetails(name, row)
}

const tpEntryLabel = (entry) => {
    if (entry.vehicle_number) return entry.vehicle_number
    return `Unregistered`
}

// ─── Actions ──────────────────────────────────────────────────
const editQuotationRow = (row, claimType, tpId = null) => {
    const targetList = claimType === 'tp' ? quotationFormRowsTpMap.value[tpId] : quotationFormRowsOd.value
    const target = targetList[targetList.length - 1]
    target.workshop_name = row.workshop_name
    target.workshop_location = row.workshop_location || ''
    target.quotation_amount = row.quotation_amount
    target.workshop_type = row.workshop_type
    target._editId = row.id
    target._editIndex = row._globalIndex ?? quotationRows.value.indexOf(row)
}

const editInvoiceRow = (row, claimType, tpId = null) => {
    const targetList = claimType === 'tp' ? invoiceFormRowsTpMap.value[tpId] : invoiceFormRowsOd.value
    const target = targetList[targetList.length - 1]
    target.workshop_name = row.workshop_name
    target.workshop_location = row.workshop_location || ''
    target.invoice_amount = row.invoice_amount
    target.workshop_type = row.workshop_type
    target.vat_pan_no = row.vat_pan_no || ''
    target.vat_pan_verified = row.vat_pan_verified || false
    target._editId = row.id
    target._editIndex = row._globalIndex ?? invoiceRows.value.indexOf(row)
}

const deleteQuotationRow = (row) => {
    deleteModal.value = { visible: true, type: 'quotation', row, label: row.workshop_name || 'this entry' }
}
const confirmDelete = async () => {
    const { type, row } = deleteModal.value
    deleteModal.value.visible = false
    try {
        await api.delete(`/api/deputation-quotation/${props.clientId}/${type}`, { data: { entry_id: row.id } })
        await loadExistingData()
        toast.success(`${type === 'quotation' ? 'Quotation' : 'Invoice'} entry deleted successfully`)
    } catch { toast.error(`Failed to delete ${type}`) }
}
const deleteInvoiceRow = (row) => {
    deleteModal.value = { visible: true, type: 'invoice', row, label: row.workshop_name || 'this entry' }
}

// ─── TP Vehicle entries ──────────────────────────────────────────────────
const fetchTpVehicleEntries = async () => {
    const { data } = await api.get(`/api/vehicle-particulars/${props.clientId}/TP`)
    tpVehicleEntries.value = Array.isArray(data) ? data : []
    initTpMaps()
}

const createTpVehicleEntry = async () => {
    try {
        const payload = {
            entries: [
                {
                    vehicle_number: '',
                    manufactured_year: '',
                    registered_date: null,
                    owner_name: '',
                    ac: '',
                    manufacturing_company: '',
                    make_model: '',
                    chassis_no: '',
                    engine_no: '',
                    no_of_cylinders: '',
                    loading_capacity: '',
                    horsepower: '',
                    use: '',
                    condition: '',
                    regd_validity: null,
                    remarks: ''
                },
                ...tpVehicleEntries.value.map(entry => ({
                    id: entry.id,
                    vehicle_number: entry.vehicle_number || '',
                    manufactured_year: entry.manufactured_year || '',
                    registered_date: entry.registered_date ? entry.registered_date.split('T')[0] : null,
                    owner_name: entry.owner_name || '',
                    ac: entry.ac || '',
                    manufacturing_company: entry.manufacturing_company || '',
                    make_model: entry.make_model || '',
                    chassis_no: entry.chassis_no || '',
                    engine_no: entry.engine_no || '',
                    no_of_cylinders: entry.no_of_cylinders || '',
                    loading_capacity: entry.loading_capacity || '',
                    horsepower: entry.horsepower || '',
                    use: entry.use || '',
                    condition: entry.condition || '',
                    regd_validity: entry.regd_validity ? entry.regd_validity.split('T')[0] : null,
                    remarks: entry.remarks || ''
                }))
            ]
        }
        await api.post(`/api/vehicle-particulars/${props.clientId}/TP`, payload)
        toast.success('New TP entry added.')
        await fetchTpVehicleEntries()
    } catch {
        toast.error('Failed to add TP entry')
    }
}

// ─── Load Data ──────────────────────────────────────────────────────────
const loadExistingData = async () => {
    loading.value = true
    try {
        const response = await api.get(`/api/deputation-quotation/${props.clientId}`)
        if (response.data) {
            const data = response.data
            hiddenDatesForm.deputation_date = data.deputation_date || ''
            hiddenDatesForm.document_received_date = data.document_received_date || ''
            hiddenDatesForm.report_submission_date = data.report_submission_date || ''
            hiddenDatesForm.reason_of_delay = data.reason_of_delay || ''
            hiddenDatesForm.remarks = data.remarks || ''

            if (data.quotations && Array.isArray(data.quotations)) {
                quotationRows.value = data.quotations.map((q, index) => ({
                    id: q.id ?? index + 1,
                    _globalIndex: index,
                    claim_type: normalizeClaimType(q.claim_type),
                    workshop_name: q.workshop_name,
                    workshop_location: q.workshop_location || '',
                    quotation_amount: q.quotation_amount,
                    workshop_type: normalizeWorkshopType(q.workshop_type),
                    tp_vehicle_particular_id: q.tp_vehicle_particular_id || null,
                    vat_pan_no: q.vat_pan_no || '',
                    vat_pan_verified: q.vat_pan_verified || false,
                }))
            } else {
                quotationRows.value = []
            }
            if (data.invoices && Array.isArray(data.invoices)) {
                invoiceRows.value = data.invoices.map((i, index) => ({
                    id: i.id ?? index + 1,
                    _globalIndex: index,
                    claim_type: normalizeClaimType(i.claim_type),
                    workshop_name: i.workshop_name,
                    workshop_location: i.workshop_location || '',
                    invoice_amount: i.invoice_amount,
                    workshop_type: normalizeWorkshopType(i.workshop_type),
                    tp_vehicle_particular_id: i.tp_vehicle_particular_id || null,
                    vat_pan_no: i.vat_pan_no || '',
                    vat_pan_verified: i.vat_pan_verified || false,
                }))
            } else {
                invoiceRows.value = []
            }
        }
    } catch {
        quotationRows.value = []
        invoiceRows.value = []
    } finally {
        loading.value = false
    }
}

const loadWorkshops = async () => {
    workshopLoading.value = true
    try {
        const response = await api.get('/api/workshops')
        workshops.value = response.data?.data || []
    } catch {
        workshops.value = []
    } finally {
        workshopLoading.value = false
    }
}

// ─── Save Data ──────────────────────────────────────────────────────────
const handleSubmit = async () => {
    errors.value = {}
    loading.value = true

    try {
        let finalQuotations = quotationRows.value
            .filter(r => r.workshop_name && r.workshop_name.trim() && r.workshop_type)
            .map(r => ({
                claim_type: normalizeClaimType(r.claim_type),
                workshop_name: r.workshop_name,
                workshop_location: r.workshop_location,
                quotation_amount: parseFloat(r.quotation_amount) || 0,
                workshop_type: r.workshop_type,
                tp_vehicle_particular_id: r.tp_vehicle_particular_id || null
            }))

        const applyQuotation = (claimType, r, tpId = null) => {
            const payloadRow = {
                claim_type: claimType,
                workshop_name: r.workshop_name,
                workshop_location: r.workshop_location,
                quotation_amount: parseFloat(r.quotation_amount) || 0,
                workshop_type: r.workshop_type,
                tp_vehicle_particular_id: tpId
            }
            if (r._editIndex !== null && r._editIndex !== undefined) {
                if (finalQuotations[r._editIndex]) finalQuotations[r._editIndex] = payloadRow
            } else {
                finalQuotations.push(payloadRow)
            }
        }

        if (activeSubTab.value === 'OD') {
            const newQuotationsOd = quotationFormRowsOd.value.filter(r => r.workshop_name && r.workshop_name.trim() && r.workshop_type)
            newQuotationsOd.forEach(r => applyQuotation('od', r))
        } else {
            Object.keys(quotationFormRowsTpMap.value).forEach(tpId => {
                const arr = quotationFormRowsTpMap.value[tpId]
                const valid = arr.filter(r => r.workshop_name && r.workshop_name.trim() && r.workshop_type)
                valid.forEach(r => applyQuotation('tp', r, tpId))
            })
        }

        let finalInvoices = invoiceRows.value
            .filter(r => r.workshop_name && r.workshop_name.trim() && r.workshop_type)
            .map(r => ({
                claim_type: normalizeClaimType(r.claim_type),
                workshop_name: r.workshop_name,
                workshop_location: r.workshop_location,
                invoice_amount: parseFloat(r.invoice_amount) || 0,
                workshop_type: r.workshop_type,
                tp_vehicle_particular_id: r.tp_vehicle_particular_id || null
            }))

        const applyInvoice = (claimType, r, tpId = null) => {
            const pool = claimType === 'tp' ? (invoiceWorkshopOptionsTpMap.value[tpId] || []) : invoiceWorkshopOptionsOd.value
            const payloadRow = {
                claim_type: claimType,
                workshop_name: r.workshop_name.replace(/\s*\(Bill not provided\)\s*$/i, '').trim(),
                workshop_location: r.workshop_location || findWorkshopLocation(r.workshop_name, pool),
                invoice_amount: parseFloat(r.invoice_amount) || 0,
                workshop_type: r.workshop_type || findWorkshopType(r.workshop_name, pool),
                tp_vehicle_particular_id: tpId
            }
            if (r._editIndex !== null && r._editIndex !== undefined) {
                if (finalInvoices[r._editIndex]) finalInvoices[r._editIndex] = payloadRow
            } else {
                finalInvoices.push(payloadRow)
            }
        }

        if (activeSubTab.value === 'OD') {
            const newInvoicesOd = invoiceFormRowsOd.value.filter(r => r.workshop_name && r.workshop_name.trim() && r.workshop_type)
            newInvoicesOd.forEach(r => applyInvoice('od', r))
        } else {
            Object.keys(invoiceFormRowsTpMap.value).forEach(tpId => {
                const arr = invoiceFormRowsTpMap.value[tpId]
                const valid = arr.filter(r => r.workshop_name && r.workshop_name.trim() && r.workshop_type)
                valid.forEach(r => applyInvoice('tp', r, tpId))
            })
        }

        const payload = {
            ...hiddenDatesForm,
            quotations: finalQuotations,
            invoices: finalInvoices
        }
      

        const response = await api.post(`/api/deputation-quotation/${props.clientId}`, payload)
        if (response.data.message) {
            await loadExistingData()
            nextQId = 1
            nextIId = 1
            quotationFormRowsOd.value = [makeQRow()]
            invoiceFormRowsOd.value = [makeIRow()]
            initTpMaps()
            toast.success('Details saved successfully')
            emit('saved')
        }
    } catch (e) {
        const message = e?.response?.data?.message
        const validationErrors = e?.response?.data?.errors
        const firstValidationError = validationErrors
            ? Object.values(validationErrors).flat().find(Boolean)
            : null

        console.error('Failed to save deputation quotation details', e?.response?.data || e)
        toast.error(firstValidationError || message || 'Failed to save details')
    } finally {
        loading.value = false
    }
}

onMounted(async () => {
    loadWorkshops()
    await loadExistingData()
    if (canAccessTP.value) {
        await fetchTpVehicleEntries()
    }
})
const setActiveSubTab = (val) => { activeSubTab.value = val }
defineExpose({ activeSubTab, showTypeTabs, canAccessTP, setActiveSubTab })
</script>
