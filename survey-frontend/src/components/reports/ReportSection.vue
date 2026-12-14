<template>
    <section class="report-section">
        <h3 class="report-section-title">{{ title }}</h3>
        <div class="report-section-body">
            <slot />
        </div>
    </section>
</template>

<script setup>
defineProps({
    title: {
        type: String,
        required: true
    }
})
</script>

<style scoped>
.report-section {
    margin-top: 28px;
}

.report-section-title {
    border-bottom: 1px solid #d1d5db;
    color: #111827;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 13px;
    font-weight: 800;
    letter-spacing: 0.08em;
    margin-bottom: 16px;
    padding-bottom: 8px;
    text-transform: uppercase;
}

.report-section-body {
    display: grid;
    gap: 18px 28px;
    grid-template-columns: repeat(2, minmax(0, 1fr));
}
</style>
