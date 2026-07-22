import { useRef } from 'react'
import { motion, useScroll, useTransform } from 'framer-motion'
import { lookbookImages } from '../data/content'
import TextReveal from './TextReveal'

export default function Lookbook() {
  const containerRef = useRef<HTMLDivElement>(null)
  const { scrollYProgress } = useScroll({ target: containerRef, offset: ['start end', 'end start'] })
  const x = useTransform(scrollYProgress, [0, 1], ['5%', '-35%'])

  return (
    <section id="lookbook" className="relative py-28 overflow-hidden section-content" ref={containerRef}>
      <div className="px-6 mb-12 max-w-7xl mx-auto">
        <TextReveal className="text-violet text-sm uppercase tracking-[0.3em] mb-4 font-medium block">
          Lookbook
        </TextReveal>
        <h2 className="font-display text-6xl md:text-7xl tracking-wide text-ink">
          INSPIRATION <span className="gradient-text">STYLE</span>
        </h2>
      </div>

      <motion.div style={{ x }} className="flex gap-6 px-6 w-max">
        {lookbookImages.map((img, i) => (
          <motion.div
            key={img.id}
            initial={{ opacity: 0, y: 50 }}
            whileInView={{ opacity: 1, y: 0 }}
            viewport={{ once: true, margin: '-80px' }}
            transition={{ delay: i * 0.1, duration: 0.6 }}
            className="relative flex-shrink-0 w-72 md:w-80 group"
          >
            <div className="relative aspect-[3/4] rounded-2xl overflow-hidden glass glow-violet">
              <img
                src={img.src}
                alt={img.caption}
                loading="lazy"
                className="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110"
              />
              <div className="absolute inset-0 bg-gradient-to-t from-violet/60 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500" />
              <motion.p
                className="absolute bottom-6 left-6 font-display text-2xl text-white tracking-wider opacity-0 group-hover:opacity-100 transition-opacity duration-500"
              >
                {img.caption}
              </motion.p>
            </div>
          </motion.div>
        ))}
      </motion.div>
    </section>
  )
}
