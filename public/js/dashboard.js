class Dashboard {
  constructor(panel) {
    this.panel = panel
    this.list = panel.dataset.list
    this.url = new URL(location.href)
    this.url.searchParams.set('pulse','1')
    this.next()
    document.addEventListener('visibilitychange', () => {
      clearTimeout(this.timer)
      if (!document.hidden) this.refresh()
    })
  }

  next() {
    if (!document.hidden) this.timer = setTimeout(() => this.refresh(), 30000)
  }

  async refresh() {
    if (this.pending) return
    if (this.panel.contains(document.activeElement) || document.querySelector('dialog[open]')) return this.next()
    this.pending = true
    const controller = new AbortController()
    const timeout = setTimeout(() => controller.abort(), 10000)
    try {
      const response = await fetch(this.url, { signal:controller.signal, cache:'no-store' })
      if (!response.ok) throw Error()
      const updated = new DOMParser().parseFromString(await response.text(),'text/html').getElementById('pulse')
      if (!updated) return location.replace('/')
      if (this.panel.contains(document.activeElement)) return
      updated.classList.add('refreshed')
      this.panel.replaceWith(updated)
      this.panel = updated
      const notice = document.querySelector('.update-list')
      if (notice) notice.hidden = this.list === updated.dataset.list
      for (const node of document.querySelectorAll('[data-flow]')) {
        const key = node.dataset.flow
        node.textContent = key === 'due' ? updated.dataset.due :
          updated.querySelector('[data-stage-count="' + key + '"]')?.textContent || '0'
      }
    } catch {
      this.panel.querySelector('[data-sync]').classList.add('stale')
      this.panel.querySelector('[data-sync]').textContent = 'Refresh failed · retrying'
    } finally {
      clearTimeout(timeout)
      this.pending = false
      this.next()
    }
  }
}

const pulse = document.querySelector('#pulse')
if (pulse?.querySelector('[data-sync]')) new Dashboard(pulse)
