/**
 * endfield 运行时：主题切换 + 读数落定。
 * 读数（data-fx-load / data-fx）由 fx.js 的 scramble() 驱动，
 * 这里负责在路由切换与数据渲染之后把它们接上。
 */
import { scramble } from './fx'

const THEME_KEY = 'theme'

export function currentTheme() {
  return document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light'
}

export function applyTheme(next) {
  const html = document.documentElement
  html.dataset.theme = next
  html.classList.toggle('dark', next === 'dark')
  try {
    localStorage.setItem(THEME_KEY, next)
  } catch {
    /* 隐私模式下写不进去也无妨 */
  }
}

export function toggleTheme() {
  applyTheme(currentTheme() === 'dark' ? 'light' : 'dark')
}

const wired = new WeakSet()
let queued = false

function scan() {
  queued = false
  document.querySelectorAll('[data-fx-load]').forEach((el) => {
    if (wired.has(el)) return
    wired.add(el)
    scramble(el, 600)
  })
  document.querySelectorAll('[data-fx-host]').forEach((host) => {
    if (wired.has(host)) return
    wired.add(host)
    const key = host.dataset.fxHost
    const run = () =>
      (key ? document.querySelectorAll(`[data-fx-of="${key}"]`) : host.querySelectorAll('[data-fx]')).forEach((el) =>
        scramble(el)
      )
    host.addEventListener('pointerenter', run)
    host.addEventListener('focus', run)
  })
}

function queue() {
  if (queued) return
  queued = true
  requestAnimationFrame(scan)
}

/** 页面挂载、数据到达、新路由渲染之后调用一次即可 */
export function refreshReadouts() {
  queue()
}

export function installReadouts() {
  queue()
  const observer = new MutationObserver(queue)
  observer.observe(document.body, { childList: true, subtree: true })
}
