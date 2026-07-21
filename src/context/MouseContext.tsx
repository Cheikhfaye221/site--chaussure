import { createContext, useContext, useRef, useEffect, type ReactNode } from 'react'

export type MousePosition = { x: number; y: number }

const MouseContext = createContext<React.RefObject<MousePosition> | null>(null)

export function MouseProvider({ children }: { children: ReactNode }) {
  const mouse = useRef<MousePosition>({ x: 0, y: 0 })

  useEffect(() => {
    let raf = 0
    const onMove = (e: MouseEvent) => {
      cancelAnimationFrame(raf)
      raf = requestAnimationFrame(() => {
        mouse.current.x = (e.clientX / window.innerWidth) * 2 - 1
        mouse.current.y = -(e.clientY / window.innerHeight) * 2 + 1
      })
    }
    window.addEventListener('mousemove', onMove, { passive: true })
    return () => {
      window.removeEventListener('mousemove', onMove)
      cancelAnimationFrame(raf)
    }
  }, [])

  return <MouseContext.Provider value={mouse}>{children}</MouseContext.Provider>
}

export function useMouse() {
  const ctx = useContext(MouseContext)
  if (!ctx) throw new Error('useMouse must be used within MouseProvider')
  return ctx
}
