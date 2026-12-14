<script setup>
import { computed } from 'vue'
import ItemsTable from './ItemsTable.vue'
import ReportTable from './ReportTable.vue'
import ReportComment from './ReportComment.vue'
import ReportCommentPanel from './ReportCommentPanel.vue'
import AppButton from '@/components/ui/AppButton.vue'
import { Pencil } from 'lucide-vue-next'
import { getAssessmentTableRows } from './data/assessmentTableRows.js'

const props = defineProps({
    isBoth: { type: Boolean, default: false },
    damageType: { type: String, default: 'OD' },
    showMarketAverage: { type: Boolean, default: false },
    assessmentSummaryRows: { type: Object, default: () => ({}) },
    assessmentItems: { type: Array, default: () => ([]) },
    tpVehicles: { type: Array, default: () => ([]) },
    comments: { type: Array, default: () => [] },
    panelMode: { type: String, default: 'hidden' },
    currentUserId: { type: [Number, String], default: null },
    commentCount: { type: Number, default: 0 },
    hideButtons: { type: Boolean, default: false },
    claimId: { type: [Number, String], required: true },
    showEditButton: { type: Boolean, default: false }
})

const emit = defineEmits(['openAdd', 'openView', 'closePanel', 'saveComment', 'updateComment', 'deleteComment', 'edit'])

const activeType = computed(() => (props.damageType || 'OD').toLowerCase())
const showMarketAverage = computed(() => props.showMarketAverage)
const normalizedClaimId = computed(() => props.claimId ? Number(props.claimId) : null)

const filterByTypeAndCategory = (category, type, tpVehicleParticularId = null) => {
    if (!Array.isArray(props.assessmentItems) || !type) return []
    return props.assessmentItems.filter(item => {
        if (normalizedClaimId.value && item?.claim_id != null && Number(item.claim_id) !== normalizedClaimId.value) {
            return false
        }

        const typeMatch = item?.type?.toLowerCase() === type
        const categoryMatch = item?.item_type?.toLowerCase().includes(category)
        const tpMatch = type === 'tp'
            ? Number(item?.tp_vehicle_particular_id || 0) === Number(tpVehicleParticularId || 0)
            : true
        return typeMatch && categoryMatch && tpMatch
    })
}

const sumAssessed = (items) => items.reduce((sum, item) => sum + (parseFloat(item?.assessed_amount) || 0), 0)
const formatNumber = (num) => new Intl.NumberFormat('en-IN').format(num)
const marketAverageStyle = (assessed, seq) => {
    const bands = ['red', 'grey', 'green']
    const band = bands[(seq - 1) % bands.length]
    const safeAssessed = Math.max(0, parseFloat(assessed) || 0)
    const diff = band === 'red'
        ? Math.max(2000, Math.round(safeAssessed * 0.45))
        : band === 'green'
            ? Math.max(1000, Math.round(safeAssessed * 0.2))
            : Math.max(1, Math.min(1000, Math.round(safeAssessed * 0.08)))
    const marketAverage = Math.max(0, safeAssessed - diff)
    return {
        market_average: formatNumber(marketAverage),
        style: band === 'red'
            ? 'background-color:#fecaca;'
            : band === 'green'
                ? 'background-color:#bbf7d0;'
                : 'background-color:#e5e7eb;'
    }
}
const decorateRows = (rows, prefix, nextMarketAverage) => {
    if (!showMarketAverage.value) return rows
    return rows.map((row, index) => {
        const assessed = parseFloat(row?.assessed_amount) || 0
        const meta = nextMarketAverage(assessed, `${prefix}-${row?.id ?? row?.bill_no ?? index}`)
        return {
            ...row,
            market_average: meta.market_average,
            style: meta.style,
            id: row?.id ?? `${prefix}-${index}`
        }
    })
}

