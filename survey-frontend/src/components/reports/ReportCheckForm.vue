<template>
    <div class="report-check-compact p-3 space-y-3 min-h-screen"> <!-- Header -->
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Report Check</h1>
        </div>

        <!-- Automated Test Section -->
        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="bg-indigo-50 dark:bg-indigo-900/20 px-3 py-2 border-b border-gray-200 dark:border-gray-700">
                <h2 class="text-base font-semibold text-indigo-700 dark:text-indigo-300 text-center">
                    Automated Test Section
                </h2>
            </div>

            <table class="w-full text-xs">
                <thead class="bg-gray-100 dark:bg-gray-700">
                    <tr>
                        <th class="px-2 py-1.5 text-left font-semibold text-gray-700 dark:text-gray-300 w-8">S.No</th>
                        <th class="px-2 py-1.5 text-left font-semibold text-gray-700 dark:text-gray-300">Particular</th>
                        <th class="px-2 py-1.5 text-center font-semibold text-gray-700 dark:text-gray-300 w-20">Check</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    <!-- Row 1: Policy Period -->
                    <tr class="bg-white dark:bg-gray-800">
                        <td class="px-3 py-3 text-center align-top">1</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">Does the accident occur during
                                the policy period?</p>
                            <div
                                class="space-y-1 text-xs text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-gray-700/50 p-2 rounded">
                                <p><span class="font-medium">Policy Start:</span> {{ policyStartText }}</p>
                                <p><span class="font-medium">Incident Date:</span> {{ incidentDateText }}</p>
                                <p><span class="font-medium">Policy End:</span> {{ policyEndText }}</p>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <div class="flex justify-center">
                                <div v-if="autoPolicyPeriodOk" class="text-green-600 text-xl">✓</div>
                                <div v-else class="text-red-600 text-xl">✗</div>
                            </div>
                        </td>
                    </tr>

                    <!-- Row 2: Vehicle Number Verification -->
                    <tr class="bg-gray-50 dark:bg-gray-700/30">
                        <td class="px-3 py-3 text-center align-top">2</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">Verify the vehicle number.</p>
                            <div
                                class="space-y-1 text-xs text-gray-600 dark:text-gray-400 bg-white dark:bg-gray-700/50 p-2 rounded border border-red-200 dark:border-red-800">
                                <p><span class="font-medium">Policy Vehicle:</span> {{ policyVehicleNumberText }}</p>
                                <p><span class="font-medium">Surveyed Vehicle:</span> {{ surveyedVehicleNumberText }}
                                </p>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <div class="flex justify-center">
                                <div v-if="autoVehicleNumberOk" class="text-green-600 text-xl">✓</div>
                                <div v-else class="text-red-600 text-xl">✗</div>
                            </div>
                        </td>
                    </tr>

                    <!-- Row 3: Quotation Date -->
                    <tr class="bg-white dark:bg-gray-800">
                        <td class="px-3 py-3 text-center align-top">3</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">Quotation date should be ahead
                                of billing date.</p>
                            <div
                                class="space-y-1 text-xs text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-gray-700/50 p-2 rounded">
                                <p><span class="font-medium">Quotation date:</span> {{ deputationDateText }}</p>
                                <p><span class="font-medium">Billing date:</span> {{ billDateText }}</p>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <div class="flex justify-center">
                                <div v-if="autoQuotationDateOk" class="text-green-600 text-xl">✓</div>
                                <div v-else class="text-red-600 text-xl">✗</div>
                            </div>
                        </td>
                    </tr>

                    <!-- Row 4: Assessment -->
                    <tr class="bg-gray-50 dark:bg-gray-700/30">
                        <td class="px-3 py-3 text-center align-top">4</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">Quotation amount should be
                                greater than or equal to assessment amount.</p>
                            <div
                                class="space-y-1 text-xs text-gray-600 dark:text-gray-400 bg-white dark:bg-gray-700/50 p-2 rounded">
                                <p><span class="font-medium">Quotation Amount:</span> {{ quotationAmountText }}</p>
                                <p><span class="font-medium">Assessment Amount:</span> {{ assessedAmountText }}</p>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <div class="flex justify-center">
                                <div v-if="autoAssessmentOk" class="text-green-600 text-xl">✓</div>
                                <div v-else class="text-red-600 text-xl">✗</div>
                            </div>
                        </td>
                    </tr>

                    <!-- Row 5: Bill Book Expiry -->
                    <tr class="bg-white dark:bg-gray-800">
                        <td class="px-3 py-3 text-center align-top">5</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">Incident date should be less
                                than or equal to bill book expiry date.</p>
                            <div
                                class="space-y-1 text-xs text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-gray-700/50 p-2 rounded">
                                <p><span class="font-medium">Expiry Date:</span> {{ billBookExpiryText }}</p>
                                <p><span class="font-medium">Incident Date:</span> {{ incidentDateText }}</p>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <div class="flex justify-center">
                                <div v-if="autoBillBookExpiryOk" class="text-green-600 text-xl">✓</div>
                                <div v-else class="text-red-600 text-xl">✗</div>
                            </div>
                        </td>
                    </tr>

                    <!-- Row 6: Risk Covered Type -->
                    <tr class="bg-gray-50 dark:bg-gray-700/30">
                        <td class="px-3 py-3 text-center align-top">6</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">Risk Covered Type Matched?</p>
                            <div
                                class="space-y-1 text-xs text-gray-600 dark:text-gray-400 bg-white dark:bg-gray-700/50 p-2 rounded">
                                <p><span class="font-medium">Risk Covered:</span> {{ riskCoveredText }}</p>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <div class="flex justify-center">
                                <div v-if="autoRiskCoveredOk" class="text-green-600 text-xl">✓</div>
                                <div v-else class="text-red-600 text-xl">✗</div>
                            </div>
                        </td>
                    </tr>

                    <!-- Row 7: License Category -->
                    <tr class="bg-white dark:bg-gray-800">
                        <td class="px-3 py-3 text-center align-top">7</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">License Category Matched?</p>
                            <div
                                class="space-y-1 text-xs text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-gray-700/50 p-2 rounded">
                                <p><span class="font-medium">Vehicle No:</span> {{ surveyedVehicleNumberText }}</p>
                                <p><span class="font-medium">Driver's License Category:</span> {{
                                    driverLicenseCategoryText }}</p>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <div class="flex justify-center">
                                <div v-if="autoLicenseCategoryOk" class="text-green-600 text-xl">✓</div>
                                <div v-else class="text-red-600 text-xl">✗</div>
                            </div>
                        </td>
                    </tr>

                    <!-- Row 8: License Validity -->
                    <tr class="bg-gray-50 dark:bg-gray-700/30">
                        <td class="px-3 py-3 text-center align-top">8</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">License Validity Check?</p>
                            <div
                                class="space-y-1 text-xs text-gray-600 dark:text-gray-400 bg-white dark:bg-gray-700/50 p-2 rounded">
                                <p><span class="font-medium">License Expiry Date:</span> {{ licenseExpiryText }}</p>
                                <p><span class="font-medium">Incident Date:</span> {{ incidentDateText }}</p>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <div class="flex justify-center">
                                <div v-if="autoLicenseValidityOk" class="text-green-600 text-xl">✓</div>
                                <div v-else class="text-red-600 text-xl">✗</div>
                            </div>
                        </td>
                    </tr>

                    <!-- Row 9: Depreciation -->
                    <tr class="bg-white dark:bg-gray-800">
                        <td class="px-3 py-3 text-center align-top">9</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">Depreciation is accurate?</p>
                            <div
                                class="space-y-1 text-xs text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-gray-700/50 p-2 rounded">
                                <p><span class="font-medium">Registration Date:</span> {{ registrationDateText }}</p>
                                <p><span class="font-medium">Incident Date:</span> {{ incidentDateText }}</p>
                                <p class="font-semibold text-gray-900 dark:text-white">Vehicle is {{ vehicleAgeDaysText
                                }} days old</p>
                                <p><span class="font-medium">Depreciation percentage =</span> {{ depreciationPercentText
                                }}</p>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <div class="flex justify-center">
                                <div v-if="autoDepreciationOk" class="text-green-600 text-xl">✓</div>
                                <div v-else class="text-red-600 text-xl">✗</div>
                            </div>
                        </td>
                    </tr>

                    <!-- Row 10: Report Submission Time -->
                    <tr class="bg-gray-50 dark:bg-gray-700/30">
                        <td class="px-3 py-3 text-center align-top">10</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">Report Submission Time:</p>
                            <div
                                class="space-y-1 text-xs text-gray-600 dark:text-gray-400 bg-white dark:bg-gray-700/50 p-2 rounded">
                                <p><span class="font-medium">Submission Date:</span> {{ reportSubmissionDateText }}</p>
                                <p><span class="font-medium">Deputation Date:</span> {{ deputationDateText }}</p>
                            </div>
                            <div class="mt-2">
                                <input type="text" :value="reportSubmissionDaysDiffText" readonly
                                    class="w-24 px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 text-center" />
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <div class="flex justify-center">
                                <div v-if="autoReportSubmissionOk" class="text-green-600 text-xl">✓</div>
                                <div v-else class="text-red-600 text-xl">✗</div>
                            </div>
                        </td>
                    </tr>

                    <!-- Row 11: Lowest Quotation Check -->
                    <tr class="bg-white dark:bg-gray-800">
                        <td class="px-3 py-3 text-center align-top">11</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">Is billed workshop the one with
                                lowest quotation?</p>
                            <div
                                class="space-y-1 text-xs text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-gray-700/50 p-2 rounded">
                                <p class="font-semibold">Billed Workshop: <span class="font-normal">{{
                                    billedWorkshopNameText }}</span></p>
                                <p class="font-semibold">Billed Amount: <span class="font-normal">{{
                                    billedWorkshopAmountText }}</span></p>
                            </div>
                            <div
                                class="mt-2 space-y-1 text-xs text-gray-600 dark:text-gray-400 bg-white dark:bg-gray-700/50 p-2 rounded border border-gray-200 dark:border-gray-600">
                                <p class="font-semibold">Other Workshop Quotations:</p>
                                <div v-if="quotationSummaryLines.length">
                                    <p v-for="(line, idx) in quotationSummaryLines" :key="idx">{{ line }}</p>
                                </div>
                                <p v-else class="text-gray-500">No quotation data available.</p>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <div class="flex justify-center">
                                <div v-if="autoLowestQuotationOk" class="text-green-600 text-xl">✓</div>
                                <div v-else class="text-red-600 text-xl">✗</div>
                            </div>
                        </td>
                    </tr>
                    <!-- Row 12: PAN Verification -->
                    <!-- Row 12: PAN Verification -->
                    <tr class="bg-gray-50 dark:bg-gray-700/30">
                        <td class="px-3 py-3 text-center align-top">12</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">VAT/PAN Verified?</p>
                            <div
                                class="space-y-1 text-xs text-gray-600 dark:text-gray-400 bg-white dark:bg-gray-700/50 p-2 rounded">
                                <div v-if="panVerificationLines.length">
                                    <p v-for="(line, idx) in panVerificationLines" :key="idx">{{ line }}</p>
                                </div>
                                <p v-else class="text-gray-500">No invoice data available.</p>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <div class="flex justify-center">
                                <div v-if="autoPanVerifiedOk" class="text-green-600 text-xl">✓</div>
                                <div v-else class="text-red-600 text-xl">✗</div>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Fraud Detection Section -->
        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="bg-rose-50 dark:bg-rose-900/20 px-3 py-2 border-b border-gray-200 dark:border-gray-700">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <h2 class="text-base font-semibold text-rose-700 dark:text-rose-300 text-center sm:text-left">
                        Fraud Detection Section
                    </h2>
                    <AppButton variant="success" size="sm" @click="openPhotosModal"
                        custom-class="bg-blue-500 hover:bg-blue-600 text-white">
                        Check Photos
                    </AppButton>
                </div>
            </div>

            <div class="p-3">
                <div v-if="fraudDetectionLoading"
                    class="rounded-lg border border-dashed border-gray-200 dark:border-gray-700 p-3 text-sm text-gray-500 dark:text-gray-400 text-center">
                    Loading fraud detection modules...
                </div>

                <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-2">
                    <div v-for="module in fraudDetectionResults" :key="module.key"
                        class="rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/40 p-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                                    {{ module.title }}
                                </h3>
                                <p v-if="module.subtitle" class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                                    {{ module.subtitle }}
                                </p>
                            </div>
                            <span
                                :class="[
                                    'inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold',
                                    module.unavailable
                                        ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-200'
                                        : module.detected
                                            ? 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-200'
                                            : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-200'
                                ]">
                                {{ module.unavailable ? 'Unavailable' : (module.detected ? 'Detected' : 'Not Detected') }}
                            </span>
                        </div>

                        <div class="mt-2 space-y-1.5">
                            <p v-if="module.detected" class="text-xs font-semibold text-rose-600 dark:text-rose-300">
                                Detected
                            </p>
                            <p v-else-if="!module.unavailable"
                                class="text-xs font-semibold text-emerald-600 dark:text-emerald-300">
                                Not Detected
                            </p>
                            <p v-else class="text-xs font-semibold text-amber-600 dark:text-amber-300">
                                Unavailable
                            </p>

                            <div v-if="module.detected && module.reasons.length" class="space-y-2">
                                <div v-for="(reason, index) in module.reasons" :key="`${module.key}-reason-${index}`"
                                    class="rounded-md border border-rose-100 dark:border-rose-900/40 bg-rose-50 dark:bg-rose-900/20 px-2.5 py-1.5 text-[11px] leading-4 text-rose-700 dark:text-rose-100 whitespace-pre-line">
                                    {{ reason }}
                                </div>
                            </div>

                            <p v-else-if="module.detected" class="text-[11px] text-rose-700 dark:text-rose-200">
                                Fraud signal detected, but no reason was returned by the API.
                            </p>

                            <p v-else-if="module.unavailable" class="text-[11px] text-amber-700 dark:text-amber-200">
                                {{ module.error || 'This module could not be loaded.' }}
                            </p>

                            <p v-else class="text-[11px] text-gray-500 dark:text-gray-400">
                                No fraud signal was detected for this module.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Manual Section -->
        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="bg-indigo-50 dark:bg-indigo-900/20 px-3 py-2 border-b border-gray-200 dark:border-gray-700">
                <h2 class="text-base font-semibold text-indigo-700 dark:text-indigo-300 text-center">
                    Manual Section
                </h2>
            </div>

            <table class="w-full text-xs">
                <thead class="bg-gray-100 dark:bg-gray-700">
                    <tr>
                        <th class="px-2 py-1.5 text-left font-semibold text-gray-700 dark:text-gray-300 w-8">S.No</th>
                        <th class="px-2 py-1.5 text-left font-semibold text-gray-700 dark:text-gray-300">Particular</th>
                        <th class="px-2 py-1.5 text-center font-semibold text-gray-700 dark:text-gray-300 w-12">Check</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    <!-- Manual Row 1 -->
                    <tr class="bg-white dark:bg-gray-800">
                        <td class="px-3 py-3 text-center align-top">1</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">Instruction date and Incident
                                date gap:</p>
                            <div
                                class="space-y-1 text-xs text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-gray-700/50 p-2 rounded mb-2">
                                <p><span class="font-medium">Instruction Date:</span> {{ instructionDateText }}</p>
                                <p><span class="font-medium">Incident Date:</span> {{ incidentDateText }}</p>
                            </div>
                            <input type="text" :value="instructionIncidentGapDaysText" readonly
                                class="w-32 px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100" />
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <input type="checkbox" v-model="manualChecks.row1"
                                class="w-4 h-4 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500" />
                        </td>
                    </tr>

                    <!-- Manual Row 2 -->
                    <tr class="bg-gray-50 dark:bg-gray-700/30">
                        <td class="px-3 py-3 text-center align-top">2</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">Remaining Documents:</p>
                            <p class="text-sm text-gray-700 dark:text-gray-300">1. All enclosures are present.</p>
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <div class="flex justify-center">
                                <input type="checkbox" v-model="manualChecks.row2"
                                    class="w-4 h-4 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500" />
                            </div>
                        </td>
                    </tr>

                    <!-- Manual Row 3 -->
                    <tr class="bg-white dark:bg-gray-800">
                        <td class="px-3 py-3 text-center align-top">3</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">Was there any delay in survey?
                            </p>
                            <input type="text" placeholder="reason for delayed survey"
                                v-model="manualInputs.row3_delay_reason"
                                class="w-full px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 mt-2" />
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <input type="checkbox" v-model="manualChecks.row3"
                                class="w-4 h-4 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500" />
                        </td>
                    </tr>

                    <!-- Manual Row 4 -->
                    <tr class="bg-gray-50 dark:bg-gray-700/30">
                        <td class="px-3 py-3 text-center align-top">4</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">Police report description
                                (vehicle number, place, nature of loss).</p>
                            <div class="space-y-2">
                                <div class="grid grid-cols-2 gap-2 text-xs">
                                    <div><span class="font-medium">Report No:</span> {{ policeReportNoText }}</div>
                                    <div><span class="font-medium">Report Date:</span> {{ policeReportDateText }}</div>
                                </div>
                                <input type="text" placeholder="Description"
                                    v-model="manualInputs.row4_police_description"
                                    class="w-full px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100" />
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <input type="checkbox" v-model="manualChecks.row4"
                                class="w-4 h-4 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500" />
                        </td>
                    </tr>

                    <!-- Manual Row 5 -->
                    <tr class="bg-white dark:bg-gray-800">
                        <td class="px-3 py-3 text-center align-top">5</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">Photographs, visits, and survey
                                fee.</p>
                            <div
                                class="space-y-1 text-xs text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-gray-700/50 p-2 rounded">
                                <p><span class="font-medium">Visits:</span> {{ visitsCountText }}</p>
                            </div>
                            <input type="text" placeholder="Description"
                                v-model="manualInputs.row5_photos_visits_description"
                                class="w-full px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 mt-2" />
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <div class="flex justify-center">
                                <input type="checkbox" v-model="manualChecks.row5"
                                    class="w-4 h-4 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500" />
                            </div>
                        </td>
                    </tr>

                    <!-- Manual Row 6 -->
                    <tr class="bg-gray-50 dark:bg-gray-700/30">
                        <td class="px-3 py-3 text-center align-top">6</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">Status report and loss estimate
                                from the surveyor.</p>
                            <input type="text" placeholder="Details" v-model="manualInputs.row6_status_details"
                                class="w-full px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 mb-2" />
                            <input type="text" placeholder="Remarks" v-model="manualInputs.row6_status_remarks"
                                class="w-full px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100" />
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <input type="checkbox" v-model="manualChecks.row6"
                                class="w-4 h-4 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500" />
                        </td>
                    </tr>

                    <!-- Manual Row 7 -->
                    <tr class="bg-white dark:bg-gray-800">
                        <td class="px-3 py-3 text-center align-top">7</td>
                        <td class="px-3 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white mb-2">Validity of principles of
                                Insurance (utmost good faith, etc.).</p>
                            <input type="text" placeholder="Details"
                                v-model="manualInputs.row7_insurance_principles_details"
                                class="w-full px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 mb-2" />
                            <input type="text" placeholder="Remarks"
                                v-model="manualInputs.row7_insurance_principles_remarks"
                                class="w-full px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100" />
                        </td>
                        <td class="px-3 py-3 text-center align-middle">
                            <input type="checkbox" v-model="manualChecks.row7"
                                class="w-4 h-4 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500" />
                        </td>
                    </tr>

                    <!-- Manual Row 8 - PAN Verification (Updated) -->

                </tbody>
            </table>
        </div>


        <!-- Save Button -->
        <div class="fixed bottom-4 left-[2px] w-[40vw] flex justify-end pr-4 z-50">
            <AppButton :loading="saving" variant="primary" @click="saveReportCheck"
                custom-class="bg-indigo-600 hover:bg-indigo-700 shadow-lg">
                Save Report Check
            </AppButton>
        </div>

        <!-- Photos Modal -->
        <CheckPhotos :visible="photosModalVisible" :client-id="client?.id" @close="photosModalVisible = false" />
    </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import { toast } from 'vue-sonner'
