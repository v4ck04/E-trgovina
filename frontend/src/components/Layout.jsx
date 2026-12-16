import { useEffect, useRef, useState } from 'react'
import { Link, NavLink, Outlet, useLocation, useNavigate, useNavigationType } from 'react-router-dom'
import { useAuth } from '../context/AuthContext.jsx'
import { useCart } from '../context/CartContext.jsx'
import Icon from './Icon.jsx'

export default function Layout() {
  const { user, isAdmin, logout } = useAuth()
  const { count } = useCart()
  const navigate = useNavigate()
  const { pathname } = useLocation()
  const navigationType = useNavigationType()
  const lastPathname = useRef(pathname)
  const [menuOpen, setMenuOpen] = useState(false)

  // Početna strana je dugačka: bez ovoga bi se nova stranica otvorila već skrolovana.
  // Kod dugmeta "nazad" (POP) browser sam vraća prethodnu poziciju.
  // Filteri i stranice liste menjaju samo upit u URL-u, pa tu ne diramo skrol.
  useEffect(() => {
    if (lastPathname.current === pathname) return
    lastPathname.current = pathname
    if (navigationType !== 'POP') window.scrollTo({ top: 0, behavior: 'instant' })
  }, [pathname, navigationType])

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
          <button
            type="button"
            className="icon-btn nav-toggle"
            aria-label={menuOpen ? 'Zatvori meni' : 'Otvori meni'}
            aria-expanded={menuOpen}
            onClick={() => setMenuOpen(!menuOpen)}
          >
            <Icon name={menuOpen ? 'close' : 'menu'} size={22} />
          </button>
          <nav className={menuOpen ? 'nav open' : 'nav'} onClick={() => setMenuOpen(false)}>
            <NavLink to="/" end>
              Proizvodi
            </NavLink>
            {user && <NavLink to="/orders">Moje porudžbine</NavLink>}
            {isAdmin && <NavLink to="/admin/products">Admin: proizvodi</NavLink>}
            {isAdmin && <NavLink to="/admin/categories">Admin: kategorije</NavLink>}
            {isAdmin && <NavLink to="/admin/orders">Admin: porudžbine</NavLink>}
            {!user && (
              <>
                <NavLink to="/login">Prijava</NavLink>
                <NavLink to="/register">Registracija</NavLink>
              </>
            )}
          </nav>
          <div className="header-actions">
            <NavLink to="/cart" className="icon-btn" title="Korpa">
              <Icon name="bag" size={22} />
              <span className="sr-only">Korpa ({count})</span>
              <span className="cart-count" aria-hidden="true">
                {count}
              </span>
            </NavLink>
            {user && (
              <>
                <span className="muted user-name" title={user.name}>
                  <Icon name="user" />
                  <span>{user.name}</span>
                </span>
                <button type="button" className="icon-btn" title="Odjava" onClick={handleLogout}>
                  <Icon name="logout" />
                  <span className="sr-only">Odjava</span>
                </button>
              </>
            )}
          </div>
        </div>
      </header>
      <main className="container main">
        <Outlet />
      </main>
    </>
  )
}
