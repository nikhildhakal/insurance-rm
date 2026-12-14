<template>
    <AppLayout>
        <AppCard :title="cardTitle" subtitle="List of all associated surveyors" :buttons="true">
            <template #buttons>
                <div class="flex flex-wrap items-center gap-2 no-print">
                    <select v-model="surveyorType" @change="fetchSurveyors()"
                        class="px-3 py-2 text-sm rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition">
                        <option value="main">Surveyors</option>
                        <option value="in_house">In-House Surveyors</option>
                    </select>
                    <AppButton variant="primary" size="md" @click="handleAddSurveyor">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Add Surveyor
                    </AppButton>
                    <AppButton variant="success" size="md" @click="handleAddInHouseSurveyor">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Add In-House
                    </AppButton>
                </div>
                <AppButton variant="secondary" size="md" @click="handleExport">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Export
                </AppButton>
            </template>

            <div class="p-2 md:p-2 space-y-2">
                <div v-if="error"
                    class="flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ error }}
                </div>

                <AppTable :columns="columns" :rows="rows" :loading="loading" :show-date-filter="false" :paginate="true"
                    :show-page-size="true" :default-page-size="10" :show-search="true" :search-button="true"
                    :server-side="true" :total-rows="pagination.total" @page-change="handlePageChange"
                    @search="handleSearch" :scroll="false" v-model:search-query="searchQuery">
                    <template #sn="{ row }">
                        <span class="font-medium text-gray-500 dark:text-gray-400">{{ row.sn }}</span>
                    </template>

                    <template #name="{ row }">
                        <span class="font-semibold text-gray-800 dark:text-gray-100">
                            {{ row.name ?? '—' }} <span class="text-red-500"> ({{ row.active_claims_count ?? 0
                            }})</span>
                        </span>
                    </template>

                    <template #phone="{ row }">
                        <span>{{ row.phone ?? '—' }}</span>
                    </template>

                    <template #license_no="{ row }">
                        <span>{{ row.license_no ?? '—' }}</span>
                    </template>

                    <template #email="{ row }">
                        <a v-if="row.email" :href="`mailto:${row.email}`"
                            class="text-purple-600 dark:text-purple-400 hover:underline">
                            {{ row.email }}
                        </a>
                        <span v-else class="text-gray-400">—</span>
                    </template>

                    <template #vat_pan_no="{ row }">
                        <span>{{ row.vat_pan_no ?? '—' }}</span>
                    </template>

                    <template #expertise="{ row }">
                        <span
                            class="inline-block rounded-full bg-blue-50 dark:bg-blue-900/30 px-2 py-0.5 text-xs text-blue-700 dark:text-blue-300">
                            {{ row.expertise ?? '—' }}
                        </span>
                    </template>

                    <template #class="{ row }">
                        <span class="inline-block rounded-full px-2 py-0.5 text-xs font-semibold"
                            :class="classColor(row.class)">
                            {{ row.class ?? '—' }}
                        </span>
                    </template>

                    <template #actions="{ row }">
                        <div class="flex items-center gap-1">
                            <AppButton variant="outline" color="indigo" size="sm" @click="openDetails(row)">
                                Details
                            </AppButton>
                            <AppButton variant="icon-primary" size="sm" @click="handleEditSurveyor(row)" title="Edit">
                                <Pencil class="w-4 h-4" />
                            </AppButton>
                            <AppButton variant="icon-secondary" size="sm" @click="handleResetPassword(row)"
                                title="Reset Password">
                                <Key class="w-4 h-4" />
                            </AppButton>
                        </div>
                    </template>
                </AppTable>
            </div>
        </AppCard>

        <!-- Create/Edit Surveyor Modal -->
        <AppTeleport v-model="showModal" :title="editMode ? 'Edit Surveyor' : 'Create Surveyor'" size="lg">
            <div class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Full Name <span class="text-red-500">*</span></label>
                        <input v-model="modalForm.name" type="text"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Email <span class="text-red-500">*</span></label>
                        <input v-model="modalForm.email" type="email"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Phone</label>
                        <input v-model="modalForm.phone" type="tel"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition" />
                    </div>

                    <!-- Deputation Limit -->
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Deputation Limit</label>
                        <input v-model="modalForm.approval_limit" type="number" min="0" step="0.01"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition" />
                    </div>

                    <!-- <div class="space-y-1.5">
                        <label class="text-sm font-medium">Role <span class="text-red-500">*</span></label>
                        <select v-model="modalForm.role"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition">
                            <option value="surveyor">Surveyor</option>
                            <option value="in_house_surveyor">In-House Surveyor</option>
                        </select>
                    </div> -->

                    <!-- Update Password toggle (edit mode only) -->
                    <div v-if="editMode" class="md:col-span-3">
                        <label class="inline-flex items-center gap-2 text-sm font-medium cursor-pointer">
                            <input v-model="modalForm.update_password" type="checkbox"
                                class="h-4 w-4 rounded border-gray-300 text-purple-600 focus:ring-purple-500" />
                            <span>Update Password</span>
                        </label>
                        <p class="text-xs text-gray-400 mt-1">Leave it unchecked to keep the current password.</p>
                    </div>

                    <!-- Password / Confirm Password -->
                    <template v-if="!editMode || modalForm.update_password">
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">
                                Password <span v-if="!editMode" class="text-red-500">*</span>
                            </label>
                            <input v-model="modalForm.password" type="password"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition" />
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Confirm Password</label>
                            <input v-model="modalForm.password_confirmation" type="password"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition" />
                        </div>
                    </template>
                </div>

                <div v-if="modalForm.role === 'surveyor' || modalForm.role === 'in_house_surveyor'"
                    class="border-t border-gray-200 dark:border-gray-700 pt-4 mt-2">
                    <p class="text-sm font-semibold text-gray-500 mb-3">Surveyor Details</p>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                        <!-- Surveyor Type -->
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Surveyor Type</label>
                            <select v-model="modalForm.surveyor_type"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition">
                                <option value="individual">Individual</option>
                                <option value="firm">Firm</option>
                            </select>
                        </div>

                        <!-- Company Name (only for firm) -->
                        <div v-if="modalForm.surveyor_type === 'firm'" class="space-y-1.5">
                            <label class="text-sm font-medium">Company Name</label>
                            <input v-model="modalForm.company_name" type="text"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition" />
                        </div>

                        <div v-if="modalForm.surveyor_type === 'firm'" class="space-y-1.5">
                            <label class="text-sm font-medium">Contact Person</label>
                            <input v-model="modalForm.contact_person" type="text"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition" />
                        </div>

                        <!-- Registration Type -->
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Registration Type</label>
                            <select v-model="modalForm.registration_type"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition">
                                <option value="vat">VAT</option>
                                <option value="pan">PAN</option>
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">License No</label>
                            <input v-model="modalForm.license_no" type="text"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition" />
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">{{ modalForm.registration_type === 'vat' ? 'VAT No' :
                                'PAN No' }}</label>
                            <input v-model="modalForm.vat_pan_no" type="text"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition" />
                        </div>

                        <!-- Surveyor Station -->
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Surveyor Station</label>
                            <input v-model="modalForm.surveyor_station" type="text"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition" />
                        </div>

                        <!-- Expertise multi-select dropdown -->
                        <div class="space-y-1.5" style="position:relative">
                            <label class="text-sm font-medium">Areas of Expertise</label>
                            <button type="button" @click="modalExpertiseOpen = !modalExpertiseOpen"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition flex items-center justify-between">
                                <span :class="modalForm.expertise ? '' : 'text-gray-400'">{{ modalForm.expertise ||
                                    'Select expertise' }}</span>
                                <ChevronDown class="w-4 h-4 text-gray-400 flex-shrink-0" />
                            </button>
                            <div v-if="modalExpertiseOpen"
                                class="absolute z-20 mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-xl shadow-lg py-1">
                                <div v-for="opt in expertiseOptions" :key="opt" @click="toggleModalExpertise(opt)"
                                    :class="['px-4 py-2.5 text-sm cursor-pointer flex items-center gap-2 transition-colors',
                                        (modalForm.expertise ? modalForm.expertise.split(',').map(s => s.trim()).includes(opt) : false)
                                            ? 'bg-purple-50 dark:bg-purple-900/30 text-purple-600 font-medium'
                                            : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700']">
                                    <input type="checkbox"
                                        :checked="modalForm.expertise ? modalForm.expertise.split(',').map(s => s.trim()).includes(opt) : false"
                                        class="pointer-events-none" />
                                    {{ opt }}
                                </div>
                            </div>
                        </div>

                        <!-- Education Degree -->
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Education Degree</label>
                            <input v-model="modalForm.education_degree" type="text"
                                placeholder="Enter education degree"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition" />
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Class</label>
                            <select v-model="modalForm.class"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition">
                                <option value="">Select Class</option>
                                <option value="A">Class A</option>
                                <option value="B">Class B</option>
                                <option value="C">Class C</option>
                            </select>
                        </div>
                    </div>
                </div>

                <p v-if="modalError" class="text-sm text-red-500">{{ modalError }}</p>
            </div>

            <template #footer>
                <AppButton variant="secondary" @click="closeModal">Cancel</AppButton>
                <AppButton variant="primary" :loading="modalSaving" @click="saveSurveyor">
                    {{ editMode ? 'Update Surveyor' : 'Create Surveyor' }}
                </AppButton>
            </template>
        </AppTeleport>

        <!-- Reset Password Modal -->
        <AppTeleport v-model="showPasswordModal" title="Reset Password" size="sm">
            <div class="space-y-4">
                <div
                    class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg p-3 text-sm text-amber-700 dark:text-amber-400">
                    <div class="flex items-center gap-2 no-print">
                        <Shield class="w-4 h-4" />
                        <span class="font-medium">Resetting password for:</span>
                    </div>
                    <p class="mt-1 font-semibold">{{ passwordResetUser?.name }}</p>
                    <p class="text-xs text-amber-600 dark:text-amber-500">{{ passwordResetUser?.email }}</p>
                </div>

                <div class="space-y-1.5">
                    <label class="text-sm font-medium">New Password <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <input :type="showNewPassword ? 'text' : 'password'" v-model="passwordForm.password"
                            autocomplete="new-password"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition pr-10" />
                        <button type="button" @click="showNewPassword = !showNewPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <Eye v-if="!showNewPassword" class="w-4 h-4" />
                            <EyeOff v-else class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="text-sm font-medium">Confirm Password <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <input :type="showConfirmNewPassword ? 'text' : 'password'"
                            v-model="passwordForm.password_confirmation" autocomplete="new-password"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 transition pr-10" />
                        <button type="button" @click="showConfirmNewPassword = !showConfirmNewPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <Eye v-if="!showConfirmNewPassword" class="w-4 h-4" />
                            <EyeOff v-else class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <div class="text-xs text-gray-500 space-y-1">
                    <p>Password must:</p>
                    <ul class="list-disc list-inside ml-2">
                        <li>Be at least 8 characters long</li>
                        <li>Include uppercase & lowercase letters</li>
                        <li>Include at least one number</li>
                    </ul>
                </div>

                <p v-if="passwordError" class="text-sm text-red-500">{{ passwordError }}</p>
            </div>

            <template #footer>
                <AppButton variant="secondary" @click="closePasswordModal">Cancel</AppButton>
                <AppButton variant="primary" :loading="passwordResetting" @click="confirmResetPassword">
                    Reset Password
                </AppButton>
            </template>
        </AppTeleport>

        <AppTeleport v-model="showDetailsModal" :title="`${selectedSurveyor?.name || 'Surveyor'} Details`" size="lg">
            <div class="space-y-4">
                 <!-- Surveyor Information -->
        <section class="rounded-2xl border border-gray-200 dark:border-gray-800 p-4">
            <h3 class="font-semibold mb-3">Surveyor Information</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-sm">
                <div><span class="text-gray-500">Name:</span> <p class="font-medium">{{ selectedSurveyor?.name || '—' }}</p></div>
                <div><span class="text-gray-500">Email:</span> <p class="font-medium">{{ selectedSurveyor?.email || '—' }}</p></div>
                <div><span class="text-gray-500">Phone:</span> <p class="font-medium">{{ selectedSurveyor?.phone || '—' }}</p></div>
                <div><span class="text-gray-500">Deputation Limit:</span> <p class="font-medium">{{ selectedSurveyor?.approval_limit ?? '—' }}</p></div>
                <div><span class="text-gray-500">Surveyor Type:</span> <p class="font-medium capitalize">{{ selectedSurveyor?.surveyor_type || '—' }}</p></div>
                <div v-if="selectedSurveyor?.surveyor_type === 'firm'"><span class="text-gray-500">Company Name:</span> <p class="font-medium">{{ selectedSurveyor?.company_name || '—' }}</p></div>
                <div v-if="selectedSurveyor?.surveyor_type === 'firm'"><span class="text-gray-500">Contact Person:</span> <p class="font-medium">{{ selectedSurveyor?.contact_person || '—' }}</p></div>
                <div><span class="text-gray-500">Registration Type:</span> <p class="font-medium uppercase">{{ selectedSurveyor?.registration_type || '—' }}</p></div>
                <div><span class="text-gray-500">License No:</span> <p class="font-medium">{{ selectedSurveyor?.license_no || '—' }}</p></div>
                <div><span class="text-gray-500">{{ selectedSurveyor?.registration_type === 'vat' ? 'VAT No' : 'PAN No' }}:</span> <p class="font-medium">{{ selectedSurveyor?.vat_pan_no || '—' }}</p></div>
                <div><span class="text-gray-500">Surveyor Station:</span> <p class="font-medium">{{ selectedSurveyor?.surveyor_station || '—' }}</p></div>
                <div><span class="text-gray-500">Education Degree:</span> <p class="font-medium">{{ selectedSurveyor?.education_degree || '—' }}</p></div>
                <div><span class="text-gray-500">Class:</span> <p class="font-medium">{{ selectedSurveyor?.class || '—' }}</p></div>
                <div><span class="text-gray-500">Areas of Expertise:</span>
                    <p class="font-medium">{{ Array.isArray(selectedSurveyor?.expertise) ? selectedSurveyor.expertise.join(', ') : (selectedSurveyor?.expertise || '—') }}</p>
                </div>
            </div>
        </section>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <section class="rounded-2xl border border-gray-200 dark:border-gray-800 p-4">
                        <h3 class="font-semibold mb-3">Limits</h3>
                        <div v-if="selectedLimits.length">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="text-left text-xs text-gray-500">
                                        <th class="py-2">Claim Type</th>
                                        <th class="py-2">From</th>
                                        <th class="py-2">To</th>
                                        <th class="py-2">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="lim in selectedLimits" :key="lim.id" class="border-t">
                                        <td class="py-2">{{ lim.display_name || lim.name }}</td>
                                        <td class="py-2">{{ lim.limit_from }}</td>
                                        <td class="py-2">{{ lim.limit_to }}</td>
                                        <td class="py-2">
                                            <div class="flex items-center gap-2">
                                                <AppButton v-if="isAdmin" variant="icon-primary" size="sm"
                                                    @click="openEditLimit(lim)">Edit</AppButton>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p v-else class="text-sm text-gray-500">No limits set.</p>
                    </section>

                    <section class="rounded-2xl border border-gray-200 dark:border-gray-800 p-4">
                        <h3 class="font-semibold mb-3">Surveyor License</h3>
                        <div v-if="selectedLicenseDocuments.length" class="space-y-2">
                            <div v-for="doc in selectedLicenseDocuments" :key="doc.id"
                                class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                                <img v-if="doc.is_image" :src="doc.file_url"
                                    class="w-full max-h-[420px] object-contain bg-white" />
                                <iframe v-else :src="doc.file_url" class="w-full h-[520px] border-0 bg-white" />
                                <div
                                    class="px-3 py-2 text-xs text-gray-500 border-t border-gray-200 dark:border-gray-700">
                                    {{ doc.original_name }}
                                </div>
                            </div>
                        </div>
                        <p v-else class="text-sm text-gray-500">Not uploaded yet.</p>
                    </section>

                    <section v-if="selectedCompanyDocuments.length"
                        class="rounded-2xl border border-gray-200 dark:border-gray-800 p-4">
                        <h3 class="font-semibold mb-1">Company Registration</h3>
                        <div v-if="selectedCompanyDocuments.length" class="space-y-2">
                            <div v-for="doc in selectedCompanyDocuments" :key="doc.id"
                                class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                                <img v-if="doc.is_image" :src="doc.file_url"
                                    class="w-full max-h-[420px] object-contain bg-white" />
                                <iframe v-else :src="doc.file_url" class="w-full h-[520px] border-0 bg-white" />
                                <div
                                    class="px-3 py-2 text-xs text-gray-500 border-t border-gray-200 dark:border-gray-700">
                                    {{ doc.original_name }}
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </AppTeleport>

        <AppTeleport v-model="showLimitEditModal" title="Edit Limit" size="sm">
            <div class="space-y-3">
                <div class="text-sm">Claim Type: <span class="font-semibold">{{ editingLimit?.value?.display_name ||
                    editingLimit?.value?.name }}</span></div>
                <div class="grid grid-cols-1 gap-2">
                    <div>
                        <label class="text-xs text-gray-600">From</label>
                        <input v-model="limitForm.limit_from" type="number" step="0.01"
                            class="w-full px-3 py-2 rounded border" />
                    </div>
                    <div>
                        <label class="text-xs text-gray-600">To</label>
                        <input v-model="limitForm.limit_to" type="number" step="0.01"
                            class="w-full px-3 py-2 rounded border" />
                    </div>
                </div>
            </div>

            <template #footer>
                <AppButton variant="secondary" @click="closeLimitModal">Cancel</AppButton>
                <AppButton variant="primary" :loading="limitSaving" @click="saveLimit">Save</AppButton>
            </template>
        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useReloadOnReturn } from '@/composables/useReloadOnReturn'
