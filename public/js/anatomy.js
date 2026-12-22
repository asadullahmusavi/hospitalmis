// Parametric dental arches. Local x follows the arch, y points inward and z
// runs from the neck to the occlusal surface. Dimensions are illustrative.
const { sin, cos, atan, PI, exp, abs, sqrt, hypot, pow } = Math
const tau = 2 * PI
const signedPower = (n, exponent) => Math.sign(n) * pow(abs(n), exponent)
const bell = (x) => exp(-x * x)

const sizes = {
  permanent: [
    [8.6, 6.6, 7.6, 7.15, 6.9, 10.4, 9.9, 9.5],
    [5.6, 6.1, 7.1, 7.1, 7.2, 11, 10.6, 10],
  ],
  primary: [
    [7.1, 5.8, 6.9, 8, 9.7],
    [5.2, 5.9, 6.3, 8.6, 10],
  ],
}

function path(s, radius) {
  const angle = (u) => atan(pow(abs(u / radius), 1.62))
  let x = 0,
    y = 0
  for (let i = 0; i < 40; i++) {
    const a = angle((s * (i + 0.5)) / 40)
    x += cos(a)
    y += sin(a)
  }
  const a = angle(s) * Math.sign(s)
  return { x: (x * s) / 40, y: (y * abs(s)) / 40, dx: cos(a), dy: sin(a) }
}

// Closed rings with shared normals across the seam. The renderer only needs
// positions, normals, ambient shading and triangle indices.
export function surface(teeth, id, rings, sides, point) {
  const vertices = new Float32Array((rings + 1) * sides * 7)
  const faces = [],
    previewFaces = []
  for (let j = 0; j <= rings; j++) {
    for (let i = 0; i < sides; i++) {
      const index = j * sides + i
      const [x, y, z, light] = point(j / rings, (i * tau) / sides)
      vertices.set([x, y, z, 0, 0, 0, light], index * 7)
      if (j < rings) {
        const next = j * sides + ((i + 1) % sides)
        faces.push(index, next, index + sides, next, next + sides, index + sides)
        // Use every other ring and column while dragging. Reuse the full
        // mesh normals, so lighting stays consistent during interaction.
        if (j % 2 === 0 && i % 2 === 0) {
          const across = j * sides + ((i + 2) % sides)
          const down = 2 * sides
          previewFaces.push(index, across, index + down, across, across + down, index + down)
        }
      }
    }
  }
  for (let k = 0; k < faces.length; k += 3) {
    const a = faces[k] * 7,
      b = faces[k + 1] * 7,
      c = faces[k + 2] * 7
    const v = vertices
    const u1 = v[b] - v[a],
      u2 = v[b + 1] - v[a + 1],
      u3 = v[b + 2] - v[a + 2]
    const w1 = v[c] - v[a],
      w2 = v[c + 1] - v[a + 1],
      w3 = v[c + 2] - v[a + 2]
    for (const t of [a, b, c]) {
      v[t + 3] += u2 * w3 - u3 * w2
      v[t + 4] += u3 * w1 - u1 * w3
      v[t + 5] += u1 * w2 - u2 * w1
    }
  }
  for (let k = 0; k < vertices.length; k += 7) {
    const length = hypot(vertices[k + 3], vertices[k + 4], vertices[k + 5]) || 1
    for (let i = 3; i <= 5; i++) vertices[k + i] /= length
  }
  teeth.push({
    id,
    vertices,
    faces: new Uint16Array(faces),
    previewFaces: new Uint16Array(previewFaces),
  })
}

function gum(meshes, widths, radius, end, primary) {
  const rings = widths.length * 24
  const frames = Array.from({ length: rings + 1 }, (_, i) => {
    const s = ((2 * i) / rings - 1) * (end + 2)
    let start = 0,
      width = widths[0]
    for (width of widths) {
      if (abs(s) <= start + width) break
      start += width
    }
    const scallop = cos((tau * (abs(s) - start)) / width)
    const cap = Math.min(1, (end + 2 - abs(s)) / 5)
    return {
      ...path(s, radius),
      scallop,
      cap: sqrt(1 - (1 - cap) ** 2),
      breadth: (primary ? 4.6 : 5.3) + 1.6 * Math.min(1, abs(s) / end),
    }
  })
  surface(meshes, 0, rings, 36, (t, a) => {
    const f = frames[Math.round(t * rings)]
    const radial = f.cap * (f.breadth - f.scallop * 0.27) * cos(a)
    const z = -3 + f.cap * (5.4 + f.scallop * 1.15) * sin(a)
    return [
      f.x - f.dy * radial,
      f.y + f.dx * radial,
      z,
      0.86 - 0.07 * f.scallop - 0.17 * bell(radial / 4),
    ]
  })
}

