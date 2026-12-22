// HTTP tests are separate because PHP verifies genuine multipart uploads.
import assert from 'node:assert/strict'
import { env } from 'node:process'

assert(env.DENTA_TEST === 'yes' && env.ADMIN_PASSWORD, 'Use a disposable local demo database only.')
const port = Number(env.DENTA_TEST_PORT || 8080)
const root = 'http://127.0.0.1:' + port + '/'
const chart = '?p=patients&id=1&tab=xrays'
let cookie = ''

async function request(path, body) {
  const response = await fetch(root + path, {
    headers: { cookie },
    method: body ? 'POST' : 'GET',
    body,
    redirect: 'manual',
  })
  const session = response.headers.get('set-cookie')
  if (session) cookie = session.split(';')[0]
  return response
}

async function token(path) {
  const html = await (await request(path)).text()
  return html.match(/name="token" value="([a-f0-9]+)"/)[1]
}

const login = new URLSearchParams({
  action: 'login',
  token: await token(''),
  username: 'admin',
  password: env.ADMIN_PASSWORD,
})
assert.equal((await request('', login)).status, 303)
const csrf = await token(chart)
const pixel = Buffer.from(
  'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
  'base64',
)
function upload(bytes, tooth = '21, 85') {
  const body = new FormData()
  for (const [key, value] of Object.entries({
    action: 'upload',
    token: csrf,
    type: 'Other',
    captured: '2020-01-01',
    tooth,
    notes: 'Synthetic test pixel',
  }))
    body.set(key, value)
  body.set('image', new Blob([bytes], { type: 'image/png' }), 'test.png')
  return request(chart, body)
}

assert.match(await (await upload(Buffer.from('invalid'))).text(), /Choose a JPEG or PNG/)
assert.match(await (await upload(pixel.subarray(0, -8))).text(), /image appears incomplete/)
assert.match(await (await upload(pixel, '89')).text(), /valid FDI tooth number/)
assert.equal((await upload(pixel)).status, 303)
const html = await (await request(chart)).text()
assert.match(html, /FDI 21, 85/)
const url = html.match(/data-view-scan="([^"]+)"/)[1].replaceAll('&amp;', '&')
const download = await request(url + '&download=1')
assert.equal(download.headers.get('content-type'), 'image/png')
assert.match(download.headers.get('content-disposition'), /^attachment/)
assert.deepEqual(Buffer.from(await download.arrayBuffer()), pixel)
assert.equal((await request(url.replace('id=1', 'id=2'))).status, 404)
assert.equal((await fetch(root + url)).status, 401)
console.log('Multipart uploads, invalid files, FDI selection, downloads and image access checks passed.')
