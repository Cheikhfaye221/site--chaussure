import { useState, useEffect } from 'react'
import { motion, AnimatePresence } from 'framer-motion'
import { testimonials } from '../data/content'
import TextReveal from './TextReveal'

export default function Testimonials() {
  const [active, setActive] = useState(0)

  useEffect(() => {
    const timer = setInterval(() => {
      setActive((i) => (i + 1) % testimonials.length)
    }, 5000)
    return () => clearInterval(timer)
  }, [])

  const current = testimonials[active]

  return (
    <section id="avis" className="relative py-28 px-6 section-content overflow-hidden">
      <div className="max-w-4xl mx-auto text-center">
        <TextReveal className="text-violet text-sm uppercase tracking-[0.3em] mb-4 font-medium block">
          Avis Clients
        </TextReveal>
        <h2 className="font-display text-6xl md:text-7xl tracking-wide text-ink mb-16">
          ILS NOUS FONT <span className="gradient-text">CONFIANCE</span>
        </h2>

        <div className="relative min-h-[280px]">
          <AnimatePresence mode="wait">
            <motion.div
              key={current.id}
              initial={{ opacity: 0, x: 60, rotateY: -15 }}
              animate={{ opacity: 1, x: 0, rotateY: 0 }}
              exit={{ opacity: 0, x: -60, rotateY: 15 }}
              transition={{ duration: 0.6, ease: [0.22, 1, 0.36, 1] }}
              className="glass rounded-3xl p-10 md:p-14 glow-violet"
            >
              <div className="flex justify-center gap-1 mb-6">
                {Array.from({ length: current.rating }).map((_, i) => (
                  <motion.span
                    key={i}
                    initial={{ opacity: 0, scale: 0 }}
                    animate={{ opacity: 1, scale: 1 }}
                    transition={{ delay: i * 0.1 }}
                    className="text-violet text-xl"
                  >
                    ★
                  </motion.span>
                ))}
              </div>

              <p className="text-xl md:text-2xl text-ink leading-relaxed mb-8 italic">
                "{current.text}"
              </p>

              <div className="flex items-center justify-center gap-4">
                <img
                  src={current.avatar}
                  alt={current.name}
                  className="w-14 h-14 rounded-full object-cover border-2 border-violet/30"
                  loading="lazy"
                />
                <div className="text-left">
                  <p className="font-semibold text-ink">{current.name}</p>
                  <p className="text-sm text-ink-muted">{current.city}</p>
                </div>
              </div>
            </motion.div>
          </AnimatePresence>
        </div>

        <div className="flex justify-center gap-2 mt-8">
          {testimonials.map((t, i) => (
            <button
              key={t.id}
              onClick={() => setActive(i)}
              aria-label={`Avis de ${t.name}`}
              className={`h-2 rounded-full transition-all duration-400 ${
                i === active ? 'w-8 bg-violet' : 'w-2 bg-violet/25 hover:bg-violet/50'
              }`}
            />
          ))}
        </div>
      </div>
    </section>
  )
}
