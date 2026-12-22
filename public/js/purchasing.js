const money = amount => amount.toLocaleString('en-US') + ' AFN'

class PurchaseForm {
  constructor(form) {
    this.form = form
    this.list = form.querySelector('#batches')
    this.addButton = form.querySelector('#add-batch')
    this.addButton.onclick = () => this.add()
    this.list.oninput = () => this.update()
    form.elements.received.onchange = () => {
      const { received, due } = form.elements
      due.min = received.value
      if (due.value < received.value) due.value = received.value
    }
    this.add()
    const retry = document.querySelector('[data-retry="purchase"]')
    if (retry) {
      const { rows = [] } = JSON.parse(retry.dataset.values)
      rows.forEach((values, index) => {
        if (index) this.add()
        for (const field of this.list.children[index].querySelectorAll('[data-field]')) {
          field.value = values?.[field.dataset.field] ?? ''
        }
      })
      this.update()
    }
  }

  add() {
    const row = document.querySelector('#batch-template').content.firstElementChild.cloneNode(true)
    row.querySelector('button').onclick = () => {
      row.remove()
      this.update()
    }
    this.list.append(row)
    this.update()
    if (this.list.children.length > 1) row.querySelector('select').focus()
  }

  update() {
    const rows = [...this.list.children]
    let total = 0
    rows.forEach((row, index) => {
      for (const field of row.querySelectorAll('[data-field]')) {
        field.name = 'rows[' + index + '][' + field.dataset.field + ']'
      }
      total += Number(row.querySelector('[data-field=quantity]').value) * Number(row.querySelector('[data-field=cost]').value)
      row.querySelector('button').disabled = rows.length === 1
    })
    this.addButton.disabled = rows.length >= 50
    this.form.elements.expected.value = total
    this.form.querySelector('#invoice-total').textContent = money(total)
  }
}

export function setupPurchasing() {
  const form = document.querySelector('#purchase-form')
  if (form) new PurchaseForm(form)
  for (const field of document.querySelectorAll('[data-refund-price]')) {
    field.oninput = () => {
      field.form.querySelector('output').textContent = money(Number(field.value) * Number(field.dataset.refundPrice))
    }
  }
}
