const items = [
  'SNEAKERS PREMIUM',
  '✦',
  'LIVRAISON 24H',
  '✦',
  'QUALITÉ GARANTIE',
  '✦',
  'ÉDITIONS LIMITÉES',
  '✦',
  'STYLE UNIQUE',
  '✦',
  'MADE WITH LOVE',
  '✦',
]

export default function Marquee() {
  const doubled = [...items, ...items]

  return (
    <div className="relative py-5 overflow-hidden border-y border-violet/10 bg-white/40 backdrop-blur-sm">
      <div className="flex animate-marquee whitespace-nowrap">
        {doubled.map((item, i) => (
          <span
            key={i}
            className={`mx-8 font-display text-2xl tracking-[0.2em] ${
              item === '✦' ? 'text-violet-light' : 'text-violet/70'
            }`}
          >
            {item}
          </span>
        ))}
      </div>
    </div>
  )
}
