import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import FormInput from '../../components/FormInput'
import useAuth from '../../hooks/useAuth'
import { fieldErrors } from '../../services/api'

const empty = { name: '', email: '', phone: '', password: '', password_confirmation: '' }

// Same rules as RegisterRequest.php on the server, so the user sees mistakes at once.
function validate(f) {
  const e = {}
  if (!f.name.trim()) e.name = 'Enter your name.'
  if (!/^\S+@\S+\.\S+$/.test(f.email)) e.email = 'Enter a valid email address.'
  if (!/^01[3-9]\d{8}$/.test(f.phone)) e.phone = 'Enter a valid mobile number, for example 01712345678.'
  if (f.password.length < 8 || !/[a-zA-Z]/.test(f.password) || !/\d/.test(f.password))
    e.password = 'At least 8 characters, with letters and numbers.'
  if (f.password !== f.password_confirmation) e.password_confirmation = 'The two passwords do not match.'
  return e
}

export default function Register() {
  const { register } = useAuth()
  const navigate = useNavigate()

  const [form, setForm] = useState(empty)
  const [errors, setErrors] = useState({})
  const [submitting, setSubmitting] = useState(false)

  const handleChange = (e) => setForm({ ...form, [e.target.name]: e.target.value })

  async function handleSubmit(e) {
    e.preventDefault()
    const errs = validate(form)
    setErrors(errs)
    if (Object.keys(errs).length) return

    setSubmitting(true)
    try {
      await register(form) // the new account is logged in straight away
      navigate('/customer', { replace: true }) // a new account is always a customer
    } catch (error) {
      setErrors(error.response ? fieldErrors(error) : { email: 'Cannot reach the server. Is the backend running?' })
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <div className="flex min-h-screen items-center justify-center bg-gray-50 px-4 py-8">
      <form onSubmit={handleSubmit} noValidate className="w-full max-w-md rounded-lg bg-white p-8 shadow">
        <h1 className="mb-6 text-2xl font-bold text-gray-800">Create an account</h1>

        <FormInput label="Full name" name="name" value={form.name} onChange={handleChange} error={errors.name} />
        <FormInput label="Email" name="email" type="email" value={form.email} onChange={handleChange} error={errors.email} />
        <FormInput label="Phone" name="phone" value={form.phone} onChange={handleChange} error={errors.phone}
          placeholder="01712345678" />
        <FormInput label="Password" name="password" type="password" value={form.password}
          onChange={handleChange} error={errors.password} autoComplete="new-password" />
        <FormInput label="Confirm password" name="password_confirmation" type="password"
          value={form.password_confirmation} onChange={handleChange} error={errors.password_confirmation}
          autoComplete="new-password" />

        <button type="submit" disabled={submitting}
          className="w-full rounded-md bg-blue-600 py-2 font-semibold text-white hover:bg-blue-700 disabled:opacity-60">
          {submitting ? 'Creating account...' : 'Register'}
        </button>

        <p className="mt-4 text-center text-sm text-gray-600">
          Already have an account? <Link to="/login" className="text-blue-600 hover:underline">Login</Link>
        </p>
      </form>
    </div>
  )
}
