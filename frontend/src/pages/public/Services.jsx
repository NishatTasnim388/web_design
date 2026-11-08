import LoadState from '../../components/LoadState'
import SectionTitle from '../../components/SectionTitle'
import ServiceCard from '../../components/ServiceCard'
import useFetch from '../../hooks/useFetch'

// All active services from GET /api/services.
export default function Services() {
  const { data, loading, error } = useFetch('/services')

  return (
    <section className="mx-auto max-w-6xl px-4 py-12">
      <SectionTitle
        title="Our Services"
        subtitle="Pick a service and place an order. We will review it and send you a price and a deadline."
      />
      <LoadState loading={loading} error={error} empty={data?.length === 0} emptyText="No services are available right now.">
        <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
          {data?.map((s) => <ServiceCard key={s.id} service={s} />)}
        </div>
      </LoadState>
    </section>
  )
}
