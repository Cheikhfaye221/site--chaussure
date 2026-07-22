import { createContext, useContext, useState, useCallback, type ReactNode } from 'react'
import type { Product } from '../data/products'

interface ProductModalContextValue {
  product: Product | null
  open: (product: Product) => void
  close: () => void
}

const ProductModalContext = createContext<ProductModalContextValue | null>(null)

export function ProductModalProvider({ children }: { children: ReactNode }) {
  const [product, setProduct] = useState<Product | null>(null)

  const open = useCallback((p: Product) => setProduct(p), [])
  const close = useCallback(() => setProduct(null), [])

  return (
    <ProductModalContext.Provider value={{ product, open, close }}>
      {children}
    </ProductModalContext.Provider>
  )
}

export function useProductModal() {
  const ctx = useContext(ProductModalContext)
  if (!ctx) throw new Error('useProductModal must be used within ProductModalProvider')
  return ctx
}
