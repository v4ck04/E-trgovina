import { useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import api, { errorMessage } from '../../api/client.js'
import OrderStatusBadge from '../../components/OrderStatusBadge.jsx'
import Pagination from '../../components/Pagination.jsx'
import { formatDate, formatPrice } from '../../utils/format.js'
import { ORDER_STATUSES } from '../../utils/orderStatus.js'

export default function AdminOrdersPage() {
  // Filteri su u URL-u, pa ostaju i posle povratka sa detalja porudžbine.
  const [searchParams, setSearchParams] = useSearchParams()
  const status = searchParams.get('status') ?? ''
  const search = searchParams.get('search') ?? ''
  const page = searchParams.get('page') ?? '1'

  const [searchInput, setSearchInput] = useState(search)
  const [orders, setOrders] = useState([])
  const [meta, setMeta] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    let ignore = false // odgovor na stari filter ne sme da prepiše noviji

    api
      .get('/admin/orders', { params: { page, status: status || undefined, search: search || undefined } })
      .then((response) => {
        if (ignore) return
        setOrders(response.data.data)
        setMeta(response.data.meta)
        setError('')
      })
      .catch((err) => {
        if (!ignore) setError(errorMessage(err))
      })
      .finally(() => {
        if (!ignore) setLoading(false)
      })

    return () => {
      ignore = true
    }
  }, [page, status, search])

  function updateParams(changes) {
    const next = new URLSearchParams(searchParams)
    Object.entries(changes).forEach(([key, value]) => (value ? next.set(key, value) : next.delete(key)))
    setSearchParams(next)
  }

  function handleSearch(event) {
    event.preventDefault()
    updateParams({ search: searchInput.trim(), page: '' })
  }

  return (
    <section>
      <h1>Admin: porudžbine</h1>

      <form className="filters" onSubmit={handleSearch}>
        <input
          type="search"
          placeholder="Pretraži po emailu kupca..."
          aria-label="Email kupca"
          value={searchInput}
          onChange={(event) => setSearchInput(event.target.value)}
        />
        <select
          aria-label="Status porudžbine"
          value={status}
          onChange={(event) => updateParams({ status: event.target.value, page: '' })}
        >
          <option value="">Svi statusi</option>
          {Object.entries(ORDER_STATUSES).map(([value, { label }]) => (
            <option key={value} value={value}>
              {label}
            </option>
          ))}
        </select>
        <button type="submit" className="btn btn-primary">
          Traži
        </button>
      </form>

      {error && <p className="alert alert-error">{error}</p>}
      {loading && <p className="muted">Učitavanje...</p>}

      <div className="table-scroll">
        <table className="table">
          <thead>
            <tr>
              <th>Broj</th>
              <th>Datum</th>
              <th>Kupac</th>
              <th>Stavki</th>
              <th>Ukupno</th>
              <th>Status</th>
              <th />
            </tr>
          </thead>
          <tbody>
            {orders.map((order) => (
              <tr key={order.id}>
                <td>#{order.id}</td>
                <td>{formatDate(order.created_at)}</td>
                <td>{order.user.email}</td>
                <td>{order.items_count}</td>
                <td>{formatPrice(order.total, order.currency)}</td>
                <td>
                  <OrderStatusBadge status={order.status} />
                </td>
                <td className="actions">
                  <Link to={`/admin/orders/${order.id}`} className="btn">
                    Detalji
                  </Link>
                </td>
              </tr>
            ))}
            {!loading && !error && orders.length === 0 && (
              <tr>
                <td colSpan="7" className="muted">
                  Nema porudžbina.
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>

      <Pagination meta={meta} onPageChange={(nextPage) => updateParams({ page: String(nextPage) })} />
    </section>
  )
}
