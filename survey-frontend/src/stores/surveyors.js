import { defineStore } from 'pinia'
import api from '../lib/axios'

const TTL = 10 * 60 * 1000

export const useSurveyorsStore = defineStore('surveyors', () => {
  let list = null
  let at = 0
  let pending = null

  const load = async ({ force = false } = {}) => {
    if (!force && list && Date.now() - at < TTL) return list
    if (!pending) {
      pending = api.get('/api/surveyors')
        .then(({ data }) => {
          if (data.success) {
            list = Array.isArray(data.data) ? data.data : (data.surveyors || [])
            at = Date.now()
          }
          return list || []
        })
        .finally(() => { pending = null })
    }
    return pending
  }

  const invalidate = () => { list = null }

  return { load, invalidate }
})