function cusps(x, y, molar, lower) {
  // Rounded buccal/lingual cusps and a gently branching central fissure.
  const u = x + 0.11 * sin(y * 4)
  const v = y + 0.07 * sin(x * 7) - 0.08
  const seam = bell(v * 12) + (molar ? bell(12 * u) * bell(v * 1.4) : 0)
  const ridges = bell((v - 0.44) * 2.9) + 1.13 * bell((v + 0.52) * 2.8)
  const lobes = molar ? bell((u - 0.47) * 2.9) + bell((u + 0.49) * 2.7) : bell(u * 1.8)
  const extra = lower && molar ? 0.6 * bell((x - 0.8) * 4) * bell((y + 0.4) * 4) : 0
  return [ridges * lobes * 1.15 + extra - 0.27 * seam, 1 - 0.21 * seam]
}

function crown(meshes, id, frame, width, index, lower, primary) {
  const incisor = index <= 2,
    canine = index === 3,
    anterior = index <= 3
  const molar = index >= (primary ? 4 : 6)
  const depth = anterior ? (canine ? 8 : 6.7) : molar ? 10.7 : 9.3
  const height =
    (index === 1 ? 10 : canine ? 10.6 : anterior ? 9 : molar ? 6.8 : 8) *
    (primary ? 0.83 : 1) *
    (lower ? 0.94 : 1)
  const { dx, dy, x, y } = frame
  surface(meshes, id, 36, 52, (t, a) => {
    const angle = (Math.max(0, (t - 0.48) / 0.52) * PI) / 2
    const r = Math.max(0.0001, cos(angle))
    const shape = molar ? 0.66 : incisor ? 0.59 : 0.85
    const u = signedPower(cos(a), shape) * r
    const v = signedPower(sin(a), shape) * r
    const rise = Math.min(t / 0.48, 1)
    const progress = 0.68 * rise + 0.32 * pow(sin(angle), 0.66)
    const swell = 0.72 + (anterior ? 0.25 : 0.29) * sin(rise * 1.72)
    const along = u * width * 0.5 * swell * (1 - 0.035 * v)
    const thickness = anterior ? 1 - (incisor ? 0.79 : 0.49) * progress ** 2 : 1
    const across =
      v * depth * 0.5 * swell * thickness * (primary ? 0.87 : 1) -
      (anterior ? 1.1 * progress ** 2 - 0.17 * cos(u * 8) : 0.18 * u * u)
    let z = -1.1 + height * progress
    let light = 0.73 + 0.27 * rise - 0.05 * abs(u) ** 5
    if (anterior) {
      z -= progress ** 3 * (canine ? 2.6 * abs(u) ** 1.4 : 0.48 * u * u + 0.08 * cos(u * 9))
      z -= (v > 0 ? 0.8 : 0) * v * v * progress
    } else {
      const [displacement, shade] = cusps(u, v, molar, lower)
      z += displacement * sin(angle)
      light *= 1 - (1 - shade) * sin(angle)
    }
    return [x + dx * along - dy * across, y + dy * along + dx * across, z, light]
  })
}

export function buildArch(primary, lower) {
  const widths = sizes[primary ? 'primary' : 'permanent'][Number(lower)]
  const radius = primary ? (lower ? 12.5 : 14) : lower ? 16 : 18.3
  const end = widths.reduce((a, b) => a + b, 0)
  const meshes = [],
    labels = []
  gum(meshes, widths, radius, end, primary)
  for (const side of [-1, 1]) {
    const quadrant = (lower ? (side < 0 ? 4 : 3) : side < 0 ? 1 : 2) + (primary ? 4 : 0)
    let s = 0
    widths.forEach((width, i) => {
      const id = quadrant * 10 + i + 1
      const frame = path(side * (s + width / 2), radius)
      crown(meshes, id, frame, width, i + 1, lower, primary)
      labels.push({ id, side, ...frame })
      s += width
    })
  }
  return { meshes, labels, lower, length: path(end + 2, radius).y }
}
