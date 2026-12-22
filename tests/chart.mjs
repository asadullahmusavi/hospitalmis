// Browser-independent regression checks for geometry and tooth picking.
import assert from 'node:assert/strict'
import { buildArch } from '../public/js/anatomy.js'
import { DentalRenderer } from '../public/js/renderer.js'

const context = {
  createImageData(width, height) {
    return { data: new Uint8ClampedArray(width * height * 4) }
  },
  putImageData() {},
}

for (const primary of [false, true]) {
  const arches = [false, true].map((lower) => buildArch(primary, lower))
  const expected = arches.flatMap((a) => a.labels.map((tooth) => tooth.id))
  assert.equal(new Set(expected).size, primary ? 20 : 32)
  const valid = primary ? /^[5-8][1-5]$/ : /^[1-4][1-8]$/
  for (const id of expected) assert.match(String(id), valid)
  for (const [width, height] of [
    [320, 380],
    [720, 530],
    [1360, 780],
  ]) {
    const renderer = new DentalRenderer({
      clientWidth: width,
      clientHeight: height,
      getContext: () => context,
    })
    const view = { zoom: 1, pitch: 0, yaw: 0, panX: 0, panY: 0 }
    const labels = renderer.render(arches, view)
    renderer.paint(new Set(expected), 0)
    const visible = new Set(renderer.ids)
    visible.delete(0)
    assert.deepEqual(visible, new Set(expected))
    for (const { id, x, y, sx, sy } of labels) {
      assert.ok(x > 9 && x < width - 9 && y > 9 && y < height - 9, 'Off-screen label ' + id)
      assert.equal(renderer.pick(sx / width, sy / height), id, 'Wrong surface at tooth ' + id)
    }
    assert.equal(renderer.pick(0.5, 0.5), 0)
    renderer.render(arches, { ...view, yaw: 0.35 }, true)
    assert.ok(renderer.ids.includes(expected[0]))
  }
}
console.log('All 52 tooth surfaces and label bounds passed.')

const { buildModel, spans } = await import('../public/js/models.js')
for (const mode of Object.keys(spans)) {
  const scene = new DentalRenderer({clientWidth:320,clientHeight:380,getContext:()=>context})
  for (const progress of [0,0.5,1]) {
    const meshes = buildModel(mode,progress)
    if (mode === 'jaw') assert.equal(new Set(meshes.map(m => m.tooth).filter(Boolean)).size,32)
    if (mode !== 'tooth') {
      for (const part of [1,2,3]) assert.ok(meshes.some(m => m.part === part), mode)
    }
    for (const mesh of meshes) {
      assert.ok(mesh.vertices.every(Number.isFinite))
      assert.ok(mesh.faces.every(index=>index < mesh.vertices.length / 7))
      assert.ok(mesh.previewFaces.every(index=>index < mesh.vertices.length / 7))
    }
    for (const yaw of [0,1.45]) {
      scene.scene(meshes,{zoom:1,pitch:0.25,yaw,part:1},spans[mode],progress===0.5)
      if (mode === 'jaw') assert.ok(scene.ids.some(id => id >= 11 && id <= 48))
      assert.ok(scene.depth.filter(Number.isFinite).length>1500, mode+' is missing')
    }
  }
}
console.log('Studio geometry, camera views and animation states passed.')
