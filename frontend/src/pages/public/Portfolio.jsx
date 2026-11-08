import LoadState from '../../components/LoadState'
import PortfolioCard from '../../components/PortfolioCard'
import SectionTitle from '../../components/SectionTitle'
import useFetch from '../../hooks/useFetch'

// Finished projects from GET /api/portfolio (only ones the customer allowed us to show).
export default function Portfolio() {
  const { data, loading, error } = useFetch('/portfolio')

  return (
    <section className="mx-auto max-w-6xl px-4 py-12">
      <SectionTitle title="Our Work" subtitle="Websites we have designed and delivered for our customers." />
      <LoadState loading={loading} error={error} empty={data?.length === 0} emptyText="No projects to show yet.">
        <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
          {data?.map((item) => <PortfolioCard key={item.id} item={item} />)}
        </div>
      </LoadState>
    </section>
  )
}
