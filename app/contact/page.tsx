import type { Metadata } from "next";
import ContactForm from "@/components/ContactForm";
import AnimatedSection from "@/components/ui/AnimatedSection";
import RevealText from "@/components/ui/RevealText";
import { MapPin, Phone, Mail, Clock } from "lucide-react";

export const metadata: Metadata = {
  title: "Contact — TerangaStep",
  description: "Contactez l'équipe TerangaStep à Dakar pour toute question sur vos commandes.",
};

const INFOS = [
  { icon: MapPin, title: "Adresse", value: "Sacré-Cœur 3, Dakar, Sénégal" },
  { icon: Phone, title: "Téléphone", value: "+221 77 123 45 67" },
  { icon: Mail, title: "E-mail", value: "contact@terangastep.sn" },
  { icon: Clock, title: "Horaires", value: "Lun - Sam, 9h - 19h" },
];

export default function ContactPage() {
  return (
    <section className="bg-white-soft pb-24 pt-32">
      <div className="container-px mx-auto max-w-7xl">
        <AnimatedSection className="mx-auto mb-14 max-w-2xl text-center">
          <span className="text-sm font-semibold uppercase tracking-widest text-violet-500">
            Nous contacter
          </span>
          <h1 className="mt-3 font-display text-3xl font-bold text-ink sm:text-4xl">
            <RevealText text="Une question ? Écrivez-nous" />
          </h1>
          <p className="mt-4 text-ink-light">
            Notre équipe basée à Dakar vous répond sous 24h, du lundi au samedi.
          </p>
        </AnimatedSection>

        <div className="grid grid-cols-1 gap-10 lg:grid-cols-[1fr_1.3fr]">
          <AnimatedSection className="space-y-5">
            {INFOS.map((info) => (
              <div key={info.title} className="glass-card flex items-start gap-4 rounded-2xl p-5">
                <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-violet text-white">
                  <info.icon size={19} />
                </div>
                <div>
                  <p className="text-sm font-semibold text-ink">{info.title}</p>
                  <p className="mt-0.5 text-sm text-ink-light">{info.value}</p>
                </div>
              </div>
            ))}

            <div className="relative aspect-video overflow-hidden rounded-2xl bg-gradient-violet">
              <div className="absolute inset-0 flex items-center justify-center text-center text-white/90">
                <div>
                  <MapPin className="mx-auto mb-2" size={28} />
                  <p className="text-sm">Carte — Sacré-Cœur 3, Dakar</p>
                </div>
              </div>
            </div>
          </AnimatedSection>

          <AnimatedSection delay={0.15} className="glass-card rounded-3xl p-8">
            <ContactForm />
          </AnimatedSection>
        </div>
      </div>
    </section>
  );
}
