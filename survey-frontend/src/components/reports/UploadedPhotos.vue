<template>
    <section v-for="(pagePhotos, pageIndex) in photoPages" :key="`photo-page-${pageIndex}`" data-page-type="annex"
        :class="[
            'report-page report-annex-page bg-white text-gray-900 font-serif',
            { 'report-annex-page-single': pagePhotos.length === 1 }
        ]">
        <figure v-for="entry in pagePhotos" :key="entry.key" class="report-annex-item annex-item"
            :style="{ '--annex-item-height': entry.actualItemHeightMm + 'mm' }">
            <div class="annex-image-frame">
                <div v-if="entry.doc.photo_metadata?.ai_flagged" class="annex-badge amber">Suspicious</div>
                <div v-if="entry.doc.photo_metadata?.duplicate_of" class="annex-badge red duplicate">Duplicate</div>
                <img :src="getFileUrl(entry.doc)" :alt="entry.doc.original_name" :data-width="entry.doc.image_width"
                    :data-height="entry.doc.image_height" class="annex-image"
                    @load="setImageLayout(entry.key, $event)" />
            </div>

            <!-- Caption -->
            <figcaption class="annex-caption">
                <span class="annex-caption-item whitespace-nowrap">
                    <span class="annex-caption-label">Taken at:</span>
                    <span v-if="entry.doc.captured_at">{{ formatDate(entry.doc.captured_at) }}</span>
                    <span v-else class="text-gray-400 italic">Not detected</span>
                </span>
                <span class="annex-caption-item whitespace-nowrap">
                    <span class="annex-caption-label">Location:</span>
                    <span v-if="entry.doc.place_name">{{ entry.doc.place_name }}</span>
                    <span v-else class="text-gray-400 italic">Not detected</span>
                </span>
            </figcaption>
        </figure>
    </section>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { computed, reactive, ref } from 'vue'
import api from '@/lib/axios'

const props = defineProps({
    uploadedPhotos: {
        type: Array,
        default: () => []
    }
})




const pageContentWidthMm = 182
const pageContentHeightMm = 267
const pageItemGapMm = 8
const minSharedItemHeightMm = 50
const fullPageHeightRatio = 0.85
const maxImagesPerPage = 3
const captionHeightMm = 10  // reserved height for caption below each image

const imageLayouts = reactive({})
const layoutsReady = ref(0)

const getPositiveNumber = (value) => {
    const n = Number(value)
    return Number.isFinite(n) && n > 0 ? n : null
}

const getImageAspectRatio = (doc, key) => {
    const storedW = getPositiveNumber(doc?.image_width)
    const storedH = getPositiveNumber(doc?.image_height)
    if (storedW && storedH) return storedW / storedH
    return imageLayouts[key]?.aspectRatio || null
}

const estimateImageHeightMm = (doc, key) => {
    const aspectRatio = getImageAspectRatio(doc, key)
    if (!aspectRatio) return minSharedItemHeightMm
    const imageHeightAtContentWidth = pageContentWidthMm / aspectRatio
    return Math.min(pageContentHeightMm, Math.max(minSharedItemHeightMm, imageHeightAtContentWidth))
}

// ─── Date formatter (mirrors first component) ─────────────────────────────────
const formatDate = (dateString) => {
    if (!dateString) return '—'
    return `${formatAdDate(dateString)} ${new Date(dateString).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`
}

const photoEntries = computed(() => {
    void layoutsReady.value // Recompute once image layouts are measured.
    return props.uploadedPhotos.map((doc, index) => {
        const key = doc.id ?? doc.file_path ?? `photo-${index}`
        const imageHeight = estimateImageHeightMm(doc, key)
        const isFullPage = imageHeight >= pageContentHeightMm * fullPageHeightRatio

        const hasCaption = true
        const effectiveCaptionHeightMm = hasCaption ? captionHeightMm : 0

        // Max height for the image part on a shared page (approx 1/3 of page minus gaps and caption)
        const maxAllowedImageHeightOnSharedPageMm =
            pageContentHeightMm * 0.31 - pageItemGapMm * 2 - effectiveCaptionHeightMm

        const effectiveImageHeightMm = isFullPage
            ? imageHeight
            : Math.min(imageHeight, maxAllowedImageHeightOnSharedPageMm)

        // Total item height includes image + caption
        const totalItemHeightMm = effectiveImageHeightMm + effectiveCaptionHeightMm

        return {
            doc,
            key,
            imageHeightMm: imageHeight,
            isFullPage,
            effectiveImageHeightMm,
            effectiveCaptionHeightMm,
            totalItemHeightMm,
        }
    })
})

const photoPages = computed(() => {
    const pages = []
    let currentPage = []
    let currentHeight = 0

    for (const entry of photoEntries.value) {
        const gapBeforeItem = currentPage.length > 0 ? pageItemGapMm : 0
        const potentialNextPageHeight = currentHeight + gapBeforeItem + entry.totalItemHeightMm

        const shouldBreak =
            entry.isFullPage ||
            (currentPage.length > 0 && (
                potentialNextPageHeight > pageContentHeightMm ||
                currentPage.length >= maxImagesPerPage
            ))

        if (shouldBreak) {
            if (currentPage.length > 0) pages.push(currentPage)
            currentPage = []
            currentHeight = 0
        }

        currentPage.push({
            ...entry,
            actualItemHeightMm: entry.totalItemHeightMm
        })

        currentHeight +=
            (currentPage.length > 1 ? pageItemGapMm : 0) + entry.totalItemHeightMm
    }

    if (currentPage.length > 0) pages.push(currentPage)
    return pages
})

const setImageLayout = (key, event) => {
    const image = event.target
    if (!image?.naturalWidth || !image?.naturalHeight) return
    imageLayouts[key] = {
        width: image.naturalWidth,
        height: image.naturalHeight,
        aspectRatio: image.naturalWidth / image.naturalHeight,
    }
    layoutsReady.value++
}

const getFileUrl = (doc) => {
    if (!doc) return ''
    if (doc.file_url?.startsWith('http')) return doc.file_url
    if (doc.file_path) {
        let cleanPath = doc.file_path
        if (cleanPath.startsWith('storage/')) cleanPath = cleanPath.substring(8)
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
    gap: 2mm;
    margin: 0;
}

.annex-image-frame {
    flex: 1;
    min-height: 0;
    display: flex;
    align-items: flex-start;
    justify-content: flex-start;
    overflow: hidden;
    position: relative;
}

.annex-badge {
    position: absolute;
    left: 3mm;
    top: 3mm;
    z-index: 2;
    border-radius: 9999px;
    padding: 1mm 2.5mm;
    color: #fff;
    font-size: 7pt;
    font-weight: 700;
    line-height: 1;
}

.annex-badge.amber { background: #f59e0b; }
.annex-badge.red { background: #ef4444; }
.annex-badge.duplicate { top: 8mm; }

.annex-caption {
    flex-shrink: 0;
    display: flex;
    flex-wrap: wrap;
    gap: 0 6mm;
    font-size: 7.5pt;
    color: #444;
    line-height: 1.4;
    padding-top: 1mm;
    border-top: 0.25pt solid #ccc;
}

.annex-caption-label {
    font-weight: 600;
    color: #222;
}

.annex-caption-item {
    display: inline-flex;
    gap: 1.5mm;
    align-items: baseline;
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

    .annex-caption {
        color: #333;
    }
}
</style>
