import { brandConfig } from '../data/products'

export default function Footer() {
  return (
    <footer className="border-t border-violet/10 py-10 px-6 relative z-10">
      <div className="max-w-7xl mx-auto flex flex-col md:flex-row items-center justify-between gap-6">
        <div>
          <span className="font-display text-2xl gradient-text">{brandConfig.name}</span>
          <p className="text-ink-muted text-sm mt-1">© 2026 — Tous droits réservés</p>
        </div>
        <div className="flex gap-8 text-sm text-ink-muted">
          <a href="#accueil" className="hover:text-violet transition-colors">Accueil</a>
          <a href="#collection" className="hover:text-violet transition-colors">Collection</a>
          <a href="#contact" className="hover:text-violet transition-colors">Contact</a>
        </div>
      </div>
    </footer>
  )
}
