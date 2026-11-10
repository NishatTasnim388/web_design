// One "label: value" pair, e.g. Price: 20,000 BDT. Used inside a <dl> list.
export default function InfoItem({ label, value }) {
  return (
    <div>
      <dt className="text-sm text-gray-500">{label}</dt>
      <dd className="font-medium text-gray-800">{value}</dd>
    </div>
  )
}
