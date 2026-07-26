"use client";

import { motion } from "framer-motion";
import { SlidersHorizontal, X } from "lucide-react";
import { BRANDS } from "@/lib/data";
import { ProductCategory } from "@/lib/types";
import { formatFCFA, cn } from "@/lib/utils";

export interface Filters {
  categories: ProductCategory[];
  maxPrice: number;
  sizes: number[];
  brands: string[];
}

interface ProductFiltersProps {
  filters: Filters;
  onChange: (filters: Filters) => void;
  onReset: () => void;
  allSizes: number[];
  maxPossiblePrice: number;
}

const CATEGORY_OPTIONS: { id: ProductCategory; label: string }[] = [
  { id: "homme", label: "Homme" },
  { id: "femme", label: "Femme" },
  { id: "enfant", label: "Enfant" },
  { id: "sport", label: "Sport" },
];

/**
 * Panneau de filtres pour la page boutique : catégorie, prix, pointure, marque.
 */
export default function ProductFilters({
  filters,
  onChange,
  onReset,
  allSizes,
  maxPossiblePrice,
}: ProductFiltersProps) {
  function toggleCategory(cat: ProductCategory) {
    const exists = filters.categories.includes(cat);
    onChange({
      ...filters,
      categories: exists
        ? filters.categories.filter((c) => c !== cat)
        : [...filters.categories, cat],
    });
  }

  function toggleSize(size: number) {
    const exists = filters.sizes.includes(size);
    onChange({
      ...filters,
      sizes: exists ? filters.sizes.filter((s) => s !== size) : [...filters.sizes, size],
    });
  }

  function toggleBrand(brand: string) {
    const exists = filters.brands.includes(brand);
    onChange({
      ...filters,
      brands: exists ? filters.brands.filter((b) => b !== brand) : [...filters.brands, brand],
    });
  }

  return (
    <div className="space-y-8">
      <div className="flex items-center justify-between">
        <h3 className="flex items-center gap-2 font-display text-base font-bold text-ink">
          <SlidersHorizontal size={16} className="text-violet-600" />
          Filtres
        </h3>
        <button
          onClick={onReset}
          className="flex items-center gap-1 text-xs font-medium text-violet-600 hover:text-violet-800"
        >
          <X size={12} /> Réinitialiser
        </button>
      </div>

      <div>
        <p className="mb-3 text-sm font-semibold text-ink">Catégorie</p>
        <div className="flex flex-col gap-2">
          {CATEGORY_OPTIONS.map((cat) => (
            <label
              key={cat.id}
              className="flex cursor-pointer items-center gap-2.5 text-sm text-ink-light"
            >
              <span
                onClick={() => toggleCategory(cat.id)}
                className={cn(
                  "flex h-[18px] w-[18px] items-center justify-center rounded-md border transition-colors",
                  filters.categories.includes(cat.id)
                    ? "border-violet-600 bg-violet-600"
                    : "border-violet-200 bg-white"
                )}
              >
                {filters.categories.includes(cat.id) && (
                  <motion.svg
                    initial={{ scale: 0 }}
                    animate={{ scale: 1 }}
                    width="10"
                    height="10"
                    viewBox="0 0 10 10"
                    fill="none"
                  >
                    <path
                      d="M1 5L4 8L9 2"
                      stroke="white"
                      strokeWidth="1.6"
                      strokeLinecap="round"
                      strokeLinejoin="round"
                    />
                  </motion.svg>
                )}
              </span>
              <span onClick={() => toggleCategory(cat.id)}>{cat.label}</span>
            </label>
          ))}
        </div>
      </div>

      <div>
        <p className="mb-3 text-sm font-semibold text-ink">
          Prix maximum : <span className="text-violet-700">{formatFCFA(filters.maxPrice)}</span>
        </p>
        <input
          type="range"
          min={10000}
          max={maxPossiblePrice}
          step={1000}
          value={filters.maxPrice}
          onChange={(e) => onChange({ ...filters, maxPrice: Number(e.target.value) })}
          className="w-full accent-violet-600"
        />
      </div>

      <div>
        <p className="mb-3 text-sm font-semibold text-ink">Pointure</p>
        <div className="flex flex-wrap gap-2">
          {allSizes.map((size) => (
            <button
              key={size}
              onClick={() => toggleSize(size)}
              className={cn(
                "flex h-9 w-9 items-center justify-center rounded-full border text-xs font-medium transition-colors",
                filters.sizes.includes(size)
                  ? "border-violet-600 bg-violet-600 text-white"
                  : "border-violet-200 text-ink-light hover:border-violet-400"
              )}
            >
              {size}
            </button>
          ))}
        </div>
      </div>

      <div>
        <p className="mb-3 text-sm font-semibold text-ink">Marque</p>
        <div className="flex flex-col gap-2">
          {BRANDS.map((brand) => (
            <label
              key={brand}
              className="flex cursor-pointer items-center gap-2.5 text-sm text-ink-light"
            >
              <span
                onClick={() => toggleBrand(brand)}
                className={cn(
                  "flex h-[18px] w-[18px] items-center justify-center rounded-md border transition-colors",
                  filters.brands.includes(brand)
                    ? "border-violet-600 bg-violet-600"
                    : "border-violet-200 bg-white"
                )}
              >
                {filters.brands.includes(brand) && (
                  <motion.svg
                    initial={{ scale: 0 }}
                    animate={{ scale: 1 }}
                    width="10"
                    height="10"
                    viewBox="0 0 10 10"
                    fill="none"
                  >
                    <path
                      d="M1 5L4 8L9 2"
                      stroke="white"
                      strokeWidth="1.6"
                      strokeLinecap="round"
                      strokeLinejoin="round"
                    />
                  </motion.svg>
                )}
              </span>
              <span onClick={() => toggleBrand(brand)}>{brand}</span>
            </label>
          ))}
        </div>
      </div>
    </div>
  );
}
