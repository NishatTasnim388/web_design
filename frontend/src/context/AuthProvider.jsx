import { useEffect, useState } from 'react'
import api from '../services/api'
import { AuthContext } from './auth-context'

export default function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  // true while we check a saved token after the page loads
  const [loading, setLoading] = useState(Boolean(localStorage.getItem('token')))

  // When the page is reloaded the user object is lost, but the token is still
  // in localStorage. Ask the API who we are (GET /me) to get the user back.
  useEffect(() => {
    if (!localStorage.getItem('token')) return
    api.get('/me')
      .then((res) => setUser(res.data.user))
      .catch(() => localStorage.removeItem('token'))
      .finally(() => setLoading(false))
  }, [])

  // Save the token and the user after a successful login or register.
  function saveSession(data) {
    localStorage.setItem('token', data.token)
    setUser(data.user)
    return data.user
  }

  // adminOnly = true is used by the Admin Login page: the server then lets only the admin in.
  async function login(email, password, adminOnly) {
    let url = '/login'
    if (adminOnly) {
      url = '/admin/login'
    }
    const res = await api.post(url, { email, password })
    return saveSession(res.data)
  }

  async function register(form) {
    const res = await api.post('/register', form)
    return saveSession(res.data)
  }

  async function logout() {
    try {
      await api.post('/logout') // deletes the token on the server
    } finally {
      localStorage.removeItem('token')
      setUser(null)
    }
  }

  return (
    <AuthContext.Provider value={{ user, loading, login, register, logout }}>
      {children}
    </AuthContext.Provider>
  )
}
