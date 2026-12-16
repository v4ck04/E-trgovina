import { Link } from 'react-router-dom'
import { useCart } from '../context/CartContext.jsx'
import { formatPrice } from '../utils/format.js'

export default function CartPage() {
  const { items, total, updateQuantity, remove } = useCart()

  if (items.length === 0) {
    return (
      <div className="empty">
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

      <div className="table-scroll">
        <table className="table">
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

      <div className="cart-summary">
        <p className="price">Ukupno: {formatPrice(total)}</p>
        {/* feature/stripe-checkout: dugme poziva POST /api/checkout i vodi na Stripe stranicu */}
        <button type="button" className="btn btn-primary" disabled>
          Plati
        </button>
        <small className="muted">Plaćanje karticom uskoro.</small>
      </div>
    </section>
  )
}
