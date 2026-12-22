import { buildArch } from './anatomy.js'
import { DentalRenderer } from './renderer.js'

const clamp = (x, low, high) => Math.min(high, Math.max(x, low))
const initialView = () => ({ pitch: 0, yaw: 0, zoom: 1, panX: 0, panY: 0 })
const sets = new Map()

function arches(primary) {
  if (!sets.has(primary))
    sets.set(
      primary,
      [false, true].map((lower) => buildArch(primary, lower)),
    )
  return sets.get(primary)
}

function describe(id) {
  const quadrant = Math.floor(id / 10)
  const names = ['Central incisor', 'Lateral incisor', 'Canine']
  if (quadrant < 5) names.push('First premolar', 'Second premolar')
  names.push('First molar', 'Second molar', 'Third molar')
  const side = ['Upper right', 'Upper left', 'Lower left', 'Lower right'][(quadrant - 1) % 4]
  return id + ' · ' + side + ' · ' + names[(id % 10) - 1] + (quadrant > 4 ? ' (primary)' : '')
}

function button(text, title, onClick) {
  const el = document.createElement('button')
  el.type = 'button'
  el.textContent = text
  el.setAttribute('aria-label', title)
  el.title = title
  el.onclick = onClick
  return el
}

export function showPreview(canvas) {
  const renderer = new DentalRenderer(canvas)
  const marked = canvas.hasAttribute('data-preview')
    ? (canvas.dataset.preview || '').split(',').filter(Boolean).map(Number)
    : [16, 24, 35]
  const findings = JSON.parse(canvas.parentElement.dataset.findings || '{}')
  const primary = marked.length > 0 && marked.every((id) => id > 50)
  new ResizeObserver(() => {
    renderer.render(arches(primary), initialView())
    renderer.paint(new Set(marked), 0, findings)
  }).observe(canvas)
}

export class DentalChart {
  view = initialView()
  primary = false
  mode = 'model'
  hover = 0

  constructor(root) {
    this.root = root
    this.stage = root.querySelector('.stage')
    this.canvas = root.querySelector('canvas')
    this.tooltip = root.querySelector('.tooltip')
    this.renderer = new DentalRenderer(this.canvas)
    this.numeric = root.querySelector('.numeric')
    this.selected = new Set(
      [...root.querySelectorAll('[name="teeth[]"]')].map((input) => Number(input.value)),
    )
    this.primary = this.selected.size > 0 && [...this.selected].every((id) => id > 50)
    this.findings = JSON.parse(root.dataset.findings || '{}')
    this.history = []
    this.tool = 'Review'
    this.undo = root.querySelector('.undo')
    this.undo.onclick = () => {
      const previous = this.history.pop()
      if (!previous) return
      this.selected = previous.selected
      this.findings = previous.findings
      this.update()
    }
    const palette = root.querySelectorAll('.palette [data-finding]')
    for (const el of palette) {
      el.onclick = () => {
        this.tool = el.dataset.finding
        for (const button of palette) button.setAttribute('aria-pressed', button === el)
      }
    }
    if (root.closest('#procedure')) {
      root.addEventListener('jaw-pick', e => this.toggle(e.detail))
    }
    this.bindTools()
    this.bindPointer()
    this.rebuild()
    new ResizeObserver(() => this.render()).observe(this.stage)
  }

  bindTools() {
    this.root.querySelectorAll('[data-set]').forEach(
      (el) =>
        (el.onclick = () => {
          this.primary = el.dataset.set === 'primary'
          this.view = initialView()
          this.rebuild()
        }),
    )
    this.root.querySelectorAll('[data-mode]').forEach(
      (el) =>
        (el.onclick = () => {
          this.mode = el.dataset.mode
          this.view = initialView()
          this.rebuild()
        }),
    )
    const tools = {
      reset: () => {
        this.view = initialView()
        this.render()
      },
      plus: () => this.zoom(0.25),
      minus: () => this.zoom(-0.25),
      clear: () => {
        this.remember()
        this.findings = {}
        this.selected.clear()
        this.update()
      },
      expand: () => {
        const expanded = this.root.classList.toggle('expanded')
        document.body.classList.toggle('no-scroll', expanded)
        const text = expanded ? 'Close expanded chart' : 'Expand chart'
        this.expand.title = text
        this.expand.setAttribute('aria-label', text)
        this.view = initialView()
        this.expand.focus()
      },
    }
    this.expand = this.root.querySelector('[data-tool=expand]')
    this.root.querySelector('.reset-labels').onclick = tools.reset
    this.root.querySelectorAll('[data-tool]').forEach((el) => (el.onclick = tools[el.dataset.tool]))
    document.addEventListener('keydown', (event) => {
      if (!this.root.classList.contains('expanded')) return
      if (event.key === 'Escape') tools.expand()
      if (event.key === 'Tab') {
        const list = [...this.root.querySelectorAll('button:not(:disabled)')].filter(
          (el) => el.offsetParent,
        )
        if (event.shiftKey && document.activeElement === list[0]) {
          event.preventDefault()
          list.at(-1).focus()
        } else if (!event.shiftKey && document.activeElement === list.at(-1)) {
          event.preventDefault()
          list[0].focus()
        }
      }
    })
  }

