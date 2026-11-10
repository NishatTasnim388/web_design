import { Link, useSearchParams } from 'react-router-dom'
import Button from '../../components/Button'
import Card from '../../components/Card'
import InfoItem from '../../components/InfoItem'
import LoadState from '../../components/LoadState'
import StatusBadge from '../../components/StatusBadge'
import useFetch from '../../hooks/useFetch'
import { ORDER_STATUS, formatMoney } from '../../utils/orderStatus'

// My Orders page: /customer/orders (requirement 6.8).
// A short card for each order; "View details" opens the Order Detail page,
// where the customer accepts an offer or pays.
export default function MyOrders() {
  const { data: orders, loading, error } = useFetch('/customer/orders')

  return (
    <div>
      <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">My Orders</h1>
          <p className="text-gray-600">Follow each website order from request to delivery.</p>
        </div>
        <Button to="/customer/orders/new">Place a new order</Button>
      </div>

      <PaymentResult />

      <LoadState loading={loading} error={error} empty={orders && orders.length === 0} emptyText="You have not placed any orders yet.">
        <div className="space-y-4">
          {orders && orders.map((order) => <OrderCard key={order.id} order={order} />)}
        </div>
      </LoadState>
    </div>
  )
}

// After the payment page, the server sends the customer back to /customer/orders?payment=success|failed|cancelled
const PAYMENT_MESSAGES = {
  success: ['bg-green-50 text-green-800', 'Payment successful. Thank you! Our team will start working on your website.'],
  failed: ['bg-red-50 text-red-700', 'The payment did not go through. No money was taken; you can try again.'],
  cancelled: ['bg-yellow-50 text-yellow-800', 'You cancelled the payment. You can pay whenever you are ready.'],
}

function PaymentResult() {
  const [searchParams, setSearchParams] = useSearchParams()
  const message = PAYMENT_MESSAGES[searchParams.get('payment')]
  if (!message) return null

  const orderId = searchParams.get('order')
  return (
    <div className={`mb-4 flex items-start justify-between gap-3 rounded-md p-4 text-sm ${message[0]}`}>
      <p>
        {orderId && <strong>Order #{orderId}: </strong>}
        {message[1]}
      </p>
      {/* Removing ?payment=... from the address hides the message. */}
      <button onClick={() => setSearchParams({})} className="font-semibold" aria-label="Close">✕</button>
    </div>
  )
}

// One order as a short card.
function OrderCard({ order }) {
  // Highlight the orders where the customer has to do something.
  const needsAction = order.status === 'Offered' || order.status === 'Accepted'

  return (
    <Card>
      <div className="flex flex-wrap items-start justify-between gap-2">
        <div>
          <p className="text-sm text-gray-500">Order #{order.id} · placed {order.created_at}</p>
          <h2 className="text-lg font-semibold text-gray-800">{order.service}</h2>
        </div>
        <StatusBadge status={order.status} />
      </div>

      {/* Price and deadline appear only after the admin sends an offer. */}
      <dl className="mt-4 grid gap-3 sm:grid-cols-3">
        <InfoItem label="Your budget idea" value={order.budget_idea || '-'} />
        <InfoItem label="Price" value={order.price ? formatMoney(order.price) : 'Not set yet'} />
        <InfoItem label="Deadline" value={order.deadline || 'Not set yet'} />
      </dl>

      <div className="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-md bg-gray-50 p-3 text-sm">
        <p className={needsAction ? 'font-semibold text-blue-700' : 'text-gray-700'}>{ORDER_STATUS[order.status].next}</p>
        <Link to={`/customer/orders/${order.id}`} className="font-semibold text-blue-600 hover:underline">
          View details →
        </Link>
      </div>
    </Card>
  )
}
