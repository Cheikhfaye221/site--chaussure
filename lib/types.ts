// Types partagés de la boutique TerangaStep

export type ProductCategory = "homme" | "femme" | "enfant" | "sport";

export interface ProductReview {
  id: string;
  author: string;
  rating: number; // 1 à 5
  comment: string;
  date: string;
}

export interface Product {
  id: string;
  slug: string;
  name: string;
  brand: string;
  category: ProductCategory;
  price: number; // en FCFA
  oldPrice?: number; // prix barré si en promotion
  rating: number; // moyenne sur 5
  reviewsCount: number;
  isNew?: boolean;
  isBestSeller?: boolean;
  description: string;
  colors: { name: string; hex: string }[];
  sizes: number[];
  images: string[];
  reviews: ProductReview[];
}

export interface Testimonial {
  id: string;
  name: string;
  city: string;
  rating: number;
  comment: string;
  avatar: string;
}

export interface CartItem {
  productId: string;
  slug: string;
  name: string;
  image: string;
  price: number;
  size: number;
  color: string;
  quantity: number;
}
