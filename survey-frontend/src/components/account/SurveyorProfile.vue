<template>
    <AppLayout>
        <AppForm title="License / Company Profile" subtitle="Upload your surveyor license and optional company registration files."
            submit-label="Save Documents" :loading="saving" :show-cancel="false" @submit="save">
            <template #fields>
                <div class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <AppInput v-model="profile.company_name" label="Company Name" placeholder="Optional"
                            hint="Leave blank if you do not have a company." />
                        <AppInput type="file" label="Surveyor License Files" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx"
                            @change="onLicenseFiles" hint="You can upload one or multiple files." />
                        <AppInput type="file" label="Company Registration Files" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx"
                            @change="onCompanyFiles" hint="Optional. Leave empty if you do not have a company." />
                        <AppInput type="file" label="Logo" accept=".jpg,.jpeg,.png,.webp,.svg" @change="onLogoFile"
                            hint="Upload a square or rectangular logo (single file). Max 5MB." />
                        <AppInput type="file" label="Letterhead - Top Part" accept=".pdf,.jpg,.jpeg,.png,.webp" @change="onLetterheadTopFile"
                            hint="Top part of letterhead (single file). Max 1MB." />
                        <AppInput type="file" label="Letterhead - Bottom Part" accept=".pdf,.jpg,.jpeg,.png,.webp" @change="onLetterheadBottomFile"
                            hint="Bottom part of letterhead (single file). Max 1MB." />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <section class="rounded-2xl border border-gray-200 dark:border-gray-800 p-4">
                            <h3 class="font-semibold mb-3">Surveyor License</h3>
                            <div v-if="licenseDocuments.length" class="space-y-2">
                                <button v-for="doc in licenseDocuments" :key="doc.id" type="button"
                                    class="w-full text-left rounded-xl border border-gray-200 dark:border-gray-700 px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-800"
                                    @click="preview(doc)">
                                    {{ doc.original_name }}
                                </button>
                            </div>
                            <p v-else class="text-sm text-gray-500">Not uploaded yet.</p>
                        </section>

                        <section class="rounded-2xl border border-gray-200 dark:border-gray-800 p-4">
                            <h3 class="font-semibold mb-1">Company Registration</h3>
                            <p v-if="!profile.company_name" class="text-sm text-amber-600 dark:text-amber-400 mb-3">
                                Company name not submitted.
                            </p>
                            <div v-if="companyDocuments.length" class="space-y-2">
                                <button v-for="doc in companyDocuments" :key="doc.id" type="button"
                                    class="w-full text-left rounded-xl border border-gray-200 dark:border-gray-700 px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-800"
                                    @click="preview(doc)">
                                    {{ doc.original_name }}
                                </button>
                            </div>
                            <p v-else class="text-sm text-gray-500">Not uploaded yet.</p>
                        </section>

                        <section class="rounded-2xl border border-gray-200 dark:border-gray-800 p-4">
                            <h3 class="font-semibold mb-3">Branding</h3>
                            <div class="space-y-2">
                                <div>
                                    <h4 class="font-medium mb-1">Logo</h4>
                                    <button v-if="logoDocument" type="button"
                                        class="w-full text-left rounded-xl border border-gray-200 dark:border-gray-700 px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-800"
                                        @click="preview(logoDocument)">
                                        {{ logoDocument.original_name || 'Logo' }}
                                    </button>
                                    <p v-else class="text-sm text-gray-500">Not uploaded yet.</p>
                                </div>

                                <div>
                                    <h4 class="font-medium mb-1">Letterhead - Top</h4>
                                    <button v-if="letterheadTopDocument" type="button"
                                        class="w-full text-left rounded-xl border border-gray-200 dark:border-gray-700 px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-800"
                                        @click="preview(letterheadTopDocument)">
                                        {{ letterheadTopDocument.original_name || 'Top part' }}
                                    </button>
                                    <p v-else class="text-sm text-gray-500">Not uploaded yet.</p>
                                </div>

                                <div>
                                    <h4 class="font-medium mb-1">Letterhead - Bottom</h4>
                                    <button v-if="letterheadBottomDocument" type="button"
                                        class="w-full text-left rounded-xl border border-gray-200 dark:border-gray-700 px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-800"
                                        @click="preview(letterheadBottomDocument)">
                                        {{ letterheadBottomDocument.original_name || 'Bottom part' }}
                                    </button>
                                    <p v-else class="text-sm text-gray-500">Not uploaded yet.</p>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>
            </template>
        </AppForm>

        <AppTeleport v-model="previewOpen" :title="selectedDocument?.original_name || 'Preview'" size="xl">
            <div v-if="selectedDocument" class="space-y-4">
                <div v-if="selectedDocument.is_image">
                    <img :src="selectedDocument.file_url" class="max-h-[70vh] mx-auto rounded-xl object-contain" />
                </div>
                <iframe v-else :src="selectedDocument.file_url" class="w-full h-[70vh] rounded-xl border-0 bg-white" />
                <div class="flex justify-end">
                    <AppButton variant="secondary" @click="openSelected">Open</AppButton>
                </div>
            </div>
        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import AppLayout from '@/layouts/AppLayout.vue'
