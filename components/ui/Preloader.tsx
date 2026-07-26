"use client";

import { useEffect, useState } from "react";
import { AnimatePresence, motion } from "framer-motion";

/**
 * Preloader animé affiché au premier chargement du site : le logo se
 * dessine (stroke SVG) puis pulse doucement en violet avant de disparaître.
 */
export default function Preloader() {
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const alreadyShown = sessionStorage.getItem("ts-preloader-shown");
    if (alreadyShown) {
      setLoading(false);
      return;
    }

    const timer = setTimeout(() => {
      setLoading(false);
      sessionStorage.setItem("ts-preloader-shown", "true");
    }, 1900);

    return () => clearTimeout(timer);
  }, []);

  return (
    <AnimatePresence>
      {loading && (
        <motion.div
          className="fixed inset-0 z-[10000] flex flex-col items-center justify-center bg-white"
          initial={{ opacity: 1 }}
          exit={{ opacity: 0, transition: { duration: 0.6, ease: [0.22, 1, 0.36, 1] } }}
        >
          <svg
            width="88"
            height="88"
            viewBox="0 0 88 88"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
          >
            <motion.circle
              cx="44"
              cy="44"
              r="38"
              stroke="#DDD6FE"
              strokeWidth="4"
            />
            <motion.circle
              cx="44"
              cy="44"
              r="38"
              stroke="#7C3AED"
              strokeWidth="4"
              strokeLinecap="round"
              initial={{ pathLength: 0 }}
              animate={{ pathLength: 1 }}
              transition={{ duration: 1.2, ease: [0.22, 1, 0.36, 1] }}
            />
            <motion.path
              d="M27 46 L38 57 L61 32"
              stroke="#6D28D9"
              strokeWidth="5"
              strokeLinecap="round"
              strokeLinejoin="round"
              fill="none"
              initial={{ pathLength: 0, opacity: 0 }}
              animate={{ pathLength: 1, opacity: 1 }}
              transition={{ duration: 0.6, delay: 1.1, ease: "easeOut" }}
            />
          </svg>
          <motion.p
            className="mt-5 font-display text-lg font-semibold tracking-wide text-violet-700"
            initial={{ opacity: 0, y: 8 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 0.3, duration: 0.5 }}
          >
            TerangaStep
          </motion.p>
          <motion.div
            className="mt-3 h-1 w-32 overflow-hidden rounded-full bg-violet-100"
          >
            <motion.div
              className="h-full w-full bg-gradient-violet"
              initial={{ x: "-100%" }}
              animate={{ x: "100%" }}
              transition={{ duration: 1.1, repeat: Infinity, ease: "linear" }}
            />
          </motion.div>
        </motion.div>
      )}
    </AnimatePresence>
  );
}
