import { motion, AnimatePresence } from 'framer-motion'
import { useProductModal } from '../context/ProductModalContext'
import MagneticButton from './MagneticButton'
import { brandConfig } from '../data/products'

export default function ProductModal() {
  const { product, close } = useProductModal()

  return (
    <AnimatePresence>
      {product && (
        <motion.div
          className="fixed inset-0 z-[150] flex items-center justify-center p-4"
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
        >
          <motion.div
            className="absolute inset-0 bg-ink/40 backdrop-blur-sm"
            onClick={close}
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
          />

          <motion.div
            className="relative glass rounded-3xl overflow-hidden max-w-2xl w-full glow-violet"
            initial={{ opacity: 0, scale: 0.8, y: 40 }}
            animate={{ opacity: 1, scale: 1, y: 0 }}
            exit={{ opacity: 0, scale: 0.9, y: 20 }}
            transition={{ type: 'spring', stiffness: 300, damping: 25 }}
          >
            <button
              onClick={close}
              className="absolute top-4 right-4 z-10 w-10 h-10 rounded-full bg-white/80 text-ink flex items-center justify-center hover:bg-white transition-colors text-lg"
              aria-label="Fermer"
            >
              ✕
            </button>

            <div className="relative h-72 md:h-96 overflow-hidden">
              <motion.img
                src={product.image}
                alt={product.name}
                className="w-full h-full object-cover"
                initial={{ scale: 1.2 }}
                animate={{ scale: 1 }}
                transition={{ duration: 0.6 }}
              />
              <div className="absolute inset-0 bg-gradient-to-t from-white via-transparent to-transparent" />
            </div>

            <div className="p-8 space-y-4">
              <span className="px-3 py-1 text-xs font-semibold rounded-full bg-violet/10 text-violet">
                {product.tag}
              </span>
              <h2 className="font-display text-4xl text-ink tracking-wide">{product.name}</h2>
              <p className="text-ink-muted leading-relaxed">{product.description}</p>

              <div className="flex gap-2">
                {Object.values(product.colors).map((c, i) => (
                  <div key={i} className="w-6 h-6 rounded-full border border-violet/15" style={{ backgroundColor: c }} />
                ))}
              </div>

              <div className="flex items-center justify-between pt-4">
                <span className="font-display text-4xl text-violet">{product.price}€</span>
                <MagneticButton
                  href={`https://wa.me/${brandConfig.contact.whatsapp}?text=Bonjour, je veux commander les ${product.name} !`}
                  className="relative px-8 py-3 bg-violet text-white font-semibold rounded-full overflow-hidden"
                >
                  Commander via WhatsApp
                </MagneticButton>
              </div>
            </div>
          </motion.div>
        </motion.div>
      )}
    </AnimatePresence>
  )
}
