import Button from '../../components/Button'
import Card from '../../components/Card'
import SectionTitle from '../../components/SectionTitle'
import company from '../../config/company'

// Company details. There is no contact form: chat and support tickets are out of scope,
// so a visitor calls, emails, or registers and places an order.
export default function Contact() {
  const details = [
    ['Address', company.address],
    ['Phone', company.phone, `tel:${company.phone.replace(/[^\d+]/g, '')}`],
    ['Email', company.email, `mailto:${company.email}`],
    ['Office hours', company.hours],
  ]

  return (
    <section className="mx-auto max-w-4xl px-4 py-12">
      <SectionTitle title="Contact Us" subtitle="Have a question before you order? Get in touch." />

      <div className="grid gap-6 md:grid-cols-2">
        <Card>
          <h3 className="mb-4 text-lg font-semibold text-gray-800">{company.name}</h3>
          <dl className="space-y-3">
            {details.map(([label, value, href]) => (
              <div key={label}>
                <dt className="text-sm text-gray-500">{label}</dt>
                <dd className="font-medium text-gray-800">
                  {href ? <a href={href} className="text-blue-600 hover:underline">{value}</a> : value}
                </dd>
              </div>
            ))}
          </dl>
        </Card>

        <Card className="flex flex-col justify-center text-center">
          <h3 className="text-lg font-semibold text-gray-800">Ready to start?</h3>
          <p className="mb-5 mt-2 text-gray-600">Create a free account and tell us about the website you need.</p>
          <Button to="/customer/orders/new">Place an Order</Button>
        </Card>
      </div>
    </section>
  )
}
