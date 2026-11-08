import { createContext } from 'react'

// Holds the logged-in user and the login / register / logout functions.
// Any page can read it with the useAuth() hook.
export const AuthContext = createContext(null)
