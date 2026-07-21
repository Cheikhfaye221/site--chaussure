import { Suspense } from 'react'
import { Canvas } from '@react-three/fiber'
import { Environment, Float, ContactShadows, PerspectiveCamera } from '@react-three/drei'
import ShoeModel from './ShoeModel'
import Particles from './Particles'
import type { Product } from '../data/products'

interface Scene3DProps {
  product?: Product
  className?: string
}

function SceneContent({ product }: { product?: Product }) {
  const colors = product?.colors ?? {
    primary: '#ff3366',
    secondary: '#1a1a2e',
    accent: '#ff6699',
    sole: '#ffffff',
  }

  return (
    <>
      <PerspectiveCamera makeDefault position={[0, 1, 5]} fov={45} />
      <ambientLight intensity={0.3} />
      <spotLight position={[5, 8, 5]} angle={0.3} penumbra={1} intensity={2} color="#ffffff" castShadow />
      <spotLight position={[-5, 3, -3]} angle={0.4} penumbra={1} intensity={1} color="#d4af37" />
      <pointLight position={[0, -2, 3]} intensity={0.5} color="#ff3366" />

      <Particles count={150} />

      <Float speed={1.5} rotationIntensity={0.2} floatIntensity={0.3}>
        <ShoeModel colors={colors} scale={1.2} rotationSpeed={0.4} />
      </Float>

      <ContactShadows
        position={[0, -1.2, 0]}
        opacity={0.4}
        scale={8}
        blur={2.5}
        far={4}
        color="#d4af37"
      />

      <Environment preset="city" />
    </>
  )
}

export default function Scene3D({ product, className = '' }: Scene3DProps) {
  return (
    <div className={`w-full h-full ${className}`}>
      <Canvas shadows dpr={[1, 2]} gl={{ antialias: true, alpha: true }}>
        <Suspense fallback={null}>
          <SceneContent product={product} />
        </Suspense>
      </Canvas>
    </div>
  )
}
