import { defineStore } from 'pinia'
import api from '../lib/axios'

export const useSurveyStore = defineStore('survey', {
  state: () => ({ surveys: [], current: null }),
  actions: {
    async fetch() { const r = await api.get('/api/surveys'); this.surveys = r.data.data },
    async create(data) { await api.post('/api/surveys', data) },
    async update(id, data) { await api.put(`/api/surveys/${id}`, data) },
    async delete(id) { await api.delete(`/api/surveys/${id}`) },
  },
})
