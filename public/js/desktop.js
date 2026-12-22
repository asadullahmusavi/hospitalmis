// Keep patient matches in the current page only. Do not store search text in browser storage.
class PatientLookup {
  constructor(input) {
    this.input = input
    this.popup = document.getElementById(input.getAttribute('aria-controls'))
    this.options = [...this.popup.querySelectorAll('[role=option]')]
    this.matches = []
    this.index = -1
    input.onfocus = input.oninput = () => this.search()
    input.onkeydown = (e) => this.navigate(e)
    input.onblur = () => this.hide()
    this.popup.onpointerdown = (e) => {
      if (e.target.closest('a')) e.preventDefault()
    }
    document.addEventListener('keydown', (e) => {
      if (
        (e.ctrlKey || e.metaKey) &&
        e.key.toLowerCase() === 'k' &&
        !document.querySelector('dialog[open],.expanded')
      ) {
        e.preventDefault()
        input.focus()
        input.select()
        this.search()
      }
    })
  }

  hide() {
    this.select(-1)
    this.popup.hidden = true
    this.input.setAttribute('aria-expanded', 'false')
  }

  select(index) {
    this.matches[this.index]?.setAttribute('aria-selected', 'false')
    this.index = index
    const current = this.matches[index]
    if (!current) {
      this.input.removeAttribute('aria-activedescendant')
      return
    }
    current.setAttribute('aria-selected', 'true')
    this.input.setAttribute('aria-activedescendant', current.id)
    current.scrollIntoView({ block: 'nearest' })
  }

  search() {
    this.hide()
    const query = this.input.value.toLowerCase().trim()
    if (!query) return
    this.matches = this.options.filter((link) => {
      link.hidden = !link.textContent.toLowerCase().includes(query)
      return !link.hidden
    })
    this.popup.querySelector(':scope > small').hidden = this.matches.length > 0
    this.popup.hidden = false
    this.popup.scrollTop = 0
    this.input.setAttribute('aria-expanded', 'true')
  }

  navigate(event) {
    if (event.isComposing) return
    if (event.key === 'Escape') {
      this.hide()
      return
    }
    if (!['ArrowUp', 'ArrowDown', 'Enter'].includes(event.key)) return
    if (this.popup.hidden) this.search()
    const count = this.matches.length
    if (!count || this.popup.hidden) return
    event.preventDefault()
    if (event.key === 'Enter') {
      this.matches[Math.max(0, this.index)].click()
      return
    }
    const next =
      event.key === 'ArrowDown' ? this.index + 1 : this.index <= 0 ? count - 1 : this.index - 1
    this.select(next % count)
  }
}

export function setupDesktop() {
  const lookup = document.querySelector('#lookup')
  if (!lookup) return
  new PatientLookup(lookup)
  const desktop = matchMedia('(min-width:901px)')
  const toggle = document.querySelector('#toggle-sidebar')
  function syncSidebar() {
    const compact = desktop.matches && localStorage.getItem('denta.sidebar') === 'compact'
    document.body.classList.toggle('compact', compact)
    toggle.setAttribute('aria-expanded', desktop.matches && !compact)
  }
  syncSidebar()
  desktop.addEventListener('change', syncSidebar)
  toggle.onclick = () => {
    const compact = document.body.classList.toggle('compact')
    toggle.setAttribute('aria-expanded', desktop.matches ? !compact : compact)
    if (desktop.matches) localStorage.setItem('denta.sidebar', compact ? 'compact' : 'open')
  }
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !desktop.matches) syncSidebar()
  })
  document.addEventListener('click', (e) => {
    if (!desktop.matches && !e.target.closest('aside,#toggle-sidebar')) syncSidebar()
  })
  const full = document.querySelector('#full-screen')
  full.hidden = !document.fullscreenEnabled
  full.onclick = () =>
    document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen()

  const timer = new Intl.DateTimeFormat('en-GB', {
    hour: '2-digit',
    minute: '2-digit',
    timeZone: 'Asia/Kabul',
  })
  setInterval(() => {
    document.querySelector('time').textContent = timer.format(new Date())
  }, 10000)
}
