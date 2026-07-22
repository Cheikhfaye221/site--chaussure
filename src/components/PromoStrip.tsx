import { motion } from 'framer-motion'
import { promoConfig } from '../data/content'

export default function PromoStrip() {
  if (!promoConfig.active) return null

  return (
    <motion.div
      initial={{ y: -40, opacity: 0 }}
      animate={{ y: 0, opacity: 1 }}
      transition={{ delay: 2.5, duration: 0.5 }}
      className="relative z-40 bg-gradient-to-r from-violet via-violet-light to-violet text-white py-2.5 overflow-hidden"
    >
      <div className="flex animate-marquee-fast whitespace-nowrap">
        {Array.from({ length: 8 }).map((_, i) => (
          <span key={i} className="mx-12 text-sm font-semibold tracking-wide">
            {promoConfig.text}
          </span>
        ))}
      </div>
    </motion.div>
  )
}
