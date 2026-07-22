import { Suspense } from 'react'
import { Canvas } from '@react-three/fiber'
import { Environment, Float, ContactShadows, PerspectiveCamera, OrbitControls } from '@react-three/drei'
import ShoeModel from './ShoeModel'
import type { Product } from '../data/products'

interface Scene3DProps {
  product?: Product
  className?: string
  interactive?: boolean
}

function SceneContent({ product, interactive }: { product?: Product; interactive?: boolean }) {
  const colors = product?.colors ?? {
    primary: '#7c3aed',
    secondary: '#ede9fe',
    accent: '#a78bfa',
    sole: '#ffffff',
  }

  return (
    <>
      <PerspectiveCamera makeDefault position={[0, 1, 5]} fov={45} />
      <ambientLight intensity={0.5} color="#f5f3ff" />
      <spotLight position={[5, 8, 5]} angle={0.3} penumbra={1} intensity={1.8} color="#ffffff" castShadow />
      <spotLight position={[-5, 3, -3]} angle={0.4} penumbra={1} intensity={1} color="#a78bfa" />
      <pointLight position={[0, -2, 3]} intensity={0.4} color="#7c3aed" />

      <Float speed={1.5} rotationIntensity={0.15} floatIntensity={0.2}>
        <ShoeModel colors={colors} scale={1.2} rotationSpeed={interactive ? 0 : 0.4} />
      </Float>

      {interactive && (
        <OrbitControls
          enableZoom={false}
          enablePan={false}
          autoRotate
          autoRotateSpeed={1.5}
          minPolarAngle={Math.PI / 4}
          maxPolarAngle={Math.PI / 2}
        />
      )}

      <ContactShadows
        position={[0, -1.2, 0]}
        opacity={0.3}
        scale={8}
        blur={2.5}
        far={4}
        color="#7c3aed"
      />

      <Environment preset="studio" />
    </>
  )
}

export default function Scene3D({ product, className = '', interactive = true }: Scene3DProps) {
  return (
    <div className={`w-full h-full ${className}`}>
      <Canvas shadows dpr={[1, 1.5]} gl={{ antialias: true, alpha: true, powerPreference: 'high-performance' }}>
        <Suspense fallback={null}>
          <SceneContent product={product} interactive={interactive} />
        </Suspense>
      </Canvas>
    </div>
  )
}
