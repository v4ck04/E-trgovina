import { Link, NavLink, Outlet, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext.jsx'
import { useCart } from '../context/CartContext.jsx'

export default function Layout() {
  const { user, isAdmin, logout } = useAuth()
  const { count } = useCart()
  const navigate = useNavigate()

  async function handleLogout() {
    await logout()
    navigate('/')
  }

  return (
    <>
      <header className="header">
        <div className="container header-inner">
          <Link to="/" className="logo">
            E-trgovina
          </Link>
          <nav className="nav">
            <NavLink to="/" end>
              Proizvodi
            </NavLink>
            <NavLink to="/cart">Korpa ({count})</NavLink>
            {user && <NavLink to="/orders">Moje porudžbine</NavLink>}
            {isAdmin && <NavLink to="/admin/products">Admin: proizvodi</NavLink>}
            {isAdmin && <NavLink to="/admin/categories">Admin: kategorije</NavLink>}
            {user ? (
              <>
                <span className="muted">{user.name}</span>
                <button type="button" className="btn btn-link" onClick={handleLogout}>
                  Odjava
                </button>
              </>
            ) : (
              <>
                <NavLink to="/login">Prijava</NavLink>
                <NavLink to="/register">Registracija</NavLink>
              </>
            )}
          </nav>
        </div>
      </header>
      <main className="container main">
        <Outlet />
      </main>
    </>
  )
}
