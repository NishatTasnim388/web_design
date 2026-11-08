// Heading + short line of text at the top of a page section.
export default function SectionTitle({ title, subtitle }) {
  return (
    <div className="mb-8 text-center">
      <h2 className="text-2xl font-bold text-gray-800 md:text-3xl">{title}</h2>
      {subtitle && <p className="mx-auto mt-2 max-w-2xl text-gray-600">{subtitle}</p>}
    </div>
  )
}
