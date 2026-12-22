class Register {
  constructor(form) {
    this.form = form
    this.lines = document.querySelector('#cart-lines')
    this.cart = new Map()
    this.products = [...form.querySelectorAll('.product-tile')]
    for (const button of this.products) {
      button.onclick = () => this.set(button, (this.cart.get(button) || 0) + 1)
    }
    document.querySelector('#clear-cart').onclick = () => {
      this.cart.clear()
      this.render()
    }
    const search = document.querySelector('#find-product')
    const group = document.querySelector('#product-group')
    const available = document.querySelector('#in-stock')
    const filter = () => {
      const query = search.value.trim().toLowerCase()
      for (const item of this.products) {
        item.hidden =
          (available.checked && !Number(item.dataset.limit)) ||
          (group.value && group.value !== item.dataset.group) ||
          !item.textContent.toLowerCase().includes(query)
      }
      document.querySelector('#no-products').hidden = this.products.some((p) => !p.hidden)
    }
    search.oninput = group.onchange = available.onchange = filter
    search.onkeydown = (e) => {
      if (e.key !== 'Enter') return
      e.preventDefault()
      const matches = this.products.filter((p) => !p.hidden && !p.disabled)
      if (matches.length === 1) {
        matches[0].click()
        search.select()
      }
    }
    filter()
    this.render()
  }

  set(product, quantity) {
    if (quantity > Number(product.dataset.limit)) return
    if (quantity > 0) this.cart.set(product, quantity)
    else this.cart.delete(product)
    this.render()
  }

  render() {
    let total = 0
    this.lines.replaceChildren()
    if (!this.cart.size) this.lines.textContent = 'Select a product to start a sale.'
    for (const [product, qty] of this.cart) {
      const amount = qty * Number(product.dataset.price)
      total += amount
      const line = document.createElement('div')
      line.className = 'cart-line'
      line.innerHTML =
        '<div class="row"><b></b><span></span></div><div class="actions"><button type="button" aria-label="Decrease">−</button><input type="number" readonly><button type="button" aria-label="Increase">+</button></div>'
      const name = product.querySelector('strong').textContent
      line.querySelector('b').textContent = name
      line.querySelector('span').textContent = amount.toLocaleString('en-US') + ' AFN'
      const field = line.querySelector('input')
      field.name = 'cart[' + product.dataset.item + ']'
      field.value = qty
      field.setAttribute('aria-label', name + ' quantity')
      const [minus, plus] = line.querySelectorAll('button')
      minus.onclick = () => this.set(product, qty - 1)
      plus.onclick = () => this.set(product, qty + 1)
      plus.disabled = qty === Number(product.dataset.limit)
      this.lines.append(line)
    }
    for (const product of this.products) {
      const units = this.cart.get(product) || 0
      product.disabled = units >= Number(product.dataset.limit)
      product.setAttribute('aria-pressed', units > 0)
      product.querySelector('[data-cart-count]').textContent = units ? units + ' in cart' : ''
    }
    this.form.elements.expected.value = total
    document.querySelector('#order-total').textContent = total.toLocaleString('en-US') + ' AFN'
    document.querySelector('#sell').disabled = !total
  }
}

function preferences() {
  const root = document.documentElement
  const buttons = document.querySelectorAll('[data-palette]')
  const density = document.querySelector('#density')
  const size = document.querySelector('#text-size')
  const apply = (theme, spacing, font) => {
    root.dataset.theme = theme
    root.dataset.density = spacing
    root.dataset.font = font
    if (density) {
      density.value = spacing
      size.value = font
      buttons.forEach((b) => b.setAttribute('aria-pressed', b.dataset.palette === theme))
    }
  }
  const save = (theme, spacing, font) => {
    apply(theme, spacing, font)
    localStorage.setItem('denta.look', [theme, spacing, font].join('|'))
  }
  apply(...(localStorage.getItem('denta.look') || 'lagoon|standard|standard').split('|'))
  if (!density) return
  buttons.forEach((b) => (b.onclick = () => save(b.dataset.palette, density.value, size.value)))
  density.onchange = size.onchange = () => save(root.dataset.theme, density.value, size.value)
  document.querySelector('#reset-theme').onclick = () => save('lagoon', 'standard', 'standard')
}

export function operations() {
  const form = document.querySelector('#checkout')
  if (form) new Register(form)
  const print = document.querySelector('[data-print-page]')
  if (print)
    print.onclick = () => {
      document.body.classList.add('page-print')
      window.print()
      document.body.classList.remove('page-print')
    }
  const period = document.querySelector('.period .dates')
  if (period) {
    const [start, end] = period.querySelectorAll('input')
    start.onchange = () => {
      if (start.value > end.value) end.value = start.value
    }
    end.onchange = () => {
      if (end.value && end.value < start.value) start.value = end.value
    }
  }
  const receipt = new URLSearchParams(location.search).get('receipt')
  if (receipt) document.getElementById('receipt' + receipt)?.showModal()
  preferences()
}
