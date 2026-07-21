import { useRef, useMemo, useEffect, useState } from 'react'
import { Canvas, useFrame, useThree } from '@react-three/fiber'
import * as THREE from 'three'
import { useMouse } from '../context/MouseContext'

const DIAMOND_COUNT = 80
const FOG_PARTICLE_COUNT = 120

function DiamondCrystals() {
  const meshRef = useRef<THREE.InstancedMesh>(null)
  const mouse = useMouse()
  const { viewport } = useThree()

  const particles = useMemo(() => {
    const data = []
    const dummy = new THREE.Object3D()
    for (let i = 0; i < DIAMOND_COUNT; i++) {
      dummy.position.set(
        (Math.random() - 0.5) * 28,
        (Math.random() - 0.5) * 18,
        (Math.random() - 0.5) * 12 - 4,
      )
      dummy.rotation.set(Math.random() * Math.PI, Math.random() * Math.PI, Math.random() * Math.PI)
      const scale = Math.random() * 0.12 + 0.04
      dummy.scale.setScalar(scale)
      dummy.updateMatrix()
      data.push({
        matrix: dummy.matrix.clone(),
        speed: (Math.random() - 0.5) * 0.003,
        rotSpeed: (Math.random() - 0.5) * 0.008,
        baseY: dummy.position.y,
        phase: Math.random() * Math.PI * 2,
      })
    }
    return data
  }, [])

  const tempObj = useMemo(() => new THREE.Object3D(), [])
  const sparkleColor = useMemo(() => new THREE.Color(), [])
  const pos = useMemo(() => new THREE.Vector3(), [])

  useFrame((state) => {
    if (!meshRef.current) return
    const t = state.clock.elapsedTime
    const mx = mouse.current.x * viewport.width * 0.5
    const my = mouse.current.y * viewport.height * 0.5

    for (let i = 0; i < DIAMOND_COUNT; i++) {
      const p = particles[i]
      p.matrix.decompose(tempObj.position, tempObj.quaternion, tempObj.scale)

      tempObj.position.y = p.baseY + Math.sin(t * 0.4 + p.phase) * 0.3
      tempObj.rotation.y += p.rotSpeed
      tempObj.rotation.x += p.rotSpeed * 0.5

      pos.copy(tempObj.position)
      const dx = pos.x - mx
      const dy = pos.y - my
      const dist = Math.sqrt(dx * dx + dy * dy)
      const sparkle = Math.pow(Math.max(0, 1 - dist / 7), 2)

      sparkleColor.setRGB(
        0.75 + sparkle * 0.25,
        0.7 + sparkle * 0.2,
        0.95 + sparkle * 0.05,
      )
      meshRef.current.setColorAt(i, sparkleColor)

      tempObj.updateMatrix()
      meshRef.current.setMatrixAt(i, tempObj.matrix)
    }

    meshRef.current.instanceMatrix.needsUpdate = true
    if (meshRef.current.instanceColor) meshRef.current.instanceColor.needsUpdate = true
  })

  return (
    <instancedMesh ref={meshRef} args={[undefined, undefined, DIAMOND_COUNT]} frustumCulled={false}>
      <octahedronGeometry args={[1, 0]} />
      <meshPhysicalMaterial
        vertexColors
        metalness={0.95}
        roughness={0.05}
        transparent
        opacity={0.75}
        envMapIntensity={1.5}
      />
    </instancedMesh>
  )
}

function FogParticles() {
  const ref = useRef<THREE.Points>(null)
  const mouse = useMouse()

  const positions = useMemo(() => {
    const arr = new Float32Array(FOG_PARTICLE_COUNT * 3)
    for (let i = 0; i < FOG_PARTICLE_COUNT; i++) {
      arr[i * 3] = (Math.random() - 0.5) * 35
      arr[i * 3 + 1] = (Math.random() - 0.5) * 22
      arr[i * 3 + 2] = (Math.random() - 0.5) * 18 - 6
    }
    return arr
  }, [])

  useFrame((state) => {
    if (!ref.current) return
    const mat = ref.current.material as THREE.PointsMaterial
    const mx = mouse.current.x
    const my = mouse.current.y
    const dist = Math.sqrt(mx * mx + my * my)
    mat.opacity = 0.25 + (1 - dist) * 0.15
    ref.current.rotation.y = state.clock.elapsedTime * 0.008
  })

  return (
    <points ref={ref}>
      <bufferGeometry>
        <bufferAttribute attach="attributes-position" args={[positions, 3]} />
      </bufferGeometry>
      <pointsMaterial
        size={0.08}
        color="#c4b5fd"
        transparent
        opacity={0.3}
        sizeAttenuation
        blending={THREE.AdditiveBlending}
        depthWrite={false}
      />
    </points>
  )
}

function MouseLight() {
  const lightRef = useRef<THREE.PointLight>(null)
  const spotRef = useRef<THREE.SpotLight>(null)
  const mouse = useMouse()
  const { viewport } = useThree()

  useFrame(() => {
    const x = mouse.current.x * viewport.width * 0.6
    const y = mouse.current.y * viewport.height * 0.4
    if (lightRef.current) {
      lightRef.current.position.set(x, y, 4)
      const intensity = 2 + (1 - Math.min(1, Math.abs(mouse.current.x) + Math.abs(mouse.current.y))) * 3
      lightRef.current.intensity = intensity
    }
    if (spotRef.current) {
      spotRef.current.position.set(x, y, 8)
      spotRef.current.target.position.set(x * 0.5, y * 0.5, 0)
      spotRef.current.target.updateMatrixWorld()
    }
  })

  return (
    <>
      <pointLight ref={lightRef} color="#e9d5ff" distance={20} decay={2} />
      <spotLight
        ref={spotRef}
        angle={0.5}
        penumbra={1}
        intensity={1.5}
        color="#a78bfa"
        distance={30}
      />
    </>
  )
}

function Scene() {
  return (
    <>
      <color attach="background" args={['#faf5ff']} />
      <fog attach="fog" args={['#ede9fe', 6, 22]} />

      <ambientLight intensity={0.6} color="#f5f3ff" />
      <directionalLight position={[5, 8, 5]} intensity={0.8} color="#ffffff" />
      <directionalLight position={[-4, -2, 3]} intensity={0.3} color="#8b5cf6" />

      <MouseLight />
      <DiamondCrystals />
      <FogParticles />
    </>
  )
}

export default function DiamondFogBackground() {
  const [reducedMotion, setReducedMotion] = useState(false)

  useEffect(() => {
    const mq = window.matchMedia('(prefers-reduced-motion: reduce)')
    setReducedMotion(mq.matches)
    const handler = (e: MediaQueryListEvent) => setReducedMotion(e.matches)
    mq.addEventListener('change', handler)
    return () => mq.removeEventListener('change', handler)
  }, [])

  if (reducedMotion) {
    return (
      <div className="fixed inset-0 -z-10 bg-gradient-to-br from-white via-violet-50 to-violet-100" />
    )
  }

  return (
    <div className="fixed inset-0 -z-10 pointer-events-none" aria-hidden="true">
      <Canvas
        dpr={[1, 1.5]}
        camera={{ position: [0, 0, 10], fov: 60 }}
        gl={{
          antialias: true,
          alpha: true,
          powerPreference: 'high-performance',
        }}
        style={{ background: 'transparent' }}
      >
        <Scene />
      </Canvas>
      <div className="absolute inset-0 bg-gradient-to-b from-white/40 via-transparent to-white/60" />
    </div>
  )
}
