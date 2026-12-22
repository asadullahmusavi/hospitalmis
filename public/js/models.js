import { surface, buildArch } from './anatomy.js'

const { sin, cos, PI, sqrt, abs, exp } = Math
const tau = PI * 2
const power = (v, p) => Math.sign(v) * abs(v) ** p

// Transform the FDI chart meshes into world space. Lower crowns point up,
// so their winding must be reversed as well as their vertical coordinates.
const archCache = new Map()
function dentition(lower) {
  if (archCache.has(lower)) return archCache.get(lower)
  const arch = buildArch(false, lower)
  const meshes = arch.meshes.map(mesh => {
    const vertices = mesh.vertices.slice()
    const sign = lower ? -1 : 1
    for (let i = 0; i < vertices.length; i += 7) {
      const [x,y,z,nx,ny,nz] = vertices.subarray(i,i+6)
      vertices[i] = x * 0.19
      vertices[i+1] = (lower ? 4.18 : 0.05) + sign * z * 0.204
      vertices[i+2] = 5.44 - y * 0.19 - (lower ? 0.45 : 0)
      vertices[i+3] = nx
      vertices[i+4] = sign * nz
      vertices[i+5] = -ny
    }
    return { ...mesh, vertices, tooth:mesh.id, id:mesh.id || 4,
      faces:lower ? mesh.faces.slice().reverse() : mesh.faces,
      previewFaces:lower ? mesh.previewFaces.slice().reverse() : mesh.previewFaces }
  })
  archCache.set(lower, meshes)
  return meshes
}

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
      const radius = power(cos(b), 0.52) * (1.06 - 0.22 * t + 0.036*cos(3*a)*sin(PI*t))
      const u = radius * power(cos(a), 0.72), v = radius * power(sin(a), 0.72)
      const cusp = exp(-9 * ((abs(u) - 0.49) ** 2 + (abs(v) - 0.49) ** 2))
      const groove = exp(-94 * (u + 0.07*sin(6*v))**2) + exp(-86 * (v + 0.095*sin(5*u))**2)
      const relief = t < 0.5 ? (0.18 * groove - (0.46 + u*0.14) * cusp) * cos(PI * t) : 0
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
        return [side * (0.78 + 0.71 * sin(2.3 * t)) + 0.31*t*t + r * cos(a),
          y + 0.8 + (5.9 + 0.33*side) * t, 0.26 * side * t + 1.41 * r * sin(a)]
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
    const forward = -1.52 * (1-t)
    for (const lower of [false,true]) {
      const shift = lower ? forward : 0
      this.part = lower ? 2 : 1
      // Swept alveolar ridges follow the same arch as the teeth.
      this.ring(5,(u,a) => {
        const b = (u-0.5)*3.54, front = cos(b)
        const width = lower ? 5.18 : 5.75
        const y = lower ? 5.58+0.7*front : -1.48
        const z = (lower?4.98:5.44) - 9.6*(1-front)
        const r = 1.14 + 0.16*cos(12*b)
        return [width*sin(b)+r*cos(a)*sin(b),y+(lower?1.95:1.52)*sin(a),
          z+shift+r*cos(a)*front]
      },84,28)
      for (const mesh of dentition(lower)) this.meshes.push({...mesh,shift})
    }
    this.part = 2
    // Chin prominence and asymmetric taper from the mandibular angles to the neck.
    this.oval(5,0,7.37,4.33+forward,2.85,1.14,1.91,0.84)
    for (const side of [-1,1]) {
      this.ring(5,(u,a) => {
        const bend = sin(PI*u)
        const flare = 0.82 + 0.38*bend
        return [side*(6.55-1.36*u+0.27*bend)+flare*cos(a),
          -3.86+10.92*u,forward-6.55+1.66*u+(1.06+2.18*bend+0.78*u)*sin(a)]
      },36,28)
      this.oval(5,side*6.55,-3.92,-6.55+forward,1.31,0.87,1.23)
      this.oval(5,side*5.44,6.12,-4.87+forward,1.23,1.3,2.08)
      this.oval(5,side*6.31,-1.35,-3.68+forward,0.87,1.84,0.92)
      this.part = 3
      for (const d of [-1.4,-0.48,0.48,1.4]) {
        const x = side*(7.18-d*0.126), z = -4.7+forward
        this.oval(3,x,2.9+d,z,0.26,0.57,0.47,0.74)
        this.oval(8,x+side*0.23,2.9+d,z,0.13,0.27,0.27)
        this.oval(7,x+side*0.34,2.9+d,z,0.035,0.1,0.1)
      }
      this.part = 2
    }
    this.part = 1
    // Midface cross-sections with recessed orbits and malar contours.
    this.ring(5,(u,a) => {
      const y = -10.7+9.45*u
      const cheek = exp(-((u-0.52)**2)/0.02)
      const w = 7.5+1.47*cheek-1.94*u**3
      const x = w*cos(a)
      const front = Math.max(0,sin(a))
      const orbit = exp(-(((abs(x)-3.89)/2.52)**4+((y+7.31)/1.98)**4))
      const hollow = exp(-(((abs(x)-3.66)/1.55)**2+((y+3.26)/1.44)**2))
      const z = -1.65+(6.74+1.14*u)*sin(a)-front*(2.55*orbit+0.92*hollow)
      return [x,y,z]
    },72,124)
    this.part = 0
    for (const side of [-1,1]) {
      this.oval(7,side*3.87,-7.21,2.72,2.24,1.62,0.98,0.83)
      this.ring(5,(u,a) => {
        const b = tau*u
        const r = 0.28+0.14*abs(cos(b))
        return [side*3.92+(2.51+r*cos(a))*power(cos(b),0.83),
          -7.28+(1.91+r*cos(a))*power(sin(b),0.81)-0.29*side*cos(b),
          4.49-0.82*side*cos(b)+0.56*sin(a)]
      },52,18)
      this.oval(5,side*6.88,-5.28,1.72,1.76,1.28,2.03)
      this.oval(5,side*7.17,-4.78,-2.72,1.19,0.85,4.54)
      this.oval(7,side*3.95,-4.24,4.17,0.23,0.17,0.19)
    }
    this.oval(5,0,-7.1,5.18,1.11,2.02,1.33)
    this.ring(7,(u,a) => {
      const w = (0.64+1.66*u)*sin(PI*u)**0.53
      return [w*cos(a),-6.81+4.13*u,5.49+0.63*u+0.43*sin(a)]
    },32,34)
    this.oval(5,0,-3.56,6.16,0.14,0.71,0.16)
  }

}

export const spans = { tooth: 11.5, implant: 20, extraction: 21, braces: 20, jaw: 28 }

export function buildModel(mode, progress) {
  const model = new Model()
  if (mode === 'tooth') model.molar(-2.35)
  else model[mode](progress)
  return model.meshes
}
