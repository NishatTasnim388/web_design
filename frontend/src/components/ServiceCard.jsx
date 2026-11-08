import Button from './Button'
import Card from './Card'

// One service. "Order this service" opens the Place Order page with this service chosen.
// (A visitor who is not logged in is sent to Login first by ProtectedRoute.)
export default function ServiceCard({ service }) {
  return (
    <Card className="flex flex-col">
      <h3 className="mb-2 text-lg font-semibold text-gray-800">{service.name}</h3>
      <p className="mb-4 flex-1 text-gray-600">{service.description}</p>
      <Button to={`/customer/orders/new?service=${service.id}`} variant="secondary">
        Order this service
      </Button>
    </Card>
  )
}
