class MedicationEditor {
  constructor(dialog) {
    this.list = dialog.querySelector('.medications')
    if (!this.list) return
    this.add = dialog.querySelector('[data-add-med]')
    this.add.onclick = () => {
      if (this.list.children.length >= Number(this.list.dataset.limit)) return
      const row = this.list.firstElementChild.cloneNode(true)
      row.querySelectorAll('input').forEach((input) => (input.value = ''))
      this.list.append(row)
      this.sync()
      row.querySelector('input').focus()
    }
    this.list.onclick = (event) => {
      const remove = event.target.closest('[data-remove-med]')
      if (remove && this.list.children.length > 1) {
        remove.closest('.med').remove()
        this.sync()
      }
    }
    this.sync()
  }

  sync() {
    const rows = [...this.list.children]
    this.add.disabled = rows.length >= Number(this.list.dataset.limit)
    rows.forEach((row, i) => {
      row.querySelector('legend').textContent = 'Medication ' + (i + 1)
      row.querySelector('[data-remove-med]').disabled = rows.length === 1
      for (const input of row.querySelectorAll('input')) {
        input.name = 'meds[' + i + '][' + input.dataset.field + ']'
      }
    })
  }
}

class ImageViewer {
  constructor(dialog) {
    this.dialog = dialog
    this.stage = dialog.querySelector('.viewer-stage')
    this.image = dialog.querySelector('img')
    this.contrast = dialog.querySelector('input')
    this.contrast.oninput = () => this.render()
    for (const el of document.querySelectorAll('[data-view-scan]')) {
      el.onclick = () => {
        this.reset()
        const url = el.dataset.viewScan
        this.image.src = url
        this.dialog.querySelector('a').href = url + '&download=1'
        this.dialog.querySelector('h2 span').textContent =
          el.querySelector('img').alt + ' · ' + el.closest('article').querySelector('small').textContent
        dialog.showModal()
      }
    }
    dialog.querySelectorAll('[data-image-tool]').forEach((el) => {
      el.onclick = () => {
        switch (el.dataset.imageTool) {
          case 'in':
            this.zoom = Math.min(5, this.zoom + 0.5)
            break
          case 'out':
            this.zoom = Math.max(0.5, this.zoom - 0.5)
            break
          case 'rotate':
            this.rotation = (this.rotation + 90) % 360
            break
          case 'reset':
            this.reset()
            break
        }
        this.render()
      }
    })
    let drag
    this.stage.onpointerdown = (e) => {
      if (!e.isPrimary) return
      this.stage.setPointerCapture(e.pointerId)
      drag = [e.clientX - this.x, e.clientY - this.y]
    }
    this.stage.onpointermove = (e) => {
      if (!drag || !e.isPrimary) return
      this.x = e.clientX - drag[0]
      this.y = e.clientY - drag[1]
      this.render()
    }
    this.stage.onlostpointercapture = () => {
      drag = null
    }
    dialog.onclose = () => this.image.removeAttribute('src')
  }

  reset() {
    this.contrast.value = 100
    this.x = this.y = this.rotation = 0
    this.zoom = 1
    this.render()
  }

  render() {
    this.image.style.transform = `translate(${this.x}px, ${this.y}px) rotate(${this.rotation}deg) scale(${this.zoom})`
    this.image.style.filter = `contrast(${this.contrast.value}%)`
  }
}

function setupUpload() {
  const input = document.querySelector('.file-zone input')
  const preview = input.parentElement.querySelector('img')
  let url
  input.onchange = () => {
    if (url) URL.revokeObjectURL(url)
    input.setCustomValidity('')
    preview.hidden = true
    const file = input.files[0]
    if (!file) return
    if (file.size > 10 * 1024 * 1024 || !['image/jpeg', 'image/png'].includes(file.type)) {
      input.setCustomValidity('Select a JPEG or PNG up to 10 MB.')
      input.reportValidity()
      return
    }
    url = URL.createObjectURL(file)
    preview.onload = () => {
      preview.hidden = false
    }
    preview.onerror = () => {
      input.setCustomValidity('The image could not be opened.')
      input.reportValidity()
    }
    preview.src = url
  }
}

function setupGallery() {
  const filter = document.querySelector('#show-archived')
  const search = document.querySelector('#scan-search')
  const empty = document.querySelector('#empty-scans')
  const cards = document.querySelectorAll('.scan')
  if (!search) return
  function refresh() {
    const query = search.value.trim().toLowerCase()
    let count = 0
    for (const card of cards) {
      const archived = card.hasAttribute('data-archived')
      card.hidden = (archived && !filter.checked) || !card.textContent.toLowerCase().includes(query)
      if (!card.hidden) count++
    }
    empty.hidden = count > 0
    empty.querySelector('h3').textContent = query ? 'No matching X-rays' : 'No active X-rays'
    empty.querySelector('p').textContent = query
      ? 'Try another search or include archived records.'
      : 'Upload an image or include archived records.'
  }
  filter.onchange = search.oninput = refresh
  refresh()
}

export function setupClinical() {
  const editor = document.querySelector('#prescribe')
  if (editor) new MedicationEditor(editor)
  const viewer = document.querySelector('#viewer')
  if (viewer) {
    new ImageViewer(viewer)
    setupUpload()
    setupGallery()
  }
}
