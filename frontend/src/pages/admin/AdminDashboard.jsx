import useAuth from '../../hooks/useAuth'

// Admin home. The counts are filled with real numbers in later features.
const cards = ['New orders', 'Active projects', 'Payments', 'Tasks to review']

export default function AdminDashboard() {
  const { user } = useAuth()

  return (
    <div>
      <h1 className="mb-1 text-2xl font-bold text-gray-800">Admin Dashboard</h1>
      <p className="mb-6 text-gray-600">Logged in as {user.name}.</p>
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {cards.map((c) => (
          <div key={c} className="rounded-lg bg-white p-5 shadow-sm">
            <p className="text-sm text-gray-500">{c}</p>
            <p className="mt-1 text-3xl font-bold text-gray-800">–</p>
          </div>
        ))}
      </div>
    </div>
  )
}
