import api from './axios'

const QUEUE_KEY = 'survey-photo-queue-v1'

const readQueue = () => {
  try {
    const raw = localStorage.getItem(QUEUE_KEY)
    const parsed = raw ? JSON.parse(raw) : []
    return Array.isArray(parsed) ? parsed : []
  } catch {
    return []
  }
}

const writeQueue = (items) => {
  localStorage.setItem(QUEUE_KEY, JSON.stringify(items))
}

const fileToDataUrl = (file) => new Promise((resolve, reject) => {
  const reader = new FileReader()
  reader.onload = () => resolve(String(reader.result || ''))
  reader.onerror = () => reject(reader.error || new Error('Failed to read file'))
  reader.readAsDataURL(file)
})

const dataUrlToFile = async (dataUrl, name, type) => {
  const res = await fetch(dataUrl)
  const blob = await res.blob()
  return new File([blob], name, { type: type || blob.type || 'image/jpeg' })
}

const appendMetadata = (formData, metadata = {}) => {
  if (metadata.sha256) formData.append('metadata[0][sha256]', metadata.sha256)
  if (metadata.exif) {
    formData.append('metadata[0][exif][taken_at]', metadata.exif.taken_at || '')
    formData.append('metadata[0][exif][gps_latitude]', metadata.exif.gps_latitude || '')
    formData.append('metadata[0][exif][gps_longitude]', metadata.exif.gps_longitude || '')
    formData.append('metadata[0][exif][camera_make]', metadata.exif.camera_make || '')
    formData.append('metadata[0][exif][camera_model]', metadata.exif.camera_model || '')
    formData.append('metadata[0][exif][software]', metadata.exif.software || '')
    formData.append('metadata[0][exif][ai_flagged]', metadata.exif.ai_flagged || '')
    formData.append('metadata[0][exif][raw_exif]', metadata.exif.raw_exif || '')
  }
  Object.entries(metadata).forEach(([key, value]) => {
    if (['sha256', 'exif'].includes(key)) return
    if (value !== null && value !== undefined && value !== '') formData.append(`metadata[0][${key}]`, value)
  })
}

export const requestPhotoLocation = async () => {
  try {
    // If running inside Capacitor native app, try to use Capacitor Geolocation plugin
    let Capacitor
    try {
      Capacitor = (await import('@capacitor/core')).Capacitor
    } catch {
      // Not running under Capacitor (plain browser).
    }
    if (Capacitor && Capacitor.isNativePlatform && Capacitor.isNativePlatform()) {
      try {
        const { Geolocation } = await import('@capacitor/geolocation')
        const pos = await Geolocation.getCurrentPosition({ enableHighAccuracy: true, timeout: 10000 })
        return {
          latitude: pos.coords.latitude,
          longitude: pos.coords.longitude,
          accuracy: pos.coords.accuracy,
          captured_at: new Date().toISOString(),
        }
      } catch {
        // continue to fallback
      }
    }

    // Fallback to browser geolocation
    if (!navigator.geolocation) return null
    return await new Promise((resolve) => {
      navigator.geolocation.getCurrentPosition(
        (pos) => resolve({
          latitude: pos.coords.latitude,
          longitude: pos.coords.longitude,
          accuracy: pos.coords.accuracy,
          captured_at: new Date().toISOString(),
        }),
        () => resolve(null),
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
      )
    })
  } catch {
    return null
  }
}

export const enqueuePhoto = async ({ clientId, file, metadata = {} }) => {
  const entry = {
    id: `${Date.now()}-${Math.random().toString(16).slice(2)}`,
    client_id: clientId,
    file_name: file.name,
    file_type: file.type,
    data_url: await fileToDataUrl(file),
    metadata,
    created_at: new Date().toISOString(),
  }
  const items = readQueue()
  items.push(entry)
  writeQueue(items)
  return entry
}

export const getQueuedPhotos = (clientId = null) => {
  const items = readQueue()
  return clientId ? items.filter(item => String(item.client_id) === String(clientId)) : items
}

export const removeQueuedPhoto = (id) => {
  writeQueue(readQueue().filter(item => item.id !== id))
}

export const syncQueuedPhotos = async (clientId = null) => {
  if (!navigator.onLine) return []
  const items = getQueuedPhotos(clientId)
  const uploaded = []

  for (const item of items) {
    try {
      const file = await dataUrlToFile(item.data_url, item.file_name, item.file_type)
      const formData = new FormData()
      formData.append('client_id', item.client_id)
      formData.append('files[]', file)
      appendMetadata(formData, item.metadata || {})
      await api.post('/api/photos', formData, { headers: { 'Content-Type': 'multipart/form-data' } })
      uploaded.push(item)
    } catch (error) {
      if (error.response?.status === 409) continue
      break
    }
  }

  if (uploaded.length) {
    const uploadedIds = new Set(uploaded.map(item => item.id))
    writeQueue(readQueue().filter(item => !uploadedIds.has(item.id)))
  }

  return uploaded
}
