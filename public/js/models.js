import { surface } from './anatomy.js'

const { sin, cos, PI, sqrt, abs, exp } = Math
const tau = PI * 2
const power = (v, p) => Math.sign(v) * abs(v) ** p

// Right-handed model coordinates with positive Y down and Z toward the viewer.
class Model {
  meshes = []
  part = 0

  ring(id, profile, rows = 20, sides = 32) {
    surface(this.meshes, id, rows, sides, (t, a) => [...profile(t, -a), 1])
    this.meshes.at(-1).part = this.part
  }

  oval(id, x, y, z, width, height, depth, p = 1) {
    this.ring(id, (t, a) => {
      const b = PI * (t - 0.5), radius = power(cos(b), p)
      return [x + width * radius * power(cos(a), p), y + height * power(sin(b), p),
        z + depth * radius * power(sin(a), p)]
    }, 16, 24)
  }

  // Rounded enamel with four cusps and intersecting occlusal grooves.
  crown(x, y, z, size = 1) {
    this.ring(1, (t, a) => {
      const b = PI * (t - 0.5)
      const radius = power(cos(b), 0.54) * (1.04 - 0.15 * t)
      const u = radius * power(cos(a), 0.72), v = radius * power(sin(a), 0.72)
      const cusp = exp(-9 * ((abs(u) - 0.49) ** 2 + (abs(v) - 0.49) ** 2))
      const groove = exp(-65 * u * u) + exp(-65 * v * v)
      const relief = t < 0.5 ? (0.15 * groove - 0.42 * cusp) * cos(PI * t) : 0
      return [x + 2.1 * size * u, y + size * (1.76 * power(sin(b), 0.55) + relief), z + 1.94 * size * v]
    }, 40, 56)
  }

  molar(y) {
    this.part = 1
    this.crown(0, y, 0)
    this.part = 2
    for (const side of [-1, 1]) {
      this.ring(2, (t, a) => {
        const r = (1 - t) ** 0.55 * (1.04 + 0.14 * sin(PI * t * 2))
        return [side * (0.78 + 0.71 * sin(2.3 * t)) + r * cos(a),
          y + 0.8 + 5.9 * t, 0.26 * side * t + 1.41 * r * sin(a)]
      }, 32, 32)
    }
  }

  implant(t) {
    const separation = 1 - t
    this.part = 1
    this.crown(0, -1.65 - 4.3 * separation, 0)
    this.part = 2
    this.oval(3, 0, 0.55 - 1.8 * separation, 0, 0.82, 1.12, 0.82, 0.42)
    this.part = 3
    this.oval(6, 0, 1.24, 0, 1.13, 0.22, 1.13, 0.48)
    this.ring(3, (u, a) => {
      const thread = 0.19 * (0.5 + 0.5 * cos(11 * tau * u - a)) ** 2
      const r = (0.94 - 0.34 * u + thread) * Math.min(1, (1 - u) * 18)
      return [r * cos(a), 1.34 + 5.8 * u, r * sin(a)]
    }, 176, 36)
    this.oval(3, 0, 1.39, 0, 1, 0.12, 1)
  }

  extraction(t) {
    this.oval(5, 0, 4.9, 0, 6.7, 2.5, 2.6, 0.58)
    this.oval(4, 0, 2.76, 0, 6.9, 1.3, 2.85, 0.55)
    this.part = 3
    this.oval(7, 0, 1.55, 0, 1.78, 0.3, 1.72)
    this.part = 0
    for (const side of [-1,1]) this.crown(side * 4.32, 0.43, 0)
    this.molar(0.35 - 6.7 * t)
  }

