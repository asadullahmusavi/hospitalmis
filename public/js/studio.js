import { buildModel, spans } from './models.js'
import { DentalRenderer } from './renderer.js'

const reduced = matchMedia('(prefers-reduced-motion: reduce)')

class Studio {
  constructor(root) {
    this.mode = root.dataset.model
    const canvas = root.querySelector('canvas')
    this.renderer = new DentalRenderer(canvas)
    this.range = root.querySelector('#position')
    this.zoom = root.querySelector('#magnify')
    this.play = root.querySelector('#play-model')
    this.turn = root.querySelector('#turn-model')
    this.parts = root.querySelectorAll('[data-part]')
    this.reset()
    for (const button of this.parts) {
      button.onclick = () => {
        const id = Number(button.dataset.part)
        this.view.part = id === this.view.part ? 0 : id
        for (const item of this.parts) item.setAttribute('aria-pressed', Number(item.dataset.part) === this.view.part)
        this.draw()
      }
    }
    let pointer
    canvas.onpointerdown = e => {
      this.stop()
      canvas.setPointerCapture(e.pointerId)
      pointer = e
    }
    canvas.onpointermove = e => {
      if (!pointer || pointer.pointerId !== e.pointerId) return
      this.rotate((e.clientX-pointer.clientX)/100, (e.clientY-pointer.clientY)/100)
      pointer = e
    }
    canvas.onlostpointercapture = () => { pointer = null; this.draw() }
    canvas.onkeydown = e => {
      const step = {ArrowRight:[0.15,0],ArrowLeft:[-0.15,0],ArrowUp:[0,-0.15],ArrowDown:[0,0.15]}[e.key]
      if (step) {
        e.preventDefault()
        this.stop()
        this.rotate(...step)
      }
    }
    this.range.oninput = () => { this.stop(); this.draw(true) }
    this.zoom.oninput = () => { this.view.zoom = this.zoom.value/100; this.draw(true) }
    this.play.onclick = () => this.animate('play')
    this.turn.onclick = () => this.animate('turn')
    root.querySelectorAll('[data-angle]').forEach(button => {
      button.onclick = () => {
        this.stop()
        const angle = button.dataset.angle
        if (angle === 'reset') this.reset()
        else {
          this.view.pitch = angle === 'top' ? 1.48 : 0
          this.view.yaw = angle === 'top' ? 0 : Number(angle)
        }
        this.draw()
      }
    })
    new ResizeObserver(() => this.draw()).observe(canvas)
    document.addEventListener('visibilitychange', () => { if (document.hidden) this.stop() })
  }

  reset() {
    this.view = { pitch: this.mode === 'jaw' ? 0.05 : 0.32, yaw: this.mode === 'jaw' ? -0.64 : -0.38, zoom: 1 }
    for (const item of this.parts) item.setAttribute('aria-pressed', false)
    this.zoom.value = 100
    this.range.value = this.range.defaultValue
  }

  rotate(dx, dy) {
    this.view.yaw += dx
    this.view.pitch = Math.max(-1.55, Math.min(1.55,this.view.pitch + dy))
    this.draw(true)
  }

  draw(fast = false) {
    if (this.previous !== this.range.value) {
      this.previous = this.range.value
      this.meshes = buildModel(this.mode, this.previous / 100)
    }
    this.renderer.scene(this.meshes, this.view, spans[this.mode], fast)
    clearTimeout(this.refine)
    if (fast) this.refine = setTimeout(() => this.draw(), 150)
  }

  stop() {
    cancelAnimationFrame(this.frame)
    this.active = null
    this.play.textContent = 'Play motion'
    this.turn.textContent = 'Rotate'
  }

  animate(action) {
    const prev = this.active
    this.stop()
    if (action === prev) return
    this.active = action
    this[action].textContent = 'Pause'
    if (action === 'play' && this.range.value === '100') this.range.value = 0
    const start = performance.now(), yaw = this.view.yaw, progress = Number(this.range.value)
    let last = -Infinity
    const tick = now => {
      if (now-last >= 40) {
        last = now
        if (action === 'turn') this.view.yaw = yaw + (now-start)/1600
        else this.range.value = Math.min(100, progress + (now-start)/42)
        this.draw(true)
        if (action === 'play' && this.range.value === '100') return this.stop()
      }
      this.frame = requestAnimationFrame(tick)
    }
    this.frame = requestAnimationFrame(tick)
  }
}

export function startStudio(root) { new Studio(root) }

export function intro(splash) {
  const view = {pitch:0.37,yaw:-0.65,zoom:1}
  const renderer = new DentalRenderer(splash.querySelector('canvas'))
  const molar = buildModel('tooth',0)
  const begin = performance.now()
  let last = -Infinity
  const tick = time => {
    if (!splash.isConnected) return
    if (time-last > 36) {
      last = time
      view.yaw = -0.65 + (time-begin)/900
      renderer.scene(molar, view, spans.tooth, false)
    }
    if (!reduced.matches && time-begin < 1900) requestAnimationFrame(tick)
    else splash.remove()
  }
  requestAnimationFrame(tick)
}
