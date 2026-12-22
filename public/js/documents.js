const sheet = document.querySelector('#clinical-sheet')
if (sheet) {
  const print = document.querySelector('[data-document]')
  print.onclick = () => {
    const canvas = document.querySelector('.viewport canvas')
    if (canvas) {
      const image = sheet.querySelector('#print-model')
      sheet.querySelector('#print-model-name').textContent = document.querySelector('.studio-controls h2').textContent
      image.width = canvas.width
      image.height = canvas.height
      image.getContext('2d').drawImage(canvas,0,0)
      const teeth = [...document.querySelectorAll('#procedure [name="teeth[]"]')].map(field => field.value)
      sheet.querySelector('#print-selection').textContent = teeth.length ? 'Current FDI selection · ' + teeth.join(', ') : ''
    }
    document.body.classList.add('printing-document')
    window.print()
    document.body.classList.remove('printing-document')
  }
}

const report = document.querySelector('.ledger-report')
if (report) {
  const buttons = report.querySelectorAll('[data-section]')
  const sections = report.querySelectorAll('[data-sheet]')
  for (const button of buttons) {
    button.onclick = () => {
      for (const control of buttons) control.setAttribute('aria-pressed',control === button)
      for (const section of sections) section.classList.toggle('inactive',section.dataset.sheet !== button.dataset.section)
    }
  }
  buttons[0].click()
}
