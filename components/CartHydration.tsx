"use client";

import { useEffect } from "react";
import { useCartStore } from "@/lib/store";

/**
 * Réhydrate le store panier depuis localStorage après le montage côté
 * client, afin d'éviter tout mismatch d'hydratation SSR/CSR.
 */
export default function CartHydration() {
  useEffect(() => {
    useCartStore.persist.rehydrate();
  }, []);

  return null;
}
