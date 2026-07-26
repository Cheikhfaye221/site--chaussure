"use client";

import { FormEvent, useState } from "react";
import { motion } from "framer-motion";
import { Send, CheckCircle2 } from "lucide-react";
import AnimatedSection from "@/components/ui/AnimatedSection";

export default function Newsletter() {
  const [email, setEmail] = useState("");
  const [submitted, setSubmitted] = useState(false);

  function handleSubmit(e: FormEvent) {
    e.preventDefault();
    if (!email) return;
    setSubmitted(true);
    setEmail("");
    setTimeout(() => setSubmitted(false), 4000);
  }

  return (
    <section className="section-y relative overflow-hidden bg-gradient-violet">
      <div className="pointer-events-none absolute -left-20 top-0 h-72 w-72 rounded-full bg-white/10 blur-3xl" />
      <div className="pointer-events-none absolute -right-20 bottom-0 h-72 w-72 rounded-full bg-violet-900/20 blur-3xl" />

      <div className="container-px relative mx-auto max-w-4xl text-center">
        <AnimatedSection>
          <span className="inline-flex items-center gap-2 rounded-full bg-white/15 px-4 py-1.5 text-sm font-medium text-white backdrop-blur">
            🎁 Offre de bienvenue
          </span>
          <h2 className="mt-5 font-display text-3xl font-bold text-white sm:text-4xl">
            -10% sur votre première commande
          </h2>
          <p className="mx-auto mt-4 max-w-lg text-violet-100">
            Inscrivez-vous à notre newsletter pour recevoir nos offres exclusives,
            nos nouveautés et nos conseils style, directement dans votre boîte mail.
          </p>

          <form
            onSubmit={handleSubmit}
            className="mx-auto mt-8 flex max-w-md flex-col gap-3 sm:flex-row"
          >
            <input
              type="email"
              required
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              placeholder="Votre adresse e-mail"
              className="w-full rounded-full border border-white/30 bg-white/10 px-5 py-3.5 text-white placeholder:text-violet-100/70 outline-none backdrop-blur transition-colors focus:border-white/70"
            />
            <motion.button
              type="submit"
              whileHover={{ scale: 1.05 }}
              whileTap={{ scale: 0.95 }}
              className="flex shrink-0 items-center justify-center gap-2 rounded-full bg-white px-6 py-3.5 font-semibold text-violet-700 shadow-lg transition-colors hover:bg-violet-50"
            >
              {submitted ? (
                <>
                  <CheckCircle2 size={18} /> Merci !
                </>
              ) : (
                <>
                  S&apos;inscrire <Send size={16} />
                </>
              )}
            </motion.button>
          </form>
          <p className="mt-3 text-xs text-violet-100/70">
            Pas de spam, uniquement des offres utiles. Désinscription à tout moment.
          </p>
        </AnimatedSection>
      </div>
    </section>
  );
}
