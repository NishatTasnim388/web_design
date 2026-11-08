// A white box with a shadow. Used for services, portfolio items and contact details.
export default function Card({ className = '', children }) {
  return <div className={`rounded-lg bg-white p-6 shadow-sm ${className}`}>{children}</div>
}
