# TerangaStep — Boutique e-commerce de chaussures premium 🇸🇳

Site e-commerce complet et moderne pour **TerangaStep**, une boutique de
chaussures haut de gamme basée à Dakar, Sénégal. Direction artistique
blanc & violet, animations fluides (Framer Motion), 100% responsive
mobile-first, avec simulation de paiement adaptée au contexte sénégalais
(Wave, Orange Money, paiement à la livraison).

## ✨ Fonctionnalités

- **Accueil** : hero avec parallaxe, catégories, produits vedettes, section
  "pourquoi nous choisir", témoignages en carrousel, newsletter.
- **Boutique** : catalogue filtrable (catégorie, prix, pointure, marque),
  tri, grille de produits animée.
- **Page produit** : galerie d'images, sélection couleur/pointure, avis
  clients, produits similaires.
- **Panier latéral (drawer)** animé, persistant (localStorage).
- **Checkout** : simulation de paiement Wave / Orange Money / paiement à
  la livraison (UI uniquement, aucune transaction réelle).
- **Nouveautés, À propos, Contact** avec formulaire.
- Micro-interactions : curseur personnalisé, preloader animé, transitions
  de page en fondu, effet tilt 3D sur les cartes produits, reveal de texte
  lettre/mot par mot, animations au scroll.

## 🛠️ Stack technique

- [Next.js 14](https://nextjs.org/) (App Router) + TypeScript
- [Tailwind CSS](https://tailwindcss.com/) — design system personnalisé
- [Framer Motion](https://www.framer.com/motion/) — animations
- [Zustand](https://zustand-demo.pmnd.rs/) — état global du panier (persisté)
- [lucide-react](https://lucide.dev/) — icônes

## 📁 Structure du projet

```
app/                  Routes (App Router) : accueil, boutique, produit, checkout, etc.
components/
  ui/                 Composants réutilisables (Button, RevealText, AnimatedSection, ...)
  sections/           Sections de la page d'accueil (Hero, Categories, ...)
  *.tsx               Composants métier (Header, Footer, ProductCard, CartDrawer, ...)
lib/
  data.ts             Données factices (produits, catégories, témoignages)
  store.ts            Store panier (Zustand)
  types.ts            Types partagés
  utils.ts            Fonctions utilitaires (formatage FCFA, cn, ...)
```

## 🚀 Démarrage

```bash
npm install
npm run dev
```

Le site est alors disponible sur [http://localhost:3000](http://localhost:3000).

### Autres commandes

```bash
npm run build   # Build de production
npm run start   # Démarre le build de production
npm run lint    # Analyse ESLint
```

## 🎨 Design system

- **Couleurs** : blanc (`#FFFFFF`/`#FAFAFA`) en fond dominant, violet
  profond (`#6D28D9`/`#7C3AED`) en accent, violet clair (`#C4B5FD`) pour les
  touches subtiles (voir `tailwind.config.ts`).
- **Typographies** : Space Grotesk (titres) + Inter (texte courant), via
  `next/font/google`.
- **Prix** : affichés en Francs CFA (FCFA) via `formatFCFA()`.

## 📝 Notes

- Toutes les données (produits, avis, témoignages) sont factices, à des
  fins de démonstration.
- Le paiement (Wave, Orange Money, livraison) est simulé côté UI
  uniquement — aucune intégration de paiement réelle n'est effectuée.
- Les images produits proviennent d'Unsplash à des fins d'illustration.
