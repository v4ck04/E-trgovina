import { useEffect, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import api, { errorMessage } from '../api/client.js'
import Icon from '../components/Icon.jsx'
import { useAuth } from '../context/AuthContext.jsx'
import { useCart } from '../context/CartContext.jsx'
import { formatPrice } from '../utils/format.js'

export default function CartPage() {
  const { items, total, updateQuantity, remove } = useCart()
  const { user, loading } = useAuth()
  const location = useLocation()
  const [submitting, setSubmitting] = useState(false)
  const [error, setError] = useState('')

  // Kada se kupac sa Stripe stranice vrati dugmetom "nazad", browser može da
  // prikaže zapamćenu stranicu. Bez ovoga bi dugme „Plati” ostalo zaključano.
  useEffect(() => {
    function handlePageShow(event) {
      if (event.persisted) setSubmitting(false)
    }

    window.addEventListener('pageshow', handlePageShow)
    return () => window.removeEventListener('pageshow', handlePageShow)
  }, [])

  async function handlePay() {
    setSubmitting(true)
    setError('')
    try {
      // Šaljemo samo šta i koliko: cene backend čita iz baze.
      const response = await api.post(
        '/checkout',
        { items: items.map(({ product_id, quantity }) => ({ product_id, quantity })) },
        { timeout: 20000 }, // duže od backend timeout-a ka Stripe-u
      )
      // Korpa se ovde ne prazni: kupac još može da odustane od plaćanja.
      window.location.href = response.data.url
    } catch (err) {
      setError(errorMessage(err, 'Plaćanje nije uspelo.'))
      setSubmitting(false)
    }
  }

  if (items.length === 0) {
    return (
      <div className="empty card status-card">
        <div className="status-icon">
          <Icon name="bag" size={44} />
        </div>
        <h1>Korpa</h1>
        <p>Korpa je prazna.</p>
        <Link to="/" className="btn btn-primary">
          Pogledaj proizvode
        </Link>
      </div>
    )
  }

  return (
    <section>
      <h1>Korpa</h1>

      <div className="cart-layout">
        <div className="table-scroll">
          <table className="table cart-table">
            <thead>
              <tr>
                <th>Proizvod</th>
                <th>Cena</th>
                <th>Količina</th>
                <th>Ukupno</th>
                <th />
              </tr>
            </thead>
            <tbody>
              {items.map((item) => (
                <tr key={item.product_id}>
                  <td>
                    <div className="cart-product">
                      {item.image_url && <img src={item.image_url} alt="" />}
                      {!item.image_url && (
                        <span className="cart-thumb">
                          <Icon name="bag" size={26} />
                        </span>
                      )}
                      {item.name}
                    </div>
                  </td>
                  <td>{formatPrice(item.price)}</td>
                  <td>
                    <div className="quantity">
                      <button
                        type="button"
                        className="btn"
                        aria-label={`Smanji količinu: ${item.name}`}
                        disabled={item.quantity <= 1}
                        onClick={() => updateQuantity(item.product_id, item.quantity - 1)}
                      >
                        −
                      </button>
                      <span>{item.quantity}</span>
                      <button
                        type="button"
                        className="btn"
                        aria-label={`Povećaj količinu: ${item.name}`}
                        onClick={() => updateQuantity(item.product_id, item.quantity + 1)}
                      >
                        +
                      </button>
                    </div>
                  </td>
                  <td>{formatPrice(item.price * item.quantity)}</td>
                  <td className="actions">
                    <button type="button" className="btn btn-danger" onClick={() => remove(item.product_id)}>
                      Obriši
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        <div className="card cart-summary">
          <h2>Pregled porudžbine</h2>
          <p className="price">Ukupno: {formatPrice(total)}</p>
          {error && <p className="alert alert-error">{error}</p>}
          {user || loading ? (
            <button type="button" className="btn btn-primary" disabled={loading || submitting} onClick={handlePay}>
              {submitting ? 'Preusmeravanje na plaćanje...' : 'Plati'}
            </button>
          ) : (
            <Link to="/login" state={{ from: location }} className="btn btn-primary">
              Prijavi se za plaćanje
            </Link>
          )}
        </div>
      </div>
    </section>
  )
}
