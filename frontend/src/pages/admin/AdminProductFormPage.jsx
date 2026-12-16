import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import api, { errorMessage, validationErrors } from '../../api/client.js'
import FieldError from '../../components/FieldError.jsx'
import { fromCents, toCents } from '../../utils/format.js'

const emptyForm = {
  name: '',
  description: '',
  price: '',
  stock: '0',
  category_id: '',
  is_active: true,
}

export default function AdminProductFormPage() {
  const { id } = useParams()
  const isEdit = Boolean(id)
  const navigate = useNavigate()
  const [form, setForm] = useState(emptyForm)
  const [image, setImage] = useState(null)
  const [currentImage, setCurrentImage] = useState(null)
  const [removeImage, setRemoveImage] = useState(false)
  const [categories, setCategories] = useState([])
  const [errors, setErrors] = useState({})
  const [message, setMessage] = useState('')
  const [submitting, setSubmitting] = useState(false)

  useEffect(() => {
    api.get('/categories').then((response) => setCategories(response.data.data))
  }, [])

  useEffect(() => {
    if (!isEdit) return
    api
      .get(`/admin/products/${id}`)
      .then((response) => {
        const product = response.data.data
        setForm({
          name: product.name,
          description: product.description ?? '',
          price: fromCents(product.price),
          stock: String(product.stock),
          category_id: product.category?.id ? String(product.category.id) : '',
          is_active: product.is_active,
        })
        setCurrentImage(product.image_url)
      })
      .catch((err) => setMessage(errorMessage(err, 'Proizvod nije pronađen.')))
  }, [id, isEdit])

  function update(field) {
    return (event) => {
      const value = event.target.type === 'checkbox' ? event.target.checked : event.target.value
      setForm({ ...form, [field]: value })
    }
  }

  async function handleSubmit(event) {
    event.preventDefault()
    setSubmitting(true)
    setErrors({})
    setMessage('')

    // FormData jer šaljemo i sliku (multipart/form-data)
    const data = new FormData()
    data.append('name', form.name)
    data.append('description', form.description)
    data.append('price', form.price === '' ? '' : String(toCents(form.price)))
    data.append('stock', form.stock)
    data.append('category_id', form.category_id)
    data.append('is_active', form.is_active ? '1' : '0')
    if (image) data.append('image', image)
    if (removeImage) data.append('remove_image', '1')

    try {
      if (isEdit) {
        // PHP ne čita multipart telo kod PUT zahteva, zato šaljemo POST + _method=PUT
        data.append('_method', 'PUT')
        await api.post(`/admin/products/${id}`, data)
      } else {
        await api.post('/admin/products', data)
      }
      navigate('/admin/products')
    } catch (err) {
      setErrors(validationErrors(err))
      setMessage(errorMessage(err, 'Čuvanje nije uspelo.'))
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <form className="card form" onSubmit={handleSubmit}>
      <h1>{isEdit ? 'Izmena proizvoda' : 'Novi proizvod'}</h1>
      {message && <p className="alert alert-error">{message}</p>}

      <label>
        Naziv
        <input value={form.name} onChange={update('name')} required />
        <FieldError errors={errors} name="name" />
      </label>

      <label>
        Opis
        <textarea rows="5" value={form.description} onChange={update('description')} />
        <FieldError errors={errors} name="description" />
      </label>

      <div className="form-row">
        <label>
          Cena (EUR)
          <input type="number" min="0.5" step="0.01" value={form.price} onChange={update('price')} required />
          <FieldError errors={errors} name="price" />
        </label>
        <label>
          Količina na stanju
          <input type="number" min="0" step="1" value={form.stock} onChange={update('stock')} required />
          <FieldError errors={errors} name="stock" />
        </label>
      </div>

      <label>
        Kategorija
        <select value={form.category_id} onChange={update('category_id')}>
          <option value="">Bez kategorije</option>
          {categories.map((category) => (
            <option key={category.id} value={category.id}>
              {category.name}
            </option>
          ))}
        </select>
        <FieldError errors={errors} name="category_id" />
      </label>

      <label>
        Slika (JPG, PNG ili WebP, najviše 2 MB)
        <input type="file" accept="image/jpeg,image/png,image/webp" onChange={(event) => setImage(event.target.files[0] ?? null)} />
        <FieldError errors={errors} name="image" />
      </label>

      {currentImage && !image && (
        <div className="current-image">
          <img src={currentImage} alt="Trenutna slika" />
          <label className="checkbox">
            <input type="checkbox" checked={removeImage} onChange={(event) => setRemoveImage(event.target.checked)} />
            Ukloni sliku
          </label>
        </div>
      )}

      <label className="checkbox">
        <input type="checkbox" checked={form.is_active} onChange={update('is_active')} />
        Aktivan (vidljiv kupcima)
      </label>

      <div className="actions">
        <button type="submit" className="btn btn-primary" disabled={submitting}>
          {submitting ? 'Čuvanje...' : 'Sačuvaj'}
        </button>
        <Link to="/admin/products" className="btn">
          Otkaži
        </Link>
      </div>
    </form>
  )
}
