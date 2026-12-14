<template>
  <AppLayout>
    <main class="underwriting-template-stage">
      <div class="underwriting-template-scroll">
        <div class="underwriting-template-a4">
          <slot />
        </div>
      </div>
    </main>
  </AppLayout>
</template>

<script setup>
import { onMounted, onUnmounted } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'

const printBodyClass = 'underwriting-template-print'

onMounted(() => document.body.classList.add(printBodyClass))
onUnmounted(() => document.body.classList.remove(printBodyClass))
</script>

<style scoped>
.underwriting-template-stage {
  min-height: calc(100vh - 5rem);
  padding: 20px;
  background: #f3f4f6;
}

.underwriting-template-scroll {
  width: 100%;
  overflow-x: auto;
}

.underwriting-template-a4 {
  width: 210mm;
  min-height: 297mm;
  margin: 0 auto;
  box-sizing: border-box;
  overflow: visible;
  color: #111;
  background: #fff;
  padding: 3px;
  box-shadow: 0 10px 30px rgb(15 23 42 / 10%);
}

@media (max-width: 900px) {
  .underwriting-template-stage {
    padding: 12px 8px;
  }
}

@media print {
  .underwriting-template-stage,
  .underwriting-template-scroll {
    min-height: 0;
    padding: 0;
    overflow: visible;
    background: #fff;
  }

  .underwriting-template-a4 {
    width: 210mm;
    min-height: 297mm;
    margin: 0;
    overflow: visible;
    box-shadow: none;
    print-color-adjust: exact;
  }
}
</style>

<style>
@media print {
  @page {
    size: A4 portrait;
    margin: 0;
  }

  body.underwriting-template-print {
    margin: 0 !important;
    background: #fff !important;
  }

  body.underwriting-template-print .app-sidebar,
  body.underwriting-template-print .app-header,
  body.underwriting-template-print .no-print {
    display: none !important;
  }

  body.underwriting-template-print .app-main-scroll {
    padding: 0 !important;
    overflow: visible !important;
  }

  body.underwriting-template-print .h-dvh {
    height: auto !important;
    overflow: visible !important;
  }
}
</style>
