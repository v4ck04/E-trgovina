import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { errorMessage, validationErrors } from '../api/client.js'
import FieldError from '../components/FieldError.jsx'
import { useAuth } from '../context/AuthContext.jsx'

export default function RegisterPage() {
  const { register } = useAuth()
  const navigate = useNavigate()
  const [form, setForm] = useState({ name: '', email: '', password: '', password_confirmation: '' })
  const [errors, setErrors] = useState({})
  const [message, setMessage] = useState('')
  const [submitting, setSubmitting] = useState(false)

  function update(field) {
    return (event) => setForm({ ...form, [field]: event.target.value })
  }

  async function handleSubmit(event) {
    event.preventDefault()
    setSubmitting(true)
    setErrors({})
    setMessage('')
    try {
      await register(form)
      navigate('/', { replace: true })
    } catch (error) {
      setErrors(validationErrors(error))
      setMessage(errorMessage(error, 'Registracija nije uspela.'))
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <form className="card form narrow" onSubmit={handleSubmit}>
      <h1>Registracija</h1>
      {message && <p className="alert alert-error">{message}</p>}
      <label>
        Ime i prezime
        <input value={form.name} onChange={update('name')} required />
        <FieldError errors={errors} name="name" />
      </label>
      <label>
        Email
        <input type="email" value={form.email} onChange={update('email')} required />
        <FieldError errors={errors} name="email" />
      </label>
      <label>
        Lozinka
        <input type="password" value={form.password} onChange={update('password')} required />
        <FieldError errors={errors} name="password" />
      </label>
      <label>
        Potvrda lozinke
        <input
          type="password"
          value={form.password_confirmation}
          onChange={update('password_confirmation')}
          required
        />
      </label>
      <button type="submit" className="btn btn-primary" disabled={submitting}>
        {submitting ? 'Registracija...' : 'Registruj se'}
      </button>
      <p className="muted">
        Već imaš nalog? <Link to="/login">Prijavi se</Link>
      </p>
    </form>
  )
}
