// Linijske ikone 24x24. Boja se nasleđuje od teksta (currentColor).
const PATHS = {
  arrow: 'M4 12h16M14 6l6 6-6 6',
  bag: 'M5 8h14l1 13H4L5 8ZM8.5 10V7a3.5 3.5 0 0 1 7 0v3',
  user: 'M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9ZM4 21c.8-4 4-6 8-6s7.2 2 8 6',
  logout: 'M10 4H5v16h5M15 8l4 4-4 4M19 12H9',
  menu: 'M4 7h16M4 12h16M4 17h16',
  close: 'M6 6l12 12M18 6 6 18',
  leaf: 'M5 19C4 10 9 4 20 4c0 11-6 16-15 15ZM5 19c3-5 6-8 10-10',
  shield: 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3ZM9 12l2 2 4-4',
  truck: 'M3 6h11v10H3V6ZM14 10h4l3 3v3h-7v-6ZM7 19a1.8 1.8 0 1 0 0-3.6A1.8 1.8 0 0 0 7 19ZM17 19a1.8 1.8 0 1 0 0-3.6 1.8 1.8 0 0 0 0 3.6Z',
  lock: 'M5 11h14v10H5V11ZM8 11V8a4 4 0 0 1 8 0v3M12 15v2',
  check: 'M5 12.5l4.5 4.5L19 7.5',
  alert: 'M12 7v6M12 17v.01',
}

/** Ukrasna ikona: čitači ekrana je preskaču, pa tekst ili aria-label mora da stoji pored nje. */
export default function Icon({ name, size = 20 }) {
  return (
    <svg
      className="icon"
      width={size}
      height={size}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.7"
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
    >
      <path d={PATHS[name]} />
    </svg>
  )
}