  rebuild() {
    this.root
      .querySelectorAll('[data-set]')
      .forEach((el) => el.setAttribute('aria-pressed', (el.dataset.set === 'primary') === this.primary))
    this.root
      .querySelectorAll('[data-mode]')
      .forEach((el) => el.setAttribute('aria-pressed', el.dataset.mode === this.mode))
    this.numeric.hidden = this.mode === 'model'
    this.stage.hidden = !this.numeric.hidden
    this.root.classList.toggle('grid-view', !this.numeric.hidden)
    this.numeric.replaceChildren()
    const markers = this.root.querySelector('.markers')
    markers.replaceChildren()
    this.hover = 0
    this.tooltip.hidden = true
    for (const arch of arches(this.primary)) {
      const row = document.createElement('div')
      row.className = 'tooth-grid'
      row.style.setProperty('--cols', arch.labels.length / 2)
      const label = document.createElement('b')
      label.textContent = arch.lower ? 'Lower arch' : 'Upper arch'
      const ordered = arch.labels.slice().sort((a, b) => a.x - b.x)
      for (const { id } of ordered) {
        const make = () => {
          const el = button(id, describe(id), () => this.toggle(id))
          el.dataset.tooth = id
          return el
        }
        row.append(make())
        const marker = make()
        marker.onmouseenter = () => this.highlight(id)
        marker.onmouseleave = () => this.highlight(0)
        markers.append(marker)
      }
      this.numeric.append(label, row)
    }
    this.update()
    this.render()
  }

  zoom(step) {
    this.view.zoom = clamp(this.view.zoom + step, 1, 2.5)
    if (this.view.zoom === 1) this.view.panX = this.view.panY = 0
    this.render()
  }

  bindPointer() {
    const local = (e) => {
      const box = this.canvas.getBoundingClientRect()
      return [e.clientX - box.left, e.clientY - box.top]
    }
    const pick = ([x, y]) =>
      this.renderer.pick(x / this.canvas.clientWidth, y / this.canvas.clientHeight)
    let drag = null
    this.canvas.onpointerdown = (e) => {
      if (e.button !== 0 || drag) return
      this.canvas.setPointerCapture(e.pointerId)
      drag = { point: local(e), start: { ...this.view }, id: e.pointerId, moved: false }
      this.highlight(0)
    }
    this.canvas.onpointermove = (e) => {
      const [x, y] = local(e)
      if (!drag) {
        if (e.pointerType !== 'touch') this.highlight(pick([x, y]), x, y)
        return
      }
      if (e.pointerId !== drag.id) return
      const dx = x - drag.point[0],
        dy = y - drag.point[1]
      if (!drag.moved && Math.hypot(dx, dy) < 5) return
      drag.moved = true
      if (this.view.zoom > 1) {
        const limit = (this.stage.clientHeight * (this.view.zoom - 1)) / 2
        this.view.panX = clamp(drag.start.panX + dx, -limit, limit)
        this.view.panY = clamp(drag.start.panY + dy, -limit, limit)
      } else {
        this.view.yaw = clamp(drag.start.yaw + dx / 210, -0.85, 0.85)
        this.view.pitch = clamp(drag.start.pitch + dy / 290, -0.58, 0.34)
      }
      if (!this.frame)
        this.frame = requestAnimationFrame(() => {
          this.frame = null
          if (drag) this.render(true)
        })
    }
    this.canvas.onpointerup = (e) => {
      if (!drag || drag.id !== e.pointerId) return
      if (drag.moved) this.render()
      else this.toggle(pick(local(e)))
      drag = null
    }
    this.canvas.onpointercancel = () => {
      drag = null
      this.render()
    }
    this.canvas.onpointerleave = () => this.highlight(0)
  }

