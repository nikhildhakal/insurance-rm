<template>
    <AppLayout>
        <AppCard title="Surveyor Deputation" subtitle="" :buttons="true">
            <template #buttons>

                <AppButton variant="secondary" size="md" @click="toggleWithdrawnView">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 12H9m0 0l3-3m-3 3l3 3" />
                    </svg>
                    {{ showWithdrawnOnly ? 'Show Active Claims' : 'Withdrawn Claims' }}
                </AppButton>
            </template>


            <div class="p-2 md:p-2 space-y-2">
                <div v-if="error"
                    class="flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ error }}
                </div>

                <AppTable :columns="columns" :rows="visibleRows" :loading="loading" :show-date-filter="false"
                    :paginate="true" :show-page-size="true" :default-page-size="10" :show-search="true"
                    :search-button="true" :server-side="true" :total-rows="pagination.total"
                    :onRowClick="assignSurveyor" rowClickExclude="surveyor" @page-change="handlePageChange"
                    @search="handleSearch" :scroll="false" sort-field="__order" sort-direction="asc">
                    <template #policy_no="{ row }">
                        <span class="font-mono text-xs">{{ row.policy_no || '—' }}</span>
                    </template>
                    <template #claim_no="{ row }">
                        <span class="font-mono text-xs">{{ row.claim_no || '—' }}</span>
                    </template>

                    <template #insured_name="{ row }">
                        <span class="font-semibold">{{ row.insured_name }}</span>
                    </template>

                    <template #reg_date="{ row }">
                        <span class="text-xs">{{ formatDate(row.reg_date) }}</span>
                    </template>

                    <template #est_loss="{ row }">
                        <span class="font-medium">{{ formatCurrency(row.est_loss) }}</span>
                    </template>

                    <template #deputation="{ row }">
                        <div class="flex flex-col gap-1">
                            <span v-if="showWithdrawnOnly" class="text-xs text-red-600">
                                {{ row.withdraw_reason || '—' }}
                            </span>
                            <template v-else>
                                <!-- Multiple surveyor badges -->
                                <div v-if="row.surveyors?.length" class="flex flex-wrap gap-1">
                                    <div v-for="s in row.surveyors" :key="s.id"
                                        class="inline-flex flex-col px-2 py-1 rounded-full text-xs font-medium leading-tight"
                                        :class="s.role === 'in_house_surveyor'
                                            ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
                                            : 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400'">
                                        <span>{{ s.name }}</span>
                                        <span v-if="s.deputation_date" class="text-[10px] opacity-80 dark:text-white">
                                            {{ formatDate(s.deputation_date) }}
                                        </span>
                                    </div>
                                </div>

                                <span v-if="!row.surveyors?.length" class="text-xs text-gray-400">
                                    Not Assigned
                                </span>
                            </template>
                        </div>
                    </template>
                    <template #surveyor="{ row }">
                        <div class="space-y-2">

                            <!-- Withdraw View -->
                            <div v-if="showWithdrawnOnly" class="flex items-center gap-2">
                                <AppButton v-if="canWithdrawClaim" variant="danger" size="xs"
                                    @click="promptUndoWithdraw(row)" title="Undo Withdraw" class="whitespace-nowrap">
                                    Undo Withdraw
                                </AppButton>
                            </div>

                            <!-- Normal View -->
                            <div v-else class="flex items-center gap-2 whitespace-nowrap">
                                <AppButton v-if="row.surveyors?.length ? canAddSurveyor : canAssignSurveyor"
                                    variant="outline" color="indigo" size="xs" @click="assignSurveyor(row)"
                                    :title="row.surveyors?.length ? 'Add Surveyor' : 'Assign Surveyor'">
                                    {{ row.surveyors?.length ? 'Add Surveyor' : 'Assign Surveyor' }}
                                </AppButton>

                                <!-- <AppButton variant="outline" size="xs" @click="testAssignmentPdf(row)"
                                    title="Test Assignment Email" class="rounded-full px-2 py-1">
                                    <ExternalLink class="w-3.5 h-3.5 mr-1" />
                                    <span class="text-xs">Test Email</span>
                                </AppButton> -->

                                <AppButton v-if="canInHouse" variant="outline" color="green" size="xs"
                                    @click="assignInHouse(row)" title="Assign In-House User">
                                    In-House
                                </AppButton>

                                <AppButton v-if="canWithdrawClaim" variant="outline" color="red" size="xs"
                                    @click="promptWithdraw(row)" title="Withdraw Claim">
                                    Withdraw
                                </AppButton>

                            </div>
                        </div>
                    </template>
                </AppTable>
            </div>
        </AppCard>

        <!-- Assign Surveyor Modal -->
       <!-- Assign Surveyor Modal -->
<AppTeleport v-model="showAssignModal"
    :title="assignType === 'in_house' ? 'Assign In-House User' : 'Assign Surveyor'" size="md">
    <div class="space-y-4">
        <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-3">
            <p class="text-sm font-medium text-blue-700 dark:text-blue-400">Customer: {{ selectedCase?.insured_name }}</p>
            <p class="text-xs text-blue-600 dark:text-blue-500">Policy: {{ selectedCase?.policy_no }}</p>
        </div>

        <!-- Single vs Multiple radio -->
        <div v-if="assignType !== 'in_house'" class="flex gap-4">
            <label class="flex items-center gap-2 cursor-pointer text-sm font-medium">
                <input type="radio" v-model="assignMode" value="single" class="accent-purple-600" />
                Single Surveyor
            </label>
            <label class="flex items-center gap-2 cursor-pointer text-sm font-medium">
                <input type="radio" v-model="assignMode" value="multiple" class="accent-purple-600" />
                Multiple Surveyors
            </label>
        </div>

        <!-- Suggested Surveyors -->
