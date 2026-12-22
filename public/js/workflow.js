// Follow-ups reuse the normal booking dialog. A linked booking keeps its
// original patient and service, even after a validation error.
function prepareBooking(form) {
  const linked = Boolean(form.elements.namedItem('item').value)
  for (const key of ['patient', 'service']) {
    const select = form.elements[key]
    for (const option of select.options) {
      option.disabled = linked && !option.selected
      if (key === 'service' && option.value) {
        option.dataset.catalog ??= option.textContent
        option.textContent = linked && option.selected ? option.dataset.name : option.dataset.catalog
      }
    }
  }
  form.querySelector('.plan-booking').hidden = !linked
}

export function openDialog(button) {
  const dialog = document.getElementById(button.dataset.open)
  button.closest('dialog')?.close()
  if (dialog.id === 'book') {
    const form = dialog.querySelector('form')
    if (form) {
      form.reset()
      form.elements.namedItem('item').value = button.dataset.item || ''
      if (button.dataset.item) {
        form.elements.patient.value = button.dataset.patient
        form.elements.service.value = button.dataset.service
        form.elements.day.value = button.dataset.date
      }
      prepareBooking(form)
      form.querySelector('.plan-booking').textContent = button.dataset.estimate
        ? 'Treatment plan · Estimated fee ' + button.dataset.estimate
        : 'Linked to the treatment plan'
    }
  }
  dialog.showModal()
}

export function setupPlanning() {
  const booking = document.querySelector('#book form')
  if (booking) prepareBooking(booking)
  const plan = document.querySelector('#plan form')
  if (!plan) return
  const { service, estimate, tooth } = plan.elements
  service.onchange = () => {
    estimate.value = service.selectedOptions[0]?.dataset.price || ''
  }
  const buttons = plan.querySelectorAll('[data-plan-tooth]')
  const read = () => new Set(tooth.value.split(/[,\s]+/).filter(Boolean))
  function refresh() {
    const selected = read()
    for (const el of buttons) el.setAttribute('aria-pressed', selected.has(el.dataset.planTooth))
  }
  tooth.oninput = refresh
  for (const el of buttons) {
    el.onclick = () => {
      const selected = read()
      const id = el.dataset.planTooth
      if (selected.has(id)) selected.delete(id)
      else selected.add(id)
      tooth.value = [...selected].join(', ')
      refresh()
    }
  }
  refresh()
}

export function filterRecords(input) {
  const section = input.closest('section')
  const rows = section.querySelectorAll('tbody tr')
  const buttons = [...section.querySelectorAll('[data-stage]')]
  const dentist = section.querySelector('[data-dentist-filter]')
  const category = section.querySelector('[data-category-filter]')
  const initial = new URLSearchParams(location.search).get('stage')
  let stage = buttons.find((el) => el.dataset.stage === initial)?.dataset.stage || ''
  function refresh() {
    const query = input.value.trim().toLowerCase()
    let count = 0
    let total = 0
    const summary = section.querySelector('[data-visible-total]')
    for (const row of rows) {
      row.hidden =
        (stage && row.dataset.state !== stage) ||
        (category?.value && row.dataset.category !== category.value) ||
        (dentist?.value && row.dataset.dentist !== dentist.value) ||
        !row.textContent.toLowerCase().includes(query)
      if (!row.hidden) {
        count++
        if (summary) total += Number(row.dataset.amount)
      }
    }
    if (summary) summary.textContent = total.toLocaleString('en-US') + ' AFN'
    section.querySelector('.no-results').hidden = count > 0
    for (const el of buttons) el.setAttribute('aria-pressed', el.dataset.stage === stage)
  }
  for (const el of buttons)
    el.onclick = () => {
      stage = el.dataset.stage
      const url = new URL(location.href)
      if (stage) url.searchParams.set('stage', stage)
      else url.searchParams.delete('stage')
      history.replaceState(null, '', url)
      refresh()
    }
  input.oninput = refresh
  if (category) category.onchange = refresh
  if (dentist) dentist.onchange = refresh
  refresh()
}
