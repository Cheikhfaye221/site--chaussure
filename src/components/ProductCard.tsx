import { memo } from 'react'
import { motion } from 'framer-motion'
import type { Product } from '../data/products'

interface ProductCardProps {
  product: Product
  index: number
}

function ProductCard({ product, index }: ProductCardProps) {
  return (
    <motion.article
      initial={{ opacity: 0, y: 30 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true, margin: '-40px' }}
      transition={{ duration: 0.5, delay: index * 0.08 }}
      className="group relative"
    >
      <div className="glass rounded-2xl overflow-hidden transition-all duration-400 hover:glow-violet hover:border-violet/25">
        <div className="relative h-72 bg-gradient-to-b from-violet-pale/50 to-white overflow-hidden">
          <img
            src={product.image}
            alt={product.name}
            loading="lazy"
            decoding="async"
            className="w-full h-full object-cover shoe-image"
            draggable={false}
          />

          <div className="absolute inset-0 bg-gradient-to-t from-violet/10 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-400" />

          <div className="absolute top-4 left-4">
            <span className="px-3 py-1 text-xs font-semibold rounded-full bg-white/90 text-violet border border-violet/20 shadow-sm">
              {product.tag}
            </span>
          </div>
        </div>

        <div className="p-6 space-y-3">
          <div className="flex items-start justify-between">
            <div>
              <p className="text-xs text-ink-muted uppercase tracking-wider">{product.brand}</p>
              <h3 className="font-display text-2xl tracking-wide text-ink">{product.name}</h3>
            </div>
            <div className="flex gap-1.5 pt-1">
              {Object.values(product.colors).slice(0, 3).map((color, i) => (
                <div
                  key={i}
                  className="w-4 h-4 rounded-full border border-violet/15 shadow-sm"
                  style={{ backgroundColor: color }}
                />
              ))}
            </div>
          </div>

          <p className="text-sm text-ink-muted leading-relaxed">{product.description}</p>

          <div className="flex items-center justify-between pt-2">
            <span className="font-display text-3xl text-violet">{product.price}€</span>
            <a
              href={`https://wa.me/${import.meta.env.VITE_WHATSAPP ?? '33612345678'}?text=Bonjour, je suis intéressé par les ${product.name}`}
              target="_blank"
              rel="noopener noreferrer"
              className="px-5 py-2.5 text-sm font-semibold rounded-full bg-violet text-white hover:bg-violet-dark transition-all duration-300 hover:scale-105"
            >
              Commander
            </a>
          </div>
        </div>
      </div>
    </motion.article>
  )
}

export default memo(ProductCard)
