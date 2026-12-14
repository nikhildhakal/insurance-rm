<template>
    <Teleport to="body">
        <div v-if="modelValue" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50" @click="close" />

            <!-- ✅ flex flex-col, NO overflow-y-auto here -->
            <div :class="[
                'relative bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-800 flex flex-col',
                size === 'sm' ? 'max-w-md' : size === 'lg' ? 'max-w-4xl' : size === 'xl' ? 'max-w-7xl w-[90vw]' : 'max-w-2xl',
                'w-full max-h-[90vh]'
            ]">
                <!-- Header — never scrolls -->
                <div
                    class="shrink-0 bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800 px-6 py-4 flex items-center justify-between rounded-t-2xl">
                    <h2 class="font-semibold text-base">{{ title }}</h2>
                    <div class="flex items-center gap-2">
                        <slot name="header-actions" />
                        <AppButton variant="icon-secondary" @click="close">
                            <X class="w-5 h-5" />
                        </AppButton>
                    </div>
                </div>

                <!-- ✅ ONLY this scrolls -->
                <div class="flex-1 overflow-y-auto min-h-0 px-6 py-4">
                    <slot />
                </div>

                <!-- Footer — never scrolls -->
                <div v-if="$slots.footer"
                    class="shrink-0 bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-800 px-6 py-4 flex items-center justify-end gap-3 rounded-b-2xl">
                    <slot name="footer" />
                </div>
            </div>
        </div>
    </Teleport>
   
</template>

<script setup>
import { onUnmounted, watch } from 'vue'
import { X } from 'lucide-vue-next'
import AppButton from './AppButton.vue'


const props = defineProps({
    modelValue: { type: Boolean, default: false },
    title: { type: String, default: '' },
    size: { type: String, default: 'md' }
})

const emit = defineEmits(['update:modelValue', 'close'])
const close = () => {
    emit('update:modelValue', false)
    emit('close')
}

const handleKeydown = (event) => {
    if (event.key === 'Escape' && props.modelValue) {
        close()
    }
}

watch(
    () => props.modelValue,
    (isOpen) => {
        if (isOpen) {
            window.addEventListener('keydown', handleKeydown)
        } else {
            window.removeEventListener('keydown', handleKeydown)
        }
    },
    { immediate: true }
)

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown)
})
</script>
