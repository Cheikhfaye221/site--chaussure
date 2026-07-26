"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { motion } from "framer-motion";
import { ShoppingBag, Menu } from "lucide-react";
import { cn } from "@/lib/utils";
import { useCartStore } from "@/lib/store";
import MobileMenu from "@/components/MobileMenu";

const NAV_LINKS = [
  { href: "/", label: "Accueil" },
  { href: "/boutique", label: "Boutique" },
  { href: "/nouveautes", label: "Nouveautés" },
  { href: "/a-propos", label: "À propos" },
  { href: "/contact", label: "Contact" },
];

export default function Header() {
  const [scrolled, setScrolled] = useState(false);
  const [mobileOpen, setMobileOpen] = useState(false);
  const pathname = usePathname();
  const totalItems = useCartStore((s) => s.totalItems());
  const openCart = useCartStore((s) => s.openCart);

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 12);
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => window.removeEventListener("scroll", onScroll);
  }, []);

  return (
    <>
      <header
        className={cn(
          "fixed inset-x-0 top-0 z-50 transition-all duration-500 ease-premium",
          scrolled
            ? "bg-white/80 backdrop-blur-xl shadow-[0_4px_30px_-10px_rgba(109,40,217,0.25)] border-b border-violet-100"
            : "bg-transparent"
        )}
      >
        <div className="container-px mx-auto flex h-20 max-w-7xl items-center justify-between">
          <Link href="/" data-cursor-hover className="flex items-center gap-2">
            <motion.span
              whileHover={{ rotate: -8, scale: 1.05 }}
              className="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-violet text-white shadow-glow"
            >
              <span className="font-display text-lg font-bold">T</span>
            </motion.span>
            <span className="font-display text-xl font-bold tracking-tight text-ink">
              Teranga<span className="text-violet-600">Step</span>
            </span>
          </Link>

          <nav className="hidden items-center gap-1 lg:flex">
            {NAV_LINKS.map((link) => {
              const active = pathname === link.href;
              return (
                <Link
                  key={link.href}
                  href={link.href}
                  data-cursor-hover
                  className="relative px-4 py-2 text-sm font-medium text-ink-light transition-colors hover:text-violet-700"
                >
                  {link.label}
                  {active && (
                    <motion.span
                      layoutId="nav-active"
                      className="absolute inset-x-3 -bottom-0.5 h-0.5 rounded-full bg-gradient-violet"
                      transition={{ type: "spring", stiffness: 380, damping: 30 }}
                    />
                  )}
                </Link>
              );
            })}
          </nav>

          <div className="flex items-center gap-2 sm:gap-3">
            <motion.button
              onClick={openCart}
              data-cursor-hover
              whileHover={{ scale: 1.08 }}
              whileTap={{ scale: 0.94 }}
              className="relative flex h-11 w-11 items-center justify-center rounded-full border border-violet-200 bg-white/70 text-violet-700 shadow-sm backdrop-blur transition-colors hover:border-violet-400"
              aria-label="Ouvrir le panier"
            >
              <ShoppingBag size={20} />
              {totalItems > 0 && (
                <motion.span
                  key={totalItems}
                  initial={{ scale: 0 }}
                  animate={{ scale: 1 }}
                  transition={{ type: "spring", stiffness: 500, damping: 15 }}
                  className="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-violet-700 px-1 text-[11px] font-bold text-white"
                >
                  {totalItems}
                </motion.span>
              )}
            </motion.button>

            <button
              onClick={() => setMobileOpen(true)}
              data-cursor-hover
              className="flex h-11 w-11 items-center justify-center rounded-full border border-violet-200 bg-white/70 text-violet-700 backdrop-blur lg:hidden"
              aria-label="Ouvrir le menu"
            >
              <Menu size={20} />
            </button>
          </div>
        </div>
      </header>

      <MobileMenu
        open={mobileOpen}
        onClose={() => setMobileOpen(false)}
        links={NAV_LINKS}
        activePath={pathname}
      />
    </>
  );
}
