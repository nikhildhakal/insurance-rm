import axios from 'axios'
import { Capacitor } from '@capacitor/core'
import { storage } from './storage'

const apiUrl = import.meta.env.VITE_API_URL || ''
const backendUrl = import.meta.env.VITE_BACKEND_URL || apiUrl.replace(/\/api$/, '')
const isNative = Capacitor.isNativePlatform()

const api = axios.create({
    baseURL: backendUrl,
    withCredentials: !isNative,
    withXSRFToken: !isNative,
    headers: {
        'Content-Type': 'application/json',
        'Accept':        'application/json',
    }
})

let csrfPromise = null  

async function ensureCsrf() {
    if (sessionStorage.getItem('csrf_init')) return   
    if (csrfPromise) return csrfPromise               
    csrfPromise = api.get('/sanctum/csrf-cookie')
        .then(() => {
            sessionStorage.setItem('csrf_init', '1')
            csrfPromise = null
        })
        .catch(err => {
            csrfPromise = null  
            throw err
        })
    return csrfPromise
}

api.interceptors.request.use(async config => {
    config.headers = config.headers || {}

    // Let the browser set the correct multipart boundary for FormData payloads.
    if (typeof FormData !== 'undefined' && config.data instanceof FormData) {
        delete config.headers['Content-Type']
    }

    if (isNative) {
        const token = await storage.get('token')
        if (token) config.headers.Authorization = `Bearer ${token}`
        config.headers['X-Client-Platform'] = 'native'
    } else {
        config.headers['X-Client-Platform'] = 'web'
        const method = (config.method || 'get').toLowerCase()
        const needsCsrf = ['post', 'put', 'patch', 'delete'].includes(method)
        if (needsCsrf && !config.url?.startsWith('/sanctum/csrf-cookie')) {
            await ensureCsrf()
        }
    }
    return config
})

api.interceptors.response.use(
    response => response,
    error => {
        if (error.response?.status === 419) {
            sessionStorage.removeItem('csrf_init')
        }
        return Promise.reject(error)
    }
)

export function resetCsrfCache() {
    sessionStorage.removeItem('csrf_init')
}

export default api
