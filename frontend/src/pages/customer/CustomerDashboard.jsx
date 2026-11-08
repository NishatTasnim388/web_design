import { Link } from 'react-router-dom'
import useAuth from '../../hooks/useAuth'

// Customer home. Order counts and the order list are added in the Order feature.
export default function CustomerDashboard() {
  const { user } = useAuth()

  return (
    <div>
      <h1 className="mb-1 text-2xl font-bold text-gray-800">Welcome, {user.name}</h1>
      <p className="mb-6 text-gray-600">Here you can place an order and follow your website project.</p>
      <Link to="/customer/orders/new" className="inline-block rounded-md bg-blue-600 px-5 py-2 font-semibold text-white hover:bg-blue-700">
        Place a new order
      </Link>
    </div>
  )
}
