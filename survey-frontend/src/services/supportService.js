import api from '@/lib/axios'

export const supportService = {
    async create(payload) {
        const form = new FormData()
        Object.entries(payload).forEach(([key, value]) => {
            if (key === 'browser_info') form.append(key, JSON.stringify(value))
            else if (value !== null && value !== undefined) form.append(key, value)
        })
        return api.post('/api/support-tickets', form)
    },

    async listMine() {
        return api.get('/api/support-tickets')
    },
}