const assessmentMetallicItems = computed(() => filterByTypeAndCategory('metal', 'od'))
const assessmentRubberItems = computed(() => filterByTypeAndCategory('rubber', 'od'))
const assessmentServiceItems = computed(() => filterByTypeAndCategory('service', 'od'))
const assessmentGlassItems = computed(() => filterByTypeAndCategory('glass', 'od'))
const assessmentOtherItems = computed(() => filterByTypeAndCategory('other', 'od'))

const singleMetallicItems = computed(() => filterByTypeAndCategory('metal', activeType.value))
const singleRubberItems = computed(() => filterByTypeAndCategory('rubber', activeType.value))
const singleServiceItems = computed(() => filterByTypeAndCategory('service', activeType.value))
const singleGlassItems = computed(() => filterByTypeAndCategory('glass', activeType.value))
const singleOtherItems = computed(() => filterByTypeAndCategory('other', activeType.value))
const assessmentTableData = computed(() => getAssessmentTableRows(props.damageType, singleMetallicItems.value, singleRubberItems.value, singleGlassItems.value, singleServiceItems.value, singleOtherItems.value))
const assessmentTableOdData = computed(() => getAssessmentTableRows('OD', assessmentMetallicItems.value, assessmentRubberItems.value, assessmentGlassItems.value, assessmentServiceItems.value, assessmentOtherItems.value))

const marketAverageData = computed(() => {
    if (!showMarketAverage.value) {
        return {
            assessmentMetallicItems: assessmentMetallicItems.value,
            assessmentRubberItems: assessmentRubberItems.value,
            assessmentServiceItems: assessmentServiceItems.value,
            assessmentGlassItems: assessmentGlassItems.value,
            assessmentOtherItems: assessmentOtherItems.value,
            singleMetallicItems: singleMetallicItems.value,
            singleRubberItems: singleRubberItems.value,
            singleServiceItems: singleServiceItems.value,
            singleGlassItems: singleGlassItems.value,
            singleOtherItems: singleOtherItems.value,
            tpGroups: tpGroups.value
        }
    }

    let seq = 0
    const nextMarketAverage = (assessed) => {
        seq += 1
        return marketAverageStyle(assessed, seq)
    }
    return {
        assessmentMetallicItems: decorateRows(assessmentMetallicItems.value, 'od-metal', nextMarketAverage),
        assessmentRubberItems: decorateRows(assessmentRubberItems.value, 'od-rubber', nextMarketAverage),
        assessmentServiceItems: decorateRows(assessmentServiceItems.value, 'od-service', nextMarketAverage),
        assessmentGlassItems: decorateRows(assessmentGlassItems.value, 'od-glass', nextMarketAverage),
        assessmentOtherItems: decorateRows(assessmentOtherItems.value, 'od-other', nextMarketAverage),
        singleMetallicItems: decorateRows(singleMetallicItems.value, 'single-metal', nextMarketAverage),
        singleRubberItems: decorateRows(singleRubberItems.value, 'single-rubber', nextMarketAverage),
        singleServiceItems: decorateRows(singleServiceItems.value, 'single-service', nextMarketAverage),
        singleGlassItems: decorateRows(singleGlassItems.value, 'single-glass', nextMarketAverage),
        singleOtherItems: decorateRows(singleOtherItems.value, 'single-other', nextMarketAverage),
        tpGroups: tpGroups.value.map(group => ({
            ...group,
            rubber: decorateRows(group.rubber, `tp-${group.id}-rubber`, nextMarketAverage),
            metallic: decorateRows(group.metallic, `tp-${group.id}-metal`, nextMarketAverage),
            glass: decorateRows(group.glass, `tp-${group.id}-glass`, nextMarketAverage),
            service: decorateRows(group.service, `tp-${group.id}-service`, nextMarketAverage),
            other: decorateRows(group.other, `tp-${group.id}-other`, nextMarketAverage),
            summary: group.summary
        }))
    }
})

