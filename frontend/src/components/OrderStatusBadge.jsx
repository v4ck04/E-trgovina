// Ključevi su isti kao konstante Order::STATUS_* na backend-u.
const STATUSES = {
  pending: { label: 'Čeka uplatu', className: 'badge-warning' },
  paid: { label: 'Plaćeno', className: 'badge-success' },
  shipped: { label: 'Poslato', className: 'badge-info' },
  cancelled: { label: 'Otkazano', className: 'badge-muted' },
  refunded: { label: 'Novac vraćen', className: 'badge-muted' },
}

export default function OrderStatusBadge({ status }) {
  const { label, className } = STATUSES[status] ?? { label: status, className: 'badge-muted' }
  return <span className={`badge ${className}`}>{label}</span>
}