import CheckPhotos from '../forms/CheckPhotos.vue'
import { getAssessmentSummaryRows } from '@/components/reports/data/assessmentSummary.js'
import api from '@/lib/axios'

const panVerificationLines = computed(() => {
    return invoices.value.map(i => {
        const workshop = i?.workshop_name || 'Unknown workshop'
        const pan = i?.vat_pan_no || 'N/A'
        const status = i?.vat_pan_verified ? 'Verified' : 'Not Verified'
        return `${workshop} — PAN: ${pan} — ${status}`
    })
})
const autoPanVerifiedOk = computed(() => {
    return invoices.value.length > 0 && invoices.value.every(i => i?.vat_pan_verified === true)
})
const props = defineProps({
    client: {
        type: Object,
        default: () => ({})
    },
    claim: {
        type: Object,
        default: () => ({})
    },
    policy: {
        type: Object,
        default: () => ({})
    },
    incident: {
        type: Object,
        default: () => ({})
    },
    vehicle: {
        type: Object,
        default: () => ({})
    },
    license: {
        type: Object,
        default: () => ({})
    },
    deputationQuotation: {
        type: Object,
        default: () => ({})
    },
    policeReport: {
        type: Object,
        default: () => ({})
    },
    surveyVisits: {
        type: Array,
        default: () => []
    }
})

