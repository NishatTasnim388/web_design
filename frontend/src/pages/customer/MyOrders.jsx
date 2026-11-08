import { useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import Button from '../../components/Button'
import Card from '../../components/Card'
import LoadState from '../../components/LoadState'
import StatusBadge from '../../components/StatusBadge'
import useFetch from '../../hooks/useFetch'
import api from '../../services/api'
import { ORDER_STATUS, formatMoney } from '../../utils/orderStatus'

// My Orders page: /customer/orders (requirement 6.8).
// GET /api/customer/orders returns only this customer's orders; the server decides that, not the browser.
export default function MyOrders() {
  const { data: orders, setData: setOrders, loading, error } = useFetch('/customer/orders')

  // After accept/decline the server sends back the changed order: swap it into the list.
  function replaceOrder(changed) {
    setOrders(orders.map((o) => (o.id === changed.id ? changed : o)))
  }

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

      <LoadState loading={loading} error={error} empty={orders?.length === 0} emptyText="You have not placed any orders yet.">
        <div className="space-y-4">
          {orders?.map((order) => <OrderRow key={order.id} order={order} onChange={replaceOrder} />)}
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

  const order = searchParams.get('order')
  return (
    <div className={`mb-4 flex items-start justify-between gap-3 rounded-md p-4 text-sm ${message[0]}`}>
      <p>{order && <strong>Order #{order}: </strong>}{message[1]}</p>
      {/* Removing ?payment=... from the address hides the message. */}
      <button onClick={() => setSearchParams({})} className="font-semibold" aria-label="Close">✕</button>
    </div>
  )
}

// One order as a card. Small component kept in the same file because only this page uses it.
function OrderRow({ order, onChange }) {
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
      <dl className="mt-4 grid gap-3 text-sm sm:grid-cols-3">
        <Info label="Your budget idea" value={order.budget_idea ?? '-'} />
        <Info label="Price" value={order.price ? formatMoney(order.price) : 'Not set yet'} />
        <Info label="Deadline" value={order.deadline ?? 'Not set yet'} />
      </dl>

      <p className="mt-4 rounded-md bg-gray-50 p-3 text-sm text-gray-700">
        {ORDER_STATUS[order.status]?.next}
        {order.rejection_reason && <span className="block mt-1 text-red-700">Reason: {order.rejection_reason}</span>}
      </p>

      {/* Only an Offered order can be answered (same rule as the server). */}
      {order.status === 'Offered' && <OfferAnswer order={order} onChange={onChange} />}
      {order.status === 'Accepted' && <PayAdvance order={order} />}
    </Card>
  )
}

// The offer box: payment split + "Accept offer" / "Decline" (requirement 6.3, business rule 8.1).
function OfferAnswer({ order, onChange }) {
  const [sending, setSending] = useState(false)
  const [error, setError] = useState('')

  async function answer(action) {
    // Declining cancels the order for good, so ask first.
    if (action === 'decline' && !window.confirm('Decline this offer? The order will be cancelled.')) return

    setSending(true)
    setError('')
    try {
      const res = await api.post(`/customer/orders/${order.id}/${action}`)
      onChange(res.data.data)
    } catch (err) {
      setError(err.response?.data?.message ?? 'Something went wrong. Please try again.')
      setSending(false)
    }
  }

  return (
    <div className="mt-4 rounded-md border border-blue-200 bg-blue-50 p-4 text-sm">
      <p className="text-gray-700">
        If you accept, you pay <strong>{formatMoney(order.advance_amount)}</strong> (30%) now to start the work,
        and <strong>{formatMoney(order.final_amount)}</strong> (70%) after you approve the preview.
      </p>
      {error && <p className="mt-2 text-red-700">{error}</p>}
      <div className="mt-3 flex flex-wrap gap-3">
        <Button onClick={() => answer('accept')} disabled={sending}>{sending ? 'Please wait...' : 'Accept offer'}</Button>
        <Button variant="secondary" onClick={() => answer('decline')} disabled={sending}>Decline</Button>
      </div>
    </div>
  )
}

function Info({ label, value }) {
  return (
    <div>
      <dt className="text-gray-500">{label}</dt>
      <dd className="font-medium text-gray-800">{value}</dd>
    </div>
  )
}

// "Pay advance" (requirement 6.4): the server creates the payment and answers with the SSLCOMMERZ page URL.
// We leave our app and go there; SSLCOMMERZ sends the customer back to this page afterwards.
function PayAdvance({ order }) {
  const [sending, setSending] = useState(false)
  const [error, setError] = useState('')

  async function pay() {
    setSending(true)
    setError('')
    try {
      const res = await api.post(`/customer/orders/${order.id}/pay-advance`)
      window.location.href = res.data.payment_url // a full page change to the payment gateway
    } catch (err) {
      setError(err.response?.data?.message ?? 'Could not start the payment. Please try again.')
      setSending(false)
    }
  }

  return (
    <div className="mt-4 rounded-md border border-indigo-200 bg-indigo-50 p-4 text-sm">
      <p className="text-gray-700">
        Advance payment (30%): <strong>{formatMoney(order.advance_amount)}</strong>. You can pay by card, bKash, Nagad or
        internet banking on the secure SSLCOMMERZ page.
      </p>
      {error && <p className="mt-2 text-red-700">{error}</p>}
      <Button onClick={pay} disabled={sending} className="mt-3">
        {sending ? 'Opening payment page...' : `Pay ${formatMoney(order.advance_amount)}`}
      </Button>
    </div>
  )
}
