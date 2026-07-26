"use client";

import { useState } from "react";
import Link from "next/link";
import { motion } from "framer-motion";
import { Check, Minus, Plus, ShieldCheck, ShoppingBag, Truck } from "lucide-react";
import { Product } from "@/lib/types";
import { formatFCFA, cn } from "@/lib/utils";
import { useCartStore } from "@/lib/store";
import ProductGallery from "@/components/ProductGallery";
import ProductCard from "@/components/ProductCard";
import StarRating from "@/components/ui/StarRating";
import Badge from "@/components/ui/Badge";
import AnimatedSection from "@/components/ui/AnimatedSection";

export default function ProductDetailView({
  product,
  related,
}: {
  product: Product;
  related: Product[];
}) {
  const [selectedColor, setSelectedColor] = useState(product.colors[0]?.name ?? "");
  const [selectedSize, setSelectedSize] = useState<number | null>(null);
  const [quantity, setQuantity] = useState(1);
  const [justAdded, setJustAdded] = useState(false);
  const [error, setError] = useState(false);

  const addItem = useCartStore((s) => s.addItem);
  const openCart = useCartStore((s) => s.openCart);

  function handleAddToCart() {
    if (!selectedSize) {
      setError(true);
      setTimeout(() => setError(false), 1800);
      return;
    }
    addItem({
      productId: product.id,
      slug: product.slug,
      name: product.name,
      image: product.images[0],
      price: product.price,
      size: selectedSize,
      color: selectedColor,
      quantity,
    });
    setJustAdded(true);
    openCart();
    setTimeout(() => setJustAdded(false), 1800);
  }

  return (
    <section className="pb-24 pt-32">
      <div className="container-px mx-auto max-w-7xl">
        <nav className="mb-8 text-sm text-ink-light">
          <Link href="/" className="hover:text-violet-700">Accueil</Link>
          <span className="mx-2">/</span>
          <Link href="/boutique" className="hover:text-violet-700">Boutique</Link>
          <span className="mx-2">/</span>
          <span className="text-ink">{product.name}</span>
        </nav>

        <div className="grid grid-cols-1 gap-12 lg:grid-cols-2">
          <motion.div
            initial={{ opacity: 0, x: -24 }}
            animate={{ opacity: 1, x: 0 }}
            transition={{ duration: 0.6, ease: [0.22, 1, 0.36, 1] }}
          >
            <ProductGallery images={product.images} name={product.name} />
          </motion.div>

          <motion.div
            initial={{ opacity: 0, x: 24 }}
            animate={{ opacity: 1, x: 0 }}
            transition={{ duration: 0.6, delay: 0.1, ease: [0.22, 1, 0.36, 1] }}
          >
            <div className="flex flex-wrap gap-2">
              {product.isNew && <Badge variant="solid">Nouveau</Badge>}
              {product.isBestSeller && <Badge variant="soft">Best-seller</Badge>}
            </div>

            <p className="mt-4 text-sm font-semibold uppercase tracking-wide text-violet-500">
              {product.brand}
            </p>
            <h1 className="mt-1 font-display text-3xl font-bold text-ink sm:text-4xl">
              {product.name}
            </h1>

            <div className="mt-3 flex items-center gap-3">
              <StarRating rating={product.rating} showValue />
              <span className="text-sm text-ink-light">
                ({product.reviewsCount} avis)
              </span>
            </div>

            <div className="mt-6 flex items-baseline gap-3">
              <span className="font-display text-3xl font-bold text-violet-700">
                {formatFCFA(product.price)}
              </span>
              {product.oldPrice && (
                <span className="text-lg text-ink-light line-through">
                  {formatFCFA(product.oldPrice)}
                </span>
              )}
            </div>

            <p className="mt-6 leading-relaxed text-ink-light">{product.description}</p>

            <div className="mt-8">
              <p className="mb-3 text-sm font-semibold text-ink">
                Couleur : <span className="font-normal text-ink-light">{selectedColor}</span>
              </p>
              <div className="flex gap-3">
                {product.colors.map((color) => (
                  <button
                    key={color.name}
                    onClick={() => setSelectedColor(color.name)}
                    className={cn(
                      "flex h-10 w-10 items-center justify-center rounded-full border-2 transition-all",
                      selectedColor === color.name
                        ? "border-violet-600 scale-110"
                        : "border-transparent hover:scale-105"
                    )}
                    style={{ backgroundColor: color.hex }}
                    aria-label={color.name}
                  >
                    {selectedColor === color.name && (
                      <Check
                        size={16}
                        className={color.hex === "#FFFFFF" || color.hex === "#FAFAFA" ? "text-violet-700" : "text-white"}
                      />
                    )}
                  </button>
                ))}
              </div>
            </div>

            <div className="mt-8">
              <div className="mb-3 flex items-center justify-between">
                <p className="text-sm font-semibold text-ink">Pointure</p>
                <span className="text-xs text-ink-light">Guide des tailles</span>
              </div>
              <div className="flex flex-wrap gap-2">
                {product.sizes.map((size) => (
                  <button
                    key={size}
                    onClick={() => setSelectedSize(size)}
                    className={cn(
                      "flex h-11 w-11 items-center justify-center rounded-xl border text-sm font-medium transition-colors",
                      selectedSize === size
                        ? "border-violet-600 bg-violet-600 text-white"
                        : "border-violet-200 text-ink hover:border-violet-400"
                    )}
                  >
                    {size}
                  </button>
                ))}
              </div>
              {error && (
                <motion.p
                  initial={{ opacity: 0, y: -4 }}
                  animate={{ opacity: 1, y: 0 }}
                  className="mt-2 text-xs font-medium text-red-500"
                >
                  Veuillez sélectionner une pointure.
                </motion.p>
              )}
            </div>

            <div className="mt-8 flex flex-wrap items-center gap-4">
              <div className="flex items-center gap-3 rounded-full border border-violet-200 px-3 py-2">
                <button
                  onClick={() => setQuantity((q) => Math.max(1, q - 1))}
                  className="flex h-7 w-7 items-center justify-center rounded-full text-violet-700 hover:bg-violet-50"
                >
                  <Minus size={14} />
                </button>
                <span className="w-5 text-center font-medium">{quantity}</span>
                <button
                  onClick={() => setQuantity((q) => q + 1)}
                  className="flex h-7 w-7 items-center justify-center rounded-full text-violet-700 hover:bg-violet-50"
                >
                  <Plus size={14} />
                </button>
              </div>

              <motion.button
                onClick={handleAddToCart}
                whileHover={{ scale: 1.03 }}
                whileTap={{ scale: 0.97 }}
                className={cn(
                  "flex flex-1 items-center justify-center gap-2 rounded-full px-8 py-4 font-medium text-white shadow-glow transition-colors sm:flex-initial",
                  justAdded ? "bg-emerald-500" : "bg-gradient-violet hover:shadow-glow-lg"
                )}
              >
                <motion.span
                  key={justAdded ? "added" : "add"}
                  initial={{ scale: 0.5, opacity: 0 }}
                  animate={{ scale: 1, opacity: 1 }}
                  className="flex items-center gap-2"
                >
                  {justAdded ? (
                    <>
                      <Check size={18} /> Ajouté au panier
                    </>
                  ) : (
                    <>
                      <ShoppingBag size={18} /> Ajouter au panier
                    </>
                  )}
                </motion.span>
              </motion.button>
            </div>

            <div className="mt-10 grid grid-cols-1 gap-3 sm:grid-cols-2">
              <div className="flex items-center gap-3 rounded-2xl border border-violet-100 p-4">
                <Truck size={20} className="shrink-0 text-violet-600" />
                <p className="text-sm text-ink-light">
                  Livraison 24h à Dakar, 48-72h en région
                </p>
              </div>
              <div className="flex items-center gap-3 rounded-2xl border border-violet-100 p-4">
                <ShieldCheck size={20} className="shrink-0 text-violet-600" />
                <p className="text-sm text-ink-light">Garantie qualité 7 jours</p>
              </div>
            </div>
          </motion.div>
        </div>

        <AnimatedSection className="mt-20 max-w-3xl">
          <h2 className="font-display text-2xl font-bold text-ink">
            Avis clients ({product.reviews.length})
          </h2>
          {product.reviews.length === 0 ? (
            <p className="mt-4 text-ink-light">
              Soyez le premier à laisser un avis sur ce produit.
            </p>
          ) : (
            <div className="mt-6 space-y-5">
              {product.reviews.map((review) => (
                <div key={review.id} className="glass-card rounded-2xl p-5">
                  <div className="flex items-center justify-between">
                    <p className="font-display text-sm font-semibold text-ink">
                      {review.author}
                    </p>
                    <span className="text-xs text-ink-light">{review.date}</span>
                  </div>
                  <StarRating rating={review.rating} size={14} className="mt-2" />
                  <p className="mt-3 text-sm leading-relaxed text-ink-light">
                    {review.comment}
                  </p>
                </div>
              ))}
            </div>
          )}
        </AnimatedSection>

        {related.length > 0 && (
          <div className="mt-20">
            <AnimatedSection>
              <h2 className="font-display text-2xl font-bold text-ink">
                Vous aimerez aussi
              </h2>
            </AnimatedSection>
            <div className="mt-8 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
              {related.map((p, i) => (
                <ProductCard key={p.id} product={p} index={i} />
              ))}
            </div>
          </div>
        )}
      </div>
    </section>
  );
}
