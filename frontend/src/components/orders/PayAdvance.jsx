import { useState } from 'react'
import api from '../../services/api'
import { formatMoney } from '../../utils/orderStatus'
import Button from '../Button'

// "Pay advance" (requirement 6.4): the server creates the payment and answers with the SSLCOMMERZ page URL.
// We leave our app and go there; SSLCOMMERZ sends the customer back to My Orders afterwards.
export default function PayAdvance({ order }) {
  const [sending, setSending] = useState(false)
  const [error, setError] = useState('')

  async function pay() {
    setSending(true)
    setError('')
    try {
      const res = await api.post(`/customer/orders/${order.id}/pay-advance`)
      window.location.href = res.data.payment_url // a full page change to the payment gateway
    } catch (err) {
      setError(err.response?.data?.message || 'Could not start the payment. Please try again.')
      setSending(false)
    }
  }

  return (
    <div className="mt-4 rounded-md border border-indigo-200 bg-indigo-50 p-4 text-sm">
      <p className="text-gray-700">
        Advance payment (30%): <strong>{formatMoney(order.advance_amount)}</strong>. You can pay by card, bKash,
        Nagad or internet banking on the secure SSLCOMMERZ page.
      </p>
      {error && <p className="mt-2 text-red-700">{error}</p>}
      <Button onClick={pay} disabled={sending} className="mt-3">
        {sending ? 'Opening payment page...' : `Pay ${formatMoney(order.advance_amount)}`}
      </Button>
    </div>
  )
}
