import { useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import Button from '../../components/Button'
import Card from '../../components/Card'
import FormInput from '../../components/FormInput'
import FormTextarea from '../../components/FormTextarea'
import LoadState from '../../components/LoadState'
import StatusBadge from '../../components/StatusBadge'
import useFetch from '../../hooks/useFetch'
import api, { fieldErrors } from '../../services/api'
import { formatMoney } from '../../utils/orderStatus'

// One order for the admin: /admin/orders/:id
// A Pending order shows the review forms (approve with price + deadline, or reject with a reason).
export default function AdminOrderDetail() {
  const { id } = useParams() // ":id" from the address
  const { data: order, setData: setOrder, loading, error } = useFetch(`/admin/orders/${id}`)
  const [notice, setNotice] = useState('')

  // After approve/reject the server sends back the updated order: show it at once, no reload.
  function handleReviewed(res) {
    setOrder(res.data.data)
    setNotice(res.data.message)
  }

  return (
    <div className="mx-auto max-w-3xl">
      <Link to="/admin/orders" className="text-sm text-blue-600 hover:underline">← All orders</Link>

      <LoadState loading={loading} error={error && 'Order not found.'}>
        {order && (
          <>
            <div className="my-4 flex flex-wrap items-center justify-between gap-2">
              <h1 className="text-2xl font-bold text-gray-800">Order #{order.id}</h1>
              <StatusBadge status={order.status} />
            </div>

            {notice && <p className="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-800">{notice}</p>}

            <Card className="mb-6">
              <dl className="grid gap-4 sm:grid-cols-2">
                <Info label="Service" value={order.service} />
                <Info label="Placed on" value={order.created_at} />
                <Info label="Customer" value={order.customer.name} />
                <Info label="Contact" value={`${order.customer.email} · ${order.customer.phone}`} />
                <Info label="Budget idea" value={order.budget_idea ?? '-'} />
                {order.price && <Info label="Price / Deadline" value={`${formatMoney(order.price)} · ${order.deadline}`} />}
              </dl>
              <Section title="Requirements" text={order.requirements} />
              {order.reference_links && <Section title="Reference links" text={order.reference_links} />}
              {order.rejection_reason && <Section title="Rejection reason" text={order.rejection_reason} />}
            </Card>

            {/* The review forms appear only while the order is Pending (same rule as the server). */}
            {order.status === 'Pending' && <ReviewForms orderId={order.id} onDone={handleReviewed} />}
          </>
        )}
      </LoadState>
    </div>
  )
}

function ReviewForms({ orderId, onDone }) {
  const [mode, setMode] = useState('approve') // which form is open: 'approve' or 'reject'
  const [form, setForm] = useState({ price: '', deadline: '', rejection_reason: '' })
  const [errors, setErrors] = useState({})
  const [sending, setSending] = useState(false)

  const handleChange = (e) => {
    setForm({ ...form, [e.target.name]: e.target.value })
    setErrors({ ...errors, [e.target.name]: undefined })
  }

  // Tomorrow, as YYYY-MM-DD: the earliest deadline the date picker allows.
  const tomorrow = new Date(Date.now() + 86400000).toISOString().slice(0, 10)

  async function submit(e) {
    e.preventDefault()
    const body = mode === 'approve'
      ? { price: form.price, deadline: form.deadline }
      : { rejection_reason: form.rejection_reason }

    setSending(true)
    try {
      onDone(await api.post(`/admin/orders/${orderId}/${mode}`, body))
    } catch (err) {
      const status = err.response?.status
      // 422 with field errors = form mistakes; 422 without = e.g. "already reviewed".
      setErrors(status === 422 && err.response.data.errors
        ? fieldErrors(err)
        : { general: err.response?.data?.message ?? 'Something went wrong. Please try again.' })
    } finally {
      setSending(false)
    }
  }

  const price = Number(form.price)

  return (
    <Card>
      <h2 className="mb-4 text-lg font-semibold text-gray-800">Review this order</h2>

      {/* Two tabs: approve or reject */}
      <div className="mb-5 flex gap-2">
        <Button variant={mode === 'approve' ? 'primary' : 'secondary'} onClick={() => setMode('approve')}>Approve</Button>
        <Button variant={mode === 'reject' ? 'dark' : 'secondary'} onClick={() => setMode('reject')}>Reject</Button>
      </div>

      <form onSubmit={submit} noValidate>
        {errors.general && <p className="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700">{errors.general}</p>}

        {mode === 'approve' ? (
          <>
            <div className="grid gap-x-4 sm:grid-cols-2">
              <FormInput label="Price (BDT)" name="price" type="number" min="1" value={form.price} onChange={handleChange} error={errors.price} />
              <FormInput label="Deadline" name="deadline" type="date" min={tomorrow} value={form.deadline} onChange={handleChange} error={errors.deadline} />
            </div>
            {/* Shows the customer's two payments while the admin types the price. */}
            {price > 0 && (
              <p className="mb-4 text-sm text-gray-600">
                Customer pays {formatMoney(Math.round(price * 0.3))} advance (30%) and {formatMoney(price - Math.round(price * 0.3))} at the end (70%).
              </p>
            )}
            <Button type="submit" disabled={sending}>{sending ? 'Sending...' : 'Send offer to customer'}</Button>
          </>
        ) : (
          <>
            <FormTextarea label="Reason for rejection" name="rejection_reason" hint="The customer will see this message."
              value={form.rejection_reason} onChange={handleChange} error={errors.rejection_reason} />
            <Button type="submit" variant="dark" disabled={sending}>{sending ? 'Rejecting...' : 'Reject order'}</Button>
          </>
        )}
      </form>
    </Card>
  )
}

function Info({ label, value }) {
  return (
    <div>
      <dt className="text-sm text-gray-500">{label}</dt>
      <dd className="font-medium text-gray-800">{value}</dd>
    </div>
  )
}

// whitespace-pre-line keeps the customer's line breaks.
function Section({ title, text }) {
  return (
    <div className="mt-5">
      <h3 className="mb-1 text-sm text-gray-500">{title}</h3>
      <p className="whitespace-pre-line text-gray-800">{text}</p>
    </div>
  )
}