const tpGroups = computed(() => {
    const vehicles = Array.isArray(props.tpVehicles) ? props.tpVehicles : []
    const groups = vehicles.map((vehicle, index) => {
        const rubber = filterByTypeAndCategory('rubber', 'tp', vehicle.id)
        const metallic = filterByTypeAndCategory('metal', 'tp', vehicle.id)
        const glass = filterByTypeAndCategory('glass', 'tp', vehicle.id)
        const service = filterByTypeAndCategory('service', 'tp', vehicle.id)
        const other = filterByTypeAndCategory('other', 'tp', vehicle.id)
        const summary = getAssessmentTableRows('TP', metallic, rubber, glass, service, other)
        return {
            id: vehicle.id || `tp-${index}`,
            vehicleNumber: vehicle?.vehicle_number || `Vehicle ${index + 1}`,
            rubber,
            metallic,
            glass,
            service,
            other,
            summary,
            totalAssessed: sumAssessed([...rubber, ...metallic, ...glass, ...service, ...other])
        }
    })

    if (groups.length) return groups

    const fallbackRubber = filterByTypeAndCategory('rubber', 'tp', null)
    const fallbackMetallic = filterByTypeAndCategory('metal', 'tp', null)
    const fallbackGlass = filterByTypeAndCategory('glass', 'tp', null)
    const fallbackService = filterByTypeAndCategory('service', 'tp', null)
    const fallbackOther = filterByTypeAndCategory('other', 'tp', null)

    if (![fallbackRubber, fallbackMetallic, fallbackGlass, fallbackService, fallbackOther].some(group => group.length)) {
        return []
    }

    return [{
        id: 'tp-unassigned',
        vehicleNumber: 'Unassigned TP',
        rubber: fallbackRubber,
        metallic: fallbackMetallic,
        glass: fallbackGlass,
        service: fallbackService,
        other: fallbackOther,
        summary: getAssessmentTableRows('TP', fallbackMetallic, fallbackRubber, fallbackGlass, fallbackService, fallbackOther),
        totalAssessed: sumAssessed([...fallbackRubber, ...fallbackMetallic, ...fallbackGlass, ...fallbackService, ...fallbackOther])
    }]
})