import AppForm from '@/components/ui/AppForm.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'

const profile = ref({ company_name: '' })
const licenseFiles = ref([])
const companyFiles = ref([])
const licenseDocuments = ref([])
const companyDocuments = ref([])
const logoFile = ref(null)
const letterheadTopFile = ref(null)
const letterheadBottomFile = ref(null)
const logoDocument = ref(null)
const letterheadTopDocument = ref(null)
const letterheadBottomDocument = ref(null)
const saving = ref(false)
const previewOpen = ref(false)
const selectedDocument = ref(null)

const onLicenseFiles = e => { licenseFiles.value = Array.from(e.target.files || []) }
const onCompanyFiles = e => { companyFiles.value = Array.from(e.target.files || []) }
const onLogoFile = e => { logoFile.value = e.target.files?.[0] || null }
const onLetterheadTopFile = e => { letterheadTopFile.value = e.target.files?.[0] || null }
const onLetterheadBottomFile = e => { letterheadBottomFile.value = e.target.files?.[0] || null }

const load = async () => {
    try {
        const { data } = await api.get('/api/surveyor-profile')
        profile.value = { ...data.user, company_name: data.user?.company_name || '' }
        licenseDocuments.value = data.license_documents || []
        companyDocuments.value = data.company_registration_documents || []
        logoDocument.value = data.logo_document || data.branding?.logo || null
        letterheadTopDocument.value = data.letterhead_top_document || data.branding?.letterhead_top || null
        letterheadBottomDocument.value = data.letterhead_bottom_document || data.branding?.letterhead_bottom || null
    } catch {
        toast.error('Failed to load surveyor profile')
    }
}

const save = async () => {
    saving.value = true
    try {
        const form = new FormData()
        form.append('company_name', profile.value.company_name || '')
        licenseFiles.value.forEach(file => form.append('license_files[]', file))
        companyFiles.value.forEach(file => form.append('company_registration_files[]', file))
            if (logoFile.value) form.append('logo_file', logoFile.value)
            if (letterheadTopFile.value) form.append('letterhead_top_file', letterheadTopFile.value)
            if (letterheadBottomFile.value) form.append('letterhead_bottom_file', letterheadBottomFile.value)
        const { data } = await api.post('/api/surveyor-profile', form, { headers: { 'Content-Type': 'multipart/form-data' } })
        profile.value = data.data.user || profile.value
        licenseDocuments.value = data.data.license_documents || []
        companyDocuments.value = data.data.company_registration_documents || []
            logoDocument.value = data.data.logo_document || data.data.branding?.logo || logoDocument.value
            letterheadTopDocument.value = data.data.letterhead_top_document || data.data.branding?.letterhead_top || letterheadTopDocument.value
            letterheadBottomDocument.value = data.data.letterhead_bottom_document || data.data.branding?.letterhead_bottom || letterheadBottomDocument.value
        licenseFiles.value = []
        companyFiles.value = []
            logoFile.value = null
            letterheadTopFile.value = null
            letterheadBottomFile.value = null
        toast.success(data.message || 'Saved')
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to save documents')
    } finally {
        saving.value = false
    }
}

const preview = doc => {
    selectedDocument.value = doc
    previewOpen.value = true
}

const openSelected = () => {
    window.open(selectedDocument.value?.file_url, '_blank')
}

onMounted(load)
</script>
