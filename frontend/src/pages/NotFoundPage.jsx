import { Link } from 'react-router-dom'
import Icon from '../components/Icon.jsx'

export default function NotFoundPage() {
  return (
    <div className="empty card status-card">
      <div className="status-icon">
        <Icon name="alert" size={52} />
      </div>
      <h1>Stranica ne postoji</h1>
      <Link to="/">Nazad na proizvode</Link>
    </div>
  )
}