import { hasRole } from '@/lib/permissions'
import { Pencil, Eye, EyeOff, Key, Shield, ChevronDown } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import { useAuthStore } from '@/stores/auth'
import AppLayout from '@/layouts/AppLayout.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'
import { useSurveyorsStore } from '@/stores/surveyors'

const auth = useAuthStore()
const isAdmin = computed(() => hasRole(auth.user, ['super_admin', 'admin']))

const loading = ref(false)
const error = ref('')
const rows = ref([])
const pageSize = ref(10)
const pagination = ref({ current_page: 1, last_page: 1, total: 0, per_page: 20 })
const searchQuery = ref('')
const surveyorType = ref('main')
const showNewPassword = ref(false)
const showConfirmNewPassword = ref(false)

// Modal state
const showModal = ref(false)
const editMode = ref(false)
const editId = ref(null)
const modalSaving = ref(false)
const modalError = ref('')

// Default shape includes the additional surveyor/user detail fields
const blankModalForm = () => ({
    name: '',
    email: '',
    phone: '',
    company_name: '',
    role: 'surveyor',
    license_no: '',
    vat_pan_no: '',
    expertise: '',
    class: '',
    // Surveyor-specific fields
    surveyor_type: 'individual',
    registration_type: 'vat',
    surveyor_station: '',
    education_degree: '',
    // General user fields
    contact_person: '',
    approval_limit: '',
    password: '',
    password_confirmation: '',
    update_password: false
})

