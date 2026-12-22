import './js/dashboard.js'
import './js/documents.js'
import './js/startup.js'
import { setupPurchasing } from './js/purchasing.js'
import { operations } from './js/operations.js'
import { setupWorkforce } from './js/workforce.js'
import { setupDesktop } from './js/desktop.js'
import { watchSlots } from './js/slots.js'
import { filterRecords, openDialog, setupPlanning } from './js/workflow.js'
import { setupClinical } from './js/clinical.js'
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
setupPurchasing()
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
setupClinical()
setupWorkforce()
document.querySelectorAll('[data-filter]').forEach(filterRecords)

setupDesktop()
document.querySelectorAll('[data-slots]').forEach(watchSlots)
operations()
