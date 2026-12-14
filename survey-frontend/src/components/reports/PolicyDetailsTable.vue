<template>
    <div class="table-section mt-1">
        <div class="text-sm font-semibold underline flex items-center justify-between w-full">
            <span class="whitespace-nowrap">POLICY DETAILS</span>
            <div class="flex items-center gap-2 no-print">
                <AppButton v-if="showEditButton && !hideButtons" variant="secondary" size="xs" @click="openEdit">
                    <Pencil class="w-3.5 h-3.5 mr-1" />
                    Edit
                </AppButton>
                <ReportComment section-id="policy-details" :claim-id="claim.id" :comment-count="commentCount"
                    :hide-buttons="hideButtons" @toggle-add="openAdd" @toggle-view="openView" />
            </div>
        </div>
        <div class="mt-1">
            <ReportTable :rows="policyDetailsRows" />
        </div>
        <ReportCommentPanel :mode="panelMode" :comments="comments" :current-user-id="currentUserId" :claim-id="claim.id"
            @close="closePanel" @save="saveComment" @update="updateComment" @delete="deleteComment" />
    </div>
</template>

<script setup>
import { computed } from 'vue'
import ReportTable from '@/components/reports/ReportTable.vue'
import ReportComment from './ReportComment.vue'
import ReportCommentPanel from './ReportCommentPanel.vue'
import { getPolicyDetailRows } from './data/policyDetail.js'
import AppButton from '@/components/ui/AppButton.vue'
import { Pencil } from 'lucide-vue-next'

const props = defineProps({
    client: {
        type: Object,
        required: true
    },
    policy: {
        type: Object,
        required: true
    },
    claim: {
        type: Object,
        required: true
    },
    vehicle: {
        type: Object,
        required: true
    },
    comments: {
        type: Array,
        default: () => []
    },
    panelMode: {
        type: String,
        default: 'hidden'
    },
    currentUserId: {
        type: [Number, String],
        default: null
    },
    commentCount: {
        type: Number,
        default: 0
    },
    hideButtons: {
        type: Boolean,
        default: false
    },
    showEditButton: {
        type: Boolean,
        default: false
    }
})

const emit = defineEmits(['openAdd', 'openView', 'closePanel', 'saveComment', 'updateComment', 'deleteComment', 'edit'])

const policyDetailsRows = computed(() => getPolicyDetailRows(props.client, props.policy, props.claim, props.vehicle))

const openAdd = () => emit('openAdd')
const openView = () => emit('openView')
const openEdit = () => emit('edit')
const closePanel = () => emit('closePanel')
const saveComment = (txt) => emit('saveComment', txt)
const updateComment = (d) => emit('updateComment', d)
const deleteComment = (id) => emit('deleteComment', id)
</script>
