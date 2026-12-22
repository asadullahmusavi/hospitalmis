// Orthographic software renderer. Keeping a depth and tooth-ID buffer allows
// true surface picking even on reception PCs with browser GPU support off.
const { min, max, sin, cos, round, abs } = Math
const findingsPalette = {
  Decay: [237, 65, 83],
  Fracture: [240, 148, 28],
  Missing: [99, 117, 143],
  Filling: [34, 181, 153],
  Crown: [147, 101, 236],
}
const colors = {
  gum: [252, 137, 143],
  enamel: [255, 251, 239],
  selected: [42, 135, 255],
  hover: [118, 198, 255],
}

export class DentalRenderer {
  constructor(canvas) {
    this.canvas = canvas
    this.context = canvas.getContext('2d')
    this.screen = new Float32Array(0)
  }

  resize(w, h) {
    if (w === this.width && h === this.height) return
    this.canvas.width = this.width = w
    this.canvas.height = this.height = h
    this.ids = new Uint8Array(w * h)
    this.depth = new Float32Array(w * h)
    this.light = new Float32Array(w * h)
    this.gloss = new Float32Array(w * h)
    this.image = this.context.createImageData(w, h)
  }

  pick(x, y) {
    return this.ids?.[Math.floor(y * this.height) * this.width + Math.floor(x * this.width)] || 0
  }

  render(arches, view, moving = false) {
    const w = this.canvas.clientWidth,
      h = this.canvas.clientHeight
    if (!w || !h) return []
    const density = moving ? 1 : min(2, 1500 / max(w, h))
    this.resize(round(w * density), round(h * density))
    this.depth.fill(-Infinity)
    this.ids.fill(0)
    const primary = arches[0].labels.length === 10
    const pitch = (primary ? 0.76 : 0.88) + view.pitch
    const scale = view.zoom * min(w / (primary ? 83 : 106), h / (primary ? 90 : 117))
    const labels = []
    this.originX = this.width / 2 + view.panX * density
    this.originY = this.height / 2 + view.panY * density
    for (const arch of arches) {
      const sign = arch.lower ? -1 : 1
      const angle = view.yaw
      const center = arch.length / 2
      const offset = (arch.length * cos(pitch)) / 2 + 5.2
      const project = (x, y, z) => {
        const u = x * cos(angle) + (z * cos(pitch) - (y - center) * sin(pitch)) * sin(angle)
        return [
          w / 2 + view.panX + scale * u,
          h / 2 + view.panY + scale * sign * ((y - center) * cos(pitch) + z * sin(pitch) - offset),
        ]
      }
      for (const label of arch.labels) {
        const { x, y, dx, dy, id } = label
        const [sx, sy] = project(x, y, primary ? 4 : 6)
        const [ax, ay] = project(x + dy * 8, y - dx * 10, 6 - 10 * dx)
        const [lx, ly] = project(x + dy * 13, y - dx * 15, 6 - 11.5 * dx)
        labels.push({ id, x: lx, y: ly, ax, ay, sx, sy })
      }
      for (const mesh of arch.meshes) {
        this.draw(mesh, scale * density, sign, center, offset, pitch, angle, moving)
      }
    }
    if (!moving) this.occlusion(scale * density)
    return labels
  }

