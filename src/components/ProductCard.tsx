import { useState } from 'react'
import { motion } from 'framer-motion'
import { Canvas } from '@react-three/fiber'
import { OrbitControls, Environment } from '@react-three/drei'
import ShoeModel from './ShoeModel'
import type { Product } from '../data/products'

interface ProductCardProps {
  product: Product
  index: number
}

function MiniScene({ colors }: { colors: Product['colors'] }) {
  return (
    <Canvas camera={{ position: [0, 0.5, 3.5], fov: 40 }} gl={{ antialias: true, alpha: true }}>
      <ambientLight intensity={0.5} />
      <spotLight position={[3, 5, 3]} intensity={1.5} />
      <ShoeModel colors={colors} scale={0.7} rotationSpeed={0.6} floatIntensity={0.08} />
      <OrbitControls enableZoom={false} enablePan={false} autoRotate autoRotateSpeed={2} />
      <Environment preset="studio" />
    </Canvas>
  )
}

export default function ProductCard({ product, index }: ProductCardProps) {
  const [isHovered, setIsHovered] = useState(false)

  return (
    <motion.div
      initial={{ opacity: 0, y: 40 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true, margin: '-50px' }}
      transition={{ duration: 0.6, delay: index * 0.1 }}
      onMouseEnter={() => setIsHovered(true)}
      onMouseLeave={() => setIsHovered(false)}
      className="group relative"
    >
      <div className="glass rounded-2xl overflow-hidden transition-all duration-500 hover:glow-gold hover:border-gold/20">
        <div className="relative h-64 bg-gradient-to-b from-white/5 to-transparent overflow-hidden">
          <MiniScene colors={product.colors} />

          <div className="absolute top-4 left-4">
            <span className="px-3 py-1 text-xs font-medium rounded-full bg-gold/20 text-gold border border-gold/30">
              {product.tag}
            </span>
          </div>

          <motion.div
            initial={false}
            animate={{ opacity: isHovered ? 1 : 0, y: isHovered ? 0 : 10 }}
            className="absolute bottom-4 right-4"
          >
            <button className="px-4 py-2 bg-gold text-dark text-sm font-semibold rounded-full">
              Voir en 3D
            </button>
          </motion.div>
        </div>

        <div className="p-6 space-y-3">
          <div className="flex items-start justify-between">
            <div>
              <p className="text-xs text-white/40 uppercase tracking-wider">{product.brand}</p>
              <h3 className="font-display text-2xl tracking-wide">{product.name}</h3>
            </div>
            <div className="flex gap-1.5 pt-1">
              {Object.values(product.colors).slice(0, 3).map((color, i) => (
                <div
                  key={i}
                  className="w-4 h-4 rounded-full border border-white/20"
                  style={{ backgroundColor: color }}
                />
              ))}
            </div>
          </div>

          <p className="text-sm text-white/50 leading-relaxed">{product.description}</p>

          <div className="flex items-center justify-between pt-2">
            <span className="font-display text-3xl text-gold">{product.price}€</span>
            <a
              href={`https://wa.me/${import.meta.env.VITE_WHATSAPP ?? '33612345678'}?text=Bonjour, je suis intéressé par les ${product.name}`}
              target="_blank"
              rel="noopener noreferrer"
              className="px-5 py-2.5 text-sm font-medium rounded-full border border-gold/30 text-gold hover:bg-gold hover:text-dark transition-all duration-300"
            >
              Commander
            </a>
          </div>
        </div>
      </div>
    </motion.div>
  )
}
