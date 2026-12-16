import { useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import api, { errorMessage } from '../api/client.js'
import Icon from '../components/Icon.jsx'
import { useCart } from '../context/CartContext.jsx'
import { formatPrice } from '../utils/format.js'

const CLEARED_SESSION_KEY = 'cart_cleared_for'

/**
 * Stripe vraća kupca ovde posle plaćanja. Sam dolazak na ovu stranicu ne znači
 * da je plaćeno: to kaže tek backend, pošto proveri sesiju kod Stripe-a.
 */
export default function CheckoutSuccessPage() {
  const [searchParams] = useSearchParams()
  const sessionId = searchParams.get('session_id')
  const { clear } = useCart()
  const [order, setOrder] = useState(null)
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(Boolean(sessionId))
  const [attempt, setAttempt] = useState(1)

  useEffect(() => {
    if (!sessionId) return

    api
      .get('/checkout/verify', {
        params: { session_id: sessionId },
        timeout: 20000, // duže od backend timeout-a ka Stripe-u
      })
      .then((response) => {
        const verified = response.data.data
        setOrder(verified)

        // Korpa se prazni samo jednom po plaćanju. Inače bi osvežavanje ove
        // stranice obrisalo i ono što je kupac dodao posle kupovine.
        if (verified.paid_at && localStorage.getItem(CLEARED_SESSION_KEY) !== sessionId) {
          localStorage.setItem(CLEARED_SESSION_KEY, sessionId)
          clear()
        }
      })
      .catch((err) => setError(errorMessage(err)))
      .finally(() => setLoading(false))
  }, [sessionId, attempt, clear])

  function handleRetry() {
    setLoading(true)
    setError('')
    setAttempt(attempt + 1) // ponovo pokreće proveru iz useEffect-a
  }

  if (loading) return <p className="muted">Proveravamo plaćanje...</p>

  if (order?.paid_at) {
    return (
      <div className="empty card status-card">
        <div className="status-icon">
          <Icon name="check" size={48} />
        </div>
        <h1>Plaćanje uspešno, porudžbina #{order.id}</h1>
        <p>Ukupno plaćeno: {formatPrice(order.total, order.currency)}. Hvala na kupovini!</p>
        <Link to="/" className="btn btn-primary">
          Nastavi kupovinu
        </Link>
      </div>
    )
  }

  return (
    <div className="empty card status-card">
      <div className="status-icon status-icon-warning">
        <Icon name="alert" size={52} />
      </div>
      <h1>Plaćanje nije potvrđeno</h1>
      {error ? (
        <p className="alert alert-error">{error}</p>
      ) : (
        <p>Nismo dobili potvrdu da je porudžbina plaćena. Korpa je sačuvana.</p>
      )}
      {sessionId && (
        <button type="button" className="btn btn-primary" onClick={handleRetry}>
          Proveri ponovo
        </button>
      )}{' '}
      <Link to="/cart" className="btn">
        Nazad u korpu
      </Link>
    </div>
  )
}
