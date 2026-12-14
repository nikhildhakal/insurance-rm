<template>
  <div ref="box" class="w-full overflow-hidden rounded border border-gray-200 bg-gray-100 dark:border-gray-700" :style="{ height: `${1123 * scale}px` }">
    <iframe :srcdoc="html" title="Renewal notice preview" class="block border-0 bg-white"
      :style="{ width: '794px', height: '1123px', transform: `scale(${scale})`, transformOrigin: 'top left' }" />
  </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'

defineProps({ html: { type: String, default: '' } })
const box = ref(null)
const scale = ref(0.6)
let observer
onMounted(() => {
  observer = new ResizeObserver(([entry]) => { scale.value = Math.min(1, entry.contentRect.width / 794) || 0.6 })
  observer.observe(box.value)
})
onBeforeUnmount(() => observer?.disconnect())
</script>
