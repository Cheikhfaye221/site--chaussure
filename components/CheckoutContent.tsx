"use client";

import { FormEvent, useEffect, useState } from "react";
import Image from "next/image";
import Link from "next/link";
import { motion, AnimatePresence } from "framer-motion";
import {
  Banknote,
  CheckCircle2,
  ChevronLeft,
  Loader2,
  Lock,
  Smartphone,
} from "lucide-react";
import { useCartStore } from "@/lib/store";
import { formatFCFA, cn } from "@/lib/utils";

type PaymentMethod = "wave" | "orange-money" | "cash";

const DELIVERY_FEE_DAKAR = 2000;
const DELIVERY_FEE_REGION = 4000;

const PAYMENT_OPTIONS: {
  id: PaymentMethod;
  label: string;
  description: string;
  icon: typeof Smartphone;
  accent: string;
}[] = [
  {
    id: "wave",
    label: "Wave",
    description: "Paiement mobile instantané via l'app Wave",
    icon: Smartphone,
    accent: "bg-sky-500",
  },
  {
    id: "orange-money",
    label: "Orange Money",
    description: "Paiement mobile sécurisé Orange Money",
    icon: Smartphone,
    accent: "bg-orange-500",
  },
  {
    id: "cash",
    label: "Paiement à la livraison",
    description: "Payez en espèces à la réception de la commande",
    icon: Banknote,
    accent: "bg-emerald-500",
  },
];

/**
 * Simulation de paiement (UI uniquement) adaptée au contexte sénégalais :
 * Wave, Orange Money et paiement à la livraison. Aucune intégration réelle.
 */
