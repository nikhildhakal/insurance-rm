<template>
  <span v-if="!hideButtons" class="report-comment-wrapper no-print">
    <button @click="$emit('toggle-add', sectionId)"
      class="bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-full p-0.5 text-blue-600 hover:text-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1 transition-all duration-200"
      title="Add comment">
      <Plus class="w-3 h-3" />
    </button>

    <button @click="$emit('toggle-view', sectionId)"
      class="text-green-600 hover:text-green-800 text-xs focus:outline-none transition-colors ml-1">
      See Comments<span v-if="commentCount > 0"> ({{ commentCount }})</span>
    </button>
  </span>
</template>

<script setup>
import { Plus } from 'lucide-vue-next'

defineProps({
  sectionId: { type: String, required: true },
  claimId: { type: [Number, String], required: true },
  commentCount: { type: Number, default: 0 },
  hideButtons: { type: Boolean, default: false }
})

defineEmits(['toggle-add', 'toggle-view'])
</script>

<style scoped>
.report-comment-wrapper {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  margin-left: auto;
  flex-shrink: 0;
}
</style>