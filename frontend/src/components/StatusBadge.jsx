import { ORDER_STATUS } from '../utils/orderStatus'

// A small coloured label for an order status, e.g. "Pending". Admin pages will reuse it.
export default function StatusBadge({ status }) {
  const color = ORDER_STATUS[status]?.color ?? 'bg-gray-100 text-gray-700'
  return <span className={`inline-block rounded-full px-3 py-1 text-xs font-semibold ${color}`}>{status}</span>
}
