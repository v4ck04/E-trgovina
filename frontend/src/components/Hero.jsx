import Icon from './Icon.jsx'

const FEATURES = [
  { icon: 'leaf', text: 'Premium kvalitet' },
  { icon: 'shield', text: 'Garancija 1 godina' },
  { icon: 'truck', text: 'Besplatna dostava' },
  { icon: 'lock', text: 'Sigurno plaćanje' },
]

export default function Hero() {
  return (
    <>
      <div className="hero">
        <div>
          <p className="eyebrow">Nova generacija uređaja</p>
          <h2 className="hero-title">
            Pokreni svoj <span className="script">Svet.</span>
          </h2>
          <p className="hero-text">Pametno. Elegantno. Pouzdano. Uređaji koji te drže korak ispred.</p>
          <div className="hero-actions">
            <a href="#proizvodi" className="btn btn-primary">
              Kupi sada
            </a>
            <a href="#kategorije" className="play-link">
              Pogledaj kolekciju
            </a>
          </div>
        </div>
        <div className="stage">
          <div className="leaves" />
          <img src="/images/hero-slusalice.svg" alt="Bežične slušalice na postolju" />
        </div>
      </div>

      <ul className="features">
        {FEATURES.map((feature) => (
          <li key={feature.icon}>
            <Icon name={feature.icon} />
            {feature.text}
          </li>
        ))}
      </ul>
    </>
  )
}
