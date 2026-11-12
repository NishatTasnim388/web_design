import { useState } from 'react'
import { Link, NavLink, Outlet } from 'react-router-dom'
import useAuth from '../hooks/useAuth'
import company from '../config/company'
import { homePathFor } from '../utils/roles'

const links = [
  { to: '/', label: 'Home' },
  { to: '/services', label: 'Services' },
  { to: '/portfolio', label: 'Portfolio' },
  { to: '/contact', label: 'Contact' },
]

// Layout for the public website: top navigation bar, the page, and a footer.
export default function PublicLayout() {
  const { user } = useAuth()
  const [open, setOpen] = useState(false) // mobile menu open or closed

  // NavLink adds the "active" style to the link of the page we are on.
  const linkClass = ({ isActive }) =>
    `block px-3 py-2 rounded-md ${isActive ? 'text-blue-600 font-semibold' : 'text-gray-700 hover:text-blue-600'}`

  return (
    <div className="flex min-h-screen flex-col bg-gray-50">
      <header className="bg-white shadow-sm">
        <nav className="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
          <Link to="/" className="text-xl font-bold text-blue-600">WebDesign Co.</Link>

          {/* Hamburger button, only on small screens (md:hidden) */}
          <button className="rounded-md border px-3 py-1 md:hidden" onClick={() => setOpen(!open)}>
            Menu
          </button>

          <div className={`${open ? 'block' : 'hidden'} absolute left-0 top-14 w-full bg-white p-4 shadow md:static md:flex md:w-auto md:items-center md:gap-2 md:p-0 md:shadow-none`}>
            {links.map((l) => (
              <NavLink key={l.to} to={l.to} end className={linkClass} onClick={() => setOpen(false)}>
                {l.label}
              </NavLink>
            ))}

            {/* Logged in: one button to the user's own area. Visitor: Login and Register. */}
            {user ? (
              <Link to={homePathFor(user)} className="mt-2 block rounded-md bg-blue-600 px-4 py-2 text-center text-white md:mt-0">
                My Account
              </Link>
            ) : (
              <>
                <NavLink to="/login" className={linkClass} onClick={() => setOpen(false)}>Login</NavLink>
                <Link to="/register" className="mt-2 block rounded-md bg-blue-600 px-4 py-2 text-center text-white md:mt-0">
                  Register
                </Link>
              </>
            )}
          </div>
        </nav>
      </header>

      <main className="flex-1">
        <Outlet />
      </main>

      <footer className="bg-gray-800 py-8 text-sm text-gray-300">
        <div className="mx-auto flex max-w-6xl flex-col gap-2 px-4 md:flex-row md:justify-between">
          <p>© {new Date().getFullYear()} {company.name}. All rights reserved.</p>
          <p>
            {company.phone} · {company.email}
            {/* Kept small in the footer: visitors do not need it, the admin knows where it is. */}
            {' · '}
            <Link to="/admin/login" className="text-gray-400 hover:text-white hover:underline">Admin Login</Link>
          </p>
        </div>
      </footer>
    </div>
  )
}
