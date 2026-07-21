import { brandConfig } from '../data/products'

export default function Footer() {
  return (
    <footer className="border-t border-white/5 py-12 px-6">
      <div className="max-w-7xl mx-auto flex flex-col md:flex-row items-center justify-between gap-6">
        <div>
          <span className="font-display text-2xl gradient-text">{brandConfig.name}</span>
          <p className="text-white/30 text-sm mt-1">© 2026 — Tous droits réservés</p>
        </div>
        <div className="flex gap-8 text-sm text-white/40">
          <a href="#accueil" className="hover:text-gold transition-colors">Accueil</a>
          <a href="#collection" className="hover:text-gold transition-colors">Collection</a>
          <a href="#contact" className="hover:text-gold transition-colors">Contact</a>
        </div>
      </div>
    </footer>
  )
}
