import { test } from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import vm from 'node:vm'

const code = readFileSync(new URL('../../public/realtime.js', import.meta.url), 'utf8')

// Runs the page script, sends one change notice and says what the page did.
function notice({ field = false, popup = null, keep = false, typed = false } = {}) {
  let reloaded = false
  let asked = false
  let source
  const listeners = {}
  vm.runInNewContext(code, {
    addEventListener: (name, fn) => { listeners[name] = fn },
    getComputedStyle: (el) => ({ display: el.display }),
    location: { reload: () => { reloaded = true } },
    clearTimeout: () => {},
    setTimeout: (fn) => fn(),
    EventSource: class { constructor() { source = this } },
    document: {
      activeElement: { matches: () => field },
      getElementById: () => null,
      querySelectorAll: () => (popup ? [{ display: popup }] : []),
      querySelector: () => (keep ? {} : null),
      createElement: () => ({ setAttribute() {} }),
      body: { appendChild: () => { asked = true } },
    },
  })
  if (typed) listeners.input()
  source.onmessage()
  return { reloaded, asked }
}

const RELOAD = { reloaded: true, asked: false }
const ASK = { reloaded: false, asked: true }

test('an idle page reloads on its own', () => {
  assert.deepEqual(notice(), RELOAD)
  assert.deepEqual(notice({ popup: 'none' }), RELOAD)
})

test('a page that could lose something asks first', () => {
  for (const state of [{ field: true }, { typed: true }, { popup: 'flex' }, { keep: true }]) {
    assert.deepEqual(notice(state), ASK, JSON.stringify(state))
  }
})
