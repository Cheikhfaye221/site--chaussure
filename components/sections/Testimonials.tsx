"use client";

import { useEffect, useState } from "react";
import { AnimatePresence, motion } from "framer-motion";
import { ChevronLeft, ChevronRight, Quote } from "lucide-react";
import { TESTIMONIALS } from "@/lib/data";
import StarRating from "@/components/ui/StarRating";
import AnimatedSection from "@/components/ui/AnimatedSection";
import RevealText from "@/components/ui/RevealText";
import { cn } from "@/lib/utils";

export default function Testimonials() {
  const [index, setIndex] = useState(0);
  const [direction, setDirection] = useState(1);

  useEffect(() => {
    const interval = setInterval(() => {
      setDirection(1);
      setIndex((i) => (i + 1) % TESTIMONIALS.length);
    }, 5500);
    return () => clearInterval(interval);
  }, []);

  function go(newDirection: number) {
    setDirection(newDirection);
    setIndex((i) => (i + newDirection + TESTIMONIALS.length) % TESTIMONIALS.length);
  }

  const testimonial = TESTIMONIALS[index];

  return (
    <section className="section-y relative overflow-hidden bg-violet-50/60">
      <div className="pointer-events-none absolute -right-32 top-1/2 h-96 w-96 -translate-y-1/2 rounded-full bg-violet-300/20 blur-3xl" />

      <div className="container-px relative mx-auto max-w-4xl">
        <AnimatedSection className="mx-auto mb-12 max-w-2xl text-center">
          <span className="text-sm font-semibold uppercase tracking-widest text-violet-500">
            Ils nous font confiance
          </span>
          <h2 className="mt-3 font-display text-3xl font-bold text-ink sm:text-4xl">
            <RevealText text="Ce que disent nos clients" />
          </h2>
        </AnimatedSection>

        <div className="relative">
          <div className="glass-card relative overflow-hidden rounded-3xl px-6 py-10 sm:px-14 sm:py-14">
            <Quote className="mx-auto mb-4 text-violet-300" size={36} />

            <div className="relative min-h-[190px] sm:min-h-[150px]">
              <AnimatePresence mode="wait" custom={direction}>
                <motion.div
                  key={testimonial.id}
                  custom={direction}
                  initial={{ opacity: 0, x: direction * 40 }}
                  animate={{ opacity: 1, x: 0 }}
                  exit={{ opacity: 0, x: -direction * 40 }}
                  transition={{ duration: 0.45, ease: [0.22, 1, 0.36, 1] }}
                  className="absolute inset-0 flex flex-col items-center text-center"
                >
                  <p className="max-w-xl text-lg leading-relaxed text-ink sm:text-xl">
                    « {testimonial.comment} »
                  </p>
                  <div className="mt-6 flex items-center gap-3">
                    <div className="flex h-11 w-11 items-center justify-center rounded-full bg-gradient-violet text-sm font-bold text-white">
                      {testimonial.avatar}
                    </div>
                    <div className="text-left">
                      <p className="font-display text-sm font-semibold text-ink">
                        {testimonial.name}
                      </p>
                      <p className="text-xs text-ink-light">{testimonial.city}, Sénégal</p>
                    </div>
                  </div>
                  <StarRating rating={testimonial.rating} className="mt-3" size={16} />
                </motion.div>
              </AnimatePresence>
            </div>
          </div>

          <button
            onClick={() => go(-1)}
            data-cursor-hover
            className="absolute -left-3 top-1/2 hidden h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full border border-violet-200 bg-white text-violet-700 shadow-md transition-transform hover:scale-110 sm:flex"
            aria-label="Témoignage précédent"
          >
            <ChevronLeft size={18} />
          </button>
          <button
            onClick={() => go(1)}
            data-cursor-hover
            className="absolute -right-3 top-1/2 hidden h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full border border-violet-200 bg-white text-violet-700 shadow-md transition-transform hover:scale-110 sm:flex"
            aria-label="Témoignage suivant"
          >
            <ChevronRight size={18} />
          </button>
        </div>

        <div className="mt-8 flex items-center justify-center gap-2">
          {TESTIMONIALS.map((t, i) => (
            <button
              key={t.id}
              onClick={() => {
                setDirection(i > index ? 1 : -1);
                setIndex(i);
              }}
              className={cn(
                "h-2 rounded-full transition-all duration-300",
                i === index ? "w-7 bg-violet-600" : "w-2 bg-violet-200"
              )}
              aria-label={`Afficher le témoignage ${i + 1}`}
            />
          ))}
        </div>
      </div>
    </section>
  );
}
