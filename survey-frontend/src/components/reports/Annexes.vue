<template>
    <section v-if="showWorkshopPanPage"
        data-page-type="annex"
        class="report-page report-annex-page report-pan-page bg-white text-gray-900 font-serif">
        <div class="flex items-start justify-between gap-4 border-b border-gray-200 pb-3">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-gray-500">Annex</p>
                <h3 class="mt-1 text-lg font-bold text-gray-900">VAT/PAN Details</h3>
                <p v-if="props.workshopName" class="mt-1 text-sm text-gray-600">
                    {{ props.workshopName }}
                </p>
            </div>
            <div class="text-right text-xs text-gray-500">
                <p v-if="primaryPanDetail?.pan" class="font-semibold text-gray-700">
                    PAN: {{ primaryPanDetail.pan }}
                </p>
                <p v-if="panLoading">Fetching saved workshop details...</p>
            </div>
        </div>

        <div v-if="panLoading" class="flex flex-1 items-center justify-center py-10 text-sm text-gray-500">
            Loading VAT/PAN details...
        </div> 

        <div v-else-if="panError"
            class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ panError }}
        </div>

        <div v-else-if="primaryPanDetail" class="mt-4 space-y-4">
            <div class="rounded-xl border border-gray-200 p-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500">PAN Detail</h4>
                <table class="mt-2 w-full text-sm">
                    <tbody>
                        <tr class="border-b border-gray-100">
                            <td class="w-1/3 py-1 text-gray-600">PAN</td>
                            <td class="py-1 font-semibold">{{ primaryPanDetail.pan }}</td>
                        </tr>
                        <tr class="border-b border-gray-100">
                            <td class="py-1 text-gray-600">Name (English)</td>
                            <td class="py-1 font-semibold">{{ primaryPanDetail.nameEng }}</td>
                        </tr>
                        <tr class="border-b border-gray-100">
                            <td class="py-1 text-gray-600">Name (Nepali)</td>
                            <td class="py-1">{{ primaryPanDetail.nameNep }}</td>
                        </tr>
                        <tr class="border-b border-gray-100">
                            <td class="py-1 text-gray-600">Address</td>
                            <td class="py-1">{{ primaryPanDetail.address }}</td>
                        </tr>
                        <tr class="border-b border-gray-100">
                            <td class="py-1 text-gray-600">Ward</td>
                            <td class="py-1">{{ primaryPanDetail.ward }}</td>
                        </tr>
                        <tr class="border-b border-gray-100">
                            <td class="py-1 text-gray-600">Office</td>
                            <td class="py-1 text-xs">{{ primaryPanDetail.office }}</td>
                        </tr>
                        <tr>
                            <td class="py-1 text-gray-600">Registration Date</td>
                            <td class="py-1">{{ primaryPanDetail.effectiveRegistrationDate }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="businessDetails.length" class="rounded-xl border border-gray-200 p-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500">Business Details</h4>
                <table class="mt-2 w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="px-2 py-1 text-left text-xs font-semibold text-gray-700">Trade Name (Eng)</th>
                            <th class="px-2 py-1 text-left text-xs font-semibold text-gray-700">Trade Name (Nep)</th>
                            <th class="px-2 py-1 text-left text-xs font-semibold text-gray-700">Main Business</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(biz, idx) in businessDetails" :key="idx" class="border-b border-gray-100">
                            <td class="px-2 py-1 text-xs">{{ biz.trade_Name_Eng }}</td>
                            <td class="px-2 py-1 text-xs">{{ biz.trade_Name_Nep }}</td>
                            <td class="px-2 py-1 text-xs">
                                <span :class="biz.main_Business === 'Y' ? 'font-semibold text-green-600' : 'text-gray-500'">
                                    {{ biz.main_Business === 'Y' ? '✓ Yes' : 'No' }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="registrationDetails.length" class="rounded-xl border border-gray-200 p-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500">Registration Details</h4>
                <table class="mt-2 w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="px-2 py-1 text-left text-xs font-semibold text-gray-700">Account Type</th>
                            <th class="px-2 py-1 text-left text-xs font-semibold text-gray-700">Reg. Date</th>
                            <th class="px-2 py-1 text-left text-xs font-semibold text-gray-700">Filing Period</th>
                            <th class="px-2 py-1 text-left text-xs font-semibold text-gray-700">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(reg, idx) in registrationDetails" :key="idx" class="border-b border-gray-100">
                            <td class="px-2 py-1 text-xs">{{ reg.acctType }}</td>
                            <td class="px-2 py-1 text-xs">{{ reg.registrationDate }}</td>
                            <td class="px-2 py-1 text-xs">{{ reg.filing_Period }}</td>
                            <td class="px-2 py-1 text-xs">
                                <span :class="reg.accountStatus === 'Active' ? 'font-semibold text-green-600' : 'text-red-500'">
                                    {{ reg.accountStatus }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="taxClearanceDetails.length" class="rounded-xl border border-gray-200 p-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500">Tax Clearance</h4>
                <table class="mt-2 w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="px-2 py-1 text-left text-xs font-semibold text-gray-700">Fiscal Year</th>
                            <th class="px-2 py-1 text-left text-xs font-semibold text-gray-700">Return Verified Date</th>
                            <th class="px-2 py-1 text-left text-xs font-semibold text-gray-700">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(tax, idx) in taxClearanceDetails" :key="idx" class="border-b border-gray-100">
                            <td class="px-2 py-1 text-xs">{{ tax.fiscalYear }}</td>
                            <td class="px-2 py-1 text-xs">{{ tax.returnVerifiedDate }}</td>
                            <td class="px-2 py-1 text-xs">
                                <span :class="tax.status === 'Cleared' ? 'font-semibold text-green-600' : 'text-amber-600'">
                                    {{ tax.status }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-else class="mt-4 rounded-xl border border-dashed border-gray-300 px-4 py-6 text-sm text-gray-500">
            No VAT/PAN details found for this workshop.
        </div>
    </section>

    <section v-for="(pageDocuments, pageIndex) in annexPages" :key="`annex-page-${pageIndex}`"
        data-page-type="annex"
        :class="[
            'report-page report-annex-page bg-white text-gray-900 font-serif',
            { 'report-annex-page-single': pageDocuments.length === 1 }
        ]"
    >
        <figure 
            v-for="entry in pageDocuments" 
            :key="entry.key" 
            class="report-annex-item annex-item"
            :style="{ '--annex-item-height': entry.actualItemHeightMm + 'mm' }"
        >
            <figcaption v-if="entry.displayCategoryHeading" class="text-sm font-semibold">
                {{ formatCategory(entry.doc.category) }}
            </figcaption>
            <div class="annex-image-frame">
                <img
                    :src="getFileUrl(entry.doc)"
                    :alt="entry.doc.category"
                    :data-width="entry.doc.image_width"
                    :data-height="entry.doc.image_height"
                    class="annex-image"
                    @load="setImageLayout(entry.key, $event)"
                />
            </div>
        </figure>
    </section>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue'
import api from '@/lib/axios'

const props = defineProps({
    uploadedDocuments: {
        type: Array,
        default: () => []
    },
    workshopId: {
        type: [String, Number],
        default: null
    },
    workshopName: {
        type: String,
        default: ''
    }
})

const pageContentWidthMm  = 182
const pageContentHeightMm = 267
const pageItemGapMm       = 8
const captionAndGapMm     = 9
const minSharedItemHeightMm = 50
const fullPageHeightRatio   = 0.85
const maxImagesPerPage      = 3     // safety cap

// ref so computed reacts when layouts change
const imageLayouts = reactive({})
const layoutsReady = ref(0) // increment to force recompute
const panLoading = ref(false)
const panError = ref('')
const workshopPanData = ref(null)

const hasWorkshopId = computed(() => props.workshopId !== null && props.workshopId !== undefined && String(props.workshopId).trim() !== '')

const primaryPanDetail = computed(() => workshopPanData.value?.panDetails?.[0] || null)
const businessDetails = computed(() => workshopPanData.value?.businessDetail || [])
const registrationDetails = computed(() => workshopPanData.value?.panRegistrationDetail || [])
const taxClearanceDetails = computed(() => workshopPanData.value?.panTaxClearance || [])
const showWorkshopPanPage = computed(() => panLoading.value || !!primaryPanDetail.value)

const isImageType = (mimeOrExt) => {
    if (!mimeOrExt) return false
    const v = String(mimeOrExt).toLowerCase()
    return v.startsWith('image/') ||
        ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'].some(ext => v.endsWith(ext))
}

const imageDocuments = computed(() =>
    props.uploadedDocuments.filter(doc => isImageType(doc.file_type))
)

const getImageAspectRatio = (doc, key) => {
    // Prefer DB-stored dimensions
    const storedW = getPositiveNumber(doc?.image_width)
    const storedH = getPositiveNumber(doc?.image_height)
    if (storedW && storedH) return storedW / storedH

    // Fall back to runtime layout
    return imageLayouts[key]?.aspectRatio || null
}

const getPositiveNumber = (value) => {
    const n = Number(value)
    return Number.isFinite(n) && n > 0 ? n : null
}

const loadWorkshopPan = async () => {
  

    if (!hasWorkshopId.value) {
        workshopPanData.value = null
        panError.value = ''
        return
    }

    panLoading.value = true
    panError.value = ''
    workshopPanData.value = null

    try {
        const res = await api.get(`/api/workshop-pan/${props.workshopId}`)
        if (res.data?.success) {
            workshopPanData.value = res.data?.data || null
        } else {
            throw new Error(res.data?.message || 'Could not load VAT/PAN details')
        }
    } catch (error) {
        panError.value = error?.response?.data?.message || error?.message || 'Failed to load VAT/PAN details'
    } finally {
        panLoading.value = false
      
    }
}

watch(
    () => props.workshopId,
    () => {
        loadWorkshopPan()
    },
    { immediate: true }
)

const estimateImageHeightMm = (doc, key) => {
    const aspectRatio = getImageAspectRatio(doc, key)
    if (!aspectRatio) return minSharedItemHeightMm

    const imageHeightAtContentWidth = pageContentWidthMm / aspectRatio
    // Return only the estimated image height, caption height is handled conditionally in annexPages
    return Math.min(pageContentHeightMm, Math.max(minSharedItemHeightMm, imageHeightAtContentWidth))
}

const imageEntries = computed(() => {
    void layoutsReady.value // Recompute once image layouts are measured.
    return imageDocuments.value.map((doc, index) => {
        const key         = doc.id ?? doc.file_path ?? doc.file_url ?? doc.url ?? `image-${index}`
        const imageHeight = estimateImageHeightMm(doc, key) // This is the natural scaled image height
        const isFullPage  = imageHeight >= pageContentHeightMm * fullPageHeightRatio

        // Max height for the image part of a shared item slot (total slot - potential caption height)
        const maxAllowedImageHeightOnSharedPageMm = pageContentHeightMm * 0.31 - captionAndGapMm

        // The height the image will actually take up.
        // If it's a full page, it takes its natural scaled height.
        // If it's sharing, it's capped by the shared slot's image height.
        const effectiveImageHeightMm = isFullPage
            ? imageHeight
            : Math.min(imageHeight, maxAllowedImageHeightOnSharedPageMm)

        return {
            doc,
            key,
            imageHeightMm: imageHeight, // The natural scaled height
            isFullPage,
            effectiveImageHeightMm: effectiveImageHeightMm, // The height it will actually render at
            category: doc.category
        }
    })
})

const annexPages = computed(() => {
    const pages = []
    let currentPage   = []
    let currentHeight = 0
    let previousCategoryOnPage = null // Tracks category for current page to decide caption display

    for (const entry of imageEntries.value) {
        // --- Calculate item's potential height if placed on current page ---
        // Assume it will display a heading if category changes from previous on this page
        const potentialDisplayCategoryHeading = entry.category !== previousCategoryOnPage
        const potentialCaptionHeight = potentialDisplayCategoryHeading ? captionAndGapMm : 0

        // The height this item *would* occupy if placed on the current page, including its image and its *potential* caption.
        const itemOccupiedHeightWithPotentialCaption = entry.effectiveImageHeightMm + potentialCaptionHeight

        // Gap is added *before* the item if it's not the very first item on the page
        const gapBeforeItem = currentPage.length > 0 ? pageItemGapMm : 0
        const potentialNextPageHeight = currentHeight + gapBeforeItem + itemOccupiedHeightWithPotentialCaption

        // --- Page break conditions ---
        const shouldBreak =
            entry.isFullPage || // Full-page image always gets its own page
            (currentPage.length > 0 && ( // If there are already items on the page
                potentialNextPageHeight > pageContentHeightMm || // Exceeds page height
                currentPage.length >= maxImagesPerPage // Exceeds max items
            ))

        if (shouldBreak) {
            if (currentPage.length > 0) {
                pages.push(currentPage)
            }
            // Start a new page
            currentPage = []
            currentHeight = 0
            previousCategoryOnPage = null // Reset category tracking for the new page
        }

        // --- Add item to current page ---
        // Re-evaluate displayCategoryHeading for the item on its *actual* page
        const finalDisplayCategoryHeading = entry.category !== previousCategoryOnPage
        const finalCaptionHeight = finalDisplayCategoryHeading ? captionAndGapMm : 0
        const actualItemHeightMm = entry.effectiveImageHeightMm + finalCaptionHeight

        currentPage.push({
            ...entry,
            displayCategoryHeading: finalDisplayCategoryHeading,
            actualItemHeightMm: actualItemHeightMm // This is the height for the CSS variable
        })

        // Update current page height and previous category
        // Add gap *before* the current item if it's not the first item on the page
        currentHeight += (currentPage.length > 1 ? pageItemGapMm : 0) + actualItemHeightMm
        previousCategoryOnPage = entry.category
    }

    if (currentPage.length > 0) {
        pages.push(currentPage)
    }
    return pages
})

const setImageLayout = (key, event) => {
    const image = event.target
    if (!image?.naturalWidth || !image?.naturalHeight) return
    imageLayouts[key] = {
        width:       image.naturalWidth,
        height:      image.naturalHeight,
        aspectRatio: image.naturalWidth / image.naturalHeight,
    }
    layoutsReady.value++ // trigger recompute
}

const formatCategory = (category) => {
    if (!category) return ''
    return category.split('_').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ')
}

const getFileUrl = (doc) => {
    if (!doc) return ''
    if (doc.file_url?.startsWith('http')) return doc.file_url
    if (doc.file_path) {
        let cleanPath = doc.file_path
        if (cleanPath.startsWith('storage/')) cleanPath = cleanPath.substring(8)
        // Use the same backend base URL as our axios client; falling back to env vars if needed.
        const baseUrl =
            (api?.defaults?.baseURL) ||
            import.meta.env.VITE_API_BASE_URL ||
            import.meta.env.VITE_BACKEND_URL ||
            window.location.origin
        return `${baseUrl}/api/file-proxy/${cleanPath}`
    }
    return doc.url ?? ''
}
</script>

<style scoped>
.annex-item {
    display: flex;
    flex-direction: column;
    width: 100%;
    height: var(--annex-item-height);
    flex: 0 0 var(--annex-item-height);
    min-height: 0;
    gap: 3mm;
    margin: 0;
}

.annex-image-frame {
    flex: 1;
    min-height: 0;
    display: flex;
    align-items: flex-start;
    justify-content: flex-start;
    overflow: hidden;
}

@media screen {
    .annex-image {
        width: 100%;
        height: auto;
        max-height: none;
    }
}

@media print {
    .annex-image {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }
}
</style>
