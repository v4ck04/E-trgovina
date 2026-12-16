import { useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import api, { errorMessage } from '../api/client.js'
import { formatPrice } from '../utils/format.js'

export default function ProductDetailPage() {
  const { slug } = useParams()
  const [product, setProduct] = useState(null)
  const [error, setError] = useState('')

  useEffect(() => {
    setProduct(null)
    setError('')
    api
      .get(`/products/${slug}`)
      .then((response) => setProduct(response.data.data))
      .catch((err) =>
        setError(err?.response?.status === 404 ? 'Proizvod nije pronađen.' : errorMessage(err)),
      )
  }, [slug])

  if (error) {
    return (
      <div className="empty">
        <p className="alert alert-error">{error}</p>
        <Link to="/">Nazad na proizvode</Link>
      </div>
    )
  }

  if (!product) return <p className="muted">Učitavanje...</p>

  return (
    <article className="product-detail">
      <div className="product-image product-image-large">
        {product.image_url ? <img src={product.image_url} alt={product.name} /> : <span>Bez slike</span>}
      </div>
      <div>
        <Link to="/" className="muted">
          ← Svi proizvodi
        </Link>
        {product.category && <p className="muted">{product.category.name}</p>}
        <h1>{product.name}</h1>
        <p className="price">{formatPrice(product.price, product.currency)}</p>
        <p>{product.stock > 0 ? `Na stanju: ${product.stock}` : 'Nema na stanju'}</p>
        <p className="description">{product.description}</p>
        {/* Deo 2: ovde ide dugme "Dodaj u korpu" */}
      </div>
    </article>
  )
}
