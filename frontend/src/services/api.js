import axios from 'axios'

// One Axios instance for the whole app. The base URL comes from the .env file,
// so every call is written short, for example api.post('/login', data).
const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  headers: { Accept: 'application/json' },
})

// Before every request: if we have a token, send it in the Authorization header.
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

// After every response: 401 means the token is missing or expired, so forget it.
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) localStorage.removeItem('token')
    return Promise.reject(error)
  },
)

// Laravel sends validation errors as { errors: { email: ['message'] } }.
// This turns them into { email: 'message' } so each input can show its own error.
export function fieldErrors(error) {
  const errors = error.response?.data?.errors ?? {}
  return Object.fromEntries(Object.entries(errors).map(([field, list]) => [field, list[0]]))
}

export default api
