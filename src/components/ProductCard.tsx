import { memo } from 'react'
import { motion } from 'framer-motion'
import type { Product } from '../data/products'
import { useTilt } from '../hooks/useTilt'
import { useProductModal } from '../context/ProductModalContext'

interface ProductCardProps {
  product: Product
  index: number
}

function ProductCard({ product, index }: ProductCardProps) {
  const { ref, onMouseMove, onMouseLeave } = useTilt(10)
  const { open } = useProductModal()

  return (
    <motion.article
      initial={{ opacity: 0, y: 40, rotateX: 10 }}
      whileInView={{ opacity: 1, y: 0, rotateX: 0 }}
      viewport={{ once: true, margin: '-40px' }}
      transition={{ duration: 0.6, delay: index * 0.08, ease: [0.22, 1, 0.36, 1] }}
      className="group relative"
      style={{ perspective: 1000 }}
    >
      <div
        ref={ref}
        onMouseMove={onMouseMove}
        onMouseLeave={onMouseLeave}
        className="glass rounded-2xl overflow-hidden transition-shadow duration-400 hover:glow-violet cursor-pointer"
        onClick={() => open(product)}
        role="button"
        tabIndex={0}
        onKeyDown={(e) => e.key === 'Enter' && open(product)}
      >
        <div className="relative h-72 bg-gradient-to-b from-violet-pale/50 to-white overflow-hidden">
          <img
            src={product.image}
            alt={product.name}
            loading="lazy"
            decoding="async"
            className="w-full h-full object-cover shoe-image"
            draggable={false}
          />

          <div className="absolute inset-0 bg-gradient-to-t from-violet/15 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-400" />

          <motion.div
            className="absolute top-4 left-4"
            whileHover={{ scale: 1.05 }}
          >
            <span className="px-3 py-1 text-xs font-semibold rounded-full bg-white/90 text-violet border border-violet/20 shadow-sm">
              {product.tag}
            </span>
          </motion.div>

          <motion.div
            className="absolute bottom-4 right-4 opacity-0 group-hover:opacity-100 transition-opacity duration-300"
            initial={false}
          >
            <span className="px-4 py-2 bg-violet text-white text-sm font-semibold rounded-full shadow-lg">
              Voir détails
            </span>
          </motion.div>
        </div>

        <div className="p-6 space-y-3">
          <div className="flex items-start justify-between">
            <div>
              <p className="text-xs text-ink-muted uppercase tracking-wider">{product.brand}</p>
              <h3 className="font-display text-2xl tracking-wide text-ink">{product.name}</h3>
            </div>
            <div className="flex gap-1.5 pt-1">
              {Object.values(product.colors).slice(0, 3).map((color, i) => (
                <motion.div
                  key={i}
                  className="w-4 h-4 rounded-full border border-violet/15 shadow-sm"
                  style={{ backgroundColor: color }}
                  whileHover={{ scale: 1.3 }}
                />
              ))}
            </div>
          </div>

          <p className="text-sm text-ink-muted leading-relaxed">{product.description}</p>

          <div className="flex items-center justify-between pt-2">
            <motion.span
              className="font-display text-3xl text-violet"
              whileHover={{ scale: 1.05 }}
            >
              {product.price}€
            </motion.span>
            <a
              href={`https://wa.me/${import.meta.env.VITE_WHATSAPP ?? '33612345678'}?text=Bonjour, je suis intéressé par les ${product.name}`}
              target="_blank"
              rel="noopener noreferrer"
              onClick={(e) => e.stopPropagation()}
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
