<template>
  <div class="digit-boxes" aria-hidden="true">
    <span v-for="(digit, index) in displayChars" :key="`${digit}-${index}`">
      {{ digit }}
    </span>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  value: {
    type: [String, Number],
    default: '',
  },
  boxCount: {
    type: Number,
    default: 9,
  },
})

const displayChars = computed(() => {
  const chars = String(props.value ?? '')
    .replace(/\s+/g, '')
    .split('')
    .filter(Boolean)

  return chars.length ? chars : Array.from({ length: props.boxCount }, () => '')
})
</script>

<style scoped>
.digit-boxes {
  display: inline-flex;
  align-items: stretch;
  gap: 0.7mm;
  vertical-align: top;
  white-space: nowrap;
}

.digit-boxes span {
  display: flex;
  width: 6mm;
  min-width: 6mm;
  flex: 0 0 6mm;
  height: 6mm;
  align-items: center;
  justify-content: center;
  box-sizing: border-box;
  border: 1.2px solid #222;
  background: #fff;
  font-weight: 600;
  line-height: 1;
}
</style>
