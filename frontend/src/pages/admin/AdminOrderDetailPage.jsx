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

  async function runAction(request, fallbackMessage) {
    setSaving(true)
    setError('')
    try {
      const response = await request()
      setOrder(response.data.data)
    } catch (err) {
      setError(errorMessage(err, fallbackMessage))
    } finally {
      setSaving(false)
    }
  }

  function handleShip() {
    if (!window.confirm(`Označiti porudžbinu #${order.id} kao poslatu?`)) return
    runAction(
      () => api.patch(`/admin/orders/${order.id}/status`, { status: 'shipped' }),
      'Promena statusa nije uspela.',
    )
  }

  function handleRefund() {
    const total = formatPrice(order.total, order.currency)
    if (!window.confirm(`Vratiti kupcu ${total} za porudžbinu #${order.id}? Ovo ne može da se poništi.`)) return
    runAction(
      // Duže od vremena koje backend čeka na Stripe.
      () => api.post(`/admin/orders/${order.id}/refund`, null, { timeout: 20000 }),
      'Vraćanje novca nije uspelo.',
    )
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
              {(order.status === 'paid' || order.status === 'shipped') && (
                <button type="button" className="btn btn-danger" disabled={saving} onClick={handleRefund}>
                  {saving ? 'Čuvanje...' : 'Vrati novac'}
                </button>
              )}
            </div>
          </div>
        </>
      )}
    </section>
  )
}
