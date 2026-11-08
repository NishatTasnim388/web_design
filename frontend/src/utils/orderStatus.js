// Everything the screens need to know about each order status, in one place.
// color = Tailwind classes for the badge; next = what happens next, in the customer's words.
export const ORDER_STATUS = {
  Pending: { color: 'bg-yellow-100 text-yellow-800', next: 'We are reviewing your order. You will get a price and deadline soon.' },
  Offered: { color: 'bg-blue-100 text-blue-800', next: 'We sent a price and deadline. Please check and accept the offer.' },
  Accepted: { color: 'bg-indigo-100 text-indigo-800', next: 'Offer accepted. Please pay the 30% advance to start the work.' },
  'Advance Paid': { color: 'bg-purple-100 text-purple-800', next: 'Advance received. Our team is working on your website.' },
  'Preview Sent': { color: 'bg-cyan-100 text-cyan-800', next: 'A preview is ready. Please review it and approve or ask for changes.' },
  'Preview Approved': { color: 'bg-teal-100 text-teal-800', next: 'Preview approved. Please pay the remaining 70%.' },
  'Fully Paid': { color: 'bg-emerald-100 text-emerald-800', next: 'Payment complete. We are preparing the final delivery.' },
  Completed: { color: 'bg-green-100 text-green-800', next: 'Your website has been delivered.' },
  Rejected: { color: 'bg-red-100 text-red-800', next: 'We could not take this order.' },
  Cancelled: { color: 'bg-gray-200 text-gray-700', next: 'This order was cancelled.' },
}

// "20000.00" -> "20,000 BDT"
export function formatMoney(amount) {
  return `${Number(amount).toLocaleString('en-US')} BDT`
}
