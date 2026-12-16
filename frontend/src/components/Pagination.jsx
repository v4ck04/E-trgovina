export default function Pagination({ meta, onPageChange }) {
  if (!meta || meta.last_page <= 1) return null

  return (
    <div className="pagination">
      <button
        type="button"
        className="btn"
        disabled={meta.current_page <= 1}
        onClick={() => onPageChange(meta.current_page - 1)}
      >
        Prethodna
      </button>
      <span className="muted">
        Strana {meta.current_page} od {meta.last_page}
      </span>
      <button
        type="button"
        className="btn"
        disabled={meta.current_page >= meta.last_page}
        onClick={() => onPageChange(meta.current_page + 1)}
      >
        Sledeća
      </button>
    </div>
  )
}