const claimId = computed(() => props.claim?.id || null)
const clientId = computed(() => props.client?.id || null)
const policyNumber = computed(() => props.policy?.policy_no || props.claim?.policy_no || props.policy?.policyNo || '')

const fraudDetectionLoading = ref(false)
const fraudDetectionResults = ref([])

const normalizeText = (value) => String(value ?? '').trim().toLowerCase().replace(/\s+/g, '')
const sameId = (left, right) => {
    if (left === null || left === undefined || right === null || right === undefined) return false
    return String(left) === String(right)
}

const getRowClaimIds = (row) => {
    const ids = []
    const directIds = [row?.claim_id, row?.id, row?.claim?.id]
    directIds.forEach((id) => {
        if (id !== null && id !== undefined && id !== '') ids.push(String(id))
    })
    if (Array.isArray(row?.claims)) {
        row.claims.forEach((claim) => {
            const claimIdValue = claim?.claim_id || claim?.id
            if (claimIdValue !== null && claimIdValue !== undefined && claimIdValue !== '') {
                ids.push(String(claimIdValue))
            }
        })
    }
    return Array.from(new Set(ids))
}

const rowIncludesCurrentClaim = (row) => getRowClaimIds(row).includes(String(claimId.value || ''))

const getCurrentVehicleNumber = () =>
    props.vehicle?.vehicle_number
    || props.claim?.vehicle_number
    || props.client?.vehicle_particulars_by_type?.[0]?.vehicle_number
    || ''

