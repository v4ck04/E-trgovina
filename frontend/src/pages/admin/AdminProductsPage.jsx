import { useCallback, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import api, { errorMessage } from '../../api/client.js'
import Pagination from '../../components/Pagination.jsx'
import { formatPrice } from '../../utils/format.js'

export default function AdminProductsPage() {
  const [products, setProducts] = useState([])
  const [meta, setMeta] = useState(null)
  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  const load = useCallback(() => {
    setLoading(true)
    setError('')
    api
      .get('/admin/products', { params: { page, search: search || undefined } })
      .then((response) => {
        setProducts(response.data.data)
        setMeta(response.data.meta)
      })
      .catch((err) => setError(errorMessage(err)))
      .finally(() => setLoading(false))
  }, [page, search])

  useEffect(() => {
    load()
  }, [load])

  async function handleDelete(product) {
    if (!window.confirm(`Obrisati proizvod "${product.name}"?`)) return
    try {
      await api.delete(`/admin/products/${product.id}`)
      load()
    } catch (err) {
      setError(errorMessage(err, 'Brisanje nije uspelo.'))
    }
  }

  return (
    <section>
      <div className="page-header">
        <h1>Admin: proizvodi</h1>
        <Link to="/admin/products/new" className="btn btn-primary">
          + Novi proizvod
        </Link>
      </div>

      <input
        type="search"
        className="search-input"
        placeholder="Pretraži po nazivu..."
        value={search}
        onChange={(event) => {
          setSearch(event.target.value)
          setPage(1)
        }}
      />

      {error && <p className="alert alert-error">{error}</p>}
      {loading && <p className="muted">Učitavanje...</p>}

      <div className="table-scroll">
        <table className="table">
          <thead>
            <tr>
              <th>Naziv</th>
              <th>Kategorija</th>
              <th>Cena</th>
              <th>Stanje</th>
              <th>Status</th>
              <th />
            </tr>
          </thead>
          <tbody>
            {products.map((product) => (
              <tr key={product.id}>
                <td>{product.name}</td>
                <td>{product.category?.name ?? '—'}</td>
                <td>{formatPrice(product.price, product.currency)}</td>
                <td>{product.stock}</td>
                <td>
                  <span className={product.is_active ? 'badge badge-success' : 'badge badge-muted'}>
                    {product.is_active ? 'Aktivan' : 'Sakriven'}
                  </span>
                </td>
                <td className="actions">
                  <Link to={`/admin/products/${product.id}/edit`} className="btn">
                    Izmeni
                  </Link>
                  <button type="button" className="btn btn-danger" onClick={() => handleDelete(product)}>
                    Obriši
                  </button>
                </td>
              </tr>
            ))}
            {!loading && products.length === 0 && (
              <tr>
                <td colSpan="6" className="muted">
                  Nema proizvoda.
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>

      <Pagination meta={meta} onPageChange={setPage} />
    </section>
  )
}
