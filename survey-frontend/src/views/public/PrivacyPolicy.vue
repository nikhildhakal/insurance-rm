<template>
  <main class="min-h-screen bg-white px-6 py-10 text-gray-900">
    <div class="mx-auto max-w-4xl space-y-6">
      <div>
        <AppButton><a href="/">Back</a></AppButton>
      </div>
      <header class="space-y-2">
        <p class="text-sm font-semibold uppercase tracking-[0.25em] text-gray-500">Volcussoft Survey</p>
        <h1 class="text-3xl font-bold">Privacy Policy</h1>
        <p class="text-sm text-gray-600">Effective: {{ effectiveDate }}</p>
      </header>

      <section class="space-y-3 text-sm leading-7 text-gray-700">
        <p>This app and website at <a class="text-blue-600 underline"
            href="https://survey.volcussoft.com/privacy-policy" target="_blank"
            rel="noreferrer">survey.volcussoft.com/privacy-policy</a> use data only to provide survey, claim, and
          account features.</p>
        <p>We may collect account details, claim data, uploaded documents/photos, device information, and basic usage
          logs.</p>
        <p>We use this data to authenticate users, process claims, generate reports, send notifications, and keep the
          service secure.</p>
        <p>We do not sell personal data. We may share data only with authorized users, service providers, or when
          required by law.</p>
        <p>Data may be stored on our servers and on your device for offline use, cache, or app performance.</p>
        <p>Contact us at <a class="text-blue-600 underline"
            href="mailto:support@volcussoft.com">support@volcussoft.com</a> for access, correction, or deletion
          requests.</p>
      </section>
    </div>
  </main>
</template>

<script setup>
import AppButton from '@/components/ui/AppButton.vue';

const effectiveDate = 'May 31, 2026'


</script>
