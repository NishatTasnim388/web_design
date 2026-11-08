// One finished project: picture, title, service and a link to the live website.
export default function PortfolioCard({ item }) {
  return (
    <div className="overflow-hidden rounded-lg bg-white shadow-sm">
      <img src={item.image_url} alt={item.title} loading="lazy" className="aspect-[16/10] w-full bg-gray-200 object-cover" />
      <div className="p-5">
        <p className="text-xs font-semibold uppercase text-blue-600">{item.service}</p>
        <h3 className="mt-1 text-lg font-semibold text-gray-800">{item.title}</h3>
        <p className="mt-1 text-sm text-gray-600">{item.description}</p>
        {item.live_link && (
          <a href={item.live_link} target="_blank" rel="noopener noreferrer"
            className="mt-3 inline-block text-sm font-semibold text-blue-600 hover:underline">
            Visit website →
          </a>
        )}
      </div>
    </div>
  )
}
