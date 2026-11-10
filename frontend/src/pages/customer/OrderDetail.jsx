import { Link, useParams } from 'react-router-dom'
import Card from '../../components/Card'
import InfoItem from '../../components/InfoItem'
import LoadState from '../../components/LoadState'
import OfferAnswer from '../../components/orders/OfferAnswer'
import PayAdvance from '../../components/orders/PayAdvance'
import StatusBadge from '../../components/StatusBadge'
import useFetch from '../../hooks/useFetch'
import { ORDER_STATUS, formatMoney } from '../../utils/orderStatus'

// Order Detail page for the customer: /customer/orders/:id (plan Day 17).
// Shows everything about one order, what to do next, and the payment history.
export default function OrderDetail() {
  const { id } = useParams() // the ":id" part of the address
  const { data: order, setData: setOrder, loading, error } = useFetch(`/customer/orders/${id}`)

  return (
    <div className="mx-auto max-w-3xl">
      <Link to="/customer/orders" className="text-sm text-blue-600 hover:underline">← My orders</Link>

      <LoadState loading={loading} error={error ? 'Order not found.' : null}>
        {order && (
          <>
            {/* 1. Title and status */}
            <div className="my-4 flex flex-wrap items-center justify-between gap-2">
              <h1 className="text-2xl font-bold text-gray-800">Order #{order.id}</h1>
              <StatusBadge status={order.status} />
            </div>

            {/* 2. What happens next, plus the action for this status */}
            <Card className="mb-6">
              <h2 className="mb-2 font-semibold text-gray-800">What happens next</h2>
              <p className="text-sm text-gray-700">{ORDER_STATUS[order.status].next}</p>
              {order.rejection_reason && <p className="mt-2 text-sm text-red-700">Reason: {order.rejection_reason}</p>}

              {order.status === 'Offered' && <OfferAnswer order={order} onChange={setOrder} />}
              {order.status === 'Accepted' && <PayAdvance order={order} />}
            </Card>

            {/* 3. Order details */}
            <Card className="mb-6">
              <dl className="grid gap-4 sm:grid-cols-2">
                <InfoItem label="Service" value={order.service} />
                <InfoItem label="Placed on" value={order.created_at} />
                <InfoItem label="Your budget idea" value={order.budget_idea || '-'} />
                <InfoItem label="Price" value={order.price ? formatMoney(order.price) : 'Not set yet'} />
                <InfoItem label="Deadline" value={order.deadline || 'Not set yet'} />
              </dl>
              <TextBlock title="Your requirements" text={order.requirements} />
              {order.reference_links && <TextBlock title="Reference links" text={order.reference_links} />}
            </Card>

            {/* 4. Payment history */}
            <Card>
              <h2 className="mb-3 font-semibold text-gray-800">Payments</h2>
              {order.payments.length === 0 && <p className="text-sm text-gray-500">No payments yet.</p>}
              {order.payments.length > 0 && <PaymentTable payments={order.payments} />}
            </Card>
          </>
        )}
      </LoadState>
    </div>
  )
}

// A titled block of the customer's own text. whitespace-pre-line keeps their line breaks.
function TextBlock({ title, text }) {
  return (
    <div className="mt-5">
      <h3 className="mb-1 text-sm text-gray-500">{title}</h3>
      <p className="whitespace-pre-line text-gray-800">{text}</p>
    </div>
  )
}

const PAYMENT_COLORS = {
  Paid: 'text-green-700',
  Pending: 'text-yellow-700',
  Failed: 'text-red-700',
}

function PaymentTable({ payments }) {
  return (
    <div className="overflow-x-auto">
      <table className="w-full min-w-[480px] text-left text-sm">
        <thead className="border-b text-gray-600">
          <tr>
            <th className="py-2">Date</th>
            <th className="py-2">Type</th>
            <th className="py-2">Amount</th>
            <th className="py-2">Status</th>
            <th className="py-2">Transaction</th>
          </tr>
        </thead>
        <tbody>
          {payments.map((p) => (
            <tr key={p.transaction_id} className="border-b last:border-0">
              <td className="py-2">{p.date}</td>
              <td className="py-2 capitalize">{p.type}</td>
              <td className="py-2">{formatMoney(p.amount)}</td>
              <td className={`py-2 font-semibold ${PAYMENT_COLORS[p.status]}`}>{p.status}</td>
              <td className="py-2 text-xs text-gray-500">{p.transaction_id}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}
