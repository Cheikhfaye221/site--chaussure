export interface Product {
  id: string
  name: string
  brand: string
  price: number
  description: string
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
    colors: { primary: "#ff3366", secondary: "#1a1a2e", accent: "#ff6699", sole: "#ffffff" },
    tag: "Nouveau",
    featured: true,
  },
  {
    id: "gold-rush",
    name: "Gold Rush",
    brand: "SneakVerse",
    price: 249,
    description: "Édition limitée en cuir premium avec détails dorés.",
    colors: { primary: "#d4af37", secondary: "#1a1a1a", accent: "#f4e4a6", sole: "#2a2a2a" },
    tag: "Édition Limitée",
    featured: true,
  },
  {
    id: "urban-flow",
    name: "Urban Flow",
    brand: "SneakVerse",
    price: 159,
    description: "Le compagnon idéal pour la ville — léger, stylé, confortable.",
    colors: { primary: "#00d4aa", secondary: "#0d1117", accent: "#00ffcc", sole: "#e0e0e0" },
    tag: "Best-seller",
  },
  {
    id: "midnight-pro",
    name: "Midnight Pro",
    brand: "SneakVerse",
    price: 199,
    description: "Performance nocturne avec semelle glow-in-the-dark.",
    colors: { primary: "#6c5ce7", secondary: "#0a0a0f", accent: "#a29bfe", sole: "#1a1a2e" },
    tag: "Pro",
  },
  {
    id: "classic-elevate",
    name: "Classic Elevate",
    brand: "SneakVerse",
    price: 139,
    description: "Intemporelle et raffinée — le must-have de chaque garde-robe.",
    colors: { primary: "#ffffff", secondary: "#2d3436", accent: "#dfe6e9", sole: "#f5f5f5" },
    tag: "Classique",
  },
  {
    id: "blaze-runner",
    name: "Blaze Runner",
    brand: "SneakVerse",
    price: 179,
    description: "Conçue pour la vitesse — légère comme une plume, puissante comme le feu.",
    colors: { primary: "#ff6b35", secondary: "#1a1a1a", accent: "#ff9f1c", sole: "#ffffff" },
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
