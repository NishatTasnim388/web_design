// Shown for pages that will be built in a later feature, so every menu link already works.
export default function Placeholder({ title, note = 'This page will be built in a later feature.' }) {
  return (
    <div className="mx-auto max-w-3xl px-4 py-12">
      <h1 className="mb-2 text-2xl font-bold text-gray-800">{title}</h1>
      <p className="text-gray-500">{note}</p>
    </div>
  )
}
