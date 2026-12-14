import { ref } from 'vue'
import { defineStore } from 'pinia'

export const useUiStore = defineStore('ui', () => {
  const navLoading = ref(false)
  const startNavLoading = () => { navLoading.value = true }
  const stopNavLoading = () => { navLoading.value = false }
  return { navLoading, startNavLoading, stopNavLoading }
})