  highlight(id, x, y) {
    if (id !== this.hover) {
      this.hover = id
      this.canvas.style.cursor = id ? 'pointer' : 'grab'
      this.renderer.paint(this.selected, id, this.findings)
      this.root
        .querySelectorAll('.markers button')
        .forEach((el) => el.classList.toggle('hover', Number(el.dataset.tooth) === id))
    }
    this.tooltip.hidden = !id || x === undefined
    if (this.tooltip.hidden) return
    this.tooltip.textContent = this.label(id)
    this.tooltip.style.top = (y < 60 ? y + 20 : y - 48) + 'px'
    this.tooltip.style.left =
      clamp(x - this.tooltip.offsetWidth / 2, 4, this.stage.clientWidth - this.tooltip.offsetWidth - 4) +
      'px'
  }

  label(id) {
    return describe(id) + (this.selected.has(id) ? ' · ' + (this.findings[id] || 'Review') : '')
  }

  remember() {
    this.history.push({ selected: new Set(this.selected), findings: { ...this.findings } })
    if (this.history.length > 50) this.history.shift()
  }

  toggle(id, remove = false) {
    if (!id) return
    this.remember()
    if (remove || (this.selected.has(id) && (this.findings[id] || 'Review') === this.tool)) {
      this.selected.delete(id)
      delete this.findings[id]
    } else {
      this.selected.add(id)
      this.findings[id] = this.tool
    }
    this.update()
  }

  update() {
    this.undo.disabled = this.history.length === 0
    if (this.mode === 'model') this.renderer.paint(this.selected, this.hover, this.findings)
    this.root.querySelectorAll('[data-tooth]').forEach((el) => {
      const id = Number(el.dataset.tooth)
      el.setAttribute('aria-pressed', this.selected.has(id))
      el.title = this.label(id)
      el.setAttribute('aria-label', el.title)
      if (this.selected.has(id)) el.dataset.finding = this.findings[id] || 'Review'
      else delete el.dataset.finding
    })
    const chips = this.root.querySelector('.chips')
    chips.replaceChildren()
    for (const id of this.selected) {
      const type = this.findings[id] || 'Review'
      const chip = button((this.root.closest('#procedure') ? 'FDI ' + id : id + ' · ' + type) + ' ×', 'Remove ' + this.label(id), () =>
        this.toggle(id, true),
      )
      chip.dataset.finding = type
      chips.append(chip)
      for (const [name, value] of [
        ['teeth[]', id],
        ['findings[' + id + ']', type],
      ]) {
        const input = document.createElement('input')
        input.type = 'hidden'
        input.name = name
        input.value = value
        chips.append(input)
      }
    }
    this.root.dispatchEvent(new CustomEvent('chart-selection',{detail:new Set(this.selected)}))
    this.root.querySelector('.empty').hidden = this.selected.size > 0
    this.root.querySelector('.counter').textContent = this.selected.size
    this.root.querySelector('[data-tool=clear]').disabled = !this.selected.size
  }

  render(moving = false) {
    if (this.stage.hidden) return
    const positions = this.renderer.render(arches(this.primary), this.view, moving)
    this.renderer.paint(this.selected, this.hover, this.findings)
    const { zoom, pitch, yaw } = this.view
    const shifted = zoom !== 1 || Math.abs(pitch) > 0.04 || Math.abs(yaw) > 0.04
    this.stage.classList.toggle('shifted', shifted)
    this.root.querySelector('.reset-labels').hidden = !shifted
    this.root.querySelector('.chart-hint').lastChild.textContent =
      zoom > 1 ? ' Drag to pan' : ' Drag to rotate'
    this.root.querySelector('[data-tool=minus]').disabled = zoom === 1
    this.root.querySelector('[data-tool=plus]').disabled = zoom >= 2.5
    if (shifted) return
    const guides = this.stage.querySelector('.guides')
    guides.replaceChildren()
    for (const { id, x, y, ax, ay } of positions) {
      const label = this.stage.querySelector('[data-tooth="' + id + '"]')
      label.style.left = x + 'px'
      label.style.top = y + 'px'
      const line = document.createElementNS('http://www.w3.org/2000/svg', 'line')
      for (const [name, n] of Object.entries({ x1: x, y1: y, x2: ax, y2: ay }))
        line.setAttribute(name, n)
      guides.append(line)
    }
  }
}
