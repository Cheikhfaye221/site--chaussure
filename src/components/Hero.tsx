import { useState, useCallback, useEffect, memo } from 'react'
import { motion, AnimatePresence } from 'framer-motion'
import { brandConfig, products } from '../data/products'
import MagneticButton from './MagneticButton'
import { useCountUp } from '../hooks/useCountUp'
import { CharReveal } from './TextReveal'

const featuredProducts = products.filter((p) => p.featured)

function StatCounter({ value, suffix, label, decimals = 0 }: { value: number; suffix: string; label: string; decimals?: number }) {
  const { count, ref } = useCountUp(value, 2000, true, decimals)
  return (
    <div ref={ref}>
      <div className="font-display text-3xl text-violet">
        {count}{suffix}
      </div>
      <div className="text-sm text-ink-muted">{label}</div>
    </div>
  )
}

function Hero() {
  const [activeIndex, setActiveIndex] = useState(0)
  const active = featuredProducts[activeIndex]

  const nextSlide = useCallback(() => {
    setActiveIndex((i) => (i + 1) % featuredProducts.length)
  }, [])

  useEffect(() => {
    const timer = setInterval(nextSlide, 4000)
    return () => clearInterval(timer)
  }, [nextSlide])

  return (
    <section id="accueil" className="relative min-h-screen flex items-center overflow-hidden section-content">
      <div className="relative z-10 w-full max-w-7xl mx-auto px-6 grid lg:grid-cols-2 gap-10 items-center min-h-screen py-28">
        <motion.div
          initial={{ opacity: 0, x: -40 }}
          animate={{ opacity: 1, x: 0 }}
          transition={{ duration: 0.8, ease: [0.22, 1, 0.36, 1] }}
          className="space-y-8"
        >
          <motion.div
            initial={{ opacity: 0, y: 16 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 0.2 }}
            className="inline-flex items-center gap-2 px-4 py-2 rounded-full glass text-sm text-violet font-medium"
          >
            <motion.span
              className="w-2 h-2 rounded-full bg-violet"
              animate={{ scale: [1, 1.5, 1], opacity: [1, 0.5, 1] }}
              transition={{ repeat: Infinity, duration: 2 }}
            />
            Collection 2026 — Expérience 3D
          </motion.div>

          <h1 className="font-display text-7xl md:text-8xl lg:text-9xl leading-[0.85] tracking-wide">
            <CharReveal className="gradient-text">SNEAK</CharReveal>
            <br />
            <motion.span
              className="text-ink inline-block"
              initial={{ opacity: 0, x: -30 }}
              animate={{ opacity: 1, x: 0 }}
              transition={{ delay: 0.5, duration: 0.6 }}
            >
              VERSE
            </motion.span>
          </h1>

          <motion.p
            className="text-lg md:text-xl text-ink-muted max-w-md leading-relaxed"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            transition={{ delay: 0.7 }}
          >
            {brandConfig.tagline}. Découvrez nos modèles exclusifs dans une expérience immersive unique.
          </motion.p>

          <motion.div
            className="flex flex-wrap gap-4"
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 0.9 }}
          >
            <MagneticButton
              href="#collection"
              className="relative px-8 py-4 bg-violet text-white font-semibold rounded-full overflow-hidden glow-violet"
            >
              Explorer la collection
            </MagneticButton>
            <MagneticButton
              href="#contact"
              className="relative px-8 py-4 glass text-ink font-medium rounded-full overflow-hidden"
            >
              Nous contacter
            </MagneticButton>
          </motion.div>

          <motion.div
            className="flex gap-12 pt-4"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            transition={{ delay: 1.1 }}
          >
            <StatCounter value={50} suffix="+" label="Modèles" />
            <StatCounter value={2000} suffix="+" label="Clients" />
            <StatCounter value={4.9} suffix="" label="Note /5" decimals={1} />
          </motion.div>
        </motion.div>

        <motion.div
          initial={{ opacity: 0, scale: 0.9, rotateY: -10 }}
          animate={{ opacity: 1, scale: 1, rotateY: 0 }}
          transition={{ duration: 0.9, delay: 0.15, ease: [0.22, 1, 0.36, 1] }}
          className="relative"
          style={{ perspective: 1000 }}
        >
          <motion.div
            className="relative aspect-square max-h-[65vh] mx-auto"
            animate={{ y: [0, -12, 0] }}
            transition={{ repeat: Infinity, duration: 5, ease: 'easeInOut' }}
          >
            <div className="absolute inset-0 rounded-3xl bg-gradient-to-br from-violet/20 to-violet-pale/40 blur-2xl scale-90" />

            <div className="relative glass rounded-3xl overflow-hidden glow-violet h-full">
              <AnimatePresence mode="wait">
                <motion.img
                  key={active.id}
                  src={active.image}
                  alt={active.name}
                  loading="eager"
                  decoding="async"
                  initial={{ opacity: 0, scale: 1.1, rotateY: 15 }}
                  animate={{ opacity: 1, scale: 1, rotateY: 0 }}
                  exit={{ opacity: 0, scale: 0.95, rotateY: -15 }}
                  transition={{ duration: 0.6, ease: [0.22, 1, 0.36, 1] }}
                  className="w-full h-full object-cover"
                  draggable={false}
                />
              </AnimatePresence>

              <motion.div
                className="absolute bottom-0 inset-x-0 p-6 bg-gradient-to-t from-white/90 via-white/60 to-transparent"
                key={`info-${active.id}`}
                initial={{ y: 20, opacity: 0 }}
                animate={{ y: 0, opacity: 1 }}
                transition={{ delay: 0.2 }}
              >
                <p className="text-xs text-violet uppercase tracking-widest font-medium">{active.tag}</p>
                <h2 className="font-display text-3xl text-ink tracking-wide">{active.name}</h2>
                <p className="text-violet font-display text-2xl">{active.price}€</p>
              </motion.div>
            </div>
          </motion.div>

          <div className="flex justify-center gap-2 mt-6">
            {featuredProducts.map((p, i) => (
              <motion.button
                key={p.id}
                onClick={() => setActiveIndex(i)}
                aria-label={`Voir ${p.name}`}
                whileHover={{ scale: 1.1 }}
                whileTap={{ scale: 0.95 }}
                className={`w-14 h-14 rounded-xl overflow-hidden border-2 transition-all duration-300 ${
                  i === activeIndex ? 'border-violet glow-violet' : 'border-violet/20 opacity-60 hover:opacity-100'
                }`}
              >
                <img src={p.image} alt={p.name} className="w-full h-full object-cover" loading="lazy" />
              </motion.button>
            ))}
          </div>
        </motion.div>
      </div>

      <motion.div
        initial={{ opacity: 0 }}
        animate={{ opacity: 1 }}
        transition={{ delay: 1.5 }}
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
