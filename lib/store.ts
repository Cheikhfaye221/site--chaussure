"use client";

import { create } from "zustand";
import { persist } from "zustand/middleware";
import { CartItem } from "./types";

interface CartState {
  items: CartItem[];
  isOpen: boolean;
  lastAddedId: string | null;
  openCart: () => void;
  closeCart: () => void;
  addItem: (item: CartItem) => void;
  removeItem: (productId: string, size: number, color: string) => void;
  updateQuantity: (
    productId: string,
    size: number,
    color: string,
    quantity: number
  ) => void;
  clearCart: () => void;
  totalItems: () => number;
  totalPrice: () => number;
}

/**
 * Store panier global (Zustand + persistance localStorage).
 * Un article est identifié par la combinaison produit + pointure + couleur.
 */
export const useCartStore = create<CartState>()(
  persist(
    (set, get) => ({
      items: [],
      isOpen: false,
      lastAddedId: null,

      openCart: () => set({ isOpen: true }),
      closeCart: () => set({ isOpen: false }),

      addItem: (newItem) => {
        set((state) => {
          const existingIndex = state.items.findIndex(
            (i) =>
              i.productId === newItem.productId &&
              i.size === newItem.size &&
              i.color === newItem.color
          );

          let items: CartItem[];
          if (existingIndex >= 0) {
            items = [...state.items];
            items[existingIndex] = {
              ...items[existingIndex],
              quantity: items[existingIndex].quantity + newItem.quantity,
            };
          } else {
            items = [...state.items, newItem];
          }

          return { items, lastAddedId: newItem.productId };
        });
      },

      removeItem: (productId, size, color) => {
        set((state) => ({
          items: state.items.filter(
            (i) =>
              !(i.productId === productId && i.size === size && i.color === color)
          ),
        }));
      },

      updateQuantity: (productId, size, color, quantity) => {
        set((state) => ({
          items: state.items
            .map((i) =>
              i.productId === productId && i.size === size && i.color === color
                ? { ...i, quantity: Math.max(1, quantity) }
                : i
            )
            .filter((i) => i.quantity > 0),
        }));
      },

      clearCart: () => set({ items: [] }),

      totalItems: () => get().items.reduce((sum, i) => sum + i.quantity, 0),
      totalPrice: () =>
        get().items.reduce((sum, i) => sum + i.price * i.quantity, 0),
    }),
    {
      name: "teranga-step-cart",
      partialize: (state) => ({ items: state.items }),
      // Évite les erreurs d'hydratation SSR : le store ne se réhydrate depuis
      // localStorage qu'après le montage (voir CartHydration.tsx).
      skipHydration: true,
    }
  )
);
