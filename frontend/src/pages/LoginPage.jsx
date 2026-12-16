import { useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import { errorMessage, validationErrors } from '../api/client.js'
import FieldError from '../components/FieldError.jsx'
import { useAuth } from '../context/AuthContext.jsx'

export default function LoginPage() {
  const { login } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const [form, setForm] = useState({ email: '', password: '' })
  const [errors, setErrors] = useState({})
  const [message, setMessage] = useState('')
  const [submitting, setSubmitting] = useState(false)

  async function handleSubmit(event) {
    event.preventDefault()
    setSubmitting(true)
    setErrors({})
    setMessage('')
    try {
      const user = await login(form.email, form.password)
      const fallback = user.role === 'admin' ? '/admin/products' : '/'
      // Cela adresa, a ne samo pathname: /checkout/success bez ?session_id= ne može da proveri plaćanje.
      navigate(location.state?.from ?? fallback, { replace: true })
    } catch (error) {
      setErrors(validationErrors(error))
      setMessage(errorMessage(error, 'Prijava nije uspela.'))
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <form className="card form narrow" onSubmit={handleSubmit}>
      <h1>Prijava</h1>
      {message && <p className="alert alert-error">{message}</p>}
      <label>
        Email
        <input
          type="email"
          value={form.email}
          onChange={(event) => setForm({ ...form, email: event.target.value })}
          required
        />
        <FieldError errors={errors} name="email" />
      </label>
      <label>
        Lozinka
        <input
          type="password"
          value={form.password}
          onChange={(event) => setForm({ ...form, password: event.target.value })}
          required
        />
        <FieldError errors={errors} name="password" />
      </label>
      <button type="submit" className="btn btn-primary" disabled={submitting}>
        {submitting ? 'Prijavljivanje...' : 'Prijavi se'}
      </button>
      <p className="muted">
        Nemaš nalog? <Link to="/register">Registruj se</Link>
      </p>
    </form>
  )
}
