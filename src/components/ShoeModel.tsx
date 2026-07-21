import { useRef } from 'react'
import { useFrame } from '@react-three/fiber'
import { RoundedBox } from '@react-three/drei'
import * as THREE from 'three'

interface ShoeColors {
  primary: string
  secondary: string
  accent: string
  sole: string
}

interface ShoeModelProps {
  colors: ShoeColors
  scale?: number
  rotationSpeed?: number
  floatIntensity?: number
}

export default function ShoeModel({
  colors,
  scale = 1,
  rotationSpeed = 0.3,
  floatIntensity = 0.15,
}: ShoeModelProps) {
  const groupRef = useRef<THREE.Group>(null)

  useFrame((state) => {
    if (!groupRef.current) return
    const t = state.clock.elapsedTime
    groupRef.current.rotation.y = t * rotationSpeed
    groupRef.current.position.y = Math.sin(t * 1.2) * floatIntensity
    groupRef.current.rotation.z = Math.sin(t * 0.8) * 0.05
  })

  const mat = (color: string, roughness = 0.4, metalness = 0.1) => (
    <meshStandardMaterial color={color} roughness={roughness} metalness={metalness} />
  )

  return (
    <group ref={groupRef} scale={scale} rotation={[0.2, 0.5, 0.1]}>
      {/* Sole */}
      <RoundedBox args={[2.2, 0.25, 0.9]} radius={0.08} position={[0, -0.35, 0.05]}>
        {mat(colors.sole, 0.8, 0)}
      </RoundedBox>

      {/* Midsole */}
      <RoundedBox args={[2.1, 0.18, 0.85]} radius={0.06} position={[0, -0.2, 0.03]}>
        {mat(colors.accent, 0.3, 0.2)}
      </RoundedBox>

      {/* Upper body */}
      <RoundedBox args={[1.8, 0.55, 0.75]} radius={0.1} position={[0.05, 0.05, 0]}>
        {mat(colors.primary, 0.5, 0.15)}
      </RoundedBox>

      {/* Toe cap */}
      <mesh position={[0.85, 0, 0]}>
        <sphereGeometry args={[0.38, 16, 16]} />
        {mat(colors.primary, 0.4, 0.2)}
      </mesh>

      {/* Heel counter */}
      <RoundedBox args={[0.5, 0.7, 0.7]} radius={0.08} position={[-0.75, 0.15, 0]}>
        {mat(colors.secondary, 0.6, 0.1)}
      </RoundedBox>

      {/* Tongue */}
      <RoundedBox args={[0.35, 0.5, 0.25]} radius={0.05} position={[0.2, 0.35, 0.15]} rotation={[-0.3, 0, 0]}>
        {mat(colors.secondary, 0.5, 0)}
      </RoundedBox>

      {/* Swoosh / logo stripe */}
      <mesh position={[0.1, 0.05, 0.38]} rotation={[0, 0, -0.3]}>
        <boxGeometry args={[0.9, 0.06, 0.02]} />
        {mat(colors.accent, 0.2, 0.6)}
      </mesh>

      {/* Laces */}
      {[-0.05, 0.1, 0.25].map((x, i) => (
        <mesh key={i} position={[x, 0.3 - i * 0.02, 0.2]}>
          <boxGeometry args={[0.5, 0.03, 0.03]} />
          {mat('#e0e0e0', 0.9, 0)}
        </mesh>
      ))}

      {/* Collar padding */}
      <mesh position={[-0.5, 0.35, 0]}>
        <torusGeometry args={[0.25, 0.06, 8, 16, Math.PI]} />
        {mat(colors.secondary, 0.7, 0)}
      </mesh>

      {/* Air bubble */}
      <mesh position={[0.3, -0.15, -0.15]}>
        <sphereGeometry args={[0.2, 16, 16]} />
        <meshStandardMaterial
          color={colors.accent}
          transparent
          opacity={0.4}
          roughness={0.1}
          metalness={0.3}
        />
      </mesh>
    </group>
  )
}