const modalForm = ref(blankModalForm())

// Expertise multi-select dropdown state
const modalExpertiseOpen = ref(false)
const expertiseOptions = ['Automobile', 'Property', 'Marine', 'CAR', 'Engineering']

function toggleModalExpertise(opt) {
    const current = modalForm.value.expertise
        ? modalForm.value.expertise.split(',').map(s => s.trim()).filter(Boolean)
        : []
    const idx = current.indexOf(opt)
    if (idx === -1) current.push(opt)
    else current.splice(idx, 1)
    modalForm.value.expertise = current.join(',')
}

// Password reset state
const showPasswordModal = ref(false)
const showDetailsModal = ref(false)
const passwordResetUser = ref(null)
const selectedSurveyor = ref(null)
const selectedLicenseDocuments = ref([])
const selectedCompanyDocuments = ref([])
const selectedLimits = ref([])
const showLimitEditModal = ref(false)
const editingLimit = ref(null)
const limitForm = ref({ limit_from: '', limit_to: '' })
const limitSaving = ref(false)
const passwordForm = ref({
    password: '',
    password_confirmation: ''
})
const passwordResetting = ref(false)
const passwordError = ref('')

const columns = [
    { key: 'sn', label: 'S.N.', align: 'center', width: '60px', sortable: false },
    { key: 'name', label: 'Name of Surveyors / Firm', align: 'left', width: '220px' },
    { key: 'phone', label: 'Mobile', align: 'left', width: '130px' },
    { key: 'license_no', label: 'License No', align: 'left', width: '130px' },
    { key: 'email', label: 'Email', align: 'left', width: '200px' },
    { key: 'vat_pan_no', label: 'VAT/PAN No.', align: 'left', width: '130px' },
    { key: 'expertise', label: 'Areas of Expertise', align: 'left', width: '180px' },
    { key: 'class', label: 'Class', align: 'center', width: '80px' },
    { key: 'actions', label: 'Actions', align: 'center', width: '180px', sortable: false }
]

