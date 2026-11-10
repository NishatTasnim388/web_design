import { useState } from 'react'
import api from '../../services/api'
import { formatMoney } from '../../utils/orderStatus'
import Button from '../Button'

// The offer box: payment split + "Accept offer" / "Decline" (requirement 6.3, business rule 8.1).
// onChange(updatedOrder) is called with the order the server sends back.
export default function OfferAnswer({ order, onChange }) {
  const [sending, setSending] = useState(false)
  const [error, setError] = useState('')

  async function answer(action) {
    // Declining cancels the order for good, so ask first.
    if (action === 'decline') {
      const sure = window.confirm('Decline this offer? The order will be cancelled.')
      if (!sure) return
    }

    setSending(true)
    setError('')
    try {
      const res = await api.post(`/customer/orders/${order.id}/${action}`)
      onChange(res.data.data)
    } catch (err) {
      setError(err.response?.data?.message || 'Something went wrong. Please try again.')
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
        <Button onClick={() => answer('accept')} disabled={sending}>
          {sending ? 'Please wait...' : 'Accept offer'}
        </Button>
        <Button variant="secondary" onClick={() => answer('decline')} disabled={sending}>
          Decline
        </Button>
      </div>
    </div>
  )
}