<div v-if="assignType !== 'in_house'" id="suggested-wrapper" class="relative">
 <button type="button" @click="suggestedDropdownOpen = !suggestedDropdownOpen"
    :class="['w-full cursor-pointer flex items-center justify-between px-3 py-2.5 rounded-xl border text-sm focus:outline-none transition',
        suggestedSurveyors.length ? 'border-green-300 dark:border-green-700 bg-green-50 dark:bg-green-900/20' : 'border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-900/20']">
    <span :class="['font-medium flex items-center gap-2', suggestedSurveyors.length ? 'text-green-700 dark:text-green-400' : 'text-amber-700 dark:text-amber-400']">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m1.636-6.364l.707.707M12 21v-1" />
        </svg>
        <span v-if="suggestedSurveyors.length">Suggested Surveyors ({{ suggestedSurveyors.length }})</span>
        <span v-else class="text-amber-500">No suggested surveyors for this claim</span>
    </span>
    <span v-if="suggestedSurveyors.length" class="text-xs text-blue-600 dark:text-blue-400 hover:underline flex items-center gap-1">
        {{ suggestedDropdownOpen ? 'Hide' : 'Check Suggested Surveyors' }}
        <ChevronDown class="w-3 h-3" :class="{ 'rotate-180': suggestedDropdownOpen }" />
    </span>
</button>
    <div v-if="suggestedDropdownOpen && suggestedSurveyors.length"
        class="absolute z-20 mt-1 w-full bg-white dark:bg-gray-800 border border-green-200 dark:border-green-700 rounded-xl shadow-lg py-1">
        <div v-for="s in suggestedSurveyors" :key="s.id"
            :class="['px-4 py-2.5 text-sm cursor-pointer flex items-center justify-between transition-colors',
                isSuggestedSelected(s) ? 'bg-green-100 dark:bg-green-900/30 text-green-700 font-medium' : 'text-gray-700 dark:text-gray-300 hover:bg-green-50 dark:hover:bg-green-900/10']"
            @click="selectSuggestedSurveyor(s)">
            <span class="font-medium">{{ s.name }}</span>
            <div class="flex items-center gap-3">
                <span class="text-xs text-gray-400">{{ s.expertise }} • Limit: {{ s.approval_limit ? s.approval_limit : 'Not set' }}</span>
                <button type="button" @click.stop="openSurveyorDetail(s)"
                    class="text-xs text-blue-600 dark:text-blue-400 hover:underline whitespace-nowrap">
                    Check Details
                </button>
            </div>
        </div>
    </div>
</div>

        <!-- Assignment blocks -->
        <div v-for="(assignment, index) in assignForm.assignments" :key="index"
            class="space-y-3 rounded-xl border border-gray-200 dark:border-gray-700 p-3">
            <div v-if="assignMode === 'multiple'" class="flex items-center justify-between">
                <label class="text-sm font-medium">Surveyor {{ index + 1 }} <span class="text-red-500">*</span></label>
                <button v-if="assignForm.assignments.length > 1" @click="removeSurveyor(index)"
                    class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="space-y-1.5">
                <label class="text-sm font-medium">
                    Select {{ assignType === 'in_house' ? 'In-House User' : 'Surveyor' }}
                    <span class="text-red-500">*</span>
                </label>
                <select v-model="assignment.surveyor_id"
                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50">
                    <option value="">Select an option</option>
                    <option v-for="s in availableOptionsFor(index)" :key="s.id" :value="s.id">
                        {{ getAssignmentLabel(s) }}
                    </option>
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label class="text-sm font-medium">Deputation Date <span class="text-red-500">*</span></label>
                    <AppInput v-model="assignment.deputation_date" type="date" input-class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50" />
                </div>
                <div class="space-y-1.5">
                    <label class="text-sm font-medium">Deputation Time</label>
                    <input v-model="assignment.deputation_time" type="time"
                        class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50" />
                </div>
            </div>
        </div>

        <button v-if="assignMode === 'multiple' && assignForm.assignments.length < assignmentOptions.length"
            @click="addSurveyor"
            class="text-sm text-purple-600 dark:text-purple-400 hover:underline flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Add another surveyor
        </button>

        <p v-if="assignError" class="text-sm text-red-500">{{ assignError }}</p>
    </div>

    <template #footer>
        <AppButton variant="secondary" @click="closeAssignModal">Cancel</AppButton>
        <AppButton variant="primary" :loading="assignSaving" @click="saveAssignment">
            {{ assignType === 'in_house' ? 'Assign In-House' : 'Assign Surveyor' }}
        </AppButton>
    </template>
