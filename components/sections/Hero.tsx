"use client";

import { useRef } from "react";
import Image from "next/image";
import Link from "next/link";
import { motion, useScroll, useTransform } from "framer-motion";
import { ArrowRight, Sparkles } from "lucide-react";
import RevealText from "@/components/ui/RevealText";

/**
 * Section Hero : accroche forte, visuel produit en grand format avec léger
 * effet de parallaxe au scroll, et CTA principal vers la boutique.
 */
export default function Hero() {
  const ref = useRef<HTMLDivElement>(null);
  const { scrollYProgress } = useScroll({
    target: ref,
    offset: ["start start", "end start"],
  });

  const imageY = useTransform(scrollYProgress, [0, 1], [0, 140]);
  const contentY = useTransform(scrollYProgress, [0, 1], [0, 60]);
  const opacity = useTransform(scrollYProgress, [0, 0.8], [1, 0]);

  return (
    <section
      ref={ref}
      className="relative flex min-h-[92vh] items-center overflow-hidden bg-gradient-hero pt-24"
    >
      {/* Formes décoratives flottantes */}
      <motion.div
        aria-hidden
        className="absolute -left-20 top-24 h-64 w-64 rounded-full bg-violet-300/30 blur-3xl"
        animate={{ y: [0, -20, 0] }}
        transition={{ duration: 8, repeat: Infinity, ease: "easeInOut" }}
      />
      <motion.div
        aria-hidden
        className="absolute right-0 top-1/3 h-96 w-96 rounded-full bg-violet-400/20 blur-3xl"
        animate={{ y: [0, 30, 0] }}
        transition={{ duration: 10, repeat: Infinity, ease: "easeInOut" }}
      />

      <div className="container-px relative mx-auto grid max-w-7xl grid-cols-1 items-center gap-12 lg:grid-cols-2">
        <motion.div style={{ y: contentY, opacity }} className="relative z-10">
          <motion.div
            initial={{ opacity: 0, y: 16 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 0.2, duration: 0.6 }}
            className="mb-6 inline-flex items-center gap-2 rounded-full border border-violet-200 bg-white/70 px-4 py-1.5 text-sm font-medium text-violet-700 shadow-sm backdrop-blur"
          >
            <Sparkles size={15} />
            Nouvelle collection 2026
          </motion.div>

          <h1 className="font-display text-4xl font-bold leading-[1.08] tracking-tight text-ink sm:text-5xl lg:text-6xl">
            <RevealText
              as="span"
              text="Marchez avec style,"
              className="block"
              splitBy="word"
            />
            <RevealText
              as="span"
              text="vivez la Teranga."
              className="block text-gradient"
              splitBy="word"
              delay={0.35}
            />
          </h1>

          <motion.p
            initial={{ opacity: 0, y: 16 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 0.9, duration: 0.6 }}
            className="mt-6 max-w-lg text-lg leading-relaxed text-ink-light"
          >
            Des chaussures premium pour homme, femme et enfant, pensées pour le
            rythme de vie sénégalais. Livraison rapide à Dakar, paiement Wave,
            Orange Money ou à la livraison.
          </motion.p>

          <motion.div
            initial={{ opacity: 0, y: 16 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 1.05, duration: 0.6 }}
            className="mt-9 flex flex-wrap items-center gap-4"
          >
            <Link
              href="/boutique"
              data-cursor-hover
              className="group inline-flex items-center gap-2 rounded-full bg-gradient-violet px-8 py-4 text-base font-medium text-white shadow-glow transition-all duration-300 hover:scale-105 hover:shadow-glow-lg"
            >
              Découvrir la collection
              <ArrowRight
                size={18}
                className="transition-transform duration-300 group-hover:translate-x-1"
              />
            </Link>
            <Link
              href="/a-propos"
              data-cursor-hover
              className="inline-flex items-center gap-2 rounded-full border border-violet-200 bg-white/60 px-8 py-4 text-base font-medium text-violet-700 backdrop-blur transition-all duration-300 hover:border-violet-400 hover:bg-white"
            >
              Notre histoire
            </Link>
          </motion.div>

          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            transition={{ delay: 1.3, duration: 0.6 }}
            className="mt-12 flex items-center gap-8"
          >
            {[
              ["+3 200", "Clients satisfaits"],
              ["48", "Régions livrées"],
              ["4.8/5", "Note moyenne"],
            ].map(([value, label]) => (
              <div key={label}>
                <p className="font-display text-2xl font-bold text-violet-700">{value}</p>
                <p className="text-xs text-ink-light">{label}</p>
              </div>
            ))}
          </motion.div>
        </motion.div>

        <motion.div
          style={{ y: imageY }}
          initial={{ opacity: 0, scale: 0.9 }}
          animate={{ opacity: 1, scale: 1 }}
          transition={{ duration: 0.9, ease: [0.22, 1, 0.36, 1] }}
          className="relative z-10 mx-auto aspect-square w-full max-w-lg"
        >
          <div className="absolute inset-8 rounded-full bg-gradient-violet opacity-20 blur-3xl" />
          <motion.div
            animate={{ y: [0, -18, 0], rotate: [-3, 3, -3] }}
            transition={{ duration: 7, repeat: Infinity, ease: "easeInOut" }}
            className="relative h-full w-full"
          >
            <Image
              src="https://images.unsplash.com/photo-1543508282-6319a3e2621f?auto=format&fit=crop&w=1200&q=80"
              alt="Chaussure premium TerangaStep"
              fill
              priority
              sizes="(max-width: 1024px) 80vw, 40vw"
              className="rounded-[2.5rem] object-cover shadow-glow-lg"
            />
          </motion.div>

          <motion.div
            initial={{ opacity: 0, x: 20, y: 20 }}
            animate={{ opacity: 1, x: 0, y: 0 }}
            transition={{ delay: 1.1, duration: 0.6 }}
            className="glass-card absolute -left-6 bottom-6 flex items-center gap-3 rounded-2xl px-4 py-3 sm:-left-10"
          >
            <div className="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-violet text-white">
              <Sparkles size={16} />
            </div>
            <div>
              <p className="text-xs text-ink-light">Livraison</p>
              <p className="font-display text-sm font-bold text-ink">24h à Dakar</p>
            </div>
          </motion.div>
        </motion.div>
      </div>
    </section>
  );
}
