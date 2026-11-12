import { useState } from 'react'
import { Link, Navigate, useLocation } from 'react-router-dom'
import FormInput from '../../components/FormInput'
import useAuth from '../../hooks/useAuth'
import { fieldErrors } from '../../services/api'
import { homePathFor } from '../../utils/roles'

// One page for two logins:
//   /login        <Login />            everyone (customer, admin, team member)
//   /admin/login  <Login adminOnly />  the Admin Login page: only the admin can get in
export default function Login({ adminOnly = false }) {
  const { user, login } = useAuth()
  const location = useLocation()

  const [form, setForm] = useState({ email: '', password: '' })
  const [errors, setErrors] = useState({})
  const [submitting, setSubmitting] = useState(false)

  // One handler for all inputs: uses the input's name to update the right field.
  const handleChange = (e) => setForm({ ...form, [e.target.name]: e.target.value })

  // Logged in (just now, or already before opening this page)? Leave the login page:
  // go back to the page the user tried to open (saved by ProtectedRoute),
  // otherwise to the home page of their role: customer, admin or team member.
  if (user) return <Navigate to={location.state?.from ?? homePathFor(user)} replace />

  async function handleSubmit(e) {
    e.preventDefault() // stop the browser from reloading the page

    // Quick check in the browser; the server checks again (it is the real check).
    const errs = {}
    if (!form.email) errs.email = 'Enter your email.'
    if (!form.password) errs.password = 'Enter your password.'
    setErrors(errs)
    if (Object.keys(errs).length) return

    setSubmitting(true)
    try {
      // On success the user is saved in AuthProvider; this page then re-renders
      // and the "if (user)" check above sends the user to the right page.
      await login(form.email, form.password, adminOnly)
    } catch (error) {
      setErrors(fieldErrors(error))
      if (!error.response) setErrors({ email: 'Cannot reach the server. Is the backend running?' })
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <div className="flex min-h-screen items-center justify-center bg-gray-50 px-4">
      <form onSubmit={handleSubmit} noValidate className="w-full max-w-md rounded-lg bg-white p-8 shadow">
        <h1 className="mb-1 text-2xl font-bold text-gray-800">{adminOnly ? 'Admin Login' : 'Login'}</h1>
        <p className="mb-6 text-sm text-gray-500">
          {adminOnly ? 'For the company admin only.' : 'For customers and team members.'}
        </p>

        <FormInput label="Email" name="email" type="email" value={form.email}
          onChange={handleChange} error={errors.email} autoComplete="email" />
        <FormInput label="Password" name="password" type="password" value={form.password}
          onChange={handleChange} error={errors.password} autoComplete="current-password" />

        <button type="submit" disabled={submitting}
          className="w-full rounded-md bg-blue-600 py-2 font-semibold text-white hover:bg-blue-700 disabled:opacity-60">
          {submitting ? 'Logging in...' : 'Login'}
        </button>

        {/* The admin account is made by the company, so the Admin Login page has no Register link. */}
        {adminOnly ? (
          <p className="mt-4 text-center text-sm text-gray-600">
            Not the admin? <Link to="/login" className="text-blue-600 hover:underline">Go to the normal Login</Link>
          </p>
        ) : (
          <p className="mt-4 text-center text-sm text-gray-600">
            No account? <Link to="/register" className="text-blue-600 hover:underline">Register</Link>
          </p>
        )}
        <p className="mt-2 text-center text-sm">
          <Link to="/" className="text-gray-500 hover:underline">← Back to home</Link>
        </p>
      </form>
    </div>
  )
}
