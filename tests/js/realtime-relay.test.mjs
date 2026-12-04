import assert from 'node:assert/strict'
import http from 'node:http'
import { test } from 'node:test'
import { createRelay } from '../../realtime/relay.js'

const listen = (server) => new Promise((done) => server.listen(0, '127.0.0.1', () => done(server.address().port)))

test('relay forwards pages to Laravel and pushes only the table name to /events', async (t) => {
    const app = http.createServer((req, res) => {
        let body = ''
        req.on('data', (chunk) => (body += chunk))
        req.on('end', () => res.writeHead(201, { 'x-host': req.headers.host }).end(`${req.method} ${req.url} ${body}`))
    })
    const appPort = await listen(app)
    const { server, broadcast, clients } = createRelay({ appPort })
    const base = `http://127.0.0.1:${await listen(server)}`
    t.after(() => {
        server.closeAllConnections()
        server.close()
        app.close()
    })

    const answer = await fetch(`${base}/todo?x=1`, { method: 'POST', body: 'a=b' })
    assert.equal(answer.status, 201)
    assert.equal(await answer.text(), 'POST /todo?x=1 a=b')
    assert.equal(answer.headers.get('x-host'), new URL(base).host) // Laravel builds its links from this

    const events = await fetch(`${base}/events`)
    assert.equal(events.headers.get('content-type'), 'text/event-stream')
    const reader = events.body.getReader()
    await reader.read() // retry line
    assert.equal(clients.size, 1)
    broadcast('tasks')
    assert.equal(new TextDecoder().decode((await reader.read()).value), 'data: {"table":"tasks"}\n\n')
    await reader.cancel()
})

test('relay says so when Laravel is not running', async (t) => {
    const { server } = createRelay({ appPort: 9 })
    const port = await listen(server)
    t.after(() => server.close())

    const answer = await fetch(`http://127.0.0.1:${port}/`)
    assert.equal(answer.status, 502)
})
