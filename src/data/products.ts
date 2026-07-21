export interface Product {
  id: string
  name: string
  brand: string
  price: number
  description: string
  image: string
  colors: {
    primary: string
    secondary: string
    accent: string
    sole: string
  }
  tag: string
  featured?: boolean
}

export const products: Product[] = [
  {
    id: "air-nova",
    name: "Air Nova",
    brand: "SneakVerse",
    price: 189,
    description: "Silhouette futuriste avec amorti réactif et mesh respirant.",
    image: "https://images.unsplash.com/photo-1605348532761-6112c7af56b4?w=800&q=80&auto=format&fit=crop",
    colors: { primary: "#7c3aed", secondary: "#ede9fe", accent: "#a78bfa", sole: "#ffffff" },
    tag: "Nouveau",
    featured: true,
  },
  {
    id: "gold-rush",
    name: "Gold Rush",
    brand: "SneakVerse",
    price: 249,
    description: "Édition limitée en cuir premium avec détails raffinés.",
    image: "https://images.unsplash.com/photo-1549298916-b41d501d3772?w=800&q=80&auto=format&fit=crop",
    colors: { primary: "#5b21b6", secondary: "#faf5ff", accent: "#c4b5fd", sole: "#f5f3ff" },
    tag: "Édition Limitée",
    featured: true,
  },
  {
    id: "urban-flow",
    name: "Urban Flow",
    brand: "SneakVerse",
    price: 159,
    description: "Le compagnon idéal pour la ville — léger, stylé, confortable.",
    image: "https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=800&q=80&auto=format&fit=crop",
    colors: { primary: "#8b5cf6", secondary: "#ffffff", accent: "#ddd6fe", sole: "#faf5ff" },
    tag: "Best-seller",
    featured: true,
  },
  {
    id: "midnight-pro",
    name: "Midnight Pro",
    brand: "SneakVerse",
    price: 199,
    description: "Performance nocturne avec semelle réactive et maintien optimal.",
    image: "https://images.unsplash.com/photo-1460353581641-37baddab0fa2?w=800&q=80&auto=format&fit=crop",
    colors: { primary: "#6d28d9", secondary: "#1e1b4b", accent: "#a78bfa", sole: "#ede9fe" },
    tag: "Pro",
  },
  {
    id: "classic-elevate",
    name: "Classic Elevate",
    brand: "SneakVerse",
    price: 139,
    description: "Intemporelle et raffinée — le must-have de chaque garde-robe.",
    image: "https://images.unsplash.com/photo-1595950653106-6c9ebd614d3a?w=800&q=80&auto=format&fit=crop",
    colors: { primary: "#ffffff", secondary: "#7c3aed", accent: "#e9d5ff", sole: "#faf5ff" },
    tag: "Classique",
  },
  {
    id: "blaze-runner",
    name: "Blaze Runner",
    brand: "SneakVerse",
    price: 179,
    description: "Conçue pour la vitesse — légère comme une plume, puissante comme le feu.",
    image: "https://images.unsplash.com/photo-1606107557195-0a42c7046dbb?w=800&q=80&auto=format&fit=crop",
    colors: { primary: "#9333ea", secondary: "#faf5ff", accent: "#d8b4fe", sole: "#ffffff" },
    tag: "Sport",
  },
]

export const brandConfig = {
  name: "SneakVerse",
  tagline: "L'art de la chaussure, réinventé en 3D",
  contact: {
    phone: "+33 6 12 34 56 78",
    email: "contact@sneakverse.fr",
    instagram: "@sneakverse",
    whatsapp: "33612345678",
  },
}