  draw(mesh, scale, sign, center, offset, pitch, yaw, moving) {
    const { vertices: v, id } = mesh
    const faces = moving ? mesh.previewFaces : mesh.faces
    const cp = cos(pitch),
      sp = sin(pitch),
      cy = cos(yaw),
      sy = sin(yaw)
    if (this.screen.length < v.length) this.screen = new Float32Array(v.length)
    const p = this.screen
    for (let i = 0; i < v.length; i += 7) {
      const x = v[i],
        y = v[i + 1] - center,
        z = v[i + 2] + (mesh.shift || 0)
      const d = z * cp - y * sp
      p[i] = this.originX + scale * (x * cy + d * sy)
      p[i + 1] = this.originY + scale * sign * (y * cp + z * sp - offset)
      p[i + 2] = scale * (d * cy - x * sy)
      const nz = v[i + 5] * cp - v[i + 4] * sp
      const nx = v[i + 3] * cy + nz * sy
      const ny = sign * (v[i + 4] * cp + v[i + 5] * sp)
      const front = nz * cy - v[i + 3] * sy
      const diffuse = -0.38 * nx - 0.49 * ny + 0.78 * front
      const spec = max(0, -0.24 * nx - 0.33 * ny + 0.913 * front)
      p[i + 3] = v[i + 6] * (0.68 + 0.26 * diffuse + 0.11 * front)
      p[i + 4] =
        (id ? 0.29 : 0.24) * spec ** 32 + 0.16 * max(0, 0.55 * nx - 0.17 * ny + 0.817 * front) ** 18
    }
    for (let k = 0; k < faces.length; k += 3) {
      const a = faces[k] * 7,
        b = faces[k + 1] * 7,
        c = faces[k + 2] * 7
      const x = p[a],
        y = p[a + 1],
        bx = p[b],
        by = p[b + 1],
        cx = p[c],
        cy = p[c + 1]
      const area = (bx - x) * (cy - y) - (cx - x) * (by - y)
      if (area * sign <= 0.00001) continue
      const left = max(0, Math.ceil(min(x, bx, cx))),
        right = min(this.width - 1, Math.floor(max(x, bx, cx)))
      const top = max(0, Math.ceil(min(y, by, cy))),
        bottom = min(this.height - 1, Math.floor(max(y, by, cy)))
      const du = (cy - y) / area,
        dv = (y - by) / area
      for (let row = top; row <= bottom; row++) {
        let u = (left - x) * du - ((row - y) * (cx - x)) / area
        let t = (left - x) * dv + ((row - y) * (bx - x)) / area
        for (let col = left; col <= right; col++, u += du, t += dv) {
          const q = 1 - u - t
          if (u < -1e-6 || t < -1e-6 || q < -1e-6) continue
          const index = row * this.width + col
          const depth = p[a + 2] * q + p[b + 2] * u + p[c + 2] * t
          if (depth <= this.depth[index]) continue
          this.depth[index] = depth
          this.ids[index] = id
          this.light[index] = p[a + 3] * q + p[b + 3] * u + p[c + 3] * t
          this.gloss[index] = p[a + 4] * q + p[b + 4] * u + p[c + 4] * t
        }
      }
    }
  }

  occlusion(scale) {
    const { depth, width, light } = this
    const deltas = []
    for (const r of [0.5, 1.5, 3]) {
      const step = round(scale * r)
      for (const offset of [1, -1, width, -width]) deltas.push(offset * step)
    }
    for (let i = 0; i < depth.length; i++) {
      if (depth[i] === -Infinity) continue
      let covered = 0
      for (let j = 0; j < deltas.length; j++) {
        const dz = (depth[i + deltas[j]] - depth[i]) / scale
        if (dz > 0 && dz < 8) covered += min(1, dz / (0.9 + 0.2 * j))
      }
      light[i] *= 1 - covered * 0.041
    }
  }

  scene(meshes, view, span, moving = false) {
    const w = this.canvas.clientWidth, h = this.canvas.clientHeight
    if (!w || !h) return
    const density = min(moving ? 1 : 1.6, (moving ? 660 : 1350) / max(w, h))
    this.resize(round(w * density), round(h * density))
    this.originX = this.width / 2
    this.originY = this.height / 2
    this.depth.fill(-Infinity)
    this.ids.fill(0)
    const scale = min(this.width, this.height) * view.zoom / span
    for (const mesh of meshes) {
      const part = !mesh.tooth && view.part && mesh.part === view.part ? { ...mesh, id: 9 } : mesh
      this.draw(part, scale, 1, 0, 0, view.pitch, view.yaw, moving)
    }
    if (!moving) this.occlusion(scale * 0.24)
    this.paint(view.selected || new Set(), 0, {}, true)
  }

  paint(selection, hover, findings = {}, scene = false) {
    if (!this.image) return
    const palette = Array.from({ length: 86 }, (_, id) =>
      !id
        ? colors.gum
        : selection.has(id)
          ? findingsPalette[findings[id]] || colors.selected
          : hover === id
            ? colors.hover
            : colors.enamel,
    )
    if (scene) {
      palette[1] = [255,252,243] // enamel
      palette[2] = [237,208,168] // root
      palette[3] = [155,186,211] // titanium
      palette[4] = [242,146,149] // tissue
      palette[5] = [240,220,191] // jaw
      palette[6] = [61,203,200] // appliance
      palette[7] = [61,74,103] // recess
      for (let id=11; id<=48; id++) palette[id] = selection.has(id) ? [69,205,245] : [255,252,243]
      palette[9] = [58,225,255] // selected component
      palette[8] = [244,177,76] // fixation
    }
    const pixels = this.image.data
    for (let i = 0; i < this.ids.length; i++) {
      if (this.depth[i] === -Infinity) {
        pixels[i * 4 + 3] = 0
        continue
      }
      const rgb = palette[this.ids[i]],
        value = this.light[i],
        shine = this.gloss[i] * 255
      pixels[i * 4] = rgb[0] * value + shine
      pixels[i * 4 + 1] = rgb[1] * value + shine + (1 - value) * 12
      pixels[i * 4 + 2] = rgb[2] * value + shine + (1 - value) * 36
      pixels[i * 4 + 3] = 255
    }
    this.context.putImageData(this.image, 0, 0)
  }
}
