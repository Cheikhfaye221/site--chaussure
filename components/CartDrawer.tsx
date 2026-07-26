"use client";

import Image from "next/image";
import Link from "next/link";
import { AnimatePresence, motion } from "framer-motion";
import { Minus, Plus, ShoppingBag, Trash2, X } from "lucide-react";
import { useCartStore } from "@/lib/store";
import { formatFCFA } from "@/lib/utils";

/**
 * Panier latéral (drawer) : glisse depuis la droite, liste les articles,
 * permet d'ajuster les quantités et affiche le sous-total.
 */
export default function CartDrawer() {
  const isOpen = useCartStore((s) => s.isOpen);
  const closeCart = useCartStore((s) => s.closeCart);
  const items = useCartStore((s) => s.items);
  const removeItem = useCartStore((s) => s.removeItem);
  const updateQuantity = useCartStore((s) => s.updateQuantity);
  const totalPrice = useCartStore((s) => s.totalPrice());

  return (
    <AnimatePresence>
      {isOpen && (
        <motion.div
          className="fixed inset-0 z-[70]"
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
        >
          <motion.div
            className="absolute inset-0 bg-ink/40 backdrop-blur-sm"
            onClick={closeCart}
          />
          <motion.div
            initial={{ x: "100%" }}
            animate={{ x: 0 }}
            exit={{ x: "100%" }}
            transition={{ type: "spring", stiffness: 300, damping: 34 }}
            className="absolute right-0 top-0 flex h-full w-full max-w-md flex-col bg-white shadow-2xl"
          >
            <div className="flex items-center justify-between border-b border-violet-100 px-6 py-5">
              <h2 className="flex items-center gap-2 font-display text-lg font-bold text-ink">
                <ShoppingBag size={20} className="text-violet-600" />
                Votre panier
              </h2>
              <button
                onClick={closeCart}
                className="flex h-9 w-9 items-center justify-center rounded-full border border-violet-200 text-violet-700"
                aria-label="Fermer le panier"
              >
                <X size={16} />
              </button>
            </div>

            <div className="flex-1 overflow-y-auto px-6 py-4">
              {items.length === 0 ? (
                <div className="flex h-full flex-col items-center justify-center gap-3 text-center">
                  <div className="flex h-16 w-16 items-center justify-center rounded-full bg-violet-50">
                    <ShoppingBag size={26} className="text-violet-400" />
                  </div>
                  <p className="font-display text-lg font-semibold text-ink">
                    Votre panier est vide
                  </p>
                  <p className="max-w-xs text-sm text-ink-light">
                    Découvrez nos collections et ajoutez vos paires préférées.
                  </p>
                  <Link
                    href="/boutique"
                    onClick={closeCart}
                    className="mt-2 inline-flex items-center justify-center rounded-full bg-gradient-violet px-6 py-3 text-sm font-medium text-white shadow-glow transition-transform hover:scale-105"
                  >
                    Voir la boutique
                  </Link>
                </div>
              ) : (
                <ul className="space-y-4">
                  <AnimatePresence initial={false}>
                    {items.map((item) => (
                      <motion.li
                        key={`${item.productId}-${item.size}-${item.color}`}
                        layout
                        initial={{ opacity: 0, height: 0 }}
                        animate={{ opacity: 1, height: "auto" }}
                        exit={{ opacity: 0, height: 0 }}
                        className="flex gap-4 overflow-hidden rounded-2xl border border-violet-100 p-3"
                      >
                        <div className="relative h-20 w-20 shrink-0 overflow-hidden rounded-xl bg-violet-50">
                          <Image
                            src={item.image}
                            alt={item.name}
                            fill
                            sizes="80px"
                            className="object-cover"
                          />
                        </div>
                        <div className="flex flex-1 flex-col justify-between">
                          <div>
                            <p className="font-display text-sm font-semibold text-ink line-clamp-1">
                              {item.name}
                            </p>
                            <p className="text-xs text-ink-light">
                              Pointure {item.size} · {item.color}
                            </p>
                          </div>
                          <div className="flex items-center justify-between">
                            <div className="flex items-center gap-2 rounded-full bg-violet-50 px-2 py-1">
                              <button
                                onClick={() =>
                                  updateQuantity(
                                    item.productId,
                                    item.size,
                                    item.color,
                                    item.quantity - 1
                                  )
                                }
                                className="flex h-6 w-6 items-center justify-center rounded-full text-violet-700 hover:bg-violet-100"
                                aria-label="Diminuer la quantité"
                              >
                                <Minus size={12} />
                              </button>
                              <span className="w-4 text-center text-sm font-medium">
                                {item.quantity}
                              </span>
                              <button
                                onClick={() =>
                                  updateQuantity(
                                    item.productId,
                                    item.size,
                                    item.color,
                                    item.quantity + 1
                                  )
                                }
                                className="flex h-6 w-6 items-center justify-center rounded-full text-violet-700 hover:bg-violet-100"
                                aria-label="Augmenter la quantité"
                              >
                                <Plus size={12} />
                              </button>
                            </div>
                            <span className="font-display text-sm font-bold text-violet-700">
                              {formatFCFA(item.price * item.quantity)}
                            </span>
                          </div>
                        </div>
                        <button
                          onClick={() => removeItem(item.productId, item.size, item.color)}
                          className="self-start text-ink-light transition-colors hover:text-red-500"
                          aria-label="Retirer l'article"
                        >
                          <Trash2 size={16} />
                        </button>
                      </motion.li>
                    ))}
                  </AnimatePresence>
                </ul>
              )}
            </div>

            {items.length > 0 && (
              <div className="space-y-4 border-t border-violet-100 px-6 py-5">
                <div className="flex items-center justify-between">
                  <span className="text-sm text-ink-light">Sous-total</span>
                  <span className="font-display text-xl font-bold text-violet-700">
                    {formatFCFA(totalPrice)}
                  </span>
                </div>
                <p className="text-xs text-ink-light">
                  Frais de livraison calculés à l&apos;étape suivante.
                </p>
                <Link
                  href="/checkout"
                  onClick={closeCart}
                  className="flex w-full items-center justify-center rounded-full bg-gradient-violet px-8 py-4 text-lg font-medium text-white shadow-glow transition-transform hover:scale-[1.02] active:scale-95"
                >
                  Passer la commande
                </Link>
              </div>
            )}
          </motion.div>
        </motion.div>
      )}
    </AnimatePresence>
  );
}
