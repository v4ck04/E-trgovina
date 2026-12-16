import { ORDER_STATUSES } from '../utils/orderStatus.js'

export default function OrderStatusBadge({ status }) {
  const { label, className } = ORDER_STATUSES[status] ?? { label: status, className: 'badge-muted' }
  return <span className={`badge ${className}`}>{label}</span>
}
