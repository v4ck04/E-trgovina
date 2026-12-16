import { useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import api, { errorMessage } from '../api/client.js'
import { useCart } from '../context/CartContext.jsx'
import { categoryImage } from '../utils/categoryImage.js'
import { formatPrice } from '../utils/format.js'

export default function ProductDetailPage() {
  const { slug } = useParams()
  const { items, add } = useCart()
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

  const inCart = items.find((item) => item.product_id === product.id)?.quantity ?? 0

  return (
    <article className="product-detail">
      <div className="stage">
        <div className="leaves" />
        {!product.image_url && <img src={categoryImage(product.category?.slug)} alt="" />}
        {product.image_url ? (
          <img src={product.image_url} alt={product.name} className="product-photo" />
        ) : (
          <span className="badge badge-muted stage-note">Bez slike</span>
        )}
      </div>
      <div>
        <Link to="/" className="muted">
          ← Svi proizvodi
        </Link>
        {product.category && <p className="eyebrow">{product.category.name}</p>}
        <h1>{product.name}</h1>
        <p className="price">{formatPrice(product.price, product.currency)}</p>
        <p>{product.stock > 0 ? `Na stanju: ${product.stock}` : 'Nema na stanju'}</p>
        <p className="description">{product.description}</p>
        <button
          type="button"
          className="btn btn-primary"
          disabled={product.stock === 0 || inCart >= product.stock}
          onClick={() => add(product)}
        >
          Dodaj u korpu
        </button>
        {inCart > 0 && (
          <p className="muted">
            U korpi: {inCart}. <Link to="/cart">Pogledaj korpu</Link>
          </p>
        )}
      </div>
    </article>
  )
}
