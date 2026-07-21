# SneakVerse — Boutique de chaussures 3D

Site vitrine immersif en 3D pour une boutique de chaussures premium. Construit avec React, Three.js et Tailwind CSS.

## Fonctionnalités

- **Expérience 3D immersive** — chaussures en 3D interactives avec rotation et particules
- **Catalogue produits** — chaque modèle visualisable en 3D avec couleurs personnalisées
- **Design premium** — thème sombre, accents dorés, animations fluides
- **Contact direct** — boutons WhatsApp, email et téléphone
- **Responsive** — adapté mobile et desktop

## Démarrage rapide

```bash
npm install
npm run dev
```

Ouvrir [http://localhost:5173](http://localhost:5173)

## Personnalisation

### Ajouter des produits

Modifier `src/data/products.ts` — voir le skill Cursor `/ajouter-produit`

### Changer la marque

Modifier `brandConfig` dans `src/data/products.ts` — voir `/personnaliser-marque`

### Modifier la 3D

Éditer les composants dans `src/components/` — voir `/scene-3d`

## Skills Cursor inclus

| Skill | Description |
|-------|-------------|
| `/ajouter-produit` | Ajouter/modifier des chaussures au catalogue |
| `/scene-3d` | Personnaliser la scène 3D et les animations |
| `/personnaliser-marque` | Adapter couleurs, textes et contact |

## Stack technique

- React 19 + TypeScript + Vite
- Three.js + React Three Fiber + Drei
- Framer Motion (animations UI)
- Tailwind CSS 4

## Build

```bash
npm run build
npm run preview
```

## Licence

Projet personnel — libre d'utilisation pour la boutique de votre ami.
