import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import api, { errorMessage } from '../api/client.js'
import OrderStatusBadge from '../components/OrderStatusBadge.jsx'
import Pagination from '../components/Pagination.jsx'
import { formatDate, formatPrice } from '../utils/format.js'

export default function MyOrdersPage() {
  const [orders, setOrders] = useState([])
  const [meta, setMeta] = useState(null)
  const [page, setPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    api
      .get('/orders', { params: { page } })
      .then((response) => {
        setOrders(response.data.data)
        setMeta(response.data.meta)
      })
      .catch((err) => setError(errorMessage(err)))
      .finally(() => setLoading(false))
  }, [page])

  function handlePageChange(nextPage) {
    setLoading(true)
    setError('')
    setPage(nextPage) // pokreće učitavanje iz useEffect-a
  }

  return (
    <section>
      <h1>Moje porudžbine</h1>

      {error && <p className="alert alert-error">{error}</p>}
      {loading && <p className="muted">Učitavanje...</p>}

      {!loading && !error && orders.length === 0 && (
        <div className="empty">
          <p>Još nemaš porudžbina.</p>
          <Link to="/" className="btn btn-primary">
            Pogledaj proizvode
          </Link>
        </div>
      )}

      {orders.length > 0 && (
        <div className="table-scroll">
          <table className="table">
            <thead>
              <tr>
                <th>Broj</th>
                <th>Datum</th>
                <th>Proizvoda</th>
                <th>Ukupno</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              {orders.map((order) => (
                <tr key={order.id}>
                  <td>#{order.id}</td>
                  <td>{formatDate(order.created_at)}</td>
                  <td>{order.items_count}</td>
                  <td>{formatPrice(order.total, order.currency)}</td>
                  <td>
                    <OrderStatusBadge status={order.status} />
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      <Pagination meta={meta} onPageChange={handlePageChange} />
    </section>
  )
}
