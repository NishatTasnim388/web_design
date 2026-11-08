import { Link, useSearchParams } from 'react-router-dom'
import Card from '../../components/Card'
import LoadState from '../../components/LoadState'
import StatusBadge from '../../components/StatusBadge'
import useFetch from '../../hooks/useFetch'
import { ORDER_STATUS, formatMoney } from '../../utils/orderStatus'

// Admin Orders page: /admin/orders (requirement 6.3).
// The status filter lives in the address (?status=Pending), so a refresh or a shared link keeps it.
export default function AdminOrders() {
  const [searchParams, setSearchParams] = useSearchParams()
  const status = searchParams.get('status') ?? ''

  // When the filter changes, the URL changes, so useFetch loads the list again by itself.
  const url = status ? `/admin/orders?status=${encodeURIComponent(status)}` : '/admin/orders'
  const { data: orders, loading, error } = useFetch(url)

  function changeFilter(e) {
    setSearchParams(e.target.value ? { status: e.target.value } : {})
  }

  return (
    <div>
      <div className="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">Orders</h1>
          <p className="text-gray-600">Review new orders and follow every order's progress.</p>
        </div>
        <label className="text-sm text-gray-700">
          Status{' '}
          <select value={status} onChange={changeFilter} className="ml-1 rounded-md border border-gray-300 bg-white px-3 py-2">
            <option value="">All orders</option>
            {Object.keys(ORDER_STATUS).map((s) => <option key={s} value={s}>{s}</option>)}
          </select>
        </label>
      </div>

      <LoadState loading={loading} error={error} empty={orders?.length === 0} emptyText="No orders found.">
        <Card className="overflow-x-auto p-0">
          {/* overflow-x-auto: on a phone the table scrolls sideways inside the card, not the whole page */}
          <table className="w-full min-w-[640px] text-left text-sm">
            <thead className="border-b bg-gray-50 text-gray-600">
              <tr>
                <th className="px-4 py-3">Order</th>
                <th className="px-4 py-3">Customer</th>
                <th className="px-4 py-3">Service</th>
                <th className="px-4 py-3">Price</th>
                <th className="px-4 py-3">Status</th>
                <th className="px-4 py-3"></th>
              </tr>
            </thead>
            <tbody>
              {orders?.map((o) => (
                <tr key={o.id} className="border-b last:border-0 hover:bg-gray-50">
                  <td className="px-4 py-3">#{o.id}<span className="block text-xs text-gray-500">{o.created_at}</span></td>
                  <td className="px-4 py-3">{o.customer}</td>
                  <td className="px-4 py-3">{o.service}</td>
                  <td className="px-4 py-3">{o.price ? formatMoney(o.price) : '-'}</td>
                  <td className="px-4 py-3"><StatusBadge status={o.status} /></td>
                  <td className="px-4 py-3 text-right">
                    <Link to={`/admin/orders/${o.id}`} className="font-semibold text-blue-600 hover:underline">
                      {o.status === 'Pending' ? 'Review' : 'View'}
                    </Link>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </Card>
      </LoadState>
    </div>
  )
}
