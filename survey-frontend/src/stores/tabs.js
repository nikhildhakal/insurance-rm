import { ref, computed, watch } from 'vue'
import { defineStore } from 'pinia'

const STORAGE_KEY = 'underwriting_tabs_v1'

function loadPersisted() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY)
    if (!raw) return { tabs: [], activeTabId: null }
    const parsed = JSON.parse(raw)
    return {
      // Drop print URLs saved by earlier versions.
      tabs: Array.isArray(parsed.tabs) ? parsed.tabs.filter((t) => !String(t.path).includes('auto_print=')) : [],
      activeTabId: parsed.activeTabId ?? null,
      ownerId: parsed.ownerId ?? null,
    }
  } catch {
    return { tabs: [], activeTabId: null }
  }
}

export const useTabsStore = defineStore('tabs', () => {
  const persisted = loadPersisted()
  const tabs = ref(persisted.tabs)
  const activeTabId = ref(persisted.activeTabId)
  const ownerId = ref(persisted.ownerId ?? null)

  const activeTab = computed(() => tabs.value.find((t) => t.id === activeTabId.value) || null)

  const persist = () => {
    try {
      localStorage.setItem(
        STORAGE_KEY,
        JSON.stringify({ tabs: tabs.value, activeTabId: activeTabId.value, ownerId: ownerId.value }),
      )
    } catch {
      // storage unavailable/full — silently skip persistence, app still works in-memory
    }
  }

  // Any change to the open tab list or active tab is saved immediately
  watch([tabs, activeTabId, ownerId], persist, { deep: true })

  const openTab = ({ id: tabId, path, label, clientName }) => {
    const id = tabId || path
    const tab = tabs.value.find((t) => t.id === id)
    if (tab) {
      tab.path = path
      tab.label = label
      if (clientName) tab.clientName = clientName
    } else {
      tabs.value.push({ id, path, label, clientName })
    }
    activeTabId.value = id
  }

  const closeTab = (id) => {
    setDirty(id, false)
    delete saveHandlers[id]
    const idx = tabs.value.findIndex((t) => t.id === id)
    if (idx === -1) return null
    tabs.value.splice(idx, 1)
    if (activeTabId.value === id) {
      const next = tabs.value[idx] || tabs.value[idx - 1]
      activeTabId.value = next ? next.id : null
      return next ? next.path : null
    }
    return undefined
  }

  const setActive = (id) => {
    activeTabId.value = id
  }

  const updateTabLabel = (id, label) => {
    const tab = tabs.value.find((t) => t.id === id)
    if (tab) {
      tab.label = label
      persist()
    }
  }

  const setTabApproved = (id, approved) => {
    const tab = tabs.value.find((t) => t.id === id)
    if (tab && tab.approved !== approved) {
      tab.approved = approved
      persist()
    }
  }

  const closeAll = () => {
    tabs.value = []
    activeTabId.value = null
  }

  const dirtyMap = ref({})
  const saveHandlers = {}

  // Tabs belong to one user; drop them when somebody else signs in on this browser.
  const setOwner = (userId) => {
    if (ownerId.value === userId) return
    closeAll()
    dirtyMap.value = {}
    Object.keys(saveHandlers).forEach((id) => delete saveHandlers[id])
    ownerId.value = userId
  }

  const setDirty = (id, value) => {
    if (value) dirtyMap.value[id] = true
    else delete dirtyMap.value[id]
  }
  const isDirty = (id) => !!dirtyMap.value[id]
  const registerSave = (id, fn) => {
    saveHandlers[id] = fn
  }
  const runSave = async (id) => (saveHandlers[id] ? await saveHandlers[id]() : false)

  return {
    tabs,
    activeTabId,
    activeTab,
    openTab,
    closeTab,
    setActive,
    updateTabLabel,
    setTabApproved,
    closeAll,
    setOwner,
    isDirty,
    setDirty,
    registerSave,
    runSave,
  }
})
