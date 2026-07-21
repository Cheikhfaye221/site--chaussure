import { memo } from 'react'
import { motion } from 'framer-motion'

const features = [
  {
    icon: '📸',
    title: 'Photos HD',
    description: 'Chaque modèle présenté en haute qualité pour voir chaque détail.',
  },
  {
    icon: '✨',
    title: 'Qualité Premium',
    description: 'Matériaux sélectionnés, finitions soignées, confort garanti.',
  },
  {
    icon: '🚀',
    title: 'Livraison Rapide',
    description: 'Expédition sous 24h partout en France métropolitaine.',
  },
  {
    icon: '💬',
    title: 'Conseil Personnalisé',
    description: 'Contactez-nous sur WhatsApp pour un accompagnement sur mesure.',
  },
]

function Features() {
  return (
    <section id="features" className="relative py-28 px-6 section-content">
      <div className="max-w-7xl mx-auto">
        <motion.div
          initial={{ opacity: 0, y: 24 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          className="text-center mb-16"
        >
          <p className="text-violet text-sm uppercase tracking-[0.3em] mb-4 font-medium">Pourquoi SneakVerse</p>
          <h2 className="font-display text-6xl md:text-7xl tracking-wide text-ink">
            L'EXPÉRIENCE <span className="gradient-text">ULTIME</span>
          </h2>
        </motion.div>

        <div className="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
          {features.map((feature, index) => (
            <motion.div
              key={feature.title}
              initial={{ opacity: 0, y: 24 }}
              whileInView={{ opacity: 1, y: 0 }}
              viewport={{ once: true }}
              transition={{ delay: index * 0.08 }}
              className="glass rounded-2xl p-8 text-center hover:glow-violet transition-all duration-400 group"
            >
              <div className="text-4xl mb-5 group-hover:scale-110 transition-transform duration-300">
                {feature.icon}
              </div>
              <h3 className="font-display text-2xl tracking-wide mb-3 text-ink">{feature.title}</h3>
              <p className="text-ink-muted text-sm leading-relaxed">{feature.description}</p>
            </motion.div>
          ))}
        </div>
      </div>
    </section>
  )
}

export default memo(Features)
