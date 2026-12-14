import Echo from 'laravel-echo'
import Pusher from 'pusher-js'
import api from '@/lib/axios'

const key = import.meta.env.VITE_REVERB_APP_KEY
let echo = null

function connect() {
    const secure = (import.meta.env.VITE_REVERB_SCHEME || 'https') === 'https'
    const port = Number(import.meta.env.VITE_REVERB_PORT || (secure ? 443 : 80))
    return new Echo({
        broadcaster: 'reverb',
        Pusher,
        key,
        wsHost: import.meta.env.VITE_REVERB_HOST || window.location.hostname,
        wsPort: port,
        wssPort: port,
        forceTLS: secure,
        enabledTransports: ['ws', 'wss'],
        // Authorise through axios so cookies, CSRF and the native bearer token all apply.
        authorizer: channel => ({
            authorize: (socketId, callback) => {
                api.post('/api/broadcasting/auth', { socket_id: socketId, channel_name: channel.name })
                    .then(({ data }) => callback(null, data))
                    .catch(error => callback(error, null))
            },
        }),
    })
}

/**
 * Calls onStored when a notification is stored for the user, and onSubscribed after every
 * (re)subscribe to pick up anything missed meanwhile. Returns a function that stops listening.
 * Without VITE_REVERB_APP_KEY this does nothing.
 */
export function listenForNotifications(userId, { onStored, onSubscribed }) {
    if (!key || !userId) return () => {}
    echo ||= connect()
    const name = `App.Models.User.${userId}`
    echo.private(name)
        .subscribed(onSubscribed)
        .listen('.notification.stored', onStored)
    return () => echo.leave(name)
}
