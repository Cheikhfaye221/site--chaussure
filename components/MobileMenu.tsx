"use client";

import Link from "next/link";
import { AnimatePresence, motion } from "framer-motion";
import { X, Instagram, Facebook, MessageCircle } from "lucide-react";
import { cn } from "@/lib/utils";

interface MobileMenuProps {
  open: boolean;
  onClose: () => void;
  links: { href: string; label: string }[];
  activePath: string;
}

/**
 * Menu mobile en overlay plein écran, animé (slide + fade), avec liens
 * décalés en cascade lors de l'apparition.
 */
export default function MobileMenu({ open, onClose, links, activePath }: MobileMenuProps) {
  return (
    <AnimatePresence>
      {open && (
        <motion.div
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
          className="fixed inset-0 z-[60] lg:hidden"
        >
          <motion.div
            className="absolute inset-0 bg-ink/40 backdrop-blur-sm"
            onClick={onClose}
          />
          <motion.div
            initial={{ x: "100%" }}
            animate={{ x: 0 }}
            exit={{ x: "100%" }}
            transition={{ type: "spring", stiffness: 300, damping: 32 }}
            className="absolute right-0 top-0 flex h-full w-[82%] max-w-sm flex-col bg-white p-8 shadow-2xl"
          >
            <div className="flex items-center justify-between">
              <span className="font-display text-xl font-bold text-ink">
                Teranga<span className="text-violet-600">Step</span>
              </span>
              <button
                onClick={onClose}
                className="flex h-10 w-10 items-center justify-center rounded-full border border-violet-200 text-violet-700"
                aria-label="Fermer le menu"
              >
                <X size={18} />
              </button>
            </div>

            <nav className="mt-10 flex flex-col gap-2">
              {links.map((link, i) => (
                <motion.div
                  key={link.href}
                  initial={{ opacity: 0, x: 24 }}
                  animate={{ opacity: 1, x: 0 }}
                  transition={{ delay: 0.1 + i * 0.06, ease: [0.22, 1, 0.36, 1] }}
                >
                  <Link
                    href={link.href}
                    onClick={onClose}
                    className={cn(
                      "block rounded-xl px-4 py-3 font-display text-lg font-medium transition-colors",
                      activePath === link.href
                        ? "bg-violet-50 text-violet-700"
                        : "text-ink hover:bg-violet-50 hover:text-violet-700"
                    )}
                  >
                    {link.label}
                  </Link>
                </motion.div>
              ))}
            </nav>

            <div className="mt-auto space-y-4">
              <p className="text-sm text-ink-light">
                Livraison partout à Dakar et dans les régions du Sénégal.
              </p>
              <div className="flex gap-3">
                {[Instagram, Facebook, MessageCircle].map((Icon, i) => (
                  <a
                    key={i}
                    href="#"
                    className="flex h-10 w-10 items-center justify-center rounded-full bg-violet-50 text-violet-700 transition-colors hover:bg-violet-100"
                  >
                    <Icon size={18} />
                  </a>
                ))}
              </div>
            </div>
          </motion.div>
        </motion.div>
      )}
    </AnimatePresence>
  );
}
