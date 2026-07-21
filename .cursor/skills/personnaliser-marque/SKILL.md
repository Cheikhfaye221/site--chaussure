---
name: personnaliser-marque
description: Personnaliser l'identité visuelle, les textes, les couleurs de marque et les informations de contact du site SneakVerse.
paths: "src/data/products.ts,src/index.css,src/components/**"
---

# Personnaliser la marque

## Quand utiliser

- Changer le nom de la boutique, le slogan, les coordonnées
- Adapter la palette de couleurs (or, fond sombre, accents)
- Traduire ou modifier les textes du site
- Configurer WhatsApp, email, Instagram, téléphone

## Informations de contact

Modifier `brandConfig` dans `src/data/products.ts` :

```typescript
export const brandConfig = {
  name: "NomDeLaBoutique",
  tagline: "Votre slogan ici",
  contact: {
    phone: "+33 6 XX XX XX XX",
    email: "contact@boutique.fr",
    instagram: "@compte_instagram",
    whatsapp: "336XXXXXXXX",  // sans + ni espaces
  },
}
```

## Palette de couleurs

Les couleurs sont définies dans `src/index.css` via `@theme` :

| Variable | Usage | Défaut |
|----------|-------|--------|
| `--color-violet` | Accents, boutons, titres | `#7c3aed` |
| `--color-violet-light` | Hover, dégradés | `#a78bfa` |
| `--color-violet-pale` | Fonds, brouillard | `#ede9fe` |
| `--color-violet-fog` | Fond principal | `#f5f3ff` |
| `--color-ink` | Texte principal | `#1e1b4b` |
| `--color-ink-muted` | Texte secondaire | `#6b7280` |

## Typographie

Polices chargées dans `index.html` :
- **Bebas Neue** — titres display (`font-display`)
- **Outfit** — texte courant (`font-body`)

Pour changer, modifier le lien Google Fonts dans `index.html` et les variables dans `@theme`.

## Textes des sections

| Section | Fichier |
|---------|---------|
| Hero (accroche, stats) | `src/components/Hero.tsx` |
| Collection (titre) | `src/components/ProductGallery.tsx` |
| Avantages | `src/components/Features.tsx` |
| Contact | `src/components/Contact.tsx` |
| Navigation | `src/components/Navbar.tsx` |

## Variable d'environnement WhatsApp

Créer un fichier `.env` à la racine :
```
VITE_WHATSAPP=33612345678
```

Utilisée dans `ProductCard.tsx` pour les liens de commande individuels.

## Déploiement

```bash
npm run build    # génère dist/
npm run preview  # prévisualiser le build
```

Le site est statique — déployable sur Vercel, Netlify, GitHub Pages ou tout hébergeur statique.