const classColor = (cls) => {
    const map = {
        A: 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300',
        B: 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300',
        C: 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-300',
    }
    return map[cls] ?? 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400'
}

const cardTitle = computed(() => {
    if (surveyorType.value === 'in_house') return 'Listed In-House Surveyors'
    return 'Listed Surveyors'
})

const fetchSurveyors = async (page = pagination.value.current_page) => {
    loading.value = true
    error.value = ''
    try {
        const endpoint = surveyorType.value === 'in_house' ? '/api/in-house-surveyors' : '/api/surveyors'
        const { data } = await api.get(endpoint, { params: { page, per_page: pageSize.value, search: searchQuery.value || undefined } })
        if (!data.success) throw new Error(data.message)
        const list = Array.isArray(data?.data) ? data.data : (data.surveyors || [])
        rows.value = list.map((s, i) => ({ sn: (page - 1) * pageSize.value + i + 1, ...s }))
        pagination.value = {
            current_page: data?.current_page || page,
            last_page: data?.last_page || 1,
            total: data?.total || rows.value.length,
            per_page: data?.per_page || pageSize.value,
        }
    } catch (e) {
        error.value = e.response?.data?.message ?? 'Failed to load surveyors.'
    } finally {
        loading.value = false
    }
}

const handlePageChange = async ({ page, pageSize: nextPageSize }) => {
    if (nextPageSize && nextPageSize !== pageSize.value) pageSize.value = nextPageSize
    await fetchSurveyors(page)
}

