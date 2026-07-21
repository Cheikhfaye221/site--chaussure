import { motion } from 'framer-motion'
import { products } from '../data/products'
import ProductCard from './ProductCard'

export default function ProductGallery() {
  return (
    <section id="collection" className="relative py-32 px-6">
      <div className="absolute inset-0 bg-gradient-to-b from-transparent via-gold/[0.02] to-transparent" />

      <div className="relative max-w-7xl mx-auto">
        <motion.div
          initial={{ opacity: 0, y: 30 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          className="text-center mb-20"
        >
          <p className="text-gold text-sm uppercase tracking-[0.3em] mb-4">Notre Collection</p>
          <h2 className="font-display text-6xl md:text-7xl tracking-wide mb-6">
            CHOISISSEZ VOTRE <span className="gradient-text">STYLE</span>
          </h2>
          <p className="text-white/50 max-w-xl mx-auto text-lg">
            Chaque modèle est visualisable en 3D. Tournez, zoomez, explorez avant d'acheter.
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
