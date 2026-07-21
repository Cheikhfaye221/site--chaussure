import { motion } from 'framer-motion'

const features = [
  {
    icon: '🎯',
    title: 'Visualisation 3D',
    description: 'Explorez chaque chaussure sous tous les angles avant de commander.',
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

export default function Features() {
  return (
    <section id="features" className="relative py-32 px-6">
      <div className="max-w-7xl mx-auto">
        <motion.div
          initial={{ opacity: 0, y: 30 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          className="text-center mb-20"
        >
          <p className="text-gold text-sm uppercase tracking-[0.3em] mb-4">Pourquoi SneakVerse</p>
          <h2 className="font-display text-6xl md:text-7xl tracking-wide">
            L'EXPÉRIENCE <span className="gradient-text">ULTIME</span>
          </h2>
        </motion.div>

        <div className="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
          {features.map((feature, index) => (
            <motion.div
              key={feature.title}
              initial={{ opacity: 0, y: 30 }}
              whileInView={{ opacity: 1, y: 0 }}
              viewport={{ once: true }}
              transition={{ delay: index * 0.1 }}
              className="glass rounded-2xl p-8 text-center hover:border-gold/20 transition-all duration-500 group"
            >
              <div className="text-4xl mb-6 group-hover:scale-110 transition-transform duration-300">
                {feature.icon}
              </div>
              <h3 className="font-display text-2xl tracking-wide mb-3">{feature.title}</h3>
              <p className="text-white/50 text-sm leading-relaxed">{feature.description}</p>
            </motion.div>
          ))}
        </div>
      </div>
    </section>
  )
}
