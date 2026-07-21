import { memo } from 'react'
import { motion } from 'framer-motion'
import { products } from '../data/products'
import ProductCard from './ProductCard'

function ProductGallery() {
  return (
    <section id="collection" className="relative py-28 px-6 section-content">
      <div className="relative max-w-7xl mx-auto">
        <motion.div
          initial={{ opacity: 0, y: 24 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          className="text-center mb-16"
        >
          <p className="text-violet text-sm uppercase tracking-[0.3em] mb-4 font-medium">Notre Collection</p>
          <h2 className="font-display text-6xl md:text-7xl tracking-wide mb-6 text-ink">
            CHOISISSEZ VOTRE <span className="gradient-text">STYLE</span>
          </h2>
          <p className="text-ink-muted max-w-xl mx-auto text-lg">
            Des photos haute qualité pour chaque modèle. Trouvez la paire qui vous correspond.
          </p>
        </motion.div>

        <div className="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
          {products.map((product, index) => (
            <ProductCard key={product.id} product={product} index={index} />
          ))}
        </div>
      </div>
    </section>
  )
}

export default memo(ProductGallery)
