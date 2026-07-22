---
name: ajouter-animation
description: Ajouter ou modifier des animations Framer Motion, effets de scroll, transitions et micro-interactions sur le site SneakVerse.
paths: "src/components/**,src/hooks/**,src/index.css"
---

# Ajouter des animations

## Quand utiliser

- Ajouter une animation d'entrée sur une section
- Créer un effet hover, tilt, parallax ou reveal
- Modifier la vitesse ou le style des transitions

## Composants d'animation disponibles

| Composant | Fichier | Usage |
|-----------|---------|-------|
| `TextReveal` | `TextReveal.tsx` | Révélation mot par mot |
| `CharReveal` | `TextReveal.tsx` | Révélation lettre par lettre |
| `FadeUp` | `TextReveal.tsx` | Fade + slide vers le haut |
| `MagneticButton` | `MagneticButton.tsx` | Bouton magnétique au survol |
| `Marquee` | `Marquee.tsx` | Bandeau défilant infini |
| `IntroSplash` | `IntroSplash.tsx` | Animation d'intro au chargement |
| `ScrollProgress` | `ScrollProgress.tsx` | Barre de progression du scroll |
| `CursorGlow` | `CursorGlow.tsx` | Curseur personnalisé avec halo |
| `SectionWave` | `SectionWave.tsx` | Séparateur ondulé animé |

## Hooks disponibles

| Hook | Fichier | Usage |
|------|---------|-------|
| `useScrollProgress` | `hooks/useScrollProgress.ts` | Progression du scroll (0-1) |
| `useCountUp` | `hooks/useCountUp.ts` | Compteur animé |
| `useTilt` | `hooks/useTilt.ts` | Effet 3D tilt au survol |

## Pattern Framer Motion standard

```tsx
<motion.div
  initial={{ opacity: 0, y: 40 }}
  whileInView={{ opacity: 1, y: 0 }}
  viewport={{ once: true, margin: '-60px' }}
  transition={{ duration: 0.7, ease: [0.22, 1, 0.36, 1] }}
>
  Contenu
</motion.div>
```

## CSS animations

Définies dans `src/index.css` :
- `.animate-marquee` — défilement lent (30s)
- `.animate-marquee-fast` — défilement rapide (20s)

## Bonnes pratiques

- Toujours respecter `prefers-reduced-motion`
- Utiliser `viewport={{ once: true }}` pour ne pas re-animer au scroll
- Préférer `transform` et `opacity` (GPU) plutôt que `width`/`height`
- Délai en cascade : `delay: index * 0.08`