  braces(t) {
    for (let i = -5; i <= 5; i++) {
      const angle = i * 0.251, z = 8.2 * cos(angle) - 5
      const x = 8.2 * sin(angle)
      const displacement = (1 - t) * sin(i * 2 + 1)
      this.part = 0
      this.oval(4, x, 1.9, z, 1.65, 1.74, 1.8)
      this.part = 1
      this.oval(1, x, displacement * 0.52, z + displacement * 0.6, 0.99, 1.72, 1.1, 0.5)
      this.part = 2
      this.oval(3, x, displacement * 0.24, z + 1.17 + displacement * 0.28, 0.44, 0.43, 0.39, 0.4)
      this.oval(6, x, displacement * 0.24, z + 1.44 + displacement * 0.28, 0.34, 0.32, 0.2, 0.48)
    }
    this.part = 3
    this.ring(3, (u, a) => {
      const angle = (u - 0.5) * 2.52
      const d = (1 - t) * sin(angle / 0.251 * 2 + 1)
      return [8.2 * sin(angle), 0.24 * d - 0.1 * cos(a), 8.2 * cos(angle) - 3.39 + 0.28 * d + 0.1 * sin(a)]
    }, 96, 12)
  }

  jaw(t) {
    // Two independently positioned arches, a swept mandibular body and paired rami.
    const forward = 2.5 * t - 2.5
    for (const side of [-1,1]) {
      this.part = 0
      this.oval(5, side * 4.4, -6.1, -1.3, 4.8, 4.2, 5.3)
      this.oval(5, side * 7.4, -2.9, 0.3, 2.4, 2.3, 3.9)
      this.oval(7, side * 4.15, -5.9, 3.71, 2.75, 2.28, 0.86)
      this.ring(5, (u,a) => {
        const b = tau * u
        return [side * 4.15 + (2.87 + 0.67 * cos(a)) * cos(b),
          -5.84 + (2.38 + 0.7 * cos(a)) * sin(b), 4.1 + 0.79 * sin(a)]
      }, 44, 16)
      this.part = 1
      this.oval(5,side * 2.82,-1.85,2.6,2.84,3.26,2.69)
      this.part = 2
      this.oval(5,side * 6.8,6.45,-1.5+forward,1.2,1.95,1.72)
      this.part = 0
      this.oval(5,side * 7.2,-3.5,-2.3,1.9,1.5,2.9)
      this.oval(5,side * 5.8,-1.9,1.2,2.05,2.36,2.8)
      this.oval(5,side * 2.4,-8.45,-1.4,5.29,2.82,5.88)
      this.part = 2
      this.ring(5,(u,a) => [side * (7.27 - u * 0.64) + 1.12 * cos(a),
        -2.8 + 9.28 * u, -4.65 + 3.3 * u + 1.8 * sin(a) + forward], 22, 22)
      this.oval(5,side * 7.27,-2.8,-4.65 + forward,1.3,1.1,1.92)
      // Fixation plate on each side with four inset screw heads.
      this.part = 3
      this.oval(8,side * 7.58,4.3,-2.5 + forward,0.42,2.06,0.9,0.42)
      for (const d of [-1.35,-0.45,0.45,1.35]) {
        this.oval(3,side * 7.95,4.3+d,-2.5+forward,0.18,0.32,0.32)
      }
    }
    this.part = 0
    this.oval(5,0,-5.7,4,1.26,3,1.5)
    this.oval(7,0,-3.17,5.04,1.25,1.89,0.69)
    this.part = 2
    this.oval(5,0,8.4,4.42+forward,3.3,1.6,2.2)
    for (const lower of [false,true]) {
      this.part = lower ? 2 : 1
      const shift = lower ? forward : 0
      this.ring(5,(u,a) => {
        const angle = (u - 0.5) * 3.21
        const radius = 6.36 + 1.24 * cos(a)
        return [radius * sin(angle), (lower ? 6.65 + 1.18 * cos(angle) : 0.03)
          + (lower ? 1.94 : 1.24) * sin(a), radius * cos(angle) - 1.24 + shift]
      },64,24)
      this.part = 0
      for(let i = -7; i < 7; i++) {
        const b = (i + 0.5) * 0.221
        this.oval(1,6.32*sin(b),lower?4.51:2,6.32*cos(b)-1.16+shift,0.71,1.19,0.86,0.52)
      }
    }
  }
}

export const spans = { tooth: 11.5, implant: 20, extraction: 21, braces: 20, jaw: 28 }

export function buildModel(mode, progress) {
  const model = new Model()
  if (mode === 'tooth') model.molar(-2.35)
  else model[mode](progress)
  return model.meshes
}
