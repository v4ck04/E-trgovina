import { useCallback, useEffect, useState } from 'react'
import api, { errorMessage, validationErrors } from '../../api/client.js'
import FieldError from '../../components/FieldError.jsx'

export default function AdminCategoriesPage() {
  const [categories, setCategories] = useState([])
  const [name, setName] = useState('')
  const [editing, setEditing] = useState(null)
  const [errors, setErrors] = useState({})
  const [message, setMessage] = useState('')

  const load = useCallback(() => {
    api
      .get('/admin/categories')
      .then((response) => setCategories(response.data.data))
      .catch((err) => setMessage(errorMessage(err)))
  }, [])

  useEffect(() => {
    load()
  }, [load])

  async function handleSubmit(event) {
    event.preventDefault()
    setErrors({})
    setMessage('')
    try {
      if (editing) {
        await api.put(`/admin/categories/${editing.id}`, { name })
      } else {
        await api.post('/admin/categories', { name })
      }
      setName('')
      setEditing(null)
      load()
    } catch (err) {
      setErrors(validationErrors(err))
      setMessage(errorMessage(err, 'Čuvanje nije uspelo.'))
    }
  }

  async function handleDelete(category) {
    if (!window.confirm(`Obrisati kategoriju "${category.name}"? Proizvodi ostaju, samo bez kategorije.`)) return
    try {
      await api.delete(`/admin/categories/${category.id}`)
      load()
    } catch (err) {
      setMessage(errorMessage(err, 'Brisanje nije uspelo.'))
    }
  }

  return (
    <section>
      <h1>Admin: kategorije</h1>

      <form className="filters" onSubmit={handleSubmit}>
        <input placeholder="Naziv kategorije" value={name} onChange={(event) => setName(event.target.value)} required />
        <button type="submit" className="btn btn-primary">
          {editing ? 'Sačuvaj izmenu' : 'Dodaj'}
        </button>
        {editing && (
          <button
            type="button"
            className="btn"
            onClick={() => {
              setEditing(null)
              setName('')
            }}
          >
            Otkaži
          </button>
        )}
      </form>
      <FieldError errors={errors} name="name" />
      {message && <p className="alert alert-error">{message}</p>}

      <div className="table-scroll">
        <table className="table">
          <thead>
            <tr>
              <th>Naziv</th>
              <th>Broj proizvoda</th>
              <th />
            </tr>
          </thead>
          <tbody>
            {categories.map((category) => (
              <tr key={category.id}>
                <td>{category.name}</td>
                <td>{category.products_count ?? 0}</td>
                <td className="actions">
                  <button
                    type="button"
                    className="btn"
                    onClick={() => {
                      setEditing(category)
                      setName(category.name)
                    }}
                  >
                    Izmeni
                  </button>
                  <button type="button" className="btn btn-danger" onClick={() => handleDelete(category)}>
                    Obriši
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </section>
  )
}
