import { useState, useCallback, memo } from 'react'
import { motion, AnimatePresence } from 'framer-motion'
import { brandConfig, products } from '../data/products'

const featuredProducts = products.filter((p) => p.featured)

function Hero() {
  const [activeIndex, setActiveIndex] = useState(0)
  const active = featuredProducts[activeIndex]

  const nextSlide = useCallback(() => {
    setActiveIndex((i) => (i + 1) % featuredProducts.length)
  }, [])

  return (
    <section id="accueil" className="relative min-h-screen flex items-center overflow-hidden section-content">
      <div className="relative z-10 w-full max-w-7xl mx-auto px-6 grid lg:grid-cols-2 gap-10 items-center min-h-screen py-28">
        <motion.div
          initial={{ opacity: 0, x: -40 }}
          animate={{ opacity: 1, x: 0 }}
          transition={{ duration: 0.8, ease: 'easeOut' }}
          className="space-y-8"
        >
          <motion.div
            initial={{ opacity: 0, y: 16 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 0.2 }}
            className="inline-flex items-center gap-2 px-4 py-2 rounded-full glass text-sm text-violet font-medium"
          >
            <span className="w-2 h-2 rounded-full bg-violet animate-pulse" />
            Collection 2026 — Expérience 3D
          </motion.div>

          <h1 className="font-display text-7xl md:text-8xl lg:text-9xl leading-[0.85] tracking-wide">
            <span className="gradient-text">SNEAK</span>
            <br />
            <span className="text-ink">VERSE</span>
          </h1>

          <p className="text-lg md:text-xl text-ink-muted max-w-md leading-relaxed">
            {brandConfig.tagline}. Découvrez nos modèles exclusifs dans une expérience immersive unique.
          </p>

          <div className="flex flex-wrap gap-4">
            <a
              href="#collection"
              className="px-8 py-4 bg-violet text-white font-semibold rounded-full hover:bg-violet-dark transition-all duration-300 hover:scale-105 glow-violet"
            >
              Explorer la collection
            </a>
            <a
              href="#contact"
              className="px-8 py-4 glass text-ink font-medium rounded-full hover:bg-white/80 transition-all duration-300"
            >
              Nous contacter
            </a>
          </div>

          <div className="flex gap-12 pt-4">
            {[
              { value: '50+', label: 'Modèles' },
              { value: '2K+', label: 'Clients' },
              { value: '4.9', label: 'Note' },
            ].map((stat) => (
              <div key={stat.label}>
                <div className="font-display text-3xl text-violet">{stat.value}</div>
                <div className="text-sm text-ink-muted">{stat.label}</div>
              </div>
            ))}
          </div>
        </motion.div>

        <motion.div
          initial={{ opacity: 0, scale: 0.9 }}
          animate={{ opacity: 1, scale: 1 }}
          transition={{ duration: 0.9, delay: 0.15, ease: 'easeOut' }}
          className="relative"
        >
          <div className="relative aspect-square max-h-[65vh] mx-auto">
            <div className="absolute inset-0 rounded-3xl bg-gradient-to-br from-violet/20 to-violet-pale/40 blur-2xl scale-90" />

            <div className="relative glass rounded-3xl overflow-hidden glow-violet h-full">
              <AnimatePresence mode="wait">
                <motion.img
                  key={active.id}
                  src={active.image}
                  alt={active.name}
                  loading="eager"
                  decoding="async"
                  initial={{ opacity: 0, scale: 1.05 }}
                  animate={{ opacity: 1, scale: 1 }}
                  exit={{ opacity: 0, scale: 0.95 }}
                  transition={{ duration: 0.5 }}
                  className="w-full h-full object-cover shoe-image"
                  draggable={false}
                />
              </AnimatePresence>

              <div className="absolute bottom-0 inset-x-0 p-6 bg-gradient-to-t from-white/90 via-white/60 to-transparent">
                <p className="text-xs text-violet uppercase tracking-widest font-medium">{active.tag}</p>
                <h2 className="font-display text-3xl text-ink tracking-wide">{active.name}</h2>
                <p className="text-violet font-display text-2xl">{active.price}€</p>
              </div>
            </div>
          </div>

          <div className="flex justify-center gap-2 mt-6">
            {featuredProducts.map((p, i) => (
              <button
                key={p.id}
                onClick={() => setActiveIndex(i)}
                aria-label={`Voir ${p.name}`}
                className={`w-14 h-14 rounded-xl overflow-hidden border-2 transition-all duration-300 ${
                  i === activeIndex ? 'border-violet scale-110 glow-violet' : 'border-violet/20 opacity-60 hover:opacity-100'
                }`}
              >
                <img src={p.image} alt={p.name} className="w-full h-full object-cover" loading="lazy" />
              </button>
            ))}
          </div>

          <button
            onClick={nextSlide}
            className="absolute top-1/2 -right-4 md:right-0 -translate-y-1/2 w-10 h-10 rounded-full glass flex items-center justify-center text-violet hover:bg-white transition-colors"
            aria-label="Photo suivante"
          >
            →
          </button>
        </motion.div>
      </div>

      <motion.div
        initial={{ opacity: 0 }}
        animate={{ opacity: 1 }}
        transition={{ delay: 1.2 }}
        className="absolute bottom-8 left-1/2 -translate-x-1/2 z-10"
      >
        <motion.div
          animate={{ y: [0, 8, 0] }}
          transition={{ repeat: Infinity, duration: 2 }}
          className="w-6 h-10 rounded-full border-2 border-violet/30 flex justify-center pt-2"
        >
          <div className="w-1 h-2 rounded-full bg-violet" />
        </motion.div>
      </motion.div>
    </section>
  )
}

export default memo(Hero)