const handleSearch = async (query) => {
    searchQuery.value = query || ''
    await fetchSurveyors(1)
}

const handleAddSurveyor = () => {
    editMode.value = false
    editId.value = null
    modalForm.value = {
        ...blankModalForm(),
        role: 'surveyor'
    }
    modalExpertiseOpen.value = false
    modalError.value = ''
    showModal.value = true
}

const handleAddInHouseSurveyor = () => {
    editMode.value = false
    editId.value = null
    modalForm.value = {
        ...blankModalForm(),
        role: 'in_house_surveyor'
    }
    modalExpertiseOpen.value = false
    modalError.value = ''
    showModal.value = true
}

const handleEditSurveyor = (surveyor) => {
    editMode.value = true
    editId.value = surveyor.id
    modalForm.value = {
        name: surveyor.name || '',
        email: surveyor.email || '',
        phone: surveyor.phone || '',
        company_name: surveyor.company_name || '',
        role: surveyor.role || (surveyorType.value === 'in_house' ? 'in_house_surveyor' : 'surveyor'),
        license_no: surveyor.license_no || '',
        vat_pan_no: surveyor.vat_pan_no || '',
        expertise: Array.isArray(surveyor.expertise) ? surveyor.expertise.join(',') : (surveyor.expertise || ''),
        class: surveyor.class || '',
        // Surveyor-specific fields — populated from existing record when editing
        surveyor_type: surveyor.surveyor_type || 'individual',
        registration_type: surveyor.registration_type || 'vat',
        surveyor_station: surveyor.surveyor_station || '',
        education_degree: surveyor.education_degree || '',
        // General user fields
        contact_person: surveyor.contact_person || '',
        approval_limit: surveyor.approval_limit ?? surveyor.approvalLimit ?? '',
        password: '',
        password_confirmation: '',
        update_password: false
    }
    modalExpertiseOpen.value = false
    modalError.value = ''
    showModal.value = true
}

