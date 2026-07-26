"use client";

import { useRef, useState, MouseEvent } from "react";
import Image from "next/image";
import Link from "next/link";
import { motion, useMotionValue, useSpring, useTransform } from "framer-motion";
import { Check, ShoppingBag } from "lucide-react";
import { Product } from "@/lib/types";
import { formatFCFA, cn } from "@/lib/utils";
import { useCartStore } from "@/lib/store";
import StarRating from "@/components/ui/StarRating";
import Badge from "@/components/ui/Badge";

interface ProductCardProps {
  product: Product;
  index?: number;
}

/**
 * Carte produit avec effet tilt 3D léger au survol (inclinaison suivant la
 * position de la souris) et bouton "Ajouter au panier" à micro-animation.
 */
export default function ProductCard({ product, index = 0 }: ProductCardProps) {
  const cardRef = useRef<HTMLDivElement>(null);
  const [justAdded, setJustAdded] = useState(false);
  const addItem = useCartStore((s) => s.addItem);
  const openCart = useCartStore((s) => s.openCart);

  const x = useMotionValue(0);
  const y = useMotionValue(0);

  const rotateX = useSpring(useTransform(y, [-0.5, 0.5], [8, -8]), {
    stiffness: 200,
    damping: 20,
  });
  const rotateY = useSpring(useTransform(x, [-0.5, 0.5], [-8, 8]), {
    stiffness: 200,
    damping: 20,
  });

  function handleMouseMove(e: MouseEvent<HTMLDivElement>) {
    const rect = cardRef.current?.getBoundingClientRect();
    if (!rect) return;
    const px = (e.clientX - rect.left) / rect.width - 0.5;
    const py = (e.clientY - rect.top) / rect.height - 0.5;
    x.set(px);
    y.set(py);
  }

  function handleMouseLeave() {
    x.set(0);
    y.set(0);
  }

  function handleQuickAdd(e: React.MouseEvent) {
    e.preventDefault();
    e.stopPropagation();
    addItem({
      productId: product.id,
      slug: product.slug,
      name: product.name,
      image: product.images[0],
      price: product.price,
      size: product.sizes[Math.floor(product.sizes.length / 2)],
      color: product.colors[0]?.name ?? "Standard",
      quantity: 1,
    });
    setJustAdded(true);
    openCart();
    setTimeout(() => setJustAdded(false), 1600);
  }

  return (
    <motion.div
      initial={{ opacity: 0, y: 24 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true, amount: 0.2 }}
      transition={{ duration: 0.5, delay: (index % 4) * 0.08, ease: [0.22, 1, 0.36, 1] }}
      style={{ perspective: 1000 }}
    >
      <Link href={`/produit/${product.slug}`} data-cursor-hover>
        <motion.div
          ref={cardRef}
          onMouseMove={handleMouseMove}
          onMouseLeave={handleMouseLeave}
          style={{ rotateX, rotateY, transformStyle: "preserve-3d" }}
          className="group relative overflow-hidden rounded-3xl glass-card p-3 transition-shadow duration-300 hover:shadow-glow-lg"
        >
          <div className="relative aspect-square overflow-hidden rounded-2xl bg-violet-50">
            {(product.isNew || product.isBestSeller || product.oldPrice) && (
              <div className="absolute left-3 top-3 z-10 flex flex-col gap-1.5">
                {product.isNew && <Badge variant="solid">Nouveau</Badge>}
                {product.isBestSeller && <Badge variant="soft">Best-seller</Badge>}
                {product.oldPrice && <Badge variant="outline">Promo</Badge>}
              </div>
            )}
            <Image
              src={product.images[0]}
              alt={product.name}
              fill
              sizes="(max-width: 768px) 50vw, (max-width: 1200px) 33vw, 25vw"
              className="object-cover transition-transform duration-700 ease-premium group-hover:scale-110"
            />
            <div className="pointer-events-none absolute inset-0 bg-gradient-to-t from-violet-950/10 via-transparent to-transparent" />

            <motion.button
              onClick={handleQuickAdd}
              data-cursor-hover
              whileTap={{ scale: 0.9 }}
              className={cn(
                "absolute bottom-3 right-3 z-10 flex h-11 w-11 items-center justify-center rounded-full shadow-glow transition-colors duration-300",
                justAdded ? "bg-emerald-500" : "bg-gradient-violet hover:brightness-110"
              )}
              aria-label="Ajouter rapidement au panier"
            >
              <motion.span
                key={justAdded ? "check" : "bag"}
                initial={{ scale: 0, rotate: -45 }}
                animate={{ scale: 1, rotate: 0 }}
                transition={{ type: "spring", stiffness: 400, damping: 15 }}
              >
                {justAdded ? (
                  <Check size={18} className="text-white" />
                ) : (
                  <ShoppingBag size={18} className="text-white" />
                )}
              </motion.span>
            </motion.button>
          </div>

          <div className="mt-4 space-y-1.5 px-1 pb-2">
            <p className="text-xs font-medium uppercase tracking-wide text-violet-500">
              {product.brand}
            </p>
            <h3 className="font-display text-base font-semibold text-ink line-clamp-1">
              {product.name}
            </h3>
            <div className="flex items-center justify-between pt-1">
              <div className="flex items-baseline gap-2">
                <span className="font-display text-lg font-bold text-violet-700">
                  {formatFCFA(product.price)}
                </span>
                {product.oldPrice && (
                  <span className="text-sm text-ink-light line-through">
                    {formatFCFA(product.oldPrice)}
                  </span>
                )}
              </div>
            </div>
            <StarRating rating={product.rating} size={14} showValue />
          </div>
        </motion.div>
      </Link>
    </motion.div>
  );
}
