import { motion } from 'framer-motion'

export default function SectionWave({ flip = false }: { flip?: boolean }) {
  return (
    <div className={`relative h-16 ${flip ? 'rotate-180' : ''}`}>
      <svg
        viewBox="0 0 1440 60"
        fill="none"
        className="absolute bottom-0 w-full h-full"
        preserveAspectRatio="none"
      >
        <motion.path
          d="M0,30 C360,60 720,0 1080,30 C1260,45 1380,40 1440,30 L1440,60 L0,60 Z"
          fill="rgba(124,58,237,0.04)"
          animate={{
            d: [
              'M0,30 C360,60 720,0 1080,30 C1260,45 1380,40 1440,30 L1440,60 L0,60 Z',
              'M0,35 C360,10 720,50 1080,25 C1260,15 1380,50 1440,35 L1440,60 L0,60 Z',
              'M0,30 C360,60 720,0 1080,30 C1260,45 1380,40 1440,30 L1440,60 L0,60 Z',
            ],
          }}
          transition={{ repeat: Infinity, duration: 8, ease: 'easeInOut' }}
        />
      </svg>
    </div>
  )
}
