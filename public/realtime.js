// Reloads the page when Himpun's data changes (see realtime/server.js). If that could lose something, it asks instead.
(() => {
  let typed = false
  let timer

  addEventListener('input', () => { typed = true })

  const ask = () => {
    if (document.getElementById('realtime-notice')) return
    const button = document.createElement('button')
    button.id = 'realtime-notice'
    button.type = 'button'
    button.textContent = 'Ada pembaruan. Muat ulang'
    button.className = 'fixed bottom-4 right-4 z-50 h-10 rounded-[10px] bg-accent px-4 font-medium text-white'
    button.setAttribute('aria-live', 'polite')
    button.onclick = () => location.reload()
    document.body.appendChild(button)
  }

  const update = () => {
    const field = document.activeElement?.matches('input, textarea, select')
    // An open popup, or text and edits that a reload would throw away.
    const popup = [...document.querySelectorAll('.fixed.inset-0')].some((el) => getComputedStyle(el).display !== 'none')
    const keep = document.querySelector('[data-realtime-ask]')
    if (typed || field || popup || keep) ask()
    else location.reload()
  }

  // Without server.js this address is a 404 and the browser stops trying on its own.
  new EventSource('/events').onmessage = () => {
    clearTimeout(timer)
    timer = setTimeout(update, 500) // one save can touch several rows
  }
})()