</AppTeleport>
<!-- Surveyor Detail Modal -->
<AppTeleport v-model="showSurveyorDetailModal" title="Surveyor Details" size="md">
    <div v-if="surveyorDetail" class="space-y-4">
        <div class="flex items-center gap-4">
            <img :src="surveyorDetail.logo || `https://api.dicebear.com/7.x/identicon/svg?seed=${encodeURIComponent(surveyorDetail.name)}`"
                class="w-14 h-14 rounded-full object-cover border border-gray-200 dark:border-gray-700" />
            <div>
                <p class="font-semibold text-lg">{{ surveyorDetail.name }}</p>
                <p class="text-sm text-gray-500">{{ surveyorDetail.email }}</p>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3 text-sm">
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3">
                <p class="text-xs text-gray-400 mb-1">Phone</p>
                <p class="font-medium">{{ surveyorDetail.phone || '—' }}</p>
            </div>
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3">
                <p class="text-xs text-gray-400 mb-1">License No</p>
                <p class="font-medium">{{ surveyorDetail.license_no || '—' }}</p>
            </div>
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3">
                <p class="text-xs text-gray-400 mb-1">Registration Type</p>
                <p class="font-medium capitalize">{{ surveyorDetail.registration_type || '—' }}</p>
            </div>
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3">
                <p class="text-xs text-gray-400 mb-1">Surveyor Station</p>
                <p class="font-medium">{{ surveyorDetail.surveyor_station || '—' }}</p>
            </div>
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3">
                <p class="text-xs text-gray-400 mb-1">Education Degree</p>
                <p class="font-medium">{{ surveyorDetail.education_degree || '—' }}</p>
            </div>
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3">
                <p class="text-xs text-gray-400 mb-1">Deputation Limit</p>
                <p class="font-medium">{{ surveyorDetail.approval_limit ? surveyorDetail.approval_limit : 'Not set' }}</p>
            </div>
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3 col-span-2">
                <p class="text-xs text-gray-400 mb-1">Expertise</p>
                <div class="flex flex-wrap gap-1 mt-1">
                    <span v-for="e in (surveyorDetail.expertise || '').split(',').map(x => x.trim()).filter(Boolean)" :key="e"
                        class="px-2 py-0.5 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 rounded-full text-xs font-medium">
                        {{ e }}
                    </span>
                </div>
            </div>
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3 col-span-2">
                <p class="text-xs text-gray-400 mb-1">Active Claims</p>
                <p class="font-medium">{{ surveyorDetail.active_claims_count ?? '—' }}</p>
            </div>
        </div>
    </div>
    <template #footer>
        <AppButton variant="secondary" @click="showSurveyorDetailModal = false">Close</AppButton>
        <AppButton variant="primary" @click="selectSuggestedSurveyor(surveyorDetail); showSurveyorDetailModal = false">
            Select This Surveyor
        </AppButton>
    </template>
