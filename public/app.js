document.querySelectorAll('dialog').forEach(dialog => {
  const close = document.createElement('button')
  close.className = 'close'
  close.type = 'button'
  close.textContent = '×'
  close.setAttribute('aria-label', 'Close')
  close.onclick = () => dialog.close()
  dialog.prepend(close)
  document.body.append(dialog)
})
document.querySelectorAll('[data-open]').forEach(button => {
  button.onclick = () => document.getElementById(button.dataset.open).showModal()
})
document.querySelectorAll('[data-confirm]').forEach(form => {
  form.onsubmit = () => window.confirm(form.dataset.confirm)
})
document.querySelectorAll('.print').forEach(button => {
  button.onclick = () => window.print()
})
document.querySelectorAll('[type=search]').forEach(input => {
  const rows = input.closest('section').querySelectorAll('tbody tr')
  input.oninput = () => {
    for (const row of rows) {
      row.hidden = !row.textContent.toLowerCase().includes(input.value.toLowerCase().trim())
    }
  }
})