export default function CheckoutContent() {
  const items = useCartStore((s) => s.items);
  const totalPrice = useCartStore((s) => s.totalPrice());
  const clearCart = useCartStore((s) => s.clearCart);

  const [zone, setZone] = useState<"dakar" | "region">("dakar");
  const [payment, setPayment] = useState<PaymentMethod>("wave");
  const [status, setStatus] = useState<"idle" | "processing" | "success">("idle");

  const deliveryFee = zone === "dakar" ? DELIVERY_FEE_DAKAR : DELIVERY_FEE_REGION;
  const total = totalPrice + (items.length > 0 ? deliveryFee : 0);

  useEffect(() => {
    if (status === "success") {
      window.scrollTo({ top: 0, behavior: "smooth" });
    }
  }, [status]);

  function handleSubmit(e: FormEvent) {
    e.preventDefault();
    if (items.length === 0) return;
    setStatus("processing");
    setTimeout(() => {
      setStatus("success");
      clearCart();
    }, 1800);
  }

  if (status === "success") {
    return (
      <section className="flex min-h-[80vh] flex-col items-center justify-center px-6 pt-24 text-center">
        <motion.div
          initial={{ scale: 0 }}
          animate={{ scale: 1 }}
          transition={{ type: "spring", stiffness: 260, damping: 18 }}
          className="flex h-20 w-20 items-center justify-center rounded-full bg-emerald-100 text-emerald-600"
        >
          <CheckCircle2 size={40} />
        </motion.div>
        <h1 className="mt-6 font-display text-3xl font-bold text-ink">
          Commande confirmée !
        </h1>
        <p className="mt-3 max-w-md text-ink-light">
          Merci pour votre confiance. Un membre de notre équipe vous contactera
          très bientôt pour confirmer la livraison
          {payment === "cash" ? " et le paiement à la réception." : " de votre paiement."}
        </p>
        <Link
          href="/boutique"
          className="mt-8 inline-flex items-center justify-center rounded-full bg-gradient-violet px-8 py-3.5 font-medium text-white shadow-glow transition-transform hover:scale-105"
        >
          Continuer mes achats
        </Link>
      </section>
    );
  }

  return (
    <section className="bg-white-soft pb-24 pt-32">
      <div className="container-px mx-auto max-w-6xl">
        <Link
          href="/boutique"
          className="mb-8 inline-flex items-center gap-2 text-sm font-medium text-violet-700 hover:text-violet-900"
        >
          <ChevronLeft size={16} /> Continuer mes achats
        </Link>

        <h1 className="font-display text-3xl font-bold text-ink sm:text-4xl">
          Finaliser la commande
        </h1>

        {items.length === 0 ? (
          <div className="mt-16 flex flex-col items-center gap-4 text-center">
            <p className="text-ink-light">Votre panier est vide pour le moment.</p>
            <Link
              href="/boutique"
              className="inline-flex items-center justify-center rounded-full bg-gradient-violet px-8 py-3.5 font-medium text-white shadow-glow"
            >
              Découvrir la boutique
            </Link>
          </div>
        ) : (
          <form onSubmit={handleSubmit} className="mt-10 grid grid-cols-1 gap-10 lg:grid-cols-[1.2fr_1fr]">
            <div className="space-y-8">
              <div className="glass-card rounded-3xl p-6 sm:p-8">
                <h2 className="font-display text-lg font-bold text-ink">
                  Informations de livraison
                </h2>
                <div className="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
                  <Field label="Prénom" placeholder="Aïssatou" required />
                  <Field label="Nom" placeholder="Ba" required />
                  <Field label="Téléphone" placeholder="+221 77 000 00 00" required />
                  <Field label="E-mail (optionnel)" placeholder="vous@exemple.com" type="email" />
                  <div className="sm:col-span-2">
                    <Field label="Adresse de livraison" placeholder="Quartier, rue, ville" required />
                  </div>
                </div>

                <div className="mt-6">
                  <p className="mb-3 text-sm font-semibold text-ink">Zone de livraison</p>
                  <div className="grid grid-cols-2 gap-3">
                    {[
                      { id: "dakar" as const, label: "Dakar", fee: DELIVERY_FEE_DAKAR },
                      { id: "region" as const, label: "Autres régions", fee: DELIVERY_FEE_REGION },
                    ].map((option) => (
                      <button
                        type="button"
                        key={option.id}
                        onClick={() => setZone(option.id)}
                        className={cn(
                          "rounded-2xl border p-4 text-left transition-colors",
                          zone === option.id
                            ? "border-violet-600 bg-violet-50"
                            : "border-violet-100 hover:border-violet-300"
                        )}
                      >
                        <p className="font-display text-sm font-semibold text-ink">
                          {option.label}
                        </p>
                        <p className="mt-1 text-xs text-ink-light">
                          {formatFCFA(option.fee)}
                        </p>
                      </button>
                    ))}
                  </div>
                </div>
              </div>

              <div className="glass-card rounded-3xl p-6 sm:p-8">
                <h2 className="flex items-center gap-2 font-display text-lg font-bold text-ink">
                  <Lock size={17} className="text-violet-600" />
                  Mode de paiement
                </h2>
                <p className="mt-1 text-xs text-ink-light">
                  Simulation de paiement — aucune transaction réelle n&apos;est effectuée.
                </p>

                <div className="mt-5 space-y-3">
                  {PAYMENT_OPTIONS.map((option) => (
                    <button
                      type="button"
                      key={option.id}
                      onClick={() => setPayment(option.id)}
                      className={cn(
                        "flex w-full items-center gap-4 rounded-2xl border p-4 text-left transition-colors",
                        payment === option.id
                          ? "border-violet-600 bg-violet-50"
                          : "border-violet-100 hover:border-violet-300"
                      )}
                    >
                      <div className={cn("flex h-11 w-11 items-center justify-center rounded-xl text-white", option.accent)}>
                        <option.icon size={20} />
                      </div>
                      <div className="flex-1">
                        <p className="font-display text-sm font-semibold text-ink">
                          {option.label}
                        </p>
                        <p className="text-xs text-ink-light">{option.description}</p>
                      </div>
                      <div
                        className={cn(
                          "flex h-5 w-5 items-center justify-center rounded-full border-2",
                          payment === option.id ? "border-violet-600" : "border-violet-200"
                        )}
                      >
                        {payment === option.id && (
                          <motion.div
                            layoutId="payment-dot"
                            className="h-2.5 w-2.5 rounded-full bg-violet-600"
                          />
                        )}
                      </div>
                    </button>
                  ))}
                </div>

                <AnimatePresence mode="wait">
                  {payment !== "cash" && (
                    <motion.div
                      key={payment}
                      initial={{ opacity: 0, height: 0 }}
                      animate={{ opacity: 1, height: "auto" }}
                      exit={{ opacity: 0, height: 0 }}
                      className="overflow-hidden"
                    >
                      <div className="mt-4 rounded-2xl border border-dashed border-violet-200 p-4">
                        <Field
                          label={`Numéro ${payment === "wave" ? "Wave" : "Orange Money"}`}
                          placeholder="+221 7X XXX XX XX"
                          required
                        />
                      </div>
                    </motion.div>
                  )}
                </AnimatePresence>
              </div>
            </div>

            <div>
              <div className="glass-card sticky top-28 rounded-3xl p-6 sm:p-8">
                <h2 className="font-display text-lg font-bold text-ink">
                  Récapitulatif ({items.length})
                </h2>
                <ul className="mt-5 space-y-4">
                  {items.map((item) => (
                    <li
                      key={`${item.productId}-${item.size}-${item.color}`}
                      className="flex items-center gap-3"
                    >
                      <div className="relative h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-violet-50">
                        <Image src={item.image} alt={item.name} fill sizes="56px" className="object-cover" />
                      </div>
                      <div className="flex-1">
                        <p className="text-sm font-medium text-ink line-clamp-1">{item.name}</p>
                        <p className="text-xs text-ink-light">
                          Pointure {item.size} · Qté {item.quantity}
                        </p>
                      </div>
                      <span className="text-sm font-semibold text-violet-700">
                        {formatFCFA(item.price * item.quantity)}
                      </span>
                    </li>
                  ))}
                </ul>

                <div className="mt-6 space-y-2 border-t border-violet-100 pt-4 text-sm">
                  <div className="flex justify-between text-ink-light">
                    <span>Sous-total</span>
                    <span>{formatFCFA(totalPrice)}</span>
                  </div>
                  <div className="flex justify-between text-ink-light">
                    <span>Livraison</span>
                    <span>{formatFCFA(deliveryFee)}</span>
                  </div>
                  <div className="flex justify-between border-t border-violet-100 pt-2 font-display text-lg font-bold text-ink">
                    <span>Total</span>
                    <span className="text-violet-700">{formatFCFA(total)}</span>
                  </div>
                </div>

                <motion.button
                  type="submit"
                  disabled={status === "processing"}
                  whileHover={{ scale: 1.02 }}
                  whileTap={{ scale: 0.98 }}
                  className="mt-6 flex w-full items-center justify-center gap-2 rounded-full bg-gradient-violet px-8 py-4 font-medium text-white shadow-glow transition-shadow hover:shadow-glow-lg disabled:opacity-70"
                >
                  {status === "processing" ? (
                    <>
                      <Loader2 size={18} className="animate-spin" /> Traitement en cours...
                    </>
                  ) : (
                    <>Confirmer la commande</>
                  )}
                </motion.button>
                <p className="mt-3 flex items-center justify-center gap-1.5 text-xs text-ink-light">
                  <Lock size={12} /> Paiement 100% sécurisé (simulation)
                </p>
              </div>
            </div>
          </form>
        )}
      </div>
    </section>
  );
}

function Field({
  label,
  placeholder,
  type = "text",
  required = false,
}: {
  label: string;
  placeholder: string;
  type?: string;
  required?: boolean;
}) {
  return (
    <div>
      <label className="mb-1.5 block text-sm font-medium text-ink">{label}</label>
      <input
        type={type}
        required={required}
        placeholder={placeholder}
        className="w-full rounded-xl border border-violet-200 px-4 py-3 text-sm outline-none transition-colors focus:border-violet-500"
      />
    </div>
  );
}