</AppTeleport>

        <!-- Edit Case Modal -->
        <AppTeleport v-model="showEditModal" title="Edit Case Details" size="lg">
            <div class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Insured Name</label>
                        <input v-model="editForm.c_name" type="text"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Phone</label>
                        <input v-model="editForm.c_phone" type="text"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Address</label>
                        <input v-model="editForm.c_address" type="text"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Email</label>
                        <input v-model="editForm.email" type="email"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Insurer</label>
                        <input v-model="editForm.insurer" type="text"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Damage Type</label>
                        <input v-model="editForm.damage" type="text"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Estimated Loss</label>
                        <input v-model="editForm.estimated_loss" type="number" step="0.01"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Loss Type</label>
                        <textarea v-model="editForm.loss_reason" rows="2"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm"></textarea>
                    </div>
                </div>
                <p v-if="editError" class="text-sm text-red-500">{{ editError }}</p>
            </div>

            <template #footer>
                <AppButton variant="secondary" @click="closeEditModal">Cancel</AppButton>
                <AppButton variant="primary" :loading="editSaving" @click="saveEdit">Save Changes</AppButton>
            </template>
        </AppTeleport>

        <!-- Attach Policy Modal -->
        <AppTeleport v-model="showPolicyModal" title="Policy Documents" size="lg">
            <div class="space-y-4">
                <div v-if="policies.length > 0" class="space-y-2">
                    <label class="text-sm font-medium">Uploaded Policies</label>
                    <div class="space-y-2">
                        <div v-for="policy in policies" :key="policy.id"
                            class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-800 rounded-lg">
                            <div class="flex items-center gap-3">
                                <FileText class="w-5 h-5 text-purple-600" />
                                <div>
                                    <p class="text-sm font-medium">{{ policy.name }}</p>
                                    <p class="text-xs text-gray-500">{{ formatDate(policy.uploaded_at) }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 no-print">
                                <AppButton variant="outline" size="xs" @click="viewPdf(policy)">View</AppButton>
                                <AppButton variant="icon-danger" size="xs" @click="confirmDeletePolicy(policy)">
                                    <Trash2 class="w-4 h-4" />
                                </AppButton>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-sm font-medium">Upload New Policy</label>
                    <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 text-center">
                        <div @dragover.prevent @drop.prevent="handleDrop" @click="triggerFileInput"
                            class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-6 cursor-pointer hover:border-purple-500 transition-colors">
                            <svg class="w-10 h-10 mx-auto text-gray-400 mb-2" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                            <p class="text-sm text-gray-600 dark:text-gray-400">Drag & drop PDF here or click to upload
                            </p>
                            <p class="text-xs text-gray-500 mt-1">Only PDF files (Max 10MB)</p>
                        </div>
                        <input ref="fileInput" type="file" accept=".pdf" @change="handleFileSelect" class="hidden" />

                        <div v-if="selectedFile" class="mt-4 p-3 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2 no-print">
                                    <FileText class="w-4 h-4 text-purple-600" />
                                    <span class="text-sm font-medium">{{ selectedFile.name }}</span>
                                </div>
                                <button @click="selectedFile = null" class="text-red-500 hover:text-red-700">
                                    <X class="w-4 h-4" />
                                </button>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">{{ (selectedFile.size / 1024).toFixed(2) }} KB</p>
                        </div>
                    </div>
                </div>

                <p v-if="policyError" class="text-sm text-red-500">{{ policyError }}</p>
            </div>

            <template #footer>
                <AppButton variant="secondary" @click="closePolicyModal">Close</AppButton>
                <AppButton variant="primary" :loading="policySaving" @click="uploadPolicy" :disabled="!selectedFile">
                    Upload Policy
                </AppButton>
            </template>
        </AppTeleport>

        <!-- PDF Viewer Modal -->
        <AppTeleport v-model="showPdfModal" :title="currentPdfName" size="lg">
            <div class="h-[70vh]">
                <iframe :src="currentPdfUrl" class="w-full h-full" frameborder="0"></iframe>
            </div>
            <template #footer>
                <AppButton variant="secondary" @click="showPdfModal = false">Close</AppButton>
                <a :href="currentPdfUrl" download class="inline-flex">
                    <AppButton variant="primary">Download</AppButton>
                </a>
            </template>
        </AppTeleport>

        <!-- Delete Confirmation Modal -->
        <AppTeleport v-model="showDeleteConfirmModal" title="Delete Policy" size="sm">
            <div class="text-center py-4">
                <Trash2 class="w-12 h-12 text-red-500 mx-auto mb-4" />
                <p class="text-gray-700 dark:text-gray-300 mb-2">Are you sure you want to delete this policy?</p>
                <p class="text-sm text-gray-500">This action cannot be undone.</p>
            </div>
            <template #footer>
                <AppButton variant="secondary" @click="showDeleteConfirmModal = false">Cancel</AppButton>
                <AppButton variant="danger" @click="deletePolicy">Delete</AppButton>
            </template>
        </AppTeleport>

        <AppTeleport v-model="showWithdrawConfirmModal"
            :title="withdrawAction === 'restore' ? 'Undo Withdraw' : 'Withdraw Claim'" size="md">
            <div class="text-center py-4">
                <div
                    class="mx-auto mb-4 w-12 h-12 rounded-full bg-red-100 dark:bg-red-900/20 flex items-center justify-center">
                    <svg class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v8m-4-4h8" />
                    </svg>
                </div>
                <p class="text-gray-700 dark:text-gray-300 mb-2">
                    {{
                        withdrawAction === 'restore'
                            ? 'Do you want to undo withdraw for this claim?'
                            : 'Do you want to withdraw this claim?'
                    }}
                </p>
                <p class="text-sm text-gray-500">This action can be reversed later.</p>
            </div>
            <div v-if="withdrawAction === 'withdraw'" class="space-y-1.5">
                <label class="text-sm font-medium">Withdraw Reason <span class="text-red-500">*</span></label>
                <textarea v-model="withdrawForm.reason" rows="3"
                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50"></textarea>
            </div>
            <template #footer>
                <AppButton variant="secondary" @click="closeWithdrawModal">Cancel</AppButton>
                <AppButton :variant="withdrawAction === 'restore' ? 'success' : 'danger'"
                    @click="confirmWithdrawAction">
                    {{ withdrawAction === 'restore' ? 'Undo Withdraw' : 'Withdraw' }}
                </AppButton>
            </template>
        </AppTeleport>

        <AppTeleport v-model="showRegistrationModal" title="Register a New Claim" size="xl">
            <div class="relative overflow-x-hidden">
                <RegistrationForm ref="registrationFormRef" :initial-data="registrationFormData"
                    :insurer="registrationInsurer" :loading="registrationSaving" @submit="saveRegistration" @cancel="showRegistrationModal = false"
                    @update:form-data="registrationFormData = $event" />
            </div>

        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import AppInput from '@/components/ui/AppInput.vue'
import { formatAdDate } from '@/lib/dateFormats'
import { ref, computed, onMounted, watch } from 'vue'
import { useReloadOnReturn } from '@/composables/useReloadOnReturn'
import { FileText, X, Trash2 } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'
import { useRoute, useRouter } from 'vue-router'
import RegistrationForm from '../forms/RegistrationForm.vue'
import { useAuthStore } from '@/stores/auth'
const route = useRoute()

const router = useRouter()
const auth = useAuthStore()
const loading = ref(false)
const error = ref('')
const clients = ref([])
const pageSize = ref(10)
const pagination = ref({ current_page: 1, last_page: 1, total: 0, per_page: 10 })
const searchQuery = ref('')
const surveyors = ref([])

const policies = ref([])
const showPdfModal = ref(false)
const currentPdfUrl = ref('')
const currentPdfName = ref('')
const assignableUsers = ref([])
const assignType = ref('surveyor')
const showWithdrawnOnly = computed(() => route.query.mode === 'withdrawn')
const showWithdrawConfirmModal = ref(false)
const withdrawAction = ref('')
const withdrawCase = ref(null)
const withdrawForm = ref({ reason: '' })

// ─── Assign Surveyor ──────────────────────────────────────────────────────────
const showAssignModal = ref(false)
const selectedCase = ref(null)
const newAssignment = () => ({
    surveyor_id: '',
    deputation_date: new Date().toISOString().split('T')[0],
    deputation_time: new Date().toLocaleTimeString('en-US', { hour12: false, hour: '2-digit', minute: '2-digit' })
})
const assignForm = ref({
    assignments: [newAssignment()]
})
const assignSaving = ref(false)
const assignError = ref('')
const suggestedDropdownOpen = ref(false)

const showSurveyorDetailModal = ref(false)
const surveyorDetail = ref(null)

function openSurveyorDetail(s) {
    surveyorDetail.value = s
    showSurveyorDetailModal.value = true
}

const suggestedSurveyors = computed(() => {
    if (!selectedCase.value) return []
const damageType = (selectedCase.value.claim_data?.loss_reason || selectedCase.value.loss_reason || '').toLowerCase().trim()
    const estLoss = parseFloat(selectedCase.value.est_loss) || 0

    return surveyors.value.filter(s => {
        const expertiseList = String(s.expertise || '').toLowerCase().split(',').map(e => e.trim()).filter(Boolean)
        const matchesExpertise = expertiseList.some(e => damageType.includes(e) || e.includes(damageType))
        const hasLimit = !s.approval_limit || parseFloat(s.approval_limit) >= estLoss
        return matchesExpertise && hasLimit
    })
})

function isSuggestedSelected(s) {
    return assignForm.value.assignments.some(a => a.surveyor_id === s.id)
}

function selectSuggestedSurveyor(s) {
    if (assignMode.value === 'single') {
        assignForm.value.assignments = [{
            surveyor_id: s.id,
            deputation_date: new Date().toISOString().split('T')[0],
            deputation_time: new Date().toLocaleTimeString('en-US', { hour12: false, hour: '2-digit', minute: '2-digit' })
        }]
        suggestedDropdownOpen.value = false
    } else {
        // multiple: toggle
        const idx = assignForm.value.assignments.findIndex(a => a.surveyor_id === s.id)
        if (idx === -1) {
            assignForm.value.assignments.push({
                surveyor_id: s.id,
                deputation_date: new Date().toISOString().split('T')[0],
                deputation_time: new Date().toLocaleTimeString('en-US', { hour12: false, hour: '2-digit', minute: '2-digit' })
            })
        } else {
            assignForm.value.assignments.splice(idx, 1)
            if (assignForm.value.assignments.length === 0) assignForm.value.assignments.push(newAssignment())
        }
    }
}

// ─── Delete Policy ────────────────────────────────────────────────────────────
const showDeleteConfirmModal = ref(false)
const policyToDelete = ref(null)

// ─── Edit Case ────────────────────────────────────────────────────────────────
const showEditModal = ref(false)
const editForm = ref({})
const editSaving = ref(false)
const editError = ref('')
const currentEditId = ref(null)

// ─── Attach Policy ────────────────────────────────────────────────────────────
const showPolicyModal = ref(false)
const currentPolicyCase = ref(null)
const selectedFile = ref(null)
const fileInput = ref(null)
const policySaving = ref(false)
const policyError = ref('')
const assignMode = ref('single')

const hasPermission = (perm) => {
    if (auth.user?.role_names?.includes('super_admin')) return true
    return auth.user?.permissions?.includes(perm) ?? false
}

const canAssignSurveyor = computed(() => hasPermission('assign surveyor'))
const canAddSurveyor = computed(() => hasPermission('add surveyor') || hasPermission('assign surveyor'))
const canInHouse = computed(() => hasPermission('in-house') || hasPermission('assign in-house surveyor'))
const canWithdrawClaim = computed(() => hasPermission('withdraw claim'))


// ─── Register Claim (was "deputation" — now consistently "registration") ──────
// ✅ FIX 3: All refs now share the same "registration" prefix, matching the template.
const showRegistrationModal = ref(false)
const registrationFormRef = ref(null)
const registrationSaving = ref(false)

const registrationInsurer = ref('')
const registrationReasonOptions = ref([])

const registrationFormData = ref({
    client_name: '',
    address: '',
    phone: '',
    email: '',
    insurer: '',
    damage: '',
    estimated_loss: '',
    policy_number: '',
    remarks: '',
    select_reason: '',
    surveyor: '',
    files: []
})



// ─── Table columns ────────────────────────────────────────────────────────────
const columns = computed(() => [
    { key: 'policy_no', label: 'Policy No', align: 'left', width: '150px' },
    { key: 'claim_no', label: 'Claim No', align: 'left', width: '150px' },
    { key: 'insured_name', label: 'Insured Name', align: 'left', width: '200px' },
    { key: 'reg_date', label: 'Reg Date', align: 'left', width: '150px' },
    { key: 'est_loss', label: 'Est Loss', align: 'right', width: '120px' },
    { key: 'c_address', label: 'Address', align: 'left', width: '180px' },
    { key: 'c_phone', label: 'Phone', align: 'left', width: '130px' },
    { key: 'damage', label: 'Damage', align: 'center', width: '100px' },
    { key: 'deputation', label: showWithdrawnOnly.value ? 'Withdraw Reason' : 'Deputation', align: 'left', width: '150px' },
    { key: 'surveyor', label: 'Action', align: 'left', width: '500px' },
])

const assignmentOptions = computed(() => {
    if (assignType.value === 'in_house') {
        return assignableUsers.value.filter(user => user.role !== 'surveyor')
    }

    return surveyors.value
})

const visibleRows = computed(() => {
    const mode = route.query.mode
    if (mode === 'withdrawn') return formattedRows.value.filter(r => r.withdraw)
    if (mode === 'deputed') return formattedRows.value.filter(r => !r.withdraw && !!r.assigned_surveyor_id)
    return formattedRows.value.filter(r => !r.withdraw)
})


// ─── Registration helpers ─────────────────────────────────────────────────────

/**
 * ✅ FIX 4: fetchRegistrationData now correctly populates registrationInsurer
 * and registrationReasonOptions (not the old deputation-prefixed refs).
 */


const saveRegistration = async () => {
    if (registrationSaving.value) return
    registrationSaving.value = true
    try {
        const form = new FormData()
        const data = registrationFormRef.value.localForm

        Object.entries(data).forEach(([key, val]) => {
            if (key !== 'files') form.append(key, val ?? '')
        })

        data.files?.forEach(file => form.append('files[]', file))

        await api.post('/api/registration', form, {
            headers: { 'Content-Type': 'multipart/form-data' }
        })

        toast.success('Registration created successfully.')
        showRegistrationModal.value = false
        await fetchClients()
    } catch (e) {
        if (e.response?.data?.errors) {
            registrationFormRef.value?.setErrors(e.response.data.errors)
        } else {
            toast.error(e.response?.data?.message ?? 'Something went wrong.')
        }
    } finally {
        registrationSaving.value = false
    }
}
const formattedRows = computed(() => {
    const rows = []
    let order = 0
    clients.value.forEach(client => {
        if (client.claims && client.claims.length > 0) {
            client.claims.forEach(claim => {
                // Match the specific policy for this claim, fallback to first in array
                const matchedPolicy = claim.policy_detail_id
                    ? (client.policy_details ?? []).find(p => p.id === claim.policy_detail_id)
                    : (client.policy_details ?? [])[0]

                // Pull surveyors from pivot, fallback to client's single surveyor
                // In your formattedRows computed property
                const claimSurveyors = claim.surveyors?.length
                    ? claim.surveyors.map(s => ({
                        id: s.id,
                        name: s.name,
                        role: s.pivot?.role || s.role,
                        deputation_date: s.pivot?.deputation_date,
                        deputation_time: s.pivot?.deputation_time,
                    }))
                    : []

                rows.push({
                    __order: order++,
                    id: claim.id,
                    client_id: client.id,
                    client_data: client,
                    claim_data: claim,
                    policy_no: matchedPolicy?.policy_no || 'N/A',
                    claim_no: claim.claim_no || 'N/A',
                    insured_name: client.c_name,
                    reg_date: claim.created_at,
                    est_loss: claim.estimated_loss,
                    c_address: client.c_address,
                    c_phone: client.c_phone,
                    damage: claim.damage_type?.display_name || claim.damage_type || '—',  // ← FIXED HERE
                    deputation: claim.assigned_surveyor_id ? claim.deputation_date : null,
                    surveyors: claimSurveyors,
                    assigned_surveyor_id: claim.assigned_surveyor_id,
                    withdraw_reason: claim.withdraw_reason,
                    withdraw: claim.withdraw ?? false
                })
            })
        }
    })
    return rows
})

// ─── Policy helpers ───────────────────────────────────────────────────────────
const confirmDeletePolicy = (policy) => {
    policyToDelete.value = policy
    showDeleteConfirmModal.value = true
}

const fetchPolicies = async (claimId) => {
    try {
        const { data } = await api.get(`/api/policies/${claimId}`)
        if (data.success) policies.value = data.policies
    } catch (e) {
        console.error('Failed to fetch policies', e)
    }
}

// ─── Formatters ───────────────────────────────────────────────────────────────
const formatDate = (date) => {
    if (!date) return '—'
    return formatAdDate(date)
}



const toDateInput = (value) => value ? new Date(value).toISOString().split('T')[0] : new Date().toISOString().split('T')[0]

const formatCurrency = (amount) => {
    if (!amount) return '—'
    return new Intl.NumberFormat('en-NP', { style: 'currency', currency: 'NPR' }).format(amount)
}

// ─── Data fetching ───────────────────────────────────────────────────────────
const fetchClients = async (page = pagination.value.current_page) => {
    loading.value = true
    error.value = ''
    try {
        const params = {
            page,
            per_page: pageSize.value,
            search: searchQuery.value.trim() || undefined,
            withdraw: showWithdrawnOnly.value ? 1 : 0
        }
        const response = await api.get('/api/claims-only', { params })

        // Handle different response structures
        let claimsArray = []
        let paginationData = {}

        // Check if response is paginated (has data property)
        if (response.data && response.data.data && Array.isArray(response.data.data)) {
            // Paginated response: { current_page: 1, data: [...], total: 100, ... }
            claimsArray = response.data.data
            paginationData = {
                current_page: response.data.current_page || 1,
                last_page: response.data.last_page || 1,
                total: response.data.total || claimsArray.length,
                per_page: response.data.per_page || pageSize.value,
            }
        } else if (Array.isArray(response.data)) {
            // Direct array response (no pagination wrapper)
            claimsArray = response.data
            paginationData = {
                current_page: 1,
                last_page: 1,
                total: claimsArray.length,
                per_page: claimsArray.length || pageSize.value,
            }
        } else {
            claimsArray = []
            paginationData = {
                current_page: 1,
                last_page: 1,
                total: 0,
                per_page: pageSize.value,
            }
        }

        // Group claims by client_id to maintain the expected structure
        const clientsMap = new Map()

        claimsArray.forEach(claim => {
            if (!clientsMap.has(claim.client_id)) {
                clientsMap.set(claim.client_id, {
                    id: claim.client_id,
                    c_name: claim.client?.c_name || '',
                    c_address: claim.client?.c_address || '',
                    c_phone: claim.client?.c_phone || '',
                    email: claim.client?.email || null,
                    claims: [],
                    policy_details: claim.policy_detail ? [claim.policy_detail] : [],
                    surveyor: null
                })
            }

            const client = clientsMap.get(claim.client_id)
            client.claims.push({
                ...claim,
                damage_type: claim.damage_type,
                surveyors: claim.surveyors || []
            })

            // Add policy detail if not already present
            if (claim.policy_detail && !client.policy_details.find(p => p.id === claim.policy_detail.id)) {
                client.policy_details.push(claim.policy_detail)
            }
        })

        clients.value = Array.from(clientsMap.values())
        pagination.value = paginationData

    } catch (e) {
        console.error('Fetch error:', e)
        error.value = e.response?.data?.message || 'Failed to load registered cases'
        toast.error(error.value)
        clients.value = []
        pagination.value = {
            current_page: 1,
            last_page: 1,
            total: 0,
            per_page: pageSize.value,
        }
    } finally {
        loading.value = false
    }
}


const handlePageChange = async ({ page, pageSize: nextPageSize }) => {
    // update pageSize if changed
    if (nextPageSize && nextPageSize !== pageSize.value) pageSize.value = nextPageSize
    await fetchClients(page)
}

const handleSearch = async (query) => {
    searchQuery.value = query || ''
    await fetchClients(1)
}



const fetchSurveyors = async () => {
    try {
        const { data } = await api.get('/api/surveyors')
        if (data.success) surveyors.value = Array.isArray(data.data) ? data.data : (data.surveyors || [])
    } catch (e) {
        console.error('Failed to load surveyors', e)
    }
}

const fetchAssignableUsers = async () => {
    try {
        const { data } = await api.get('/api/users/assignable')
        if (data.success) assignableUsers.value = data.data
    } catch (e) {
        console.error('Failed to load assignable users', e)
    }
}

const getAssignmentLabel = (user) => {
    if (assignType.value === 'in_house') {
        return user.name
    }
    return `${user.name} (${user.active_claims_count ?? 0})`
}

// ─── Export ───────────────────────────────────────────────────────────────────

// ─── Surveyor assignment ──────────────────────────────────────────────────────
const assignSurveyor = (row) => {
    selectedCase.value = row
    assignType.value = 'surveyor'

    const existing = (row.surveyors ?? []).filter(s => s.role === 'surveyor')
    assignMode.value = existing.length > 1 ? 'multiple' : 'single'
    assignForm.value = {
        assignments: existing.length
            ? existing.map(s => ({
                surveyor_id: s.id,
                deputation_date: toDateInput(s.deputation_date || row.deputation),
                deputation_time: s.deputation_time || row.deputation_time || ''
            }))
            : [newAssignment()]
    }

    assignError.value = ''
    showAssignModal.value = true
}
const assignInHouse = (row) => {
    selectedCase.value = row
    assignType.value = 'in_house'

    // Pull only in_house surveyors already on this claim
    assignMode.value = 'single'   // in-house stays single mode always

    assignForm.value = {
        assignments: [{
            surveyor_id: (row.surveyors ?? []).find(s => s.role === 'in_house_surveyor')?.id || '',
            deputation_date: row.deputation
                ? new Date(row.deputation).toISOString().split('T')[0]
                : new Date().toISOString().split('T')[0],
            deputation_time: ''
        }]
    }

    assignError.value = ''
    showAssignModal.value = true
}

const closeAssignModal = () => {
    showAssignModal.value = false
    assignMode.value = 'single'
    assignForm.value = { assignments: [newAssignment()] }
    assignError.value = ''
    suggestedDropdownOpen.value = false

}
const saveAssignment = async () => {
    assignError.value = ''
    const assignments = assignForm.value.assignments
        .filter(a => a.surveyor_id)
        .map(a => ({
            surveyor_id: a.surveyor_id,
            deputation_date: a.deputation_date,
            deputation_time: a.deputation_time,
        }))

    if (!assignments.length) { assignError.value = 'Please select at least one surveyor'; return }
    if (assignments.some(a => !a.deputation_date)) { assignError.value = 'Please select deputation date'; return }

    assignSaving.value = true
    try {
        await api.post('/api/assign-surveyor', {
            claim_id: selectedCase.value.id,
            assignments
        })
        toast.success('Surveyor assigned successfully')
        await fetchClients()
        await fetchSurveyors()
        closeAssignModal()
    } catch (e) {
        assignError.value = e.response?.data?.message || 'Failed to assign surveyor'
        toast.error(assignError.value)
    } finally {
        assignSaving.value = false
    }
}



const promptWithdraw = (row) => {
    withdrawAction.value = 'withdraw'
    withdrawCase.value = row
    withdrawForm.value.reason = row.withdraw_reason || ''
    showWithdrawConfirmModal.value = true
}

const promptUndoWithdraw = (row) => {
    withdrawAction.value = 'restore'
    withdrawCase.value = row
    withdrawForm.value.reason = row.withdraw_reason || ''
    showWithdrawConfirmModal.value = true
}

const closeWithdrawModal = () => {
    showWithdrawConfirmModal.value = false
    withdrawCase.value = null
    withdrawAction.value = ''
    withdrawForm.value.reason = ''
}

const confirmWithdrawAction = async () => {
    if (!withdrawCase.value || !withdrawAction.value) return
    const url = `/api/claims/${withdrawCase.value.id}/${withdrawAction.value}`

    try {
        await api.patch(url, withdrawAction.value === 'withdraw' ? { withdraw_reason: withdrawForm.value.reason } : {})
        toast.success(withdrawAction.value === 'restore' ? 'Claim restored successfully' : 'Claim withdrawn successfully')
        await fetchClients()
        closeWithdrawModal()
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to update withdraw status')
    }
}

const toggleWithdrawnView = () => {
    router.push(showWithdrawnOnly.value ? '/surveyor-deputation' : '/surveyor-deputation?mode=withdrawn')
}

// ─── Edit Case ────────────────────────────────────────────────────────────────

const closeEditModal = () => {
    showEditModal.value = false
    currentEditId.value = null
}

const saveEdit = async () => {
    editSaving.value = true
    try {
        await api.put(`/api/claims/${currentEditId.value}`, editForm.value)
        toast.success('Case updated successfully')
        await fetchClients()
        closeEditModal()
    } catch (e) {
        editError.value = e.response?.data?.message || 'Failed to update case'
        toast.error(editError.value)
    } finally {
        editSaving.value = false
    }
}




const viewPdf = (policy) => {
    currentPdfUrl.value = policy.url
    currentPdfName.value = policy.name
    showPolicyModal.value = false
    setTimeout(() => { showPdfModal.value = true }, 100)
}


// Filter out already-selected surveyors from each dropdown
function availableOptionsFor(currentIndex) {
    const selectedIds = assignForm.value.assignments.filter((a, i) => i !== currentIndex && a.surveyor_id)
        .map(a => a.surveyor_id)
    return assignmentOptions.value.filter(s => !selectedIds.includes(s.id))
}

function addSurveyor() {
    assignForm.value.assignments.push(newAssignment())
}

function removeSurveyor(index) {
    assignForm.value.assignments.splice(index, 1)
}

const deletePolicy = async () => {
    if (!policyToDelete.value) return
    try {
        await api.delete(`/api/policies/${currentPolicyCase.value.id}`)
        toast.success('Policy deleted successfully')
        await fetchPolicies(currentPolicyCase.value.id)
        showDeleteConfirmModal.value = false
        policyToDelete.value = null
    } catch {
        toast.error('Failed to delete policy')
    }
}

const closePolicyModal = () => {
    showPolicyModal.value = false
    currentPolicyCase.value = null
    selectedFile.value = null
}

const triggerFileInput = () => fileInput.value?.click()

const handleFileSelect = (event) => {
    const file = event.target.files[0]
    if (!file || file.type !== 'application/pdf') {
        policyError.value = 'Please select a valid PDF file'
        return
    }
    if (file.size > 10 * 1024 * 1024) {
        policyError.value = 'File size must be less than 10MB'
        return
    }
    selectedFile.value = file
}

const handleDrop = (event) => {
    const file = event.dataTransfer.files[0]
    if (!file || file.type !== 'application/pdf') {
        policyError.value = 'Please drop a valid PDF file'
        return
    }
    if (file.size > 10 * 1024 * 1024) {
        policyError.value = 'File size must be less than 10MB'
        return
    }
    selectedFile.value = file
}

const uploadPolicy = async () => {
    if (!selectedFile.value) return
    policySaving.value = true
    const formData = new FormData()
    formData.append('policy_pdf', selectedFile.value)
    formData.append('claim_id', currentPolicyCase.value.id)

    try {
        await api.post('/api/upload-policy', formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        })
        toast.success('Policy uploaded successfully')
        await fetchPolicies(currentPolicyCase.value.id)
        selectedFile.value = null
    } catch (e) {
        policyError.value = e.response?.data?.message || 'Failed to upload policy'
        toast.error(policyError.value)
    } finally {
        policySaving.value = false
    }
}

watch(() => route.query.mode, async () => {
    await fetchClients(1)
})

// ─── Lifecycle ────────────────────────────────────────────────────────────────
useReloadOnReturn(() => fetchClients())
onMounted(() => {
    fetchClients()
    fetchSurveyors()
    fetchAssignableUsers()
    document.addEventListener('click', (e) => {
    if (!e.target.closest('#suggested-wrapper')) suggestedDropdownOpen.value = false
})
})
</script>