const handleResetPassword = (user) => {
    passwordResetUser.value = user
    passwordForm.value = { password: '', password_confirmation: '' }
    passwordError.value = ''
    showPasswordModal.value = true
}

const openDetails = async (surveyor) => {
    selectedSurveyor.value = surveyor
    selectedLicenseDocuments.value = []
    selectedCompanyDocuments.value = []
    showDetailsModal.value = true
    try {
        const [docsRes, limitsRes] = await Promise.all([
            api.get(`/api/surveyors/${surveyor.id}/documents`),
            api.get(`/api/surveyors/${surveyor.id}/limits`),
        ])
        // selectedSurveyor.value = docsRes.data.user || surveyor
        selectedSurveyor.value = { ...surveyor, ...docsRes.data.user }
        selectedLicenseDocuments.value = docsRes.data.license_documents || []
        selectedCompanyDocuments.value = docsRes.data.company_registration_documents || []
        selectedLimits.value = limitsRes.data.data || []
    } catch {
        selectedLicenseDocuments.value = []
        selectedCompanyDocuments.value = []
    }
}

const openEditLimit = (lim) => {
    editingLimit.value = lim
    limitForm.value = { limit_from: lim.limit_from, limit_to: lim.limit_to }
    showLimitEditModal.value = true
}

