import { computed, ref } from 'vue'

const emptyClient = {
    client_name: '',
    policy_no: '',
    reg_date: '',
    phone: '',
    damage: '',
    surveyor: '',
}

export function useClientDetailsPopup() {
    const visible = ref(false)
    const client = ref({ ...emptyClient })
    const position = ref({ top: 0, left: 0 })

    const style = computed(() => ({
        top: `${position.value.top}px`,
        left: `${position.value.left}px`,
    }))

    const showClientDetails = (row, event) => {
        if (!row) return
        client.value = { ...emptyClient, ...row }
        const rect = event?.currentTarget?.getBoundingClientRect?.()
        if (!rect) {
            visible.value = true
            return
        }
        const width = 320
        position.value = {
            top: rect.bottom + 10,
            left: Math.min(Math.max(12, rect.left), window.innerWidth - width - 12),
        }
        visible.value = true
    }

    const hideClientDetails = () => {
        visible.value = false
    }

    return { visible, client, style, showClientDetails, hideClientDetails }
}
