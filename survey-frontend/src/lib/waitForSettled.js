// Counts requests in flight on an axios instance, from the moment of calling.
export function trackRequests(client) {
    let count = 0
    // Requests already in flight when tracking starts must not offset tracked ones.
    const tracked = new WeakSet()
    const done = (config) => { if (config && tracked.delete(config)) count-- }
    const request = client.interceptors.request.use((config) => {
        tracked.add(config)
        count++
        return config
    })
    const response = client.interceptors.response.use(
        (result) => { done(result.config); return result },
        (error) => { done(error.config); return Promise.reject(error) },
    )

    return {
        pending: () => count,
        stop() {
            client.interceptors.request.eject(request)
            client.interceptors.response.eject(response)
        },
    }
}

// Resolves true once isIdle() has stayed true for `quiet` ms, or false on timeout.
export async function waitForSettled(isIdle, { interval = 100, quiet = 300, timeout = 40000 } = {}) {
    const start = Date.now()
    let idleSince = null
    while (Date.now() - start < timeout) {
        await new Promise((resolve) => setTimeout(resolve, interval))
        if (!isIdle()) idleSince = null
        else if (idleSince === null) idleSince = Date.now()
        else if (Date.now() - idleSince >= quiet) return true
    }
    return false
}