const closeLimitModal = () => {
    showLimitEditModal.value = false
    editingLimit.value = null
}

const saveLimit = async () => {
    if (!editingLimit.value) return
    limitSaving.value = true
    try {
        await api.put(`/api/surveyor-limits/${editingLimit.value.id}`, {
            limit_from: limitForm.value.limit_from,
            limit_to: limitForm.value.limit_to,
        })
        toast.success('Limit updated')
        // refresh limits
        const { data } = await api.get(`/api/surveyors/${selectedSurveyor.value.id}/limits`)
        selectedLimits.value = data.data || []
        closeLimitModal()
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to update limit')
    } finally {
        limitSaving.value = false
    }
}

const closeModal = () => {
    showModal.value = false
    modalExpertiseOpen.value = false
}

const closePasswordModal = () => {
    showPasswordModal.value = false
    passwordResetUser.value = null
    passwordForm.value = { password: '', password_confirmation: '' }
}

const validatePassword = (password) => {
    if (password.length < 8) return 'Password must be at least 8 characters'
    if (!/[A-Z]/.test(password)) return 'Password must include at least one uppercase letter'
    if (!/[a-z]/.test(password)) return 'Password must include at least one lowercase letter'
    if (!/[0-9]/.test(password)) return 'Password must include at least one number'
    return null
}

