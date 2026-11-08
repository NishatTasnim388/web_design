import Button from '../../components/Button'
import LoadState from '../../components/LoadState'
import PortfolioCard from '../../components/PortfolioCard'
import SectionTitle from '../../components/SectionTitle'
import ServiceCard from '../../components/ServiceCard'
import company from '../../config/company'
import useFetch from '../../hooks/useFetch'

// The 4 steps a customer sees (a short version of the 11-stage workflow).
const steps = [
  ['Place an order', 'Tell us what website you need.'],
  ['Get an offer', 'We send you a price and a deadline.'],
  ['Pay 30% advance', 'Our team starts working on your website.'],
  ['Review and receive', 'Approve the preview, pay the rest and get your website.'],
]

export default function Home() {
  const services = useFetch('/services')
  const portfolio = useFetch('/portfolio?limit=3')

  return (
    <>
      {/* 1. Hero: the first thing a visitor sees */}
      <section className="bg-gradient-to-br from-blue-700 to-blue-500 text-white">
        <div className="mx-auto max-w-6xl px-4 py-20 text-center md:py-28">
          <h1 className="text-3xl font-bold leading-tight md:text-5xl">Your business deserves a great website</h1>
          <p className="mx-auto mt-4 max-w-2xl text-lg text-blue-100">{company.tagline}</p>
          <div className="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
            <Button to="/customer/orders/new" variant="secondary">Place an Order</Button>
            <Button to="/portfolio" className="border border-white bg-transparent hover:bg-blue-600">See our work</Button>
          </div>
        </div>
      </section>

      {/* 2. Services (from the database) */}
      <section className="mx-auto max-w-6xl px-4 py-16">
        <SectionTitle title="Our Services" subtitle="Choose the kind of website you need." />
        <LoadState loading={services.loading} error={services.error} empty={services.data?.length === 0}>
          <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            {services.data?.slice(0, 3).map((s) => <ServiceCard key={s.id} service={s} />)}
          </div>
        </LoadState>
        <div className="mt-8 text-center">
          <Button to="/services" variant="secondary">All services</Button>
        </div>
      </section>

      {/* 3. How it works */}
      <section className="bg-white">
        <div className="mx-auto max-w-6xl px-4 py-16">
          <SectionTitle title="How it works" />
          <ol className="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            {steps.map(([title, text], i) => (
              <li key={title} className="text-center">
                <span className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-blue-100 text-xl font-bold text-blue-700">
                  {i + 1}
                </span>
                <h3 className="mt-3 font-semibold text-gray-800">{title}</h3>
                <p className="mt-1 text-sm text-gray-600">{text}</p>
              </li>
            ))}
          </ol>
        </div>
      </section>

      {/* 4. Recent work (latest 3 portfolio items) */}
      <section className="mx-auto max-w-6xl px-4 py-16">
        <SectionTitle title="Recent Work" subtitle="Some websites we have delivered." />
        <LoadState loading={portfolio.loading} error={portfolio.error} empty={portfolio.data?.length === 0}>
          <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            {portfolio.data?.map((item) => <PortfolioCard key={item.id} item={item} />)}
          </div>
        </LoadState>
      </section>
    </>
  )
}
