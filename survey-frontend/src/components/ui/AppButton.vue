<script setup>
import { Loader2 } from 'lucide-vue-next'

defineProps({
    variant: { type: String, default: 'primary' },
    size: { type: String, default: 'md' },
    loading: { type: Boolean, default: false },
    customClass: { type: String, default: '' },
    color: { type: String, default: 'indigo' },
})
</script>

<template>
    <button v-bind="$attrs" :disabled="loading || $attrs.disabled" :class="[
        'inline-flex cursor-pointer items-center justify-center gap-2 whitespace-nowrap font-medium rounded-xl transition-colors',
        'max-sm:px-2.5 max-sm:py-1 max-sm:text-xs',
        'disabled:opacity-60 disabled:cursor-not-allowed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2',

        size === 'xs' && 'px-2 py-0.5 text-[10px] sm:px-2.5 sm:py-1 sm:text-xs',
        size === 'sm' && 'px-2.5 py-1 text-xs sm:px-3 sm:py-1.5',
        size === 'md' && 'px-3 py-1.5 text-xs sm:px-4 sm:py-2.5 sm:text-sm',
        size === 'lg' && 'px-4 py-2 text-sm sm:px-5 sm:py-3 sm:text-base',
        size === 'xl' && 'px-5 py-2.5 text-sm sm:px-6 sm:py-3.5 sm:text-base',

        variant === 'primary' && 'bg-indigo-600 text-white hover:bg-indigo-700 focus-visible:ring-indigo-500',
        variant === 'success' && 'bg-green-600 text-white hover:bg-green-700 focus-visible:ring-green-500',
        variant === 'danger' && 'bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-500',
        variant === 'info' && 'bg-teal-600 text-white hover:bg-teal-700 focus-visible:ring-teal-500',
        variant === 'warning' && 'bg-yellow-400 text-yellow-900 hover:bg-yellow-500 focus-visible:ring-yellow-400',
        variant === 'secondary' && 'bg-white text-slate-700 border border-slate-300 shadow-sm hover:bg-slate-50 hover:border-slate-400 dark:bg-gray-800/80 dark:text-sky-200 dark:border-gray-700 dark:hover:bg-gray-700 focus-visible:ring-sky-400',
       variant === 'ghost' && 'bg-white border border-gray-300 shadow-sm text-gray-700 hover:bg-gray-50 hover:border-gray-400 dark:bg-transparent dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 focus-visible:ring-gray-400',

        variant === 'outline' && color === 'indigo' && 'border border-indigo-600 text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 focus-visible:ring-indigo-500',
        variant === 'outline' && color === 'green' && 'border border-green-600 text-green-600 hover:bg-green-50 dark:hover:bg-green-900/20 focus-visible:ring-green-500',
        variant === 'outline' && color === 'red' && 'border border-red-600 text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 focus-visible:ring-red-500',
        variant === 'outline' && color === 'yellow' && 'border border-yellow-500 text-yellow-600 hover:bg-yellow-50 dark:hover:bg-yellow-900/20 focus-visible:ring-yellow-500',
        variant === 'outline' && color === 'blue' && 'border border-blue-600 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 focus-visible:ring-blue-500',

        variant === 'icon-primary' && 'p-1.5 sm:p-2 text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 focus-visible:ring-indigo-500',
        variant === 'icon-success' && 'p-1.5 sm:p-2 text-green-600 hover:bg-green-50 dark:hover:bg-green-900/20 focus-visible:ring-green-500',
        variant === 'icon-danger' && 'p-1.5 sm:p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 focus-visible:ring-red-500',
        variant === 'icon-warning' && 'p-1.5 sm:p-2 text-yellow-500 hover:bg-yellow-50 dark:hover:bg-yellow-900/20 focus-visible:ring-yellow-400',
        variant === 'icon-secondary' && 'p-1.5 sm:p-2 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 focus-visible:ring-gray-400',

        customClass,
    ]">
        <Loader2 v-if="loading" class="w-4 h-4 animate-spin" />
        <slot />
    </button>
</template>
