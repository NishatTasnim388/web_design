import { useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import Button from '../../components/Button'
import Card from '../../components/Card'
import FormInput from '../../components/FormInput'
import FormTextarea from '../../components/FormTextarea'
import LoadState from '../../components/LoadState'
import useFetch from '../../hooks/useFetch'
import api, { fieldErrors } from '../../services/api'

// Same checks as the server (StoreOrderRequest), so the customer sees mistakes at once.
// The server still checks again, because browser code can be changed.
function validate(form) {
  const errors = {}
  if (!form.service_id) errors.service_id = 'Please choose a service.'
  if (form.requirements.trim().length < 20) {
    errors.requirements = 'Please write at least 20 characters so we understand what you need.'
  }
  return errors
}

// Place Order page: /customer/orders/new (requirement 6.3).
// "?service=2" in the address (from "Order this service") chooses that service in advance.
export default function PlaceOrder() {
  const [searchParams] = useSearchParams()
  const { data: services, loading, error } = useFetch('/services')

  const emptyForm = { service_id: searchParams.get('service') ?? '', requirements: '', reference_links: '', budget_idea: '' }
  const [form, setForm] = useState(emptyForm)
  const [errors, setErrors] = useState({})
  const [sending, setSending] = useState(false)
  const [placed, setPlaced] = useState(null) // the new order, after success

  // One change handler for every field: the field's "name" says which value to update.
  function handleChange(e) {
    setForm({ ...form, [e.target.name]: e.target.value })
    setErrors({ ...errors, [e.target.name]: undefined })
  }

  async function handleSubmit(e) {
    e.preventDefault()
    const localErrors = validate(form)
    if (Object.keys(localErrors).length) return setErrors(localErrors)

    setSending(true)
    try {
      const res = await api.post('/customer/orders', form)
      setPlaced(res.data)
    } catch (err) {
      // 422 = validation errors from Laravel; anything else = a general message.
      setErrors(err.response?.status === 422 ? fieldErrors(err) : { general: 'Could not place the order. Please try again.' })
    } finally {
      setSending(false)
    }
  }

  // After success: show a confirmation instead of the form.
  if (placed) {
    return (
      <Card className="mx-auto max-w-xl text-center">
        <h1 className="text-2xl font-bold text-green-700">Order placed</h1>
        <p className="mt-2 text-gray-600">{placed.message}</p>
        <dl className="my-6 grid grid-cols-3 gap-2 rounded-md bg-gray-50 p-4 text-sm">
          <div><dt className="text-gray-500">Order no.</dt><dd className="font-semibold">#{placed.order.id}</dd></div>
          <div><dt className="text-gray-500">Service</dt><dd className="font-semibold">{placed.order.service}</dd></div>
          <div><dt className="text-gray-500">Status</dt><dd className="font-semibold">{placed.order.status}</dd></div>
        </dl>
        <div className="flex flex-wrap justify-center gap-3">
          <Button to="/customer/orders">View my orders</Button>
          <Button variant="secondary" onClick={() => { setPlaced(null); setForm({ ...emptyForm, service_id: '' }) }}>
            Place another order
          </Button>
        </div>
      </Card>
    )
  }

  return (
    <div className="mx-auto max-w-2xl">
      <h1 className="mb-1 text-2xl font-bold text-gray-800">Place an Order</h1>
      <p className="mb-6 text-gray-600">Tell us about the website you need. We will reply with a price and deadline.</p>

      <LoadState loading={loading} error={error} empty={services?.length === 0} emptyText="No services are available right now.">
        <Card>
          <form onSubmit={handleSubmit} noValidate>
            {errors.general && <p className="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700">{errors.general}</p>}

            {/* Service: a dropdown filled from GET /api/services */}
            <div className="mb-4">
              <label htmlFor="service_id" className="mb-1 block text-sm font-medium text-gray-700">Service</label>
              <select
                id="service_id"
                name="service_id"
                value={form.service_id}
                onChange={handleChange}
                className={`w-full rounded-md border bg-white px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 ${errors.service_id ? 'border-red-500' : 'border-gray-300'}`}
              >
                <option value="">-- Choose a service --</option>
                {services?.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
              </select>
              {errors.service_id && <p className="mt-1 text-sm text-red-600">{errors.service_id}</p>}
            </div>

            <FormTextarea
              label="Project requirements"
              name="requirements"
              rows={6}
              hint="What is the website for? Which pages and features do you need (for example online payment, delivery, number of products)?"
              value={form.requirements}
              onChange={handleChange}
              error={errors.requirements}
            />

            <FormTextarea
              label="Reference links (optional)"
              name="reference_links"
              rows={2}
              hint="Websites you like, one per line."
              value={form.reference_links}
              onChange={handleChange}
              error={errors.reference_links}
            />

            <FormInput
              label="Budget idea (optional)"
              name="budget_idea"
              placeholder="e.g. 20,000 - 30,000 BDT"
              value={form.budget_idea}
              onChange={handleChange}
              error={errors.budget_idea}
            />

            <Button type="submit" disabled={sending} className="w-full">
              {sending ? 'Placing order...' : 'Place Order'}
            </Button>
          </form>
        </Card>
      </LoadState>
    </div>
  )
}
