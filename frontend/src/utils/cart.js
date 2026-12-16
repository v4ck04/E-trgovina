/**
 * Logika korpe kao čiste funkcije: primaju stavke i vraćaju NOVI niz, bez
 * React-a i localStorage-a. Zato mogu da se testiraju sa `npm test`.
 *
 * Stavka: { product_id, name, price, quantity, image_url } (price je u centima).
 */

/** Dodaje proizvod. Ako je već u korpi, povećava količinu i osvežava naziv, cenu i sliku. */
export function addItem(items, product, quantity = 1) {
  const existing = items.find((item) => item.product_id === product.id)
  const updated = {
    product_id: product.id,
    name: product.name,
    price: product.price,
    quantity: (existing?.quantity ?? 0) + quantity,
    image_url: product.image_url,
  }

  return existing ? items.map((item) => (item === existing ? updated : item)) : [...items, updated]
}

/** Postavlja količinu. Sve što nije ceo broj od 1 naviše se ignoriše (za brisanje služi removeItem). */
export function setItemQuantity(items, productId, quantity) {
  if (!Number.isInteger(quantity) || quantity < 1) return items
  return items.map((item) => (item.product_id === productId ? { ...item, quantity } : item))
}

export function removeItem(items, productId) {
  return items.filter((item) => item.product_id !== productId)
}

/** Ukupna cena u centima. Samo za prikaz: pravu cenu za naplatu računa backend iz baze. */
export function cartTotal(items) {
  return items.reduce((sum, item) => sum + item.price * item.quantity, 0)
}

/** Ukupan broj komada (2 majice + 1 šolja = 3). */
export function cartCount(items) {
  return items.reduce((sum, item) => sum + item.quantity, 0)
}

/** Čita korpu iz localStorage teksta. Neispravan sadržaj se odbacuje da aplikacija ne bi pukla. */
export function parseCart(json) {
  try {
    const items = JSON.parse(json)
    return Array.isArray(items) ? items.filter(isValidItem) : []
  } catch {
    return []
  }
}

function isValidItem(item) {
  return (
    Number.isInteger(item?.product_id) &&
    typeof item.name === 'string' &&
    Number.isInteger(item.price) &&
    Number.isInteger(item.quantity) &&
    item.quantity >= 1
  )
}
