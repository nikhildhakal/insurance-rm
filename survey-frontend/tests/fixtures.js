import { test as base } from '@playwright/test';

export const test = base.extend({
  page: async ({ page }, use) => {
    await page.addInitScript(() => {
      window.__capturedToasts = [];
      const observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
          mutation.addedNodes.forEach((node) => {
            if (node.nodeType === 1) {
              const toast = node.matches?.('[data-sonner-toast]')
                ? node
                : node.querySelector?.('[data-sonner-toast]');
              if (toast && toast.textContent.trim()) {
                window.__capturedToasts.push(toast.textContent.trim());
              }
            }
          });
        });
      });
      const start = () => observer.observe(document.body, { childList: true, subtree: true });
      if (document.body) start();
      else document.addEventListener('DOMContentLoaded', start);
    });
    await use(page);
  },
});

test.afterEach(async ({ page }, testInfo) => {
  if (testInfo.status !== testInfo.expectedStatus) {
    try {
      const currentUrl = page.url();
      testInfo.annotations.push({ type: 'page-url', description: currentUrl });

      const capturedToasts = await page.evaluate(() => window.__capturedToasts || []);
      if (capturedToasts.length > 0) {
        testInfo.annotations.push({
          type: 'project-error',
          description: capturedToasts.join(' | '),
        });
      }
    } catch {
      // page may already be closed
    }
  }
});

export { expect } from '@playwright/test';