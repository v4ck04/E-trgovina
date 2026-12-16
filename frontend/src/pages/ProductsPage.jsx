import { useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import api, { errorMessage } from '../api/client.js'
import Pagination from '../components/Pagination.jsx'
import { formatPrice } from '../utils/format.js'

export default function ProductsPage() {
  const [searchParams, setSearchParams] = useSearchParams()
  const [products, setProducts] = useState([])
  const [meta, setMeta] = useState(null)
  const [categories, setCategories] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [searchInput, setSearchInput] = useState(searchParams.get('search') ?? '')

  const search = searchParams.get('search') ?? ''
  const category = searchParams.get('category') ?? ''
  const page = searchParams.get('page') ?? '1'

  useEffect(() => {
    api
      .get('/categories')
      .then((response) => setCategories(response.data.data))
      .catch(() => setCategories([]))
  }, [])

  useEffect(() => {
    setLoading(true)
    setError('')
    api
      .get('/products', { params: { search: search || undefined, category: category || undefined, page } })
      .then((response) => {
        setProducts(response.data.data)
        setMeta(response.data.meta)
      })
      .catch((err) => setError(errorMessage(err)))
      .finally(() => setLoading(false))
  }, [search, category, page])

  function updateParams(changes) {
    const next = new URLSearchParams(searchParams)
    Object.entries(changes).forEach(([key, value]) => {
      if (value) next.set(key, value)
      else next.delete(key)
    })
    setSearchParams(next)
  }

  function handleSearch(event) {
    event.preventDefault()
    updateParams({ search: searchInput.trim(), page: '' })
  }

  return (
    <section>
      <h1>Proizvodi</h1>

      <form className="filters" onSubmit={handleSearch}>
        <input
          type="search"
          placeholder="Pretraži proizvode..."
          value={searchInput}
          onChange={(event) => setSearchInput(event.target.value)}
        />
        <select value={category} onChange={(event) => updateParams({ category: event.target.value, page: '' })}>
          <option value="">Sve kategorije</option>
          {categories.map((item) => (
            <option key={item.id} value={item.slug}>
              {item.name}
            </option>
          ))}
        </select>
        <button type="submit" className="btn btn-primary">
          Traži
        </button>
      </form>

      {error && <p className="alert alert-error">{error}</p>}
      {loading && <p className="muted">Učitavanje...</p>}

      {!loading && !error && products.length === 0 && <p className="empty">Nema proizvoda za zadatu pretragu.</p>}

      <div className="grid">
        {products.map((product) => (
          <Link key={product.id} to={`/products/${product.slug}`} className="card product-card">
            <div className="product-image">
              {product.image_url ? <img src={product.image_url} alt={product.name} /> : <span>Bez slike</span>}
            </div>
            <div className="card-body">
              {product.category && <small className="muted">{product.category.name}</small>}
              <h3>{product.name}</h3>
              <strong>{formatPrice(product.price, product.currency)}</strong>
              {product.stock === 0 && <small className="badge badge-muted">Nema na stanju</small>}
            </div>
          </Link>
        ))}
      </div>

      <Pagination meta={meta} onPageChange={(nextPage) => updateParams({ page: String(nextPage) })} />
    </section>
  )
}
