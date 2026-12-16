import { useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import api, { errorMessage } from '../../api/client.js'
import OrderStatusBadge from '../../components/OrderStatusBadge.jsx'
import { formatDate, formatPrice } from '../../utils/format.js'

export default function AdminOrderDetailPage() {
  const { id } = useParams()
  const [order, setOrder] = useState(null)
  const [error, setError] = useState('')
  const [saving, setSaving] = useState(false)

  useEffect(() => {
    api
      .get(`/admin/orders/${id}`)
      .then((response) => setOrder(response.data.data))
      .catch((err) => setError(errorMessage(err, 'Porudžbina nije pronađena.')))
  }, [id])

  async function handleShip() {
    if (!window.confirm(`Označiti porudžbinu #${order.id} kao poslatu?`)) return
    setSaving(true)
    setError('')
    try {
      const response = await api.patch(`/admin/orders/${order.id}/status`, { status: 'shipped' })
      setOrder(response.data.data)
    } catch (err) {
      setError(errorMessage(err, 'Promena statusa nije uspela.'))
    } finally {
      setSaving(false)
    }
  }

  return (
    <section>
      <p>
        <Link to="/admin/orders" className="muted">
          ← Sve porudžbine
        </Link>
      </p>

      {error && <p className="alert alert-error">{error}</p>}
      {!order && !error && <p className="muted">Učitavanje...</p>}

      {order && (
        <>
          <div className="page-header">
            <h1>Porudžbina #{order.id}</h1>
            <OrderStatusBadge status={order.status} />
          </div>

          <div className="cart-layout">
            <div className="table-scroll">
              <table className="table">
                <thead>
                  <tr>
                    <th>Proizvod</th>
                    <th>Cena</th>
                    <th>Količina</th>
                    <th>Ukupno</th>
                  </tr>
                </thead>
                <tbody>
                  {order.items.map((item) => (
                    <tr key={item.id}>
                      <td>{item.product_name}</td>
                      <td>{formatPrice(item.unit_price, order.currency)}</td>
                      <td>{item.quantity}</td>
                      <td>{formatPrice(item.subtotal, order.currency)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>

            <div className="card cart-summary">
              <h2>Kupac</h2>
              <p>
                {order.user.name}
                <br />
                <span className="muted">{order.user.email}</span>
              </p>
              <p className="muted">
                Poručeno: {formatDate(order.created_at)}
                <br />
                {order.paid_at ? `Plaćeno: ${formatDate(order.paid_at)}` : 'Nije plaćeno'}
              </p>
              <p className="price">Ukupno: {formatPrice(order.total, order.currency)}</p>
              {order.status === 'paid' && (
                <button type="button" className="btn btn-primary" disabled={saving} onClick={handleShip}>
                  {saving ? 'Čuvanje...' : 'Označi kao poslato'}
                </button>
              )}
            </div>
          </div>
        </>
      )}
    </section>
  )
}
