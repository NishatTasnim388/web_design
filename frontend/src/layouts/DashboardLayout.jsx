import { useState } from 'react'
import { NavLink, Outlet, useNavigate } from 'react-router-dom'
import useAuth from '../hooks/useAuth'
import { roleLabel } from '../utils/roles'

// Sidebar menu for each role (same as the wireframes).
// Pages that are not built yet are added to App.jsx in later features.
const MENU = {
  customer: [
    { to: '/customer', label: 'Dashboard' },
    { to: '/customer/orders/new', label: 'Place Order' },
    { to: '/customer/orders', label: 'My Orders' },
    { to: '/customer/profile', label: 'Profile' },
  ],
  admin: [
    { to: '/admin', label: 'Dashboard' },
    { to: '/admin/orders', label: 'Orders' },
    { to: '/admin/team', label: 'Team' },
    { to: '/admin/projects', label: 'Projects' },
  ],
  team_member: [
    { to: '/team', label: 'My Tasks' },
  ],
}

// One layout for the three logged-in areas: sidebar + top bar + page.
// The menu changes with the user's role.
export default function DashboardLayout() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()
  const [open, setOpen] = useState(false) // sidebar on mobile

  async function handleLogout() {
    await logout()
    navigate('/login')
  }

  const linkClass = ({ isActive }) =>
    `block rounded-md px-4 py-2 ${isActive ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-700'}`

  return (
    <div className="flex min-h-screen bg-gray-100">
      {/* Sidebar: always visible on desktop (md:block), slides in on mobile */}
      <aside className={`${open ? 'block' : 'hidden'} fixed inset-y-0 left-0 z-20 w-60 bg-gray-800 p-4 md:static md:block`}>
        <p className="mb-6 text-lg font-bold text-white">WebDesign Co.</p>
        <nav className="space-y-1">
          {MENU[user.role].map((item) => (
            // "end" makes /admin active only on /admin itself, not on /admin/orders
            <NavLink key={item.to} to={item.to} end className={linkClass} onClick={() => setOpen(false)}>
              {item.label}
            </NavLink>
          ))}
        </nav>
      </aside>

      {/* min-w-0: lets this column shrink on a phone, so a wide table scrolls inside its card */}
      <div className="flex min-w-0 flex-1 flex-col">
        <header className="flex items-center justify-between bg-white px-4 py-3 shadow-sm">
          <button className="rounded-md border px-3 py-1 md:hidden" onClick={() => setOpen(!open)}>
            Menu
          </button>
          <p className="text-sm text-gray-600">
            {user.name} <span className="rounded bg-gray-200 px-2 py-0.5 text-xs">{roleLabel(user.role)}</span>
          </p>
          <button onClick={handleLogout} className="rounded-md bg-gray-800 px-4 py-1.5 text-sm text-white hover:bg-gray-900">
            Logout
          </button>
        </header>

        <main className="flex-1 p-6">
          <Outlet />
        </main>
      </div>
    </div>
  )
}
