import { useState } from 'react'
import { motion } from 'framer-motion'
import Scene3D from './Scene3D'
import { brandConfig } from '../data/products'

export default function Hero() {
  const [mousePos, setMousePos] = useState({ x: 0, y: 0 })

  const handleMouseMove = (e: React.MouseEvent) => {
    const rect = e.currentTarget.getBoundingClientRect()
    setMousePos({
      x: (e.clientX - rect.left) / rect.width - 0.5,
      y: (e.clientY - rect.top) / rect.height - 0.5,
    })
  }

  return (
    <section
      id="accueil"
      className="relative min-h-screen flex items-center overflow-hidden"
      onMouseMove={handleMouseMove}
    >
      <div className="absolute inset-0 bg-gradient-to-br from-[#0a0a0f] via-[#12121a] to-[#1a1025]" />

      <div
        className="absolute inset-0 opacity-30"
        style={{
          background: `radial-gradient(circle at ${50 + mousePos.x * 20}% ${50 + mousePos.y * 20}%, rgba(212,175,55,0.15) 0%, transparent 60%)`,
        }}
      />

      <div className="absolute top-1/4 -left-32 w-96 h-96 bg-gold/5 rounded-full blur-3xl" />
      <div className="absolute bottom-1/4 -right-32 w-96 h-96 bg-accent/5 rounded-full blur-3xl" />

      <div className="relative z-10 w-full max-w-7xl mx-auto px-6 grid lg:grid-cols-2 gap-8 items-center min-h-screen py-24">
        <motion.div
          initial={{ opacity: 0, x: -60 }}
          animate={{ opacity: 1, x: 0 }}
          transition={{ duration: 1, ease: 'easeOut' }}
          className="space-y-8"
        >
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 0.3 }}
            className="inline-flex items-center gap-2 px-4 py-2 rounded-full glass text-sm text-gold"
          >
            <span className="w-2 h-2 rounded-full bg-gold animate-pulse" />
            Collection 2026 — Expérience 3D
          </motion.div>

          <h1 className="font-display text-7xl md:text-8xl lg:text-9xl leading-[0.85] tracking-wide">
            <span className="gradient-text">SNEAK</span>
            <br />
            <span className="text-white">VERSE</span>
          </h1>

          <p className="text-lg md:text-xl text-white/60 max-w-md leading-relaxed">
            {brandConfig.tagline}. Découvrez nos modèles exclusifs dans une expérience immersive unique.
          </p>

          <div className="flex flex-wrap gap-4">
            <a
              href="#collection"
              className="px-8 py-4 bg-gold text-dark font-semibold rounded-full hover:bg-gold-light transition-all duration-300 hover:scale-105 glow-gold"
            >
              Explorer la collection
            </a>
            <a
              href="#contact"
              className="px-8 py-4 glass text-white font-medium rounded-full hover:bg-white/10 transition-all duration-300"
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
                <div className="font-display text-3xl text-gold">{stat.value}</div>
                <div className="text-sm text-white/40">{stat.label}</div>
              </div>
            ))}
          </div>
        </motion.div>

        <motion.div
          initial={{ opacity: 0, scale: 0.8 }}
          animate={{ opacity: 1, scale: 1 }}
          transition={{ duration: 1.2, delay: 0.2, ease: 'easeOut' }}
          className="relative h-[50vh] lg:h-[70vh]"
        >
          <Scene3D className="rounded-2xl" />
          <div className="absolute bottom-4 left-1/2 -translate-x-1/2 text-xs text-white/30 tracking-widest uppercase">
            Faites glisser pour explorer
          </div>
        </motion.div>
      </div>

      <motion.div
        initial={{ opacity: 0 }}
        animate={{ opacity: 1 }}
        transition={{ delay: 1.5 }}
        className="absolute bottom-8 left-1/2 -translate-x-1/2"
      >
        <motion.div
          animate={{ y: [0, 8, 0] }}
          transition={{ repeat: Infinity, duration: 2 }}
          className="w-6 h-10 rounded-full border-2 border-white/20 flex justify-center pt-2"
        >
          <div className="w-1 h-2 rounded-full bg-gold" />
        </motion.div>
      </motion.div>
    </section>
  )
}
