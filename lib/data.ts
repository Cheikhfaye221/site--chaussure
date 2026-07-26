import { Product, Testimonial, ProductCategory } from "./types";

/**
 * Construit une URL Unsplash optimisée (format, recadrage, largeur).
 */
function img(id: string, w = 1200): string {
  return `https://images.unsplash.com/photo-${id}?auto=format&fit=crop&w=${w}&q=80`;
}

export const CATEGORIES: {
  id: ProductCategory;
  label: string;
  description: string;
  image: string;
}[] = [
  {
    id: "homme",
    label: "Homme",
    description: "Sneakers & chaussures de ville",
    image: img("1549298916-b41d501d3772"),
  },
  {
    id: "femme",
    label: "Femme",
    description: "Élégance et confort au quotidien",
    image: img("1587563871167-1ee9c731aefb"),
  },
  {
    id: "enfant",
    label: "Enfant",
    description: "Robustes, colorées et confortables",
    image: img("1624958797025-b119e2fa2b53"),
  },
  {
    id: "sport",
    label: "Sport",
    description: "Performance et running",
    image: img("1483721310020-03333e577078"),
  },
];

export const PRODUCTS: Product[] = [
  {
    id: "p1",
    slug: "air-teranga-blanche",
    name: "Air Teranga Blanche",
    brand: "Nike",
    category: "homme",
    price: 65000,
    oldPrice: 79000,
    rating: 4.8,
    reviewsCount: 124,
    isBestSeller: true,
    description:
      "La Air Teranga Blanche allie confort premium et style intemporel. Une tige en cuir souple, une semelle amortissante et un design épuré parfait pour la vie à Dakar comme à Saint-Louis.",
    colors: [
      { name: "Blanc", hex: "#FFFFFF" },
      { name: "Violet", hex: "#7C3AED" },
    ],
    sizes: [39, 40, 41, 42, 43, 44, 45],
    images: [
      img("1549298916-b41d501d3772"),
      img("1542291026-7eec264c27ff"),
      img("1595950653106-6c9ebd614d3a"),
    ],
    reviews: [
      {
        id: "r1",
        author: "Mamadou Diallo",
        rating: 5,
        comment: "Confort exceptionnel, livrée en 24h à Dakar. Je recommande !",
        date: "12 mai 2026",
      },
      {
        id: "r2",
        author: "Astou Ndiaye",
        rating: 4,
        comment: "Belle qualité, taille bien. Le violet est magnifique.",
        date: "2 juin 2026",
      },
    ],
  },
  {
    id: "p2",
    slug: "dakar-runner-violet",
    name: "Dakar Runner Violet",
    brand: "Puma",
    category: "sport",
    price: 58000,
    rating: 4.6,
    reviewsCount: 87,
    isNew: true,
    description:
      "Conçue pour les coureurs exigeants, la Dakar Runner Violet offre un amorti réactif et une respirabilité optimale, même sous la chaleur sénégalaise.",
    colors: [
      { name: "Violet", hex: "#7C3AED" },
      { name: "Gris", hex: "#9CA3AF" },
    ],
    sizes: [38, 39, 40, 41, 42, 43, 44],
    images: [
      img("1483721310020-03333e577078"),
      img("1461896836934-ffe607ba8211"),
      img("1608231387042-66d1773070a5"),
    ],
    reviews: [
      {
        id: "r1",
        author: "Ibrahima Sarr",
        rating: 5,
        comment: "Parfaites pour mon footing matinal à la Corniche !",
        date: "20 avril 2026",
      },
    ],
  },
  {
    id: "p3",
    slug: "elegance-thiossane",
    name: "Élégance Thiossane",
    brand: "TerangaStep Signature",
    category: "femme",
    price: 72000,
    rating: 4.9,
    reviewsCount: 63,
    isBestSeller: true,
    description:
      "Un escarpin moderne inspiré des tissus wax, avec une touche violette raffinée. Confortable pour les journées de travail comme les soirées à Dakar.",
    colors: [
      { name: "Violet clair", hex: "#C4B5FD" },
      { name: "Noir", hex: "#1C1330" },
    ],
    sizes: [36, 37, 38, 39, 40, 41],
    images: [
      img("1543163521-1bf539c55dd2"),
      img("1573100925118-870b8efc799d"),
      img("1519415943484-9fa1873496d4"),
    ],
    reviews: [
      {
        id: "r1",
        author: "Fatou Bâ",
        rating: 5,
        comment: "Magnifiques, j'ai reçu plein de compliments à un mariage !",
        date: "3 mars 2026",
      },
      {
        id: "r2",
        author: "Aminata Sow",
        rating: 5,
        comment: "Qualité au rendez-vous, paiement à la livraison très pratique.",
        date: "15 mars 2026",
      },
    ],
  },
  {
    id: "p4",
    slug: "petit-lion-kids",
    name: "Petit Lion Kids",
    brand: "New Balance",
    category: "enfant",
    price: 28000,
    rating: 4.7,
    reviewsCount: 41,
    description:
      "Robuste et colorée, la Petit Lion Kids accompagne les enfants dans leurs jeux et leurs premiers pas vers l'école, avec une fermeture scratch facile.",
    colors: [
      { name: "Violet", hex: "#8B5CF6" },
      { name: "Blanc", hex: "#FAFAFA" },
    ],
    sizes: [28, 29, 30, 31, 32, 33, 34],
    images: [
      img("1624958797025-b119e2fa2b53"),
      img("1607522370275-f14206abe5d3"),
    ],
    reviews: [
      {
        id: "r1",
        author: "Khady Diop",
        rating: 5,
        comment: "Mon fils adore, elles tiennent bien la route à l'école !",
        date: "28 janvier 2026",
      },
    ],
  },
  {
    id: "p5",
    slug: "sahel-classic-cuir",
    name: "Sahel Classic Cuir",
    brand: "Clarks",
    category: "homme",
    price: 85000,
    rating: 4.8,
    reviewsCount: 55,
    description:
      "Chaussure de ville en cuir véritable, finition artisanale. Un classique indémodable pour le bureau ou les grandes occasions.",
    colors: [
      { name: "Marron", hex: "#78350F" },
      { name: "Noir", hex: "#1C1330" },
    ],
    sizes: [40, 41, 42, 43, 44, 45, 46],
    images: [
      img("1449505278894-297fdb3edbc1"),
      img("1560343090-f0409e92791a"),
    ],
    reviews: [
      {
        id: "r1",
        author: "Cheikh Fall",
        rating: 5,
        comment: "Du haut de gamme, exactement comme sur les photos.",
        date: "9 février 2026",
      },
    ],
  },
  {
    id: "p6",
    slug: "sunu-sneaker-pastel",
    name: "Sunu Sneaker Pastel",
    brand: "Adidas",
    category: "femme",
    price: 54000,
    oldPrice: 62000,
    rating: 4.5,
    reviewsCount: 76,
    isNew: true,
    description:
      "Une sneaker légère aux tons pastel violets, idéale pour un look casual chic. Semelle en mousse ultra confortable pour toute la journée.",
    colors: [
      { name: "Violet pastel", hex: "#C4B5FD" },
      { name: "Blanc", hex: "#FFFFFF" },
    ],
    sizes: [36, 37, 38, 39, 40],
    images: [
      img("1600269452121-4f2416e55c28"),
      img("1525966222134-fcfa99b8ae77"),
      img("1519415943484-9fa1873496d4"),
    ],
    reviews: [
      {
        id: "r1",
        author: "Ndeye Fatou Gueye",
        rating: 4,
        comment: "Très jolies et confortables, je recommande la boutique.",
        date: "18 mai 2026",
      },
    ],
  },
  {
    id: "p7",
    slug: "teranga-pro-basket",
    name: "Teranga Pro Basket",
    brand: "Nike",
    category: "sport",
    price: 69000,
    rating: 4.9,
    reviewsCount: 102,
    isBestSeller: true,
    description:
      "Chaussure de basketball haute performance avec un maintien renforcé de la cheville. Adoptée par les clubs locaux de Dakar.",
    colors: [
      { name: "Violet foncé", hex: "#6D28D9" },
      { name: "Blanc", hex: "#FFFFFF" },
    ],
    sizes: [40, 41, 42, 43, 44, 45],
    images: [
      img("1606107557195-0e29a4b5b4aa"),
      img("1631774577576-3c79ef865695"),
      img("1600185365483-26d7a4cc7519"),
    ],
    reviews: [
      {
        id: "r1",
        author: "Ousmane Kane",
        rating: 5,
        comment: "Excellent maintien, je joue au basket 3 fois par semaine avec.",
        date: "1 juin 2026",
      },
    ],
  },
  {
    id: "p8",
    slug: "baobab-mocassin",
    name: "Baobab Mocassin",
    brand: "TerangaStep Signature",
    category: "homme",
    price: 48000,
    rating: 4.6,
    reviewsCount: 34,
    description:
      "Un mocassin décontracté en cuir suédé, parfait pour les journées chaudes. Une pointe de violet discrète sur la semelle intérieure.",
    colors: [
      { name: "Beige", hex: "#E7D9C9" },
      { name: "Violet", hex: "#7C3AED" },
    ],
    sizes: [39, 40, 41, 42, 43, 44],
    images: [
      img("1552346154-21d32810aba3"),
      img("1512374382149-233c42b6a83b"),
    ],
    reviews: [],
  },
  {
    id: "p9",
    slug: "petite-gazelle-enfant",
    name: "Petite Gazelle",
    brand: "Adidas",
    category: "enfant",
    price: 25000,
    rating: 4.4,
    reviewsCount: 22,
    description:
      "Légère et souple, la Petite Gazelle est conçue pour accompagner les enfants actifs, à l'école comme au terrain de jeu.",
    colors: [
      { name: "Violet", hex: "#A78BFA" },
      { name: "Rose", hex: "#F472B6" },
    ],
    sizes: [27, 28, 29, 30, 31, 32],
    images: [img("1751041301278-ea9467b2ccc9"), img("1584735175315-9d5df23860e6")],
    reviews: [
      {
        id: "r1",
        author: "Bineta Sy",
        rating: 4,
        comment: "Bon rapport qualité prix, ma fille est ravie.",
        date: "5 avril 2026",
      },
    ],
  },
  {
    id: "p10",
    slug: "lac-rose-sandale",
    name: "Lac Rose Sandale",
    brand: "TerangaStep Signature",
    category: "femme",
    price: 32000,
    rating: 4.7,
    reviewsCount: 48,
    isNew: true,
    description:
      "Sandale estivale élégante inspirée des couleurs du Lac Rose, avec des brides ajustables et une semelle ultra légère.",
    colors: [
      { name: "Violet clair", hex: "#C4B5FD" },
      { name: "Doré", hex: "#D4AF37" },
    ],
    sizes: [36, 37, 38, 39, 40, 41],
    images: [img("1573100925118-870b8efc799d"), img("1595341888016-a392ef81b7de")],
    reviews: [
      {
        id: "r1",
        author: "Mariama Cissé",
        rating: 5,
        comment: "Superbes pour l'été, très confortables même en marchant longtemps.",
        date: "22 juin 2026",
      },
    ],
  },
  {
    id: "p11",
    slug: "endurance-marathon",
    name: "Endurance Marathon",
    brand: "New Balance",
    category: "sport",
    price: 61000,
    rating: 4.8,
    reviewsCount: 59,
    description:
      "Amorti longue distance pensé pour les marathoniens. Testée sur les routes de la Corniche de Dakar par nos athlètes partenaires.",
    colors: [
      { name: "Violet", hex: "#7C3AED" },
      { name: "Noir", hex: "#1C1330" },
    ],
    sizes: [39, 40, 41, 42, 43, 44, 45],
    images: [img("1461896836934-ffe607ba8211"), img("1542291026-7eec264c27ff")],
    reviews: [],
  },
  {
    id: "p12",
    slug: "citadine-chic",
    name: "Citadine Chic",
    brand: "Fila",
    category: "femme",
    price: 46000,
    oldPrice: 53000,
    rating: 4.5,
    reviewsCount: 39,
    description:
      "Sneaker urbaine au style affirmé, parfaite pour arpenter les rues de Dakar avec élégance et confort toute la journée.",
    colors: [
      { name: "Blanc", hex: "#FFFFFF" },
      { name: "Violet", hex: "#8B5CF6" },
    ],
    sizes: [36, 37, 38, 39, 40, 41],
    images: [img("1608667508764-33cf0726b13a"), img("1560769629-975ec94e6a86")],
    reviews: [
      {
        id: "r1",
        author: "Ramatoulaye Diagne",
        rating: 4,
        comment: "Très confortables, je les porte presque tous les jours.",
        date: "11 mai 2026",
      },
    ],
  },
];

