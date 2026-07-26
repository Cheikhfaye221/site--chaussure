import type { Metadata } from "next";
import Image from "next/image";
import { Heart, Leaf, Users, Award } from "lucide-react";
import AnimatedSection from "@/components/ui/AnimatedSection";
import RevealText from "@/components/ui/RevealText";

export const metadata: Metadata = {
  title: "À propos — TerangaStep",
  description:
    "Découvrez l'histoire de TerangaStep, la boutique de chaussures premium née à Dakar, au Sénégal.",
};

const VALUES = [
  {
    icon: Heart,
    title: "Passion locale",
    description: "Une équipe 100% sénégalaise passionnée de mode et de style.",
  },
  {
    icon: Award,
    title: "Qualité exigeante",
    description: "Chaque paire est sélectionnée et contrôlée avec le plus grand soin.",
  },
  {
    icon: Users,
    title: "Proche de vous",
    description: "Un service client disponible et à l'écoute, 7 jours sur 7.",
  },
  {
    icon: Leaf,
    title: "Engagement durable",
    description: "Des partenariats responsables et un emballage éco-conçu.",
  },
];

export default function AProposPage() {
  return (
    <>
      <section className="relative overflow-hidden bg-gradient-hero pt-32">
        <div className="container-px relative mx-auto max-w-5xl pb-20 text-center">
          <span className="inline-flex items-center gap-2 rounded-full border border-violet-200 bg-white/70 px-4 py-1.5 text-sm font-medium text-violet-700 backdrop-blur">
            Notre histoire
          </span>
          <h1 className="mt-6 font-display text-4xl font-bold text-ink sm:text-5xl">
            <RevealText text="Née à Dakar, portée par la Teranga" />
          </h1>
          <p className="mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-ink-light">
            TerangaStep est bien plus qu&apos;une boutique de chaussures : c&apos;est un
            hommage à l&apos;hospitalité et à l&apos;élégance sénégalaises, pensé pour
            accompagner chaque pas de nos clients, de Dakar à Ziguinchor.
          </p>
        </div>
      </section>

      <section className="section-y bg-white">
        <div className="container-px mx-auto grid max-w-7xl grid-cols-1 items-center gap-12 lg:grid-cols-2">
          <AnimatedSection className="relative aspect-[4/3] overflow-hidden rounded-3xl shadow-glow-lg">
            <Image
              src="https://images.unsplash.com/photo-1519415943484-9fa1873496d4?auto=format&fit=crop&w=1200&q=80"
              alt="Atelier TerangaStep"
              fill
              sizes="(max-width: 1024px) 100vw, 50vw"
              className="object-cover"
            />
          </AnimatedSection>

          <AnimatedSection delay={0.15}>
            <span className="text-sm font-semibold uppercase tracking-widest text-violet-500">
              Depuis 2021
            </span>
            <h2 className="mt-3 font-display text-3xl font-bold text-ink">
              Une ambition : démocratiser la chaussure premium au Sénégal
            </h2>
            <p className="mt-5 leading-relaxed text-ink-light">
              Fondée à Dakar par une équipe de passionnés, TerangaStep est née d&apos;un
              constat simple : trouver des chaussures de qualité, stylées et
              adaptées au climat sénégalais restait un vrai défi. Nous avons décidé
              de créer une expérience d&apos;achat en ligne fluide, rassurante
              (paiement à la livraison, Wave, Orange Money) et livrée rapidement,
              partout au pays.
            </p>
            <p className="mt-4 leading-relaxed text-ink-light">
              Aujourd&apos;hui, plus de 3 200 clients nous font confiance pour habiller
              leurs pieds, du quartier de Sacré-Cœur aux plages de Saly.
            </p>
          </AnimatedSection>
        </div>
      </section>

      <section className="section-y bg-violet-50/60">
        <div className="container-px mx-auto max-w-7xl">
          <AnimatedSection className="mx-auto mb-14 max-w-2xl text-center">
            <span className="text-sm font-semibold uppercase tracking-widest text-violet-500">
              Nos valeurs
            </span>
            <h2 className="mt-3 font-display text-3xl font-bold text-ink sm:text-4xl">
              Ce qui nous anime au quotidien
            </h2>
          </AnimatedSection>

          <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
            {VALUES.map((value, i) => (
              <AnimatedSection
                key={value.title}
                delay={i * 0.1}
                className="glass-card rounded-3xl p-7 text-center"
              >
                <div className="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-violet text-white shadow-glow">
                  <value.icon size={24} />
                </div>
                <h3 className="font-display text-lg font-semibold text-ink">
                  {value.title}
                </h3>
                <p className="mt-2 text-sm leading-relaxed text-ink-light">
                  {value.description}
                </p>
              </AnimatedSection>
            ))}
          </div>
        </div>
      </section>
    </>
  );
}
