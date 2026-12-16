import { Link } from 'react-router-dom'

export default function NotFoundPage() {
  return (
    <div className="empty">
      <h1>Stranica ne postoji</h1>
      <Link to="/">Nazad na proizvode</Link>
    </div>
  )
}
