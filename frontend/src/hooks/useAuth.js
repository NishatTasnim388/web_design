import { useContext } from 'react'
import { AuthContext } from '../context/auth-context'

// Short way for any component to get { user, loading, login, register, logout }.
export default function useAuth() {
  return useContext(AuthContext)
}
