---
name: optimiser-performances
description: Optimiser les performances, la fluidité et le temps de chargement du site SneakVerse.
paths: "src/**,vite.config.ts"
---

# Optimiser les performances

## Quand utiliser

- Le site est lent ou saccadé
- Le bundle JavaScript est trop gros
- Problèmes sur mobile

## Optimisations déjà en place

- **Un seul canvas 3D** de fond (`DiamondFogBackground`) + lazy load du showcase 3D
- **Images lazy-load** sur le catalogue
- **Composants mémoïsés** (`memo`) sur les cartes et sections
- **Scroll throttlé** via `requestAnimationFrame`
- **content-visibility** sur les sections
- **dpr limité** à 1.5 sur les canvas Three.js
- **prefers-reduced-motion** désactive les animations lourdes

## Actions possibles

### Réduire les particules 3D
Dans `DiamondFogBackground.tsx` :
```typescript
const DIAMOND_COUNT = 50    // défaut: 80
const FOG_PARTICLE_COUNT = 60  // défaut: 120
```

### Lazy load des sections lourdes
```tsx
const Showcase3D = lazy(() => import('./Showcase3D'))
```

### Optimiser les images
- Utiliser `?w=800&q=80&auto=format&fit=crop` dans les URLs Unsplash
- Remplacer par des images locales dans `public/images/` pour plus de contrôle

### Code splitting Vite
Dans `vite.config.ts` :
```typescript
build: {
  rollupOptions: {
    output: {
      manualChunks: {
        three: ['three', '@react-three/fiber', '@react-three/drei'],
        motion: ['framer-motion'],
      },
    },
  },
},
```

## Diagnostic

```bash
npm run build   # Vérifier la taille du bundle
npm run preview # Tester le build de production
```

Ouvrir Chrome DevTools → Performance → enregistrer un scroll pour identifier les goulots.

## Règles d'or

- Ne jamais mettre plus de 2 canvas Three.js actifs simultanément
- Animer uniquement `transform` et `opacity`
- Utiliser `will-change` avec parcimonie
