import { Navigate, Outlet, useLocation } from 'react-router-dom'
import useAuth from '../hooks/useAuth'
import { homePathFor } from '../utils/roles'

/**
 * Guards a group of pages.
 *  - Not logged in          -> sent to /login (and brought back here after login)
 *  - Logged in, wrong role  -> sent to their own home page
 *  - Allowed                -> the page is shown (<Outlet /> = the child route)
 *
 * Usage in App.jsx:  <Route element={<ProtectedRoute roles={['admin']} />}> ...admin pages... </Route>
 *
 * Note: this only hides pages in the browser. The real protection is on the server
 * (auth:sanctum + role middleware), because browser code can be changed by anyone.
 */
export default function ProtectedRoute({ roles }) {
  const { user, loading } = useAuth()
  const location = useLocation()

  // Still checking the saved token with GET /me: wait instead of redirecting too early.
  if (loading) return <p className="p-8 text-gray-500">Loading...</p>

  // Not logged in: admin pages go to the Admin Login page, all other pages to the normal Login page.
  // "from" keeps the full address, e.g. /customer/orders/new?service=2, so the chosen service is not lost.
  if (!user) {
    let loginPage = '/login'
    if (location.pathname.startsWith('/admin')) {
      loginPage = '/admin/login'
    }
    return <Navigate to={loginPage} replace state={{ from: location.pathname + location.search }} />
  }

  if (roles && !roles.includes(user.role)) return <Navigate to={homePathFor(user)} replace />

  return <Outlet />
}
