"use client";

import Link from "next/link";
import { ArrowRight } from "lucide-react";
import { PRODUCTS } from "@/lib/data";
import ProductCard from "@/components/ProductCard";
import AnimatedSection from "@/components/ui/AnimatedSection";
import RevealText from "@/components/ui/RevealText";

export default function FeaturedProducts() {
  const featured = PRODUCTS.filter((p) => p.isBestSeller || p.isNew).slice(0, 8);

  return (
    <section className="section-y bg-white-soft">
      <div className="container-px mx-auto max-w-7xl">
        <AnimatedSection className="mb-12 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
          <div>
            <span className="text-sm font-semibold uppercase tracking-widest text-violet-500">
              Sélection du moment
            </span>
            <h2 className="mt-3 font-display text-3xl font-bold text-ink sm:text-4xl">
              <RevealText text="Nos produits vedettes" />
            </h2>
          </div>
          <Link
            href="/boutique"
            data-cursor-hover
            className="group inline-flex items-center gap-2 text-sm font-semibold text-violet-700"
          >
            Voir toute la boutique
            <ArrowRight size={16} className="transition-transform group-hover:translate-x-1" />
          </Link>
        </AnimatedSection>

        <div className="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
          {featured.map((product, i) => (
            <ProductCard key={product.id} product={product} index={i} />
          ))}
        </div>
      </div>
    </section>
  );
}
