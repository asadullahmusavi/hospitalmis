import { watchSlots } from './js/slots.js'
import { filterRecords, openDialog, setupPlanning } from './js/workflow.js'
const chart = document.querySelector('[data-chart]')
const previews = document.querySelectorAll('.showcase canvas, [data-preview]')
if (chart || previews.length) {
  const { DentalChart, showPreview } = await import('./js/chart.js')
  if (chart) new DentalChart(chart)
  previews.forEach(showPreview)
}

document.querySelectorAll('dialog').forEach((dialog) => {
  const close = document.createElement('button')
  close.className = 'close'
  close.type = 'button'
  close.textContent = '×'
  close.setAttribute('aria-label', 'Close')
  close.onclick = () => dialog.close()
  dialog.prepend(close)
  document.body.append(dialog)
})
// Restore the failed form without persisting medical data in browser storage.
const error = document.querySelector('[data-retry]')
const retryDialog = error && document.getElementById(error.dataset.retry)
if (retryDialog) {
  const form = retryDialog.querySelector('form.stack')
  if (form) {
    for (const [name, value] of Object.entries(JSON.parse(error.dataset.values))) {
      const input = form.elements.namedItem(name)
      if (input) input.value = value
    }
    form.prepend(error)
    retryDialog.showModal()
  }
}

document.querySelectorAll('[data-open]').forEach((button) => {
  button.onclick = () => openDialog(button)
})
document.querySelectorAll('[data-confirm]').forEach((form) => {
  form.onsubmit = () => window.confirm(form.dataset.confirm)
})
document.querySelectorAll('.print').forEach((button) => {
  button.onclick = () => window.print()
})
document.querySelectorAll('[data-copy-teeth]').forEach((button) => {
  button.onclick = () => {
    button.form.elements.tooth.value = button.dataset.copyTeeth
  }
})
setupPlanning()
document.querySelectorAll('[data-filter]').forEach(filterRecords)

const lookup = document.querySelector('#lookup')
if (lookup) {
  const results = document.querySelector('.results')
  const links = [...results.querySelectorAll('a')]
  lookup.oninput = lookup.onfocus = () => {
    const query = lookup.value.toLowerCase().trim()
    results.hidden = !query
    let count = 0
    for (const link of links) {
      link.hidden = !link.textContent.toLowerCase().includes(query)
      if (!link.hidden) count++
    }
    results.querySelector(':scope > small').hidden = count > 0
  }
  document.addEventListener('click', (e) => {
    if (!e.target.closest('.lookup')) results.hidden = true
  })
  document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key === 'k' && !document.querySelector('dialog[open],.expanded')) {
      e.preventDefault()
      lookup.focus()
      lookup.select()
    }
    if (e.key === 'Escape') results.hidden = true
    if (e.target === lookup && !results.hidden && e.key === 'Enter')
      links.find((el) => !el.hidden)?.click()
  })
  document.querySelector('#toggle-sidebar').onclick = () => document.body.classList.toggle('compact')
  const timer = new Intl.DateTimeFormat('en-GB', {
    hour: '2-digit',
    minute: '2-digit',
    timeZone: 'Asia/Kabul',
  })
  setInterval(() => {
    document.querySelector('time').textContent = timer.format(new Date())
  }, 10000)
}
document.querySelectorAll('[data-slots]').forEach(watchSlots)