export const TESTIMONIALS: Testimonial[] = [
  {
    id: "t1",
    name: "Aïssatou Ba",
    city: "Dakar",
    rating: 5,
    comment:
      "Livraison rapide, paire impeccable et paiement Wave super simple. TerangaStep est devenue ma boutique de référence pour les chaussures !",
    avatar: "AB",
  },
  {
    id: "t2",
    name: "Moussa Diouf",
    city: "Thiès",
    rating: 5,
    comment:
      "J'ai commandé depuis Thiès et j'ai reçu ma commande en 2 jours seulement. Qualité au rendez-vous, je recommande vivement.",
    avatar: "MD",
  },
  {
    id: "t3",
    name: "Coumba Ndoye",
    city: "Saint-Louis",
    rating: 4,
    comment:
      "Superbe expérience d'achat, le site est magnifique et facile à utiliser. Les chaussures pour mes enfants sont top qualité.",
    avatar: "CN",
  },
  {
    id: "t4",
    name: "Abdoulaye Wade Jr.",
    city: "Mbour",
    rating: 5,
    comment:
      "Le paiement à la livraison m'a rassuré pour ma première commande en ligne. Résultat : des baskets magnifiques et confortables !",
    avatar: "AW",
  },
  {
    id: "t5",
    name: "Sokhna Fall",
    city: "Dakar",
    rating: 5,
    comment:
      "Service client très réactif sur WhatsApp, ils m'ont aidée à choisir ma pointure. Une vraie boutique de confiance.",
    avatar: "SF",
  },
];

export function getProductBySlug(slug: string): Product | undefined {
  return PRODUCTS.find((p) => p.slug === slug);
}

export function getRelatedProducts(product: Product, count = 4): Product[] {
  return PRODUCTS.filter(
    (p) => p.category === product.category && p.id !== product.id
  ).slice(0, count);
}

export const BRANDS = Array.from(new Set(PRODUCTS.map((p) => p.brand))).sort();