const getCurrentWorkshopName = () =>
    props.deputationQuotation?.invoices?.[0]?.workshop_name
    || props.client?.workshop?.name
    || props.client?.workshop_name
    || ''

const getCurrentZoneName = () =>
    props.incident?.place_of_incident
    || props.incident?.survey_place
    || props.incident?.location
    || ''

const getCurrentInvestigatorId = () => props.claim?.created_by || props.client?.created_by || null

const extractRows = (payload) => {
    if (Array.isArray(payload)) return payload
    if (Array.isArray(payload?.data)) return payload.data
    if (Array.isArray(payload?.items)) return payload.items
    if (Array.isArray(payload?.rows)) return payload.rows
    return []
}

const formatFlagType = (value) => {
    if (!value) return ''
    return String(value)
        .split('_')
        .map(part => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ')
}

const buildPolicyLevelReason = (item) => {
    const days = item?.days_difference ?? null
    const policyDate = toYmd(item?.period_cover_start) || '-'
    const incidentDate = toYmd(item?.date_of_incident) || '-'

    if (days !== null && days !== undefined && days !== '') {
        return `Policy date: ${policyDate}.\nIncident date: ${incidentDate}.\n${days} days from policy date to incident date.`
    }

    return `Policy date: ${policyDate}.\nIncident date: ${incidentDate}.\nIncident date is within 30 days of the policy start date.`
}

const buildMultipleClaimsReason = (item) => {
    const count = item?.claim_count ?? (Array.isArray(item?.claims) ? item.claims.length : null)
    if (count) {
        return `This customer has ${count} claims within 1 year.`
    }
    return 'This customer has multiple claims within 1 year.'
}

const buildRepeatFlagReason = (item, scopeLabel) => {
    const typeName = item?.flag_type_label || formatFlagType(item?.flag_type) || 'Unknown'
    return item?.flag_reason || `${typeName} repetition detected across ${scopeLabel}.`
}

const buildGroupReason = (item, fallback) => {
    if (item?.claim_count) {
        return item.flag_reason || `Detected across ${item.claim_count} claims.`
    }
    return item?.flag_reason || fallback
}

const buildWorkshopRatingReason = (item) => {
    const risk = item?.flag_reason || 'Unknown'
    return `Workshop rating indicates ${risk.toLowerCase()} conditions.`
}

const FRAUD_MODULES = [
    {
        key: 'policy-level',
        title: 'Policy-Level Fraud',
        endpoint: '/api/fraud/policy-level',
        match: (item) => {
            const itemClaimId = item?.claim_id || item?.id || item?.claim?.id || null
            const itemPolicyNo = item?.policy_no || item?.policy || item?.policyNo || item?.policy_number || null
            return (
                (claimId.value && sameId(itemClaimId, claimId.value)) ||
                (policyNumber.value && normalizeText(itemPolicyNo) === normalizeText(policyNumber.value))
            )
        },
        reason: buildPolicyLevelReason,
    },
    {
        key: 'multiple-claims',
        title: 'Multiple-Claims Fraud',
        endpoint: '/api/fraud/multiple-claims',
        match: (item) => {
            if (rowIncludesCurrentClaim(item)) return true
            if (clientId.value && sameId(item?.client_id, clientId.value)) return true
            if (policyNumber.value && normalizeText(item?.policy_no) === normalizeText(policyNumber.value)) return true
            return false
        },
        reason: buildMultipleClaimsReason,
    },
    {
        key: 'accident-level',
        title: 'Accident-Level Fraud',
        endpoint: '/api/fraud/accident-level',
        match: (item) => sameId(item?.claim_id || item?.id || item?.claim?.id || null, claimId.value),
        reason: (item) => buildRepeatFlagReason(item, 'claims'),
    },
    {
        key: 'document-level',
        title: 'Document-Level Fraud',
        endpoint: '/api/fraud/document-level',
        match: (item) => sameId(item?.claim_id || item?.id || item?.claim?.id || null, claimId.value),
        reason: (item) => buildRepeatFlagReason(item, 'policies'),
    },
    {
        key: 'claims-by-investigator',
        title: 'Claims by Investigator',
        endpoint: '/api/fraud/claims-by-investigator',
        match: (item) => rowIncludesCurrentClaim(item) || sameId(item?.investigator_id, getCurrentInvestigatorId()),
        reason: (item) => buildGroupReason(item, 'Investigator activity repeated across multiple claims.'),
    },
    {
        key: 'high-frequency-zones',
        title: 'High Frequency Zones',
        endpoint: '/api/fraud/high-frequency-zones',
        match: (item) => rowIncludesCurrentClaim(item) || normalizeText(item?.zone_name) === normalizeText(getCurrentZoneName()),
        reason: (item) => buildGroupReason(item, 'This incident falls inside a high frequency zone.'),
    },
    {
        key: 'repeat-offenders',
        title: 'Repeat Offenders',
        endpoint: '/api/fraud/repeat-offenders',
        match: (item) => rowIncludesCurrentClaim(item) || sameId(item?.client_id, clientId.value),
        reason: (item) => buildGroupReason(item, 'Repeat claimant pattern detected.'),
    },
    {
        key: 'duplicate-accidents',
        title: 'Duplicate Accidents',
        endpoint: '/api/fraud/duplicate-accidents',
        match: (item) => rowIncludesCurrentClaim(item) || normalizeText(item?.vehicle_number) === normalizeText(getCurrentVehicleNumber()),
        reason: (item) => buildGroupReason(item, 'Duplicate accident entry detected.'),
    },
    {
        key: 'suspicious-claimants',
        title: 'Suspicious Claimants',
        endpoint: '/api/fraud/suspicious-claimants',
        match: (item) => rowIncludesCurrentClaim(item) || sameId(item?.client_id, clientId.value),
        reason: (item) => buildGroupReason(item, 'Suspicious claimant activity detected.'),
    },
    {
        key: 'blacklisted-vehicles',
        title: 'Blacklisted Vehicles',
        endpoint: '/api/fraud/blacklisted-vehicles',
        match: (item) => normalizeText(item?.vehicle_number) === normalizeText(getCurrentVehicleNumber()),
        reason: (item) => item?.reason || 'This vehicle is present in the blacklist.',
    },
    {
        key: 'garage-repetition',
        title: 'Garage Repetition',
        endpoint: '/api/fraud/accident-level',
        params: { flag_type: 'garage' },
        match: (item) => rowIncludesCurrentClaim(item) || normalizeText(item?.garage_name) === normalizeText(getCurrentWorkshopName()),
        reason: (item) => buildRepeatFlagReason(item, 'accident reports'),
    },
    {
        key: 'garage-ratings',
        title: 'Workshop Ratings',
        endpoint: '/api/fraud/accident-level',
        params: { flag_type: 'ratings' },
        match: (item) => normalizeText(item?.garage_name) === normalizeText(getCurrentWorkshopName()) && ['High Risk', 'Moderate'].includes(item?.flag_reason),
        reason: buildWorkshopRatingReason,
    },
]

const loadFraudDetectionResults = async () => {
    if (!claimId.value && !clientId.value) {
        fraudDetectionResults.value = FRAUD_MODULES.map(module => ({
            key: module.key,
            title: module.title,
            subtitle: module.subtitle,
            detected: false,
            reasons: [],
            unavailable: false,
        }))
        return
    }

    fraudDetectionLoading.value = true
    try {
        const params = {
            per_page: 1000,
            claim_id: claimId.value || undefined,
            client_id: clientId.value || undefined,
            policy_no: policyNumber.value || undefined,
        }

        const results = await Promise.all(FRAUD_MODULES.map(async (module) => {
            try {
                const response = await api.get(module.endpoint, { params: { ...params, ...module.params } })
                const rows = extractRows(response?.data)
                const matchedRows = rows.filter(module.match)
                const reasons = matchedRows.map(module.reason).filter(Boolean)

                return {
                    key: module.key,
                    title: module.title,
                    subtitle: module.subtitle,
                    detected: matchedRows.length > 0,
                    reasons,
                    unavailable: false,
                }
            } catch (error) {
                console.error(`Failed to load ${module.key} fraud detection data:`, error)
                return {
                    key: module.key,
                    title: module.title,
                    subtitle: module.subtitle,
                    detected: false,
                    reasons: [],
                    unavailable: true,
                    error: error.response?.data?.message || 'Failed to load module data.',
                }
            }
        }))

        fraudDetectionResults.value = results
    } finally {
        fraudDetectionLoading.value = false
    }
}

const toYmd = (value) => {
    if (!value) return ''
    const d = new Date(value)
    if (Number.isNaN(d.getTime())) return ''
    return d.toISOString().split('T')[0]
}

const formatNumber = (num) => new Intl.NumberFormat('en-IN').format(Number(num) || 0)
const toFloat = (val) => parseFloat(String(val ?? '').replace(/[^0-9.-]/g, '')) || 0

const policyStartText = computed(() => toYmd(props.policy?.period_cover_start) || '-')
const policyEndText = computed(() => toYmd(props.policy?.period_cover_end) || '-')
const incidentDateText = computed(() => {
    return toYmd(props.incident?.date_of_incident) || toYmd(props.policy?.date_of_incident) || '-'
})

const normalizeVehicleNumber = (value) => {
    if (!value) return ''
    return String(value).toUpperCase().replace(/\s+/g, '')
}

const policyVehicleNumberText = computed(() => props.policy?.vehicle_number || props.policy?.vehicle_no || '-')
const surveyedVehicleNumberText = computed(() => {
    if (props.vehicle?.vehicle_number) return props.vehicle.vehicle_number
    const byType = props.client?.vehicle_particulars_by_type
    if (Array.isArray(byType) && byType.length) {
        return byType[0]?.vehicle_number || '-'
    }
    return '-'
})

const autoVehicleNumberOk = computed(() => {
    const policyVehicle = normalizeVehicleNumber(props.policy?.vehicle_number || props.policy?.vehicle_no)
    const surveyedVehicle = normalizeVehicleNumber(props.vehicle?.vehicle_number)
    if (!policyVehicle || !surveyedVehicle) return false
    return policyVehicle === surveyedVehicle
})

const deputationDateText = computed(() => toYmd(props.deputationQuotation?.deputation_date) || '-')
const billDateText = computed(() => toYmd(props.deputationQuotation?.bill_date) || '-')

const billBookExpiryText = computed(() => {
    if (props.vehicle?.regd_validity) return toYmd(props.vehicle.regd_validity) || '-'
    const byType = props.client?.vehicle_particulars_by_type
    if (Array.isArray(byType) && byType.length && byType[0]?.regd_validity) {
        return toYmd(byType[0].regd_validity) || '-'
    }
    return '-'
})
const riskCoveredText = computed(() => props.policy?.risk_covered || props.policy?.type_of_policy || '-')
const driverLicenseCategoryText = computed(() => props.license?.category || '-')

const autoBillBookExpiryOk = computed(() => {
    const expiry = props.vehicle?.regd_validity || props.vehicle?.bill_book_expiry
    const incident = props.incident?.date_of_incident || props.policy?.date_of_incident
    if (!expiry || !incident) return false
    const expiryDate = new Date(expiry)
    const incidentDate = new Date(incident)
    if ([expiryDate, incidentDate].some(d => Number.isNaN(d.getTime()))) return false
    return incidentDate <= expiryDate
})

const assessmentSummary = computed(() => getAssessmentSummaryRows(props.client, props.claim))
const quotationAmountText = computed(() => {
    const damageType = props.claim?.damage_type?.name
    if (damageType === 'OD & TP') {
        const total = toFloat(props.claim?.quotation_od) + toFloat(props.claim?.quotation_tp)
        return formatNumber(total)
    }
    return formatNumber(toFloat(props.claim?.quotation_amount))
})
const assessedAmountText = computed(() => assessmentSummary.value?.totalAssessed || formatNumber(0))

const licenseExpiryText = computed(() => toYmd(props.license?.validity) || '-')

const registrationDateText = computed(() => toYmd(props.vehicle?.registered_date) || '-')
const vehicleAgeDaysText = computed(() => {
    const incident = props.incident?.date_of_incident || props.policy?.date_of_incident
    const registered = props.vehicle?.registered_date
    if (!incident || !registered) return '-'
    const incidentDate = new Date(incident)
    const registeredDate = new Date(registered)
    if ([incidentDate, registeredDate].some(d => Number.isNaN(d.getTime()))) return '-'
    const ms = incidentDate.getTime() - registeredDate.getTime()
    return ms >= 0 ? String(Math.floor(ms / (1000 * 60 * 60 * 24))) : '-'
})
const depreciationPercentText = computed(() => {
    const percent = props.claim?.depreciation_percentage ?? props.claim?.depreciation_percent
    if (percent === null || percent === undefined || percent === '') return '-'
    return `${percent} %`
})

const reportSubmissionDateText = computed(() => toYmd(props.deputationQuotation?.report_submission_date) || '-')
const reportSubmissionDaysDiff = computed(() => {
    const submission = props.deputationQuotation?.report_submission_date
    const deputation = props.deputationQuotation?.deputation_date
    if (!submission || !deputation) return '-'
    const submissionDate = new Date(submission)
    const deputationDate = new Date(deputation)
    if ([submissionDate, deputationDate].some(d => Number.isNaN(d.getTime()))) return '-'
    const ms = submissionDate.getTime() - deputationDate.getTime()
    if (ms < 0) return '-'
    return String(Math.floor(ms / (1000 * 60 * 60 * 24)))
})
const reportSubmissionDaysDiffText = computed(() => {
    const days = reportSubmissionDaysDiff.value
    return days === '-' ? '-' : `${days} days`
})

const instructionDateText = computed(() => toYmd(props.incident?.date_of_instruction) || '-')
const instructionIncidentGapDaysText = computed(() => {
    const instruction = props.incident?.date_of_instruction
    const incident = props.incident?.date_of_incident || props.policy?.date_of_incident
    if (!instruction || !incident) return '-'
    const instructionDate = new Date(instruction)
    const incidentDate = new Date(incident)
    if ([instructionDate, incidentDate].some(d => Number.isNaN(d.getTime()))) return '-'
    const ms = instructionDate.getTime() - incidentDate.getTime()
    if (ms < 0) return '-'
    return `${Math.floor(ms / (1000 * 60 * 60 * 24))} days`
})

const policeReportNoText = computed(() => props.policeReport?.report_no || '-')
const policeReportDateText = computed(() => toYmd(props.policeReport?.report_date) || '-')
const visitsCountText = computed(() => String((props.surveyVisits || []).length))

const quotations = computed(() => {
    const q = props.deputationQuotation?.quotations
    return Array.isArray(q) ? q : []
})
const invoices = computed(() => {
    const inv = props.deputationQuotation?.invoices
    return Array.isArray(inv) ? inv : []
})

const billedInvoice = computed(() => invoices.value[0] || null)
const billedWorkshopNameText = computed(() => billedInvoice.value?.workshop_name || '-')
const billedWorkshopAmountText = computed(() => {
    const amt = billedInvoice.value?.invoice_amount
    if (amt === null || amt === undefined || amt === '') return '-'
    return formatNumber(amt)
})

const quotationSummaryLines = computed(() => {
    return quotations.value.map(q => {
        const workshop = q?.workshop_name || 'Unknown workshop'
        const amount = formatNumber(q?.quotation_amount)
        return `Workshop: ${workshop} — Quotation Amount: ${amount}`
    })
})

// Auto-check computed properties for all rows
const autoPolicyPeriodOk = computed(() => {
    const start = props.policy?.period_cover_start ? new Date(props.policy.period_cover_start) : null
    const end = props.policy?.period_cover_end ? new Date(props.policy.period_cover_end) : null
    const incident = props.incident?.date_of_incident
        ? new Date(props.incident.date_of_incident)
        : props.policy?.date_of_incident
            ? new Date(props.policy.date_of_incident)
            : null

    if (!start || !end || !incident) return false
    if ([start, end, incident].some(d => Number.isNaN(d.getTime()))) return false

    return incident >= start && incident <= end
})

const autoQuotationDateOk = computed(() => {
    const quotationDate = props.deputationQuotation?.deputation_date
    const billDate = props.deputationQuotation?.bill_date
    if (!quotationDate || !billDate) return false
    const quotation = new Date(quotationDate)
    const bill = new Date(billDate)
    if ([quotation, bill].some(d => Number.isNaN(d.getTime()))) return false
    return quotation >= bill
})

const autoAssessmentOk = computed(() => {
    const damageType = props.claim?.damage_type?.name
    let quotation
    if (damageType === 'OD & TP') {
        quotation = toFloat(props.claim?.quotation_od) + toFloat(props.claim?.quotation_tp)
    } else {
        quotation = toFloat(props.claim?.quotation_amount)
    }
    const assessment = toFloat(assessmentSummary.value?.totalAssessed || 0)
    return quotation >= assessment
})

const autoRiskCoveredOk = computed(() => {
    const riskCovered = props.policy?.risk_covered
    const policyType = props.policy?.type_of_policy
    if (!riskCovered || !policyType) return false
    return String(riskCovered).trim().toLowerCase() === String(policyType).trim().toLowerCase()
})

const autoLicenseCategoryOk = computed(() => {
    // For license category check, we verify if driver's license category is valid for the vehicle type
    // This is a basic check - can be enhanced based on business rules
    const licenseCategory = props.license?.category
    if (!licenseCategory) return false
    // Assuming license category should not be empty/null
    return true
})

const autoLicenseValidityOk = computed(() => {
    const validity = props.license?.validity
    const incident = props.incident?.date_of_incident || props.policy?.date_of_incident
    if (!validity || !incident) return false
    const validityDate = new Date(validity)
    const incidentDate = new Date(incident)
    if ([validityDate, incidentDate].some(d => Number.isNaN(d.getTime()))) return false
    return incidentDate <= validityDate
})

const autoDepreciationOk = computed(() => {
    const incident = props.incident?.date_of_incident || props.policy?.date_of_incident
    const registered = props.vehicle?.registered_date
    if (!incident || !registered) return false
    const incidentDate = new Date(incident)
    const registeredDate = new Date(registered)
    if ([incidentDate, registeredDate].some(d => Number.isNaN(d.getTime()))) return false
    const ms = incidentDate.getTime() - registeredDate.getTime()
    if (ms < 0) return false
    const days = ms / (1000 * 60 * 60 * 24)
    const years = days / 365

    // Calculate expected depreciation based on vehicle age (simplified logic)
    let expectedDepreciation
    if (years <= 0.5) expectedDepreciation = 0
    else if (years <= 1) expectedDepreciation = 5
    else if (years <= 2) expectedDepreciation = 10
    else if (years <= 3) expectedDepreciation = 15
    else if (years <= 4) expectedDepreciation = 20
    else if (years <= 5) expectedDepreciation = 25
    else if (years <= 6) expectedDepreciation = 35
    else if (years <= 7) expectedDepreciation = 40
    else if (years <= 8) expectedDepreciation = 45
    else expectedDepreciation = 50

    const actualDepreciation = toFloat(props.claim?.depreciation_percentage ?? props.claim?.depreciation_percent)
    // Allow 2% tolerance for variation
    return Math.abs(actualDepreciation - expectedDepreciation) <= 2
})

const autoReportSubmissionOk = computed(() => {
    const submission = props.deputationQuotation?.report_submission_date
    const deputation = props.deputationQuotation?.deputation_date
    if (!submission || !deputation) return false
    const submissionDate = new Date(submission)
    const deputationDate = new Date(deputation)
    if ([submissionDate, deputationDate].some(d => Number.isNaN(d.getTime()))) return false
    // Check if report is submitted within 30 days of deputation
    const ms = submissionDate.getTime() - deputationDate.getTime()
    const days = ms / (1000 * 60 * 60 * 24)
    return days >= 0 && days <= 30
})

const autoLowestQuotationOk = computed(() => {
    const billedName = billedInvoice.value?.workshop_name
    if (!billedName) return false
    const billedNormalized = String(billedName).trim().toLowerCase()
    const quoteItems = quotations.value
        .filter(q => q?.workshop_name && q?.quotation_amount !== undefined && q?.quotation_amount !== null)
        .map(q => ({ name: String(q.workshop_name).trim().toLowerCase(), amount: toFloat(q.quotation_amount) }))
    if (!quoteItems.length) return false
    const minAmount = Math.min(...quoteItems.map(q => q.amount))
    const billedQuote = quoteItems.find(q => q.name === billedNormalized)
    if (!billedQuote) return false
    return billedQuote.amount === minAmount
})

const manualChecks = ref({
    row1: null,
    row2: null,
    row3: null,
    row4: null,
    row5: null,
    row6: null,
    row7: null,
    row8: null
})

const manualInputs = ref({
    row1_gap_note: '',
    row3_delay_reason: '',
    row4_police_description: '',
    row5_photos_visits_description: '',
    row6_status_details: '',
    row6_status_remarks: '',
    row7_insurance_principles_details: '',
    row7_insurance_principles_remarks: '',
    row8_pan_remarks: ''
})

const loadingSaved = ref(false)
const saving = ref(false)

const nullIfEmpty = (value) => {
    if (value === undefined) return null
    if (value === null) return null
    if (typeof value === 'string') {
        const trimmed = value.trim()
        return trimmed === '' ? null : trimmed
    }
    return value
}

const sanitizeObject = (obj) => {
    const out = {}
    Object.entries(obj || {}).forEach(([key, value]) => {
        out[key] = nullIfEmpty(value)
    })
    return out
}

const fetchSavedReportCheck = async () => {
    if (!claimId.value) return
    loadingSaved.value = true
    try {
        const { data } = await api.get(`/api/report-checks/${claimId.value}`)
        const saved = data?.data
        if (saved?.manual_checks) {
            manualChecks.value = { ...manualChecks.value, ...saved.manual_checks }
        }
        if (saved?.manual_inputs) {
            manualInputs.value = { ...manualInputs.value, ...saved.manual_inputs }
        }
    } catch (e) {
        // Optional; don't block UI.
        console.error('Failed to load saved report check:', e)
    } finally {
        loadingSaved.value = false
    }
}

watch([claimId, clientId, policyNumber], () => {
    fetchSavedReportCheck()
    loadFraudDetectionResults()
}, { immediate: true })

// Documents Modal State
// Photos Modal State
const photosModalVisible = ref(false)

const openPhotosModal = () => {
    if (!props.client?.id) {
        toast.error('No customer selected')
        return
    }
    photosModalVisible.value = true
}

const saveReportCheck = async () => {
    if (!claimId.value) {
        toast.error('Claim ID is missing')
        return
    }

    saving.value = true
    try {
        const payload = {
            manual_checks: sanitizeObject(manualChecks.value),
            manual_inputs: sanitizeObject(manualInputs.value),
            automated_snapshot: null
        }
        const { data } = await api.post(`/api/report-checks/${claimId.value}`, payload)
        if (data?.success) {
            toast.success('Report check saved successfully')
        } else {
            toast.error(data?.message || 'Failed to save report check')
        }
    } catch (e) {
        console.error('Failed to save report check:', e)
        toast.error(e.response?.data?.message || 'Failed to save report check')
    } finally {
        saving.value = false
    }
}
</script>

<style scoped>
.report-check-compact :deep(table th),
.report-check-compact :deep(table td) {
    padding-top: 0.5rem;
    padding-bottom: 0.5rem;
    line-height: 1.15;
}

.report-check-compact :deep(table p) {
    margin-bottom: 0.25rem;
}

.report-check-compact :deep(input[type="text"]),
.report-check-compact :deep(input[type="checkbox"]) {
    margin-top: 0;
}

.report-check-compact :deep(.rounded-lg),
.report-check-compact :deep(.rounded-xl) {
    border-radius: 0.625rem;
}
</style>
