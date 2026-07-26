"use client";

import { useMemo, useState } from "react";
import { useSearchParams } from "next/navigation";
import { motion, AnimatePresence } from "framer-motion";
import { SlidersHorizontal, X, PackageSearch } from "lucide-react";
import { PRODUCTS } from "@/lib/data";
import { ProductCategory } from "@/lib/types";
import ProductCard from "@/components/ProductCard";
import ProductFilters, { Filters } from "@/components/ProductFilters";
import RevealText from "@/components/ui/RevealText";

const ALL_SIZES = Array.from(new Set(PRODUCTS.flatMap((p) => p.sizes))).sort(
  (a, b) => a - b
);
const MAX_PRICE = Math.max(...PRODUCTS.map((p) => p.price));

type SortOption = "pertinence" | "prix-asc" | "prix-desc" | "note";

export default function BoutiqueContent() {
  const searchParams = useSearchParams();
  const initialCategory = searchParams.get("categorie") as ProductCategory | null;

  const [filters, setFilters] = useState<Filters>({
    categories: initialCategory ? [initialCategory] : [],
    maxPrice: MAX_PRICE,
    sizes: [],
    brands: [],
  });
  const [sort, setSort] = useState<SortOption>("pertinence");
  const [mobileFiltersOpen, setMobileFiltersOpen] = useState(false);

  const filteredProducts = useMemo(() => {
    let result = PRODUCTS.filter((p) => {
      if (filters.categories.length && !filters.categories.includes(p.category))
        return false;
      if (p.price > filters.maxPrice) return false;
      if (filters.sizes.length && !filters.sizes.some((s) => p.sizes.includes(s)))
        return false;
      if (filters.brands.length && !filters.brands.includes(p.brand)) return false;
      return true;
    });

    switch (sort) {
      case "prix-asc":
        result = [...result].sort((a, b) => a.price - b.price);
        break;
      case "prix-desc":
        result = [...result].sort((a, b) => b.price - a.price);
        break;
      case "note":
        result = [...result].sort((a, b) => b.rating - a.rating);
        break;
      default:
        break;
    }

    return result;
  }, [filters, sort]);

  function resetFilters() {
    setFilters({ categories: [], maxPrice: MAX_PRICE, sizes: [], brands: [] });
  }

  return (
    <section className="bg-white-soft pb-24 pt-32">
      <div className="container-px mx-auto max-w-7xl">
        <div className="mb-10 max-w-2xl">
          <span className="text-sm font-semibold uppercase tracking-widest text-violet-500">
            Catalogue complet
          </span>
          <h1 className="mt-3 font-display text-3xl font-bold text-ink sm:text-4xl">
            <RevealText text="La boutique TerangaStep" />
          </h1>
          <p className="mt-3 text-ink-light">
            {filteredProducts.length} paire{filteredProducts.length > 1 ? "s" : ""}{" "}
            disponible{filteredProducts.length > 1 ? "s" : ""}
          </p>
        </div>

        <div className="flex items-center justify-between gap-4 lg:hidden">
          <button
            onClick={() => setMobileFiltersOpen(true)}
            className="flex items-center gap-2 rounded-full border border-violet-200 bg-white px-5 py-2.5 text-sm font-medium text-violet-700"
          >
            <SlidersHorizontal size={15} /> Filtres
          </button>
          <SortSelect sort={sort} setSort={setSort} />
        </div>

        <div className="mt-8 grid grid-cols-1 gap-10 lg:grid-cols-[260px_1fr]">
          <aside className="hidden lg:block">
            <div className="glass-card sticky top-28 rounded-3xl p-6">
              <ProductFilters
                filters={filters}
                onChange={setFilters}
                onReset={resetFilters}
                allSizes={ALL_SIZES}
                maxPossiblePrice={MAX_PRICE}
              />
            </div>
          </aside>

          <div>
            <div className="mb-6 hidden items-center justify-end lg:flex">
              <SortSelect sort={sort} setSort={setSort} />
            </div>

            {filteredProducts.length === 0 ? (
              <div className="flex flex-col items-center justify-center gap-3 rounded-3xl border border-dashed border-violet-200 py-24 text-center">
                <PackageSearch size={42} className="text-violet-300" />
                <p className="font-display text-lg font-semibold text-ink">
                  Aucun produit ne correspond à vos filtres
                </p>
                <button
                  onClick={resetFilters}
                  className="text-sm font-medium text-violet-600 hover:text-violet-800"
                >
                  Réinitialiser les filtres
                </button>
              </div>
            ) : (
              <motion.div
                layout
                className="grid grid-cols-2 gap-4 sm:gap-6 md:grid-cols-3"
              >
                <AnimatePresence>
                  {filteredProducts.map((product, i) => (
                    <ProductCard key={product.id} product={product} index={i} />
                  ))}
                </AnimatePresence>
              </motion.div>
            )}
          </div>
        </div>
      </div>

      <AnimatePresence>
        {mobileFiltersOpen && (
          <motion.div
            className="fixed inset-0 z-[60] lg:hidden"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
          >
            <div
              className="absolute inset-0 bg-ink/40 backdrop-blur-sm"
              onClick={() => setMobileFiltersOpen(false)}
            />
            <motion.div
              initial={{ y: "100%" }}
              animate={{ y: 0 }}
              exit={{ y: "100%" }}
              transition={{ type: "spring", stiffness: 300, damping: 32 }}
              className="absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-3xl bg-white p-6"
            >
              <div className="mb-4 flex items-center justify-between">
                <span className="font-display text-lg font-bold text-ink">Filtres</span>
                <button
                  onClick={() => setMobileFiltersOpen(false)}
                  className="flex h-9 w-9 items-center justify-center rounded-full border border-violet-200 text-violet-700"
                >
                  <X size={16} />
                </button>
              </div>
              <ProductFilters
                filters={filters}
                onChange={setFilters}
                onReset={resetFilters}
                allSizes={ALL_SIZES}
                maxPossiblePrice={MAX_PRICE}
              />
              <button
                onClick={() => setMobileFiltersOpen(false)}
                className="mt-6 w-full rounded-full bg-gradient-violet py-3.5 font-medium text-white shadow-glow"
              >
                Voir {filteredProducts.length} résultat{filteredProducts.length > 1 ? "s" : ""}
              </button>
            </motion.div>
          </motion.div>
        )}
      </AnimatePresence>
    </section>
  );
}

function SortSelect({
  sort,
  setSort,
}: {
  sort: SortOption;
  setSort: (s: SortOption) => void;
}) {
  return (
    <select
      value={sort}
      onChange={(e) => setSort(e.target.value as SortOption)}
      className="rounded-full border border-violet-200 bg-white px-4 py-2.5 text-sm font-medium text-ink outline-none transition-colors focus:border-violet-400"
    >
      <option value="pertinence">Pertinence</option>
      <option value="prix-asc">Prix croissant</option>
      <option value="prix-desc">Prix décroissant</option>
      <option value="note">Meilleures notes</option>
    </select>
  );
}
