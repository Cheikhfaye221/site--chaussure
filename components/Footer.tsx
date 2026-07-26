import Link from "next/link";
import { Facebook, Instagram, MapPin, Mail, Phone, MessageCircle } from "lucide-react";
import AnimatedSection from "@/components/ui/AnimatedSection";

const PAYMENT_METHODS = ["Wave", "Orange Money", "Paiement à la livraison", "Visa/Mastercard"];

export default function Footer() {
  return (
    <footer className="relative overflow-hidden bg-gradient-footer text-white">
      <div className="pointer-events-none absolute -left-24 -top-24 h-72 w-72 rounded-full bg-violet-400/20 blur-3xl" />
      <div className="pointer-events-none absolute -right-24 bottom-0 h-72 w-72 rounded-full bg-violet-300/10 blur-3xl" />

      <div className="container-px relative mx-auto max-w-7xl py-16">
        <AnimatedSection className="grid grid-cols-1 gap-12 sm:grid-cols-2 lg:grid-cols-4">
          <div>
            <span className="font-display text-2xl font-bold">
              Teranga<span className="text-violet-300">Step</span>
            </span>
            <p className="mt-4 max-w-xs text-sm leading-relaxed text-violet-100/80">
              La référence de la chaussure premium au Sénégal. Style, confort et
              qualité pour toute la famille, livrés où que vous soyez.
            </p>
            <div className="mt-5 flex gap-3">
              {[Instagram, Facebook, MessageCircle].map((Icon, i) => (
                <a
                  key={i}
                  href="#"
                  data-cursor-hover
                  className="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 transition-colors hover:bg-white/20"
                >
                  <Icon size={18} />
                </a>
              ))}
            </div>
          </div>

          <div>
            <h4 className="font-display text-sm font-semibold uppercase tracking-wide text-violet-200">
              Navigation
            </h4>
            <ul className="mt-4 space-y-3 text-sm text-violet-100/80">
              {[
                { href: "/boutique", label: "Boutique" },
                { href: "/nouveautes", label: "Nouveautés" },
                { href: "/a-propos", label: "À propos" },
                { href: "/contact", label: "Contact" },
              ].map((link) => (
                <li key={link.href}>
                  <Link href={link.href} className="transition-colors hover:text-white">
                    {link.label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>

          <div>
            <h4 className="font-display text-sm font-semibold uppercase tracking-wide text-violet-200">
              Contact
            </h4>
            <ul className="mt-4 space-y-3 text-sm text-violet-100/80">
              <li className="flex items-start gap-2">
                <MapPin size={16} className="mt-0.5 shrink-0" />
                Sacré-Cœur 3, Dakar, Sénégal
              </li>
              <li className="flex items-center gap-2">
                <Phone size={16} className="shrink-0" />
                +221 77 123 45 67
              </li>
              <li className="flex items-center gap-2">
                <Mail size={16} className="shrink-0" />
                contact@terangastep.sn
              </li>
            </ul>
          </div>

          <div>
            <h4 className="font-display text-sm font-semibold uppercase tracking-wide text-violet-200">
              Paiement sécurisé
            </h4>
            <ul className="mt-4 flex flex-wrap gap-2">
              {PAYMENT_METHODS.map((method) => (
                <li
                  key={method}
                  className="rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-medium text-violet-50"
                >
                  {method}
                </li>
              ))}
            </ul>
            <p className="mt-5 text-sm text-violet-100/80">
              Livraison rapide à Dakar et dans toutes les régions du Sénégal.
            </p>
          </div>
        </AnimatedSection>

        <div className="mt-14 flex flex-col items-center justify-between gap-4 border-t border-white/10 pt-6 text-xs text-violet-200/70 sm:flex-row">
          <p>© {new Date().getFullYear()} TerangaStep. Tous droits réservés.</p>
          <p>Conçu avec ❤️ à Dakar, Sénégal</p>
        </div>
      </div>
    </footer>
  );
}
