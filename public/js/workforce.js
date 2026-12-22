class PermissionMatrix {
  constructor(form) {
    this.form = form
    this.inputs = [...form.querySelectorAll('[data-role]')]
    this.count = form.querySelector('[data-change-count]')
    this.inputs.forEach(
      (input) =>
        (input.onchange = () => {
          this.updateRelated(input)
          this.render()
        }),
    )
    form.onreset = () => requestAnimationFrame(() => this.render())
    form.onsubmit = () => {
      this.saved = true
    }
    window.addEventListener('beforeunload', (event) => {
      if (this.changed && !this.saved) {
        event.preventDefault()
        event.returnValue = ''
      }
    })
  }

  updateRelated(input) {
    for (const other of this.inputs) {
      if (input.dataset.role !== other.dataset.role || input.checked === other.checked) continue
      const dependent = input.checked
        ? input.dataset.requires === other.value
        : other.dataset.requires === input.value
      if (dependent) {
        other.checked = input.checked
        this.updateRelated(other)
      }
    }
  }

  render() {
    this.changed = this.inputs.filter((x) => x.checked !== x.defaultChecked).length
    this.count.textContent = this.changed
      ? this.changed + ' unsaved ' + (this.changed === 1 ? 'change' : 'changes')
      : 'All changes saved'
    this.count.classList.toggle('dirty', this.changed > 0)
    for (const gauge of document.querySelectorAll('[data-gauge]')) {
      if (gauge.dataset.gauge === 'admin') continue
      const value = this.inputs.filter((x) => x.dataset.role === gauge.dataset.gauge && x.checked).length
      gauge.style.setProperty('--share', (100 * value) / this.form.dataset.total + '%')
      gauge.firstElementChild.textContent = value + '/' + this.form.dataset.total
    }
  }
}

export function setupWorkforce() {
  const matrix = document.querySelector('#matrix')
  if (matrix) new PermissionMatrix(matrix)
  for (const form of document.querySelectorAll('[data-employee]')) {
    const { dentist, role } = form.elements
    role.onchange = () => {
      dentist.closest('label').hidden = dentist.disabled = role.value !== 'dentist'
      dentist.required = !dentist.disabled
    }
    role.onchange()
  }
  for (const form of document.querySelectorAll('[data-adjust]')) {
    const { status, start_time, end_time } = form.elements
    status.onchange = () => {
      start_time.closest('.pair').hidden =
        start_time.disabled =
        end_time.disabled =
          status.value !== 'Present'
      start_time.required = !start_time.disabled
    }
    status.onchange()
  }
  const select = document.querySelector('#recover select')
  if (select) {
    const input = select.form.elements.archive
    select.onchange = () => {
      input.disabled = input.closest('label').hidden = !!select.value
      input.required = !select.value
    }
    select.onchange()
    for (const btn of document.querySelectorAll('[data-open=recover]')) {
      btn.addEventListener('click', () => {
        select.form.reset()
        select.value = btn.dataset.file || ''
        select.onchange()
      })
    }
  }
  for (const form of document.querySelectorAll('form[data-progress]')) {
    form.onsubmit = () => {
      const button = form.querySelector('button')
      button.disabled = true
      button.textContent = form.dataset.progress
    }
  }
}
