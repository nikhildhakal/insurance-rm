import { ref } from 'vue'

// Shared between AppLayout (search box) and SettingsManagement (tabs/results).
export const settingsQuery = ref('')
export const settingsResults = ref([]) // [{ tabId, tabLabel, keyword }]
export const settingsPick = ref(null)  // last chosen result
