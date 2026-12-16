import assert from 'node:assert/strict'
import { test } from 'node:test'
import { addItem, cartCount, cartTotal, parseCart, removeItem, setItemQuantity } from './cart.js'

const majica = { id: 1, name: 'Majica', price: 1499, image_url: null, stock: 40, slug: 'majica' }
const solja = { id: 2, name: 'Šolja', price: 899, image_url: 'http://localhost/solja.jpg', stock: 5 }

test('dodavanje novog proizvoda čuva samo polja koja korpi trebaju', () => {
  assert.deepEqual(addItem([], majica), [
    { product_id: 1, name: 'Majica', price: 1499, quantity: 1, image_url: null },
  ])
})

test('ponovno dodavanje povećava količinu i osvežava cenu', () => {
  const items = addItem(addItem([], majica), { ...majica, price: 1299 }, 2)

  assert.equal(items.length, 1)
  assert.equal(items[0].quantity, 3)
  assert.equal(items[0].price, 1299)
})

test('funkcije ne menjaju postojeći niz', () => {
  const items = Object.freeze([Object.freeze(addItem([], majica)[0])])

  addItem(items, majica)
  setItemQuantity(items, 1, 5)
  removeItem(items, 1)

  assert.equal(items[0].quantity, 1)
})

test('promena količine menja samo izabranu stavku', () => {
  const items = setItemQuantity(addItem(addItem([], majica), solja), 2, 4)

  assert.deepEqual(items.map((item) => item.quantity), [1, 4])
})

test('neispravna količina se ignoriše', () => {
  const items = addItem([], majica)

  for (const quantity of [0, -1, 1.5, NaN, '2']) {
    assert.equal(setItemQuantity(items, 1, quantity), items)
  }
})

test('brisanje uklanja samo izabranu stavku', () => {
  const items = removeItem(addItem(addItem([], majica), solja), 1)

  assert.deepEqual(items.map((item) => item.product_id), [2])
})

test('ukupna cena je u centima, a broj je zbir komada', () => {
  const items = addItem(addItem([], majica, 2), solja)

  assert.equal(cartTotal(items), 3897)
  assert.equal(cartCount(items), 3)
  assert.equal(cartTotal([]), 0)
  assert.equal(cartCount([]), 0)
})

test('sačuvana korpa se učitava nazad ista', () => {
  const items = addItem(addItem([], majica, 2), solja)

  assert.deepEqual(parseCart(JSON.stringify(items)), items)
})

test('prazan ili neispravan localStorage daje praznu korpu', () => {
  for (const json of [null, '', 'nije json', '{}', '5', '[null]', '[{"product_id":1}]']) {
    assert.deepEqual(parseCart(json), [])
  }
})
