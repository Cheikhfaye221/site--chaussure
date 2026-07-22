---
name: creer-section
description: Créer une nouvelle section de page pour le site SneakVerse (hero, galerie, témoignages, etc.).
paths: "src/components/**,src/App.tsx,src/data/**"
---

# Créer une nouvelle section

## Quand utiliser

- Ajouter une section FAQ, blog, équipe, partenaires, etc.
- Réorganiser les sections de la page

## Étapes

1. **Créer le composant** dans `src/components/MaSection.tsx`
2. **Ajouter les données** si nécessaire dans `src/data/content.ts` ou `products.ts`
3. **Importer dans App.tsx** et placer dans `<main>`
4. **Ajouter le lien** dans `Navbar.tsx` si la section est dans le menu
5. **Ajouter un `id`** sur la `<section>` pour la navigation ancres

## Template de section

```tsx
import { motion } from 'framer-motion'
import TextReveal, { FadeUp } from './TextReveal'

export default function MaSection() {
  return (
    <section id="ma-section" className="relative py-28 px-6 section-content">
      <div className="max-w-7xl mx-auto">
        <TextReveal className="text-violet text-sm uppercase tracking-[0.3em] mb-4 font-medium block">
          Sous-titre
        </TextReveal>
        <h2 className="font-display text-6xl md:text-7xl tracking-wide text-ink">
          TITRE <span className="gradient-text">ACCENT</span>
        </h2>
        <FadeUp delay={0.2}>
          <p className="text-ink-muted mt-6">Contenu...</p>
        </FadeUp>
      </div>
    </section>
  )
}
```

## Sections existantes

| Section | ID | Fichier |
|---------|-----|---------|
| Hero | `#accueil` | `Hero.tsx` |
| Showcase 3D | `#showcase` | `Showcase3D.tsx` |
| Collection | `#collection` | `ProductGallery.tsx` |
| Lookbook | `#lookbook` | `Lookbook.tsx` |
| Avantages | `#features` | `Features.tsx` |
| Témoignages | `#avis` | `Testimonials.tsx` |
| Contact | `#contact` | `Contact.tsx` |

## Séparateurs

Utiliser `<SectionWave />` ou `<SectionWave flip />` entre les sections pour un effet ondulé.
