// Ključevi su isti kao konstante Order::STATUS_* na backend-u.
export const ORDER_STATUSES = {
  pending: { label: 'Čeka uplatu', className: 'badge-warning' },
  paid: { label: 'Plaćeno', className: 'badge-success' },
  shipped: { label: 'Poslato', className: 'badge-info' },
  cancelled: { label: 'Otkazano', className: 'badge-muted' },
  refunded: { label: 'Novac vraćen', className: 'badge-muted' },
}
