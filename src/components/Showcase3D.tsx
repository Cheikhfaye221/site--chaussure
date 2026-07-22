import { lazy, Suspense, useState } from 'react'
import { motion } from 'framer-motion'
import { products } from '../data/products'
import TextReveal from './TextReveal'

const Scene3D = lazy(() => import('./Scene3D'))

export default function Showcase3D() {
  const [selectedId, setSelectedId] = useState(products[0].id)
  const selected = products.find((p) => p.id === selectedId) ?? products[0]

  return (
    <section id="showcase" className="relative py-28 px-6 section-content">
      <div className="max-w-7xl mx-auto">
        <div className="text-center mb-16">
          <TextReveal className="text-violet text-sm uppercase tracking-[0.3em] mb-4 font-medium block">
            Expérience 3D
          </TextReveal>
          <h2 className="font-display text-6xl md:text-7xl tracking-wide text-ink">
            TOURNEZ LA <span className="gradient-text">CHAUSSURE</span>
          </h2>
          <p className="text-ink-muted mt-4 text-lg max-w-lg mx-auto">
            Sélectionnez un modèle et explorez-le en 3D — faites glisser pour tourner
          </p>
        </div>

        <div className="grid lg:grid-cols-2 gap-10 items-center">
          <motion.div
            initial={{ opacity: 0, scale: 0.9 }}
            whileInView={{ opacity: 1, scale: 1 }}
            viewport={{ once: true }}
            transition={{ duration: 0.8 }}
            className="relative h-[400px] md:h-[500px] rounded-3xl overflow-hidden glass glow-violet"
          >
            <Suspense
              fallback={
                <div className="w-full h-full flex items-center justify-center">
                  <motion.div
                    animate={{ rotate: 360 }}
                    transition={{ repeat: Infinity, duration: 1.5, ease: 'linear' }}
                    className="w-12 h-12 border-3 border-violet/30 border-t-violet rounded-full"
                  />
                </div>
              }
            >
              <Scene3D product={selected} />
            </Suspense>
          </motion.div>

          <div className="space-y-6">
            <motion.div
              key={selected.id}
              initial={{ opacity: 0, x: 20 }}
              animate={{ opacity: 1, x: 0 }}
              transition={{ duration: 0.4 }}
            >
              <p className="text-violet text-sm uppercase tracking-widest font-medium">{selected.tag}</p>
              <h3 className="font-display text-5xl text-ink tracking-wide">{selected.name}</h3>
              <p className="text-ink-muted mt-3 text-lg leading-relaxed">{selected.description}</p>
              <p className="font-display text-4xl text-violet mt-4">{selected.price}€</p>
            </motion.div>

            <div className="grid grid-cols-3 gap-3">
              {products.map((p) => (
                <button
                  key={p.id}
                  onClick={() => setSelectedId(p.id)}
                  className={`relative rounded-xl overflow-hidden border-2 transition-all duration-300 aspect-square ${
                    p.id === selectedId
                      ? 'border-violet scale-105 glow-violet'
                      : 'border-violet/15 opacity-70 hover:opacity-100'
                  }`}
                >
                  <img src={p.image} alt={p.name} className="w-full h-full object-cover" loading="lazy" />
                </button>
              ))}
            </div>
          </div>
        </div>
      </div>
    </section>
  )
}
