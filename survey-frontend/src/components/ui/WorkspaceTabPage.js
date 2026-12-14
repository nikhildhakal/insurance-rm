import { defineComponent, h, provide, reactive, shallowRef, watch } from 'vue'
import { routeLocationKey, useRoute, useRouter } from 'vue-router'
import { pageTabFor } from '@/lib/pageTabs'

// Builds the component for one internal tab. Its name lets KeepAlive cache it, and the page
// inside sees only its own tab's route, so hidden tabs don't react to other tabs' URL changes.
export const createTabPage = (name, tabId, tabPath, page) => defineComponent({
  name,
  setup() {
    const current = useRoute()
    const router = useRouter()
    const isMine = () => pageTabFor(current)?.id === tabId
    const snapshot = () => ({ ...current })
    const own = shallowRef(isMine() ? snapshot() : router.resolve(tabPath))

    watch(() => current.fullPath, () => {
      if (isMine()) own.value = snapshot()
    })

    const scoped = {}
    for (const key of Object.keys(own.value)) {
      Object.defineProperty(scoped, key, { enumerable: true, get: () => own.value[key] })
    }
    provide(routeLocationKey, reactive(scoped))

    return () => h(page)
  },
})
