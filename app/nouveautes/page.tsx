import type { Metadata } from "next";
import { PRODUCTS } from "@/lib/data";
import ProductCard from "@/components/ProductCard";
import RevealText from "@/components/ui/RevealText";
import AnimatedSection from "@/components/ui/AnimatedSection";

export const metadata: Metadata = {
  title: "Nouveautés — TerangaStep",
  description: "Découvrez les dernières arrivées de chaussures premium chez TerangaStep.",
};

export default function NouveautesPage() {
  const newProducts = PRODUCTS.filter((p) => p.isNew);

  return (
    <section className="bg-white-soft pb-24 pt-32">
      <div className="container-px mx-auto max-w-7xl">
        <AnimatedSection className="mx-auto mb-14 max-w-2xl text-center">
          <span className="text-sm font-semibold uppercase tracking-widest text-violet-500">
            Fraîchement arrivées
          </span>
          <h1 className="mt-3 font-display text-3xl font-bold text-ink sm:text-4xl">
            <RevealText text="Les dernières nouveautés" />
          </h1>
          <p className="mt-4 text-ink-light">
            Soyez les premiers à découvrir nos dernières collections, en édition
            limitée.
          </p>
        </AnimatedSection>

        <div className="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
          {newProducts.map((product, i) => (
            <ProductCard key={product.id} product={product} index={i} />
          ))}
        </div>
      </div>
    </section>
  );
}
