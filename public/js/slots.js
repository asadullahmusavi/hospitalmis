// Offer common daytime slots. The time input remains available for other hours.
// Availability is advisory. The database enforces both booking constraints.
export function watchSlots(element) {
  const dialog = element.closest('dialog')
  const form = element.closest('form')
  const { day, time, patient, dentist, action, id } = form.elements
  const status = document.createElement('small')
  status.setAttribute('role', 'status')
  const slots = document.createElement('div')
  element.append(status, slots)
  let busy = null
  let request = null

  function refresh() {
    if (!busy) return
    const blocked = busy.has(time.value)
    status.textContent = blocked
      ? 'Time occupied. Choose another slot.'
      : 'Quick times · patient and dentist availability'
    status.classList.toggle('conflict', blocked)
    for (const el of slots.children) el.setAttribute('aria-pressed', el.textContent === time.value)
  }

  async function load() {
    request?.abort()
    busy = null
    slots.replaceChildren()
    status.classList.remove('conflict')
    if (!dialog.open || !patient.value || !dentist.value || !day.value) {
      status.textContent = 'Choose a patient, dentist and date to see free times.'
      return
    }
    const params = new URLSearchParams({
      busyTimes: '1',
      day: day.value,
      patient: patient.value,
      dentist: dentist.value,
    })
    if (action.value === 'reschedule') params.set('except', id.value)
    status.textContent = 'Checking availability…'
    request = new AbortController()
    const { signal } = request
    try {
      const response = await fetch('/?' + params, { signal })
      const times = await response.json()
      if (signal.aborted) return
      if (!response.ok || !Array.isArray(times)) throw new Error()
      busy = new Set(times)
      for (let step = 16; step < 36; step++) {
        const value = String(Math.floor(step / 2)).padStart(2, '0') + (step % 2 ? ':30' : ':00')
        const button = document.createElement('button')
        button.type = 'button'
        button.disabled = busy.has(value)
        button.textContent = value
        button.onclick = () => {
          time.value = value
          refresh()
        }
        slots.append(button)
      }
      refresh()
    } catch {
      if (!signal.aborted)
        status.textContent = 'Availability unavailable. Enter a time to check when saving.'
    }
  }

  for (const field of [patient, dentist, day]) field.addEventListener('change', load)
  time.addEventListener('input', refresh)
  new MutationObserver(load).observe(dialog, { attributes: true, attributeFilter: ['open'] })
  if (dialog.open) load()
}
