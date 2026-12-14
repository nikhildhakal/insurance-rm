<script setup>
import { ref } from 'vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppInput from '@/components/ui/AppInput.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

const props = defineProps({ modelValue: { default: null }, label: String, disabled: Boolean, multiple: Boolean })
const emit = defineEmits(['update:modelValue'])
const loading = ref(false)
const preview = ref(null)
const isImage = (d) => /\.(jpe?g|png|webp|gif|bmp)$/i.test(d?.name || '')
const isPdf = (d) => /\.pdf$/i.test(d?.name || '')
const MAX = 10 * 1024 * 1024

const items = () => (Array.isArray(props.modelValue) ? props.modelValue : props.modelValue ? [props.modelValue] : [])
const removeAt = (i) => emit('update:modelValue', props.multiple ? items().filter((_, n) => n !== i) : null)

async function onPick(e) {
  const file = e.target.files?.[0]
  e.target.value = ''
  if (!file) return
  if (file.size > MAX) return toast.error('File must be 10MB or smaller')
  const fd = new FormData()
  fd.append('file', file)
  loading.value = true
  try {
    const { data } = await api.post('/api/policy/upload-field-document', fd)
    emit('update:modelValue', props.multiple ? [...items(), data] : data)
  } catch (err) {
    toast.error(err.response?.data?.message || 'Upload failed')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div>
    <AppInput type="file" :label="label" :disabled="disabled || loading" accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.bmp,.heic,.doc,.docx,.xls,.xlsx" @change="onPick" />
    <span v-if="loading" class="text-xs">Uploading...</span>
    <div v-for="(doc, i) in items()" :key="i" class="mt-1 flex items-center gap-2">
      <button type="button" class="text-xs text-blue-500 underline" @click="preview = doc">{{ doc.name }}</button>
      <button v-if="!disabled" type="button" class="text-xs text-red-500" @click="removeAt(i)">Remove</button>
    </div>
    <AppTeleport :model-value="!!preview" :title="preview?.name" size="xl" @close="preview = null">
      <img v-if="isImage(preview)" :src="preview.url" class="mx-auto max-h-[75vh]" />
      <iframe v-else-if="isPdf(preview)" :src="preview.url" class="h-[75vh] w-full" />
      <div v-else-if="preview" class="py-6 text-center text-sm">
        Preview not available for this file type.
        <a :href="preview.url" download class="text-blue-500 underline">Download</a>
      </div>
    </AppTeleport>
  </div>
</template>
