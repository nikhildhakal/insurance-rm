import { onActivated, onDeactivated } from 'vue'

// Re-fetches a cached tab page's data when the user comes back to its tab.
export function useReloadOnReturn(reload) {
  let wasHidden = false
  onDeactivated(() => { wasHidden = true })
  onActivated(() => {
    if (!wasHidden) return
    wasHidden = false
    reload()
  })
}
