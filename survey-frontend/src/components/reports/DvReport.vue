<template>
    <div class="min-h-screen bg-gray-100 dark:bg-gray-950">

        <!-- Loading Overlay -->
        <div v-if="generating" class="fixed inset-0 bg-black/50 z-50 flex justify-center items-center">
            <div class="bg-white dark:bg-gray-900 p-6 rounded-2xl flex flex-col items-center gap-3 shadow-xl">
                <Loader2 class="w-10 h-10 animate-spin text-blue-500" />
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Generating PDF...</p>
            </div>
        </div>

        <!-- Report Wrapper -->
        <div ref="reportRef" class="px-2 py-2 w-[210mm] mx-auto transition-transform duration-200 origin-top"
            :style="{ transform: `scale(${zoomLevel / 100})` }">
            <div class="report-page box-border bg-white shadow-xl rounded-xl text-[11px] leading-tight text-gray-800 space-y-4"
                style="padding: 48px 48px 48px 96px; min-height: 297mm;">

                <!-- Header -->
                <div class="flex justify-between items-center gap-3 border-b border-gray-300 pb-3">
                    <img src="https://dummyimage.com/64x64/4f46e5/ffffff&text=GI" alt="Company Logo"
                        class="w-14 h-14 shrink-0" />
                    <div class="flex-1 text-center min-w-0">
                        <h1 class="text-lg font-bold">भोल्कसफ्ट प्राइभेट लिमिटेड</h1>
                        <p class="text-sm">शान्तिनगर, काठमाडौं</p>
                        <p class="text-[10px]">फोन न. : ०१५७०५७६३, ०१५५१०६४८</p>
                    </div>
                    <div class="w-14 h-14 shrink-0" />
                </div>

                <!-- Title -->
                <div class="text-center border-b border-gray-300 pb-3">
                    <h2 class="text-base font-bold">दावी फछ्यौट पुर्जी</h2>
                    <p class="text-right text-xs text-gray-500">Print Date : {{ printDate }}</p>
                </div>

                <!-- Detail Rows -->
                <div class="space-y-1.5">
                    <div class="grid grid-cols-[110px_minmax(0,1fr)] gap-3">
                        <div class="font-bold">विभाग</div>
                        <div class="min-w-0 break-words">{{ claim.department }}</div>
                    </div>
                    <div class="grid grid-cols-[110px_minmax(0,1fr)] gap-3">
                        <div class="font-bold">दावी नम्बर</div>
                        <div class="min-w-0 break-words">{{ claim.claim_no }}</div>
                    </div>
                    <div class="grid grid-cols-[110px_minmax(0,1fr)] gap-3">
                        <div class="font-bold">विमित</div>
                        <div class="min-w-0 break-words">{{ claim.insured_np }}</div>
                    </div>
                    <div class="grid grid-cols-[110px_minmax(0,1fr)] gap-3">
                        <div class="font-bold">दावी कर्ता</div>
                        <div class="min-w-0 break-words">{{ claim.claimant }}</div>
                    </div>
                    <div class="grid grid-cols-[110px_minmax(0,1fr)] gap-3">
                        <div class="font-bold">क्षतिको विवरण</div>
                        <div class="min-w-0 break-words">{{ claim.damage_detail }}</div>
                    </div>
                    <div class="grid grid-cols-[110px_minmax(0,1fr)] gap-3">
                        <div class="font-bold">नट न</div>
                        <div class="min-w-0 break-words">{{ claim.nut_no }}</div>
                    </div>
                    <div class="grid grid-cols-[110px_minmax(0,1fr)_auto] gap-3 items-start">
                        <div class="font-bold">गाडी न</div>
                        <div class="min-w-0 break-words">{{ claim.vehicle_no }}</div>
                        <div class="text-right text-gray-500 whitespace-nowrap">Ref No. : {{ claim.ref_no || '-' }}
                        </div>
                    </div>
                </div>

                <!-- Body Paragraph -->
                <p class="text-justify leading-snug">
                    बीमक श्री {{ claim.insurer }} बाट मेरो/हाम्रो नाममा जारी भएको बीमालेख न.
                    {{ claim.policy_no }} अन्तर्गत बीमा भएकोमा मिति {{ claim.incident_date }}
                    मा घट्नावाट भएको क्षति/मेरो जीवनमाको प्रतिवृद्धि वापतको तपसिलमा उल्लेख
                    भएका शीर्षक र यो अन्तर्गत उल्लेखित रकम समेत जम्मा रकम रु.
                    {{ claim.amount_np }} मात्र : उपलब्ध गराएमा बीमकलाई यस दावी अन्तर्गत
                    भविष्यमा मुक्त गरिदिन मन्जुर पद्दछु पद्छौ । यसमा अन्यथा भए गरेमा यसै
                    कागजको आधारमा वदर गरिदिन मञ्जुर छु भनी राजीखुशी साथ यो सही छाप गरि
                    दिए/दियौं ।
                </p>

                <!-- Tapsil -->
                <div class="space-y-1.5">
                    <p class="font-bold underline">तपसिल:</p>
                    <div class="grid grid-cols-[28px_1fr_28px_110px] gap-2 items-start">
                        <div>१</div>
                        <div class="text-right">बीमित सवारीको क्षति</div>
                        <div class="text-right">रु.</div>
                        <div class="text-right whitespace-nowrap">{{ claim.amount_formatted }}</div>
                    </div>
                    <div class="grid grid-cols-[1fr_160px] gap-2 items-start">
                        <div></div>
                        <div class="text-center font-bold border-t border-black pt-1">
                            क्षतिको जम्मा मूल्यांकन रु. {{ claim.amount_formatted }}
                        </div>
                    </div>
                </div>

                <!-- Bank Details -->
                <div class="space-y-1.5">
                    <p class="text-justify leading-snug">
                        उल्लेखित दावी रकम महा/मी तल उल्लेखित बैंक खातामा जम्मा गरिदिएमा महा/मीलाई मन्जुर छ ।
                    </p>
                    <p class="font-bold underline">BANK DETAILS</p>
                    <div class="grid grid-cols-[110px_16px_minmax(0,1fr)] gap-2">
                        <div class="font-bold">ACCOUNT NAME</div>
                        <div class="text-center">:</div>
                        <div class="min-w-0 break-words">{{ bank.account_name }}</div>
                    </div>
                    <div class="grid grid-cols-[110px_16px_minmax(0,1fr)] gap-2">
                        <div class="font-bold">BANK NAME</div>
                        <div class="text-center">:</div>
                        <div class="min-w-0 break-words">{{ bank.bank_name }}</div>
                    </div>
                    <div class="grid grid-cols-[110px_16px_minmax(0,1fr)] gap-2">
                        <div class="font-bold">BRANCH NAME</div>
                        <div class="text-center">:</div>
                        <div class="min-w-0 break-words">{{ bank.branch_name }}</div>
                    </div>
                    <div class="grid grid-cols-[110px_16px_minmax(0,1fr)] gap-2">
                        <div class="font-bold">A/C NO.</div>
                        <div class="text-center">:</div>
                        <div class="min-w-0 break-words">{{ bank.account_no }}</div>
                    </div>
                </div>

                <p class="text-[10px]">{{ claim.bs_date }}</p>

                <!-- Signature Section -->
                <div class="grid grid-cols-2 gap-3 mt-1 text-[10px]">
                    <!-- Left: बीमितको तर्फबाट -->
                    <div class="space-y-0.5">
                        <p class="font-bold">बीमितको तर्फबाट</p>
                        <p>बीमितको सहि:</p>
                        <p>नाम थर: {{ claim.insured_np }}</p>
                        <p class="mt-2">मिति:</p>
                        <p>कार्यालयको छाप:</p>

                        <div class="grid grid-cols-2 gap-2 mt-2">
                            <div class="space-y-0.5">
                                <p class="font-bold">साक्षी</p>
                                <p>साक्षीको सहि:</p>
                                <p>नाम थर:</p>
                                <p>ठेगाना:</p>
                                <p>मिति:</p>
                            </div>
                            <div class="space-y-0.5">
                                <p class="font-bold">भुक्तानी पाउने</p>
                                <p>रकम: रु. {{ claim.amount_formatted }}</p>
                                <p>सहि:</p>
                                <p>नाम थर: {{ bank.account_name }}</p>
                                <p>ठेगाना:</p>
                                <p>मिति:</p>
                            </div>
                        </div>
                    </div>

                    <!-- Right: बीमकको तर्फबाट -->
                    <div class="space-y-0.5">
                        <p class="font-bold">बीमकको तर्फबाट जारी गर्ने अधिकारीको</p>
                        <p>हस्ताक्षर:</p>
                        <div class="h-6"></div>
                        <p>नाम थर: {{ authority.name }}</p>
                        <p>पद: {{ authority.position }}</p>
                        <p>मिति: {{ authority.date }}</p>
                        <p>स्वीकृत गर्ने अधिकारी : {{ authority.name }}</p>
                        <p>कार्यालयको छाप:</p>
                        <div class="h-10 w-10 mt-1">
                            <img src="https://dummyimage.com/64x64/4f46e5/ffffff&text=GI" alt="Office Stamp"
                                class="rounded-full" />
                        </div>

                        <div class="mt-3 space-y-0.5">
                            <p class="font-bold">बैंक तथा वित्तीय संस्थाको तर्फेबाट (यदि आवश्यक भएमा)</p>
                            <p>हस्ताक्षर:</p>
                            <p>नाम थर:</p>
                            <p>पद:</p>
                            <p>मिति:</p>
                            <p>कार्यालयको छाप:</p>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Floating Download Button -->
        <div class="fixed bottom-8 right-8 z-40 flex items-center">

            <!-- Zoom Controls -->
            <button @click="zoomOut"
                class="flex items-center justify-center w-10 h-10 rounded-full bg-gray-700 hover:bg-gray-600 text-white shadow-lg transition-all cursor-pointer"
                title="Zoom Out">
                <ZoomOut class="w-4 h-4" />
            </button>

            <span class="px-2 py-1 rounded-full bg-gray-700 text-white text-xs font-semibold min-w-[48px] text-center">
                {{ zoomLevel }}%
            </span>

            <button @click="zoomIn"
                class="flex items-center justify-center w-10 h-10 rounded-full bg-gray-700 hover:bg-gray-600 text-white shadow-lg transition-all cursor-pointer"
                title="Zoom In">
                <ZoomIn class="w-4 h-4" />
            </button>



            <!-- Download -->
            <button @click="download" :disabled="generating"
                class="flex items-center gap-2 px-5 py-3 rounded-full bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-sm font-semibold shadow-lg transition-all cursor-pointer">
                <Loader2 v-if="generating" class="w-4 h-4 animate-spin" />
                <Download v-else class="w-4 h-4" />
                {{ generating ? 'Generating...' : 'Download PDF' }}
            </button>

        </div>
    </div>