const openAdd = () => emit('openAdd')
const openView = () => emit('openView')
const openEdit = () => emit('edit')
const closePanel = () => emit('closePanel')
const saveComment = (txt) => emit('saveComment', txt)
const updateComment = (d) => emit('updateComment', d)
const deleteComment = (id) => emit('deleteComment', id)
</script>

    <template>
        <!-- ====================== BOTH OD + TP ====================== -->
        <template v-if="isBoth">
            <section class="report-page bg-white text-gray-900 font-serif">
                <div class="text-sm font-semibold underline flex items-center justify-between w-full">
                    <span class="whitespace-nowrap">4. LOSS ASSESSMENT</span>
                    <div class="flex items-center gap-2 no-print">
                        <AppButton v-if="showEditButton && !hideButtons" variant="secondary" size="xs" @click="openEdit">
                            <Pencil class="w-3.5 h-3.5 mr-1" />
                            Edit
                        </AppButton>
                        <ReportComment section-id="loss-assessment" :claim-id="claimId" :comment-count="commentCount"
                            :hide-buttons="hideButtons" @toggle-add="openAdd" @toggle-view="openView" />
                    </div>
                </div>
                <ReportCommentPanel :mode="panelMode" :comments="comments" :current-user-id="currentUserId"
                    :claim-id="claimId" @close="closePanel" @save="saveComment" @update="updateComment"
                    @delete="deleteComment" />
                <div class="text-sm font-semibold mt-2">4.1. Repair Loss Basis</div>

                <p class="text-sm">The insured has filed a claim totalling <span class="font-semibold">NRs {{
                    assessmentSummaryRows.totalClaimedOd }}</span> for OD. The evaluation came to <span
                        class="font-semibold">NRs {{ assessmentSummaryRows.totalAssessedOd }}</span> after calculating the
                    accident-related damage and cost.</p>
                <p class="text-sm">The insured has filed a claim totalling <span class="font-semibold">NRs {{
                    assessmentSummaryRows.totalClaimedTp }}</span> for TP. The evaluation came to <span
                        class="font-semibold">NRs {{ assessmentSummaryRows.totalAssessedTp }}</span> after calculating the
                    accident-related damage and cost.</p>

            <div v-if="marketAverageData.assessmentRubberItems.length > 0" class="table-section mt-2">
                <div class="text-sm font-semibold">Rubber, Tire, Tube, Lights, Battery and Other Allied Items (OD)</div>
                <ItemsTable :rows="marketAverageData.assessmentRubberItems" :show-market-average="showMarketAverage" />
            </div>
            <div v-if="marketAverageData.assessmentMetallicItems.length > 0" class="table-section mt-2">
                <div class="text-sm font-semibold">Metallic Items, Plastic and Allied (OD)</div>
                <ItemsTable :rows="marketAverageData.assessmentMetallicItems" :hasSalvage="true"
                    :show-market-average="showMarketAverage" />
            </div>
            <div v-if="marketAverageData.assessmentGlassItems.length > 0" class="table-section mt-2">
                <div class="text-sm font-semibold">Glass Item, Airbag - including sensor (OD)</div>
                <ItemsTable :rows="marketAverageData.assessmentGlassItems" :show-market-average="showMarketAverage" />
            </div>
            <div v-if="marketAverageData.assessmentServiceItems.length > 0" class="table-section mt-2">
                <div class="text-sm font-semibold">Services (OD)</div>
                <ItemsTable :rows="marketAverageData.assessmentServiceItems" :show-market-average="showMarketAverage" />
            </div>
            <div v-if="marketAverageData.assessmentOtherItems.length > 0" class="table-section mt-2">
                <div class="text-sm font-semibold">Other Items (OD)</div>
                <ItemsTable :rows="marketAverageData.assessmentOtherItems" :show-market-average="showMarketAverage" />
            </div>
            <div class="table-section mt-2">
                <div class="text-sm font-semibold">4.2. Summary of the Loss Assessment (in NRs) (OD)</div>
                <div v-if="assessmentTableOdData?.headers?.length > 0" class="mt-1">
                    <ReportTable :rows="assessmentTableOdData?.rows || []"
                        :headers="assessmentTableOdData?.headers || []" :column-widths="['50px', '380px', '1fr']" />
                </div>
                <p class="text-sm mt-2">Assessed Amount (OD) is Rs. {{ assessmentSummaryRows?.totalAssessedOd || 0 }}
                </p>
            </div>

            <div v-for="(group, index) in marketAverageData.tpGroups" :key="group.id" class="table-section"
                :class="{ 'mt-6': index > 0 }">
                <div class="text-sm font-semibold underline">For TP ({{ group.vehicleNumber }})</div>
                <div v-if="group.rubber.length > 0" class="table-section mt-2">
                    <div class="text-sm font-semibold">Rubber, Tire, Tube, Lights, Battery and Other Allied Items (TP)
                    </div>
                    <ItemsTable :rows="group.rubber" :show-market-average="showMarketAverage" />
                </div>
                <div v-if="group.metallic.length > 0" class="table-section mt-2">
                    <div class="text-sm font-semibold">Metallic Items, Plastic and Allied (TP)</div>
                    <ItemsTable :rows="group.metallic" :hasSalvage="true" :show-market-average="showMarketAverage" />
                </div>
                <div v-if="group.glass.length > 0" class="table-section mt-2">
                    <div class="text-sm font-semibold">Glass Item, Airbag - including sensor (TP)</div>
                    <ItemsTable :rows="group.glass" :show-market-average="showMarketAverage" />
                </div>
                <div v-if="group.service.length > 0" class="table-section mt-2">
                    <div class="text-sm font-semibold">Services (TP)</div>
                    <ItemsTable :rows="group.service" :show-market-average="showMarketAverage" />
                </div>
                <div v-if="group.other.length > 0" class="table-section mt-2">
                    <div class="text-sm font-semibold">Other Items (TP)</div>
                    <ItemsTable :rows="group.other" :show-market-average="showMarketAverage" />
                </div>
                <div class="table-section mt-2">
                    <div class="text-sm font-semibold">4.3. Summary of the Loss Assessment (in NRs) (TP)</div>
                    <div v-if="group.summary?.headers?.length > 0" class="mt-1">
                        <ReportTable :rows="group.summary?.rows || []" :headers="group.summary?.headers || []"
                            :column-widths="['50px', '380px', '1fr']" />
                    </div>
                    <p class="text-sm mt-2">Assessed Amount (TP) is Rs. {{ group.totalAssessed || 0 }}</p>
                </div>
            </div>
        </section>
    </template>

        <template v-else>
            <section class="report-page bg-white text-gray-900 font-serif">
                <div class="text-sm font-semibold underline flex items-center justify-between w-full">
                    <span class="whitespace-nowrap">4. LOSS ASSESSMENT</span>
                    <div class="flex items-center gap-2 no-print">
                        <AppButton v-if="showEditButton && !hideButtons" variant="secondary" size="xs" @click="openEdit">
                            <Pencil class="w-3.5 h-3.5 mr-1" />
                            Edit
                        </AppButton>
                        <ReportComment section-id="loss-assessment" :claim-id="claimId" :comment-count="commentCount"
                            :hide-buttons="hideButtons" @toggle-add="openAdd" @toggle-view="openView" />
                    </div>
                </div>
                <ReportCommentPanel :mode="panelMode" :comments="comments" :current-user-id="currentUserId"
                    :claim-id="claimId" @close="closePanel" @save="saveComment" @update="updateComment"
                    @delete="deleteComment" />
                <div class="text-sm font-semibold mt-2">4.1. Repair Loss Basis</div>

                <p class="text-sm">The insured has filed a claim totalling <span class="font-semibold">NRs {{
                    assessmentSummaryRows.totalClaimed }}</span>. The evaluation came to <span class="font-semibold">NRs
                        {{ assessmentSummaryRows.totalAssessed }}</span> after calculating the accident-related damage and
                    cost.</p>

            <template v-if="activeType === 'tp' && marketAverageData.tpGroups.length">
                <div v-for="(group, index) in marketAverageData.tpGroups" :key="group.id" class="table-section"
                    :class="{ 'mt-6': index > 0 }">
                    <div class="text-sm font-semibold underline">For TP ({{ group.vehicleNumber }})</div>
                    <div v-if="group.rubber.length > 0" class="table-section mt-2">
                        <div class="text-sm font-semibold">Rubber, Tire, Tube, Lights, Battery and Other Allied Items
                            (TP)</div>
                        <ItemsTable :rows="group.rubber" :show-market-average="showMarketAverage" />
                    </div>
                    <div v-if="group.metallic.length > 0" class="table-section mt-2">
                        <div class="text-sm font-semibold">Metallic Items, Plastic and Allied (TP)</div>
                        <ItemsTable :rows="group.metallic" :hasSalvage="true"
                            :show-market-average="showMarketAverage" />
                    </div>
                    <div v-if="group.glass.length > 0" class="table-section mt-2">
                        <div class="text-sm font-semibold">Glass Item, Airbag - including sensor (TP)</div>
                        <ItemsTable :rows="group.glass" :show-market-average="showMarketAverage" />
                    </div>
                    <div v-if="group.service.length > 0" class="table-section mt-2">
                        <div class="text-sm font-semibold">Services (TP)</div>
                        <ItemsTable :rows="group.service" :show-market-average="showMarketAverage" />
                    </div>
                    <div v-if="group.other.length > 0" class="table-section mt-2">
                        <div class="text-sm font-semibold">Other Items (TP)</div>
                        <ItemsTable :rows="group.other" :show-market-average="showMarketAverage" />
                    </div>
                    <div class="table-section mt-2">
                        <div class="text-sm font-semibold">4.2. Summary of the Loss Assessment (in NRs) (TP)</div>
                        <div v-if="group.summary?.headers?.length > 0" class="mt-1">
                            <ReportTable :rows="group.summary?.rows || []" :headers="group.summary?.headers || []"
                                :column-widths="['50px', '380px', '1fr']" />
                        </div>
                        <p class="text-sm mt-2">Assessed Amount is Rs. {{ group.totalAssessed || 0 }}</p>
                    </div>
                </div>
            </template>

            <template v-else>
                <div v-if="marketAverageData.singleRubberItems.length > 0" class="table-section mt-2">
                    <div class="text-sm font-semibold">Rubber, Tire, Tube, Lights, Battery and Other Allied Items ({{
                        damageType }})</div>
                    <ItemsTable :rows="marketAverageData.singleRubberItems" :show-market-average="showMarketAverage" />
                </div>
                <div v-if="marketAverageData.singleMetallicItems.length > 0" class="table-section mt-2">
                    <div class="text-sm font-semibold">Metallic Items, Plastic and Allied ({{ damageType }})</div>
                    <ItemsTable :rows="marketAverageData.singleMetallicItems" :hasSalvage="true"
                        :show-market-average="showMarketAverage" />
                </div>
                <div v-if="marketAverageData.singleGlassItems.length > 0" class="table-section mt-2">
                    <div class="text-sm font-semibold">Glass Item, Airbag - including sensor ({{ damageType }})</div>
                    <ItemsTable :rows="marketAverageData.singleGlassItems" :show-market-average="showMarketAverage" />
                </div>
                <div v-if="marketAverageData.singleServiceItems.length > 0" class="table-section mt-2">
                    <div class="text-sm font-semibold">Services ({{ damageType }})</div>
                    <ItemsTable :rows="marketAverageData.singleServiceItems" :show-market-average="showMarketAverage" />
                </div>
                <div v-if="marketAverageData.singleOtherItems.length > 0" class="table-section mt-2">
                    <div class="text-sm font-semibold">Other Items ({{ damageType }})</div>
                    <ItemsTable :rows="marketAverageData.singleOtherItems" :show-market-average="showMarketAverage" />
                </div>
                <div class="table-section mt-2">
                    <div class="text-sm font-semibold">4.2. Summary of the Loss Assessment (in NRs) ({{ damageType }})
                    </div>
                    <div v-if="assessmentTableData?.headers?.length > 0" class="mt-1">
                        <ReportTable :rows="assessmentTableData?.rows || []"
                            :headers="assessmentTableData?.headers || []" :column-widths="['50px', '380px', '1fr']" />
                    </div>
                    <p class="text-sm mt-2">Assessed Amount is Rs. {{ assessmentSummaryRows?.totalAssessed || 0 }}</p>
                </div>
            </template>
        </section>
    </template>
</template>
<style>
@media print {
    .report-page {
        page-break-before: auto !important;
        break-before: auto !important;
    }

    .report-page> :first-child,
    .report-page .table-section:first-child,
    .report-page .table-section.mt-2:first-child {
        margin-top: 0 !important;
    }

    .table-section {
        break-inside: auto !important;
        page-break-inside: auto !important;
        break-before: auto !important;
        page-break-before: auto !important;
    }

    .table-section .report-table,
    .table-section table,
    .table-section tbody {
        break-inside: auto !important;
        page-break-inside: auto !important;
    }

    .table-section>.mt-2,
    .table-section>.mt-6,
    .table-section>.mt-1 {
        margin-top: 0 !important;
    }

    thead {
        display: table-header-group !important;
    }

    tr {
        break-inside: auto !important;
        page-break-inside: auto !important;
    }

    .table-section tr {
        break-inside: avoid !important;
        page-break-inside: avoid !important;
    }

    td,
    th {
        overflow: visible !important;
        word-break: break-word !important;
    }
}
</style>
