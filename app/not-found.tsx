import Link from "next/link";

export default function NotFound() {
  return (
    <section className="flex min-h-[70vh] flex-col items-center justify-center px-6 pt-24 text-center">
      <p className="font-display text-8xl font-bold text-gradient">404</p>
      <h1 className="mt-4 font-display text-2xl font-bold text-ink">
        Cette page a pris la clé des champs
      </h1>
      <p className="mt-2 max-w-md text-ink-light">
        La page que vous cherchez n&apos;existe pas ou a été déplacée. Retournez à
        la boutique pour continuer votre shopping.
      </p>
      <Link
        href="/"
        className="mt-8 inline-flex items-center justify-center rounded-full bg-gradient-violet px-8 py-3.5 font-medium text-white shadow-glow transition-transform hover:scale-105"
      >
        Retour à l&apos;accueil
      </Link>
    </section>
  );
}
