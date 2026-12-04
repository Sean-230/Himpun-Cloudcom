// The web side of server.js: /events streams change notices to browsers, everything else goes to Laravel.
// Serving both from one address keeps the browser on the same origin, which Himpun's security policy requires.
import http from 'node:http'

export function createRelay({ appPort, appHost = '127.0.0.1' }) {
  const clients = new Set()

  const server = http.createServer((req, res) => {
    if (req.url === '/events') {
      res.writeHead(200, {
        'Content-Type': 'text/event-stream',
        'Cache-Control': 'no-cache',
        'X-Accel-Buffering': 'no',
      })
      res.write('retry: 3000\n\n')
      clients.add(res)
      req.on('close', () => clients.delete(res))
      return
    }

    const upstream = http.request(
      { host: appHost, port: appPort, method: req.method, path: req.url, headers: req.headers },
      (answer) => {
        res.writeHead(answer.statusCode, answer.headers)
        answer.pipe(res)
      },
    )
    upstream.on('error', () => {
      if (!res.headersSent) res.writeHead(502, { 'Content-Type': 'text/plain; charset=utf-8' })
      res.end('Himpun belum jalan. Jalankan "composer run dev" dulu.')
    })
    req.pipe(upstream)
  })

  // Only the table name leaves the server. /events has no login, so row data must never be sent here.
  const broadcast = (table) => {
    for (const res of clients) res.write(`data: ${JSON.stringify({ table })}\n\n`)
  }

  // Keeps proxies from closing a quiet connection.
  const heartbeat = setInterval(() => {
    for (const res of clients) res.write(': ping\n\n')
  }, 25000)
  heartbeat.unref()

  return { server, broadcast, clients }
}