</template>
<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref } from 'vue'
import { Download, Loader2, ZoomIn, ZoomOut } from 'lucide-vue-next'
import { usePdfGenerator } from '@/composables/usePdfGenerator'
import api from '@/lib/axios'

const props = defineProps({
    claim: { type: Object, required: true },
    bank: { type: Object, required: true },
    authority: { type: Object, required: true },
    clientId: { type: [Number, String], default: null },
    printDate: { type: String, default: () => formatAdDate() },
})

const reportRef = ref(null)
const generating = ref(false)
const zoomLevel = ref(100)
const { generatePDF } = usePdfGenerator()

const zoomIn = () => { if (zoomLevel.value < 200) zoomLevel.value += 10 }
const zoomOut = () => { if (zoomLevel.value > 50) zoomLevel.value -= 10 }

const emit = defineEmits(['dv-sent'])

const download = async () => {
    generating.value = true
    try {
        await generatePDF(reportRef.value, `discharge-${props.claim.claim_no}.pdf`)
        
        // Mark DV as sent to client after successful download
        if (props.clientId) {
            try {
                await api.post('/api/mark-dv-sent', { claim_id: props.clientId })
                emit('dv-sent')
            } catch (e) {
                console.error('Failed to mark DV as sent:', e)
                // Don't show error to user as download was successful
            }
        }
    } finally {
        generating.value = false
    }
}
</script>
