import Dexie from 'dexie'

const db = new Dexie('SurveyOfflineDB')

db.version(1).stores({
  claimPages: 'key,cachedAt',
  currentClientPages: 'key,cachedAt',
  cameraPages: 'key,cachedAt',
})

const keyFor = (path, params = {}) => {
  const entries = Object.entries(params)
    .filter(([, v]) => v !== undefined && v !== null && v !== '' && v !== 1 && v !== '1')
    .sort(([a], [b]) => a.localeCompare(b))
  return `${path}?${new URLSearchParams(entries).toString()}`
}

export const cacheFirstPage = async (table, path, params, payload) => {
  if (Number(params?.page || 1) !== 1) return
  await db[table].put({ key: keyFor(path, params), payload, cachedAt: Date.now() })
}

export const getFirstPageCache = async (table, path, params) => {
  const row = await db[table].get(keyFor(path, params))
  return row?.payload || null
}