const confirmResetPassword = async () => {
    passwordError.value = ''

    if (!passwordForm.value.password) {
        passwordError.value = 'New password is required'
        return
    }

    const validationError = validatePassword(passwordForm.value.password)
    if (validationError) {
        passwordError.value = validationError
        return
    }

    if (passwordForm.value.password !== passwordForm.value.password_confirmation) {
        passwordError.value = 'Passwords do not match'
        return
    }

    passwordResetting.value = true
    try {
        await api.put(`/api/users/${passwordResetUser.value.id}/reset-password`, {
            password: passwordForm.value.password,
            password_confirmation: passwordForm.value.password_confirmation
        })

        toast.success(`Password reset successfully for ${passwordResetUser.value.name}`)
        closePasswordModal()
    } catch (e) {
        passwordError.value = e.response?.data?.message || 'Failed to reset password'
        toast.error(passwordError.value)
    } finally {
        passwordResetting.value = false
    }
}

const saveSurveyor = async () => {
    modalError.value = ''

    if (!modalForm.value.name) { modalError.value = 'Name is required'; return }
    if (!modalForm.value.email) { modalError.value = 'Email is required'; return }
    if ((!editMode.value || modalForm.value.update_password) && !modalForm.value.password) {
        modalError.value = 'Password is required'
        return
    }
    if (modalForm.value.password && modalForm.value.password !== modalForm.value.password_confirmation) {
        modalError.value = 'Passwords do not match'
        return
    }

    modalSaving.value = true
    try {
        const payload = {
            ...modalForm.value,
            roles: [modalForm.value.role],
            approval_limit: modalForm.value.approval_limit === '' ? null : Number(modalForm.value.approval_limit),
            update_password: editMode.value ? !!modalForm.value.update_password : true,
        }
        if (editMode.value && !modalForm.value.update_password) {
            payload.password = ''
            payload.password_confirmation = ''
        }

        if (editMode.value) {
            await api.put(`/api/users/${editId.value}`, payload)
            useSurveyorsStore().invalidate()
            toast.success('Surveyor updated successfully')
        } else {
            await api.post('/api/users', payload)
            useSurveyorsStore().invalidate()
            toast.success('Surveyor created successfully')
        }
        await fetchSurveyors()
        closeModal()
    } catch (e) {
        modalError.value = e.response?.data?.message || `Failed to ${editMode.value ? 'update' : 'create'} surveyor`
        toast.error(modalError.value)
    } finally {
        modalSaving.value = false
    }
}

const handleExport = async () => {
        const { default: ExcelJS } = await import('exceljs')

    const workbook = new ExcelJS.Workbook()
    const ws = workbook.addWorksheet('Surveyors')

    ws.columns = [
        { header: 'S.N.', key: 'sn', width: 8 },
        { header: 'Name of Surveyors / Firm', key: 'name', width: 30 },
        { header: 'Mobile', key: 'phone', width: 15 },
        { header: 'License No', key: 'license_no', width: 15 },
        { header: 'Email', key: 'email', width: 25 },
        { header: 'VAT/PAN No.', key: 'vat_pan_no', width: 15 },
        { header: 'Areas of Expertise', key: 'expertise', width: 25 },
        { header: 'Class', key: 'class', width: 10 },
    ]

    ws.getRow(1).font = { bold: true }

    rows.value.forEach(row => ws.addRow({
        sn: row.sn,
        name: row.name,
        phone: row.phone,
        license_no: row.license_no,
        email: row.email,
        vat_pan_no: row.vat_pan_no,
        expertise: row.expertise,
        class: row.class,
    }))

    const buffer = await workbook.xlsx.writeBuffer()
    const blob = new Blob([buffer], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    })
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `surveyors_${new Date().toISOString().split('T')[0]}.xlsx`
    a.click()
    URL.revokeObjectURL(url)

    toast.success(`Exported ${rows.value.length} surveyors successfully`)
}

useReloadOnReturn(() => fetchSurveyors())
onMounted(fetchSurveyors)
</script>
