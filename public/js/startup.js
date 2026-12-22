const splash = document.querySelector('.startup')
const busy = document.querySelector('.page-busy')
const studio = document.querySelector('.studio')
if (studio) import('./studio.js').then(module => module.startStudio(studio))
try {
  if (splash && !sessionStorage.getItem('denta.started') && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    sessionStorage.setItem('denta.started','1')
    splash.hidden = false
    const close = () => splash.remove()
    setTimeout(close, 2600)
    for (const event of ['keydown','pointerdown']) document.addEventListener(event,close,{once:true})
    import('./studio.js').then(module => module.intro(splash)).catch(close)
  }
} catch { splash?.remove() }

if (busy) {
  let timer
  function done() {
    clearTimeout(timer)
    busy.hidden = true
    document.querySelectorAll('[aria-busy=true]').forEach(node => node.removeAttribute('aria-busy'))
  }
  function loading(button) {
    clearTimeout(timer)
    timer = setTimeout(() => {
      busy.hidden = false
      button?.setAttribute('aria-busy','true')
      timer = setTimeout(done, 12000)
    }, 240)
  }
  document.addEventListener('submit',e => {
    if (!e.defaultPrevented && e.target.method !== 'dialog' && !e.target.target &&
        !['backup','recover'].includes(e.target.elements.action?.value)) loading(e.submitter)
  })
  document.addEventListener('click',e => {
    const a = e.target.closest('a[href]')
    if (!a || e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button || a.target ||
        a.origin !== location.origin || a.hash || a.hasAttribute('download') || /csv=|backup=|image=/.test(a.search)) return
    loading()
  })
  window.addEventListener('pageshow',done)
}
