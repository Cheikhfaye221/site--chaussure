"use client";

import { motion } from "framer-motion";
import { Truck, Wallet, Smartphone, ShieldCheck } from "lucide-react";
import AnimatedSection from "@/components/ui/AnimatedSection";
import RevealText from "@/components/ui/RevealText";

const FEATURES = [
  {
    icon: Truck,
    title: "Livraison rapide",
    description:
      "Livraison en 24h à Dakar et sous 48-72h dans toutes les régions du Sénégal.",
  },
  {
    icon: Wallet,
    title: "Paiement à la livraison",
    description: "Payez en espèces à la réception de votre commande, en toute confiance.",
  },
  {
    icon: Smartphone,
    title: "Wave & Orange Money",
    description: "Réglez facilement et rapidement via mobile money, en toute sécurité.",
  },
  {
    icon: ShieldCheck,
    title: "Garantie qualité",
    description: "Chaque paire est vérifiée avant expédition. Échange gratuit sous 7 jours.",
  },
];

export default function WhyChooseUs() {
  return (
    <section className="section-y relative overflow-hidden bg-white">
      <div className="pointer-events-none absolute left-1/2 top-0 h-96 w-[120%] -translate-x-1/2 bg-gradient-to-b from-violet-50 to-transparent" />

      <div className="container-px relative mx-auto max-w-7xl">
        <AnimatedSection className="mx-auto mb-14 max-w-2xl text-center">
          <span className="text-sm font-semibold uppercase tracking-widest text-violet-500">
            Nos engagements
          </span>
          <h2 className="mt-3 font-display text-3xl font-bold text-ink sm:text-4xl">
            <RevealText text="Pourquoi choisir TerangaStep" />
          </h2>
        </AnimatedSection>

        <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
          {FEATURES.map((feature, i) => (
            <motion.div
              key={feature.title}
              initial={{ opacity: 0, y: 30 }}
              whileInView={{ opacity: 1, y: 0 }}
              viewport={{ once: true, amount: 0.3 }}
              transition={{ duration: 0.55, delay: i * 0.1, ease: [0.22, 1, 0.36, 1] }}
              className="glass-card group rounded-3xl p-7 transition-transform duration-300 hover:-translate-y-2"
            >
              <motion.div
                whileHover={{ rotate: [0, -10, 10, -6, 0], scale: 1.08 }}
                transition={{ duration: 0.6 }}
                className="mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-violet text-white shadow-glow"
              >
                <feature.icon size={24} />
              </motion.div>
              <h3 className="font-display text-lg font-semibold text-ink">
                {feature.title}
              </h3>
              <p className="mt-2 text-sm leading-relaxed text-ink-light">
                {feature.description}
              </p>
            </motion.div>
          ))}
        </div>
      </div>
    </section>
  );
}
