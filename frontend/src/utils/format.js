/**
 * Cene se u bazi čuvaju u najmanjoj jedinici valute (centi / pare),
 * isto kao što ih očekuje Stripe. Ovde ih pretvaramo u prikaz za korisnika.
 */
export function formatPrice(amountInCents, currency = 'EUR') {
  return new Intl.NumberFormat('sr-RS', {
    style: 'currency',
    currency: currency.toUpperCase(),
  }).format(amountInCents / 100)
}

/** "2026-12-16T11:37:46+00:00" -> "16. 12. 2026. 12:37" (vreme korisnikovog računara) */
export function formatDate(isoDate) {
  return new Intl.DateTimeFormat('sr-Latn-RS', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(isoDate))
}

/** "12,50" ili "12.50" -> 1250 */
export function toCents(value) {
  const normalized = String(value).replace(',', '.')
  return Math.round(parseFloat(normalized) * 100)
}

/** 1250 -> "12.50" */
export function fromCents(amountInCents) {
  return (amountInCents / 100).toFixed(2)
}
