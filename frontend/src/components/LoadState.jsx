// Shows "Loading...", an error, or an "empty" message; otherwise shows the children.
export default function LoadState({ loading, error, empty, emptyText = 'Nothing to show yet.', children }) {
  if (loading) return <p className="py-8 text-center text-gray-500">Loading...</p>
  if (error) return <p className="py-8 text-center text-red-600">{error}</p>
  if (empty) return <p className="py-8 text-center text-gray-500">{emptyText}</p>
  return children
}
