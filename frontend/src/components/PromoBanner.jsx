export default function PromoBanner() {
  return (
    <div className="card promo">
      <div className="stage">
        <img src="/images/promo-bubice.svg" alt="Bele bežične bubice u kutiji za punjenje" />
      </div>
      <div>
        <p className="eyebrow">Novo u ponudi</p>
        <h2>
          Mala veličina. Velike <span className="script">Performanse.</span>
        </h2>
        <p className="promo-text">Zvuk kakav do sada nisi čuo.</p>
        <a href="#proizvodi" className="btn btn-primary">
          Kupi sada
        </a>
      </div>
    </div>
  )
}
