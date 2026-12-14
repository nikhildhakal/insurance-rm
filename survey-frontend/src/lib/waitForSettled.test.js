import test from 'node:test'
import assert from 'node:assert/strict'
import { trackRequests, waitForSettled } from './waitForSettled.js'

test('resolves after a short quiet period, not a fixed long sleep', async () => {
    const start = Date.now()
    assert.equal(await waitForSettled(() => true, { interval: 10, quiet: 50 }), true)
    assert.ok(Date.now() - start < 500)
})

test('restarts the quiet period when work resumes', async () => {
    const start = Date.now()
    await waitForSettled(() => Date.now() - start < 20 || Date.now() - start > 60, { interval: 10, quiet: 50 })
    assert.ok(Date.now() - start >= 100)
})

test('gives up after the timeout', async () => {
    assert.equal(await waitForSettled(() => false, { interval: 10, timeout: 50 }), false)
})

test('counts pending requests until success or failure, then detaches', () => {
    const handlers = {}
    const ejected = []
    const manager = (name) => ({ use: (ok, fail) => { handlers[name] = [ok, fail]; return name }, eject: (id) => ejected.push(id) })
    const requests = trackRequests({ interceptors: { request: manager('req'), response: manager('res') } })

    const first = {}
    const second = {}
    handlers.req[0](first)
    handlers.req[0](second)
    assert.equal(requests.pending(), 2)
    handlers.res[0]({ config: {} }) // started before tracking: ignored
    assert.equal(requests.pending(), 2)
    handlers.res[0]({ config: first })
    assert.rejects(handlers.res[1](Object.assign(new Error('x'), { config: second })))
    assert.equal(requests.pending(), 0)
    requests.stop()
    assert.deepEqual(ejected, ['req', 'res'])
})
