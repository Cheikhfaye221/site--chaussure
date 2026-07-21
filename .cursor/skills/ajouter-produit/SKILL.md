---
name: ajouter-produit
description: Ajouter ou modifier un produit (chaussure) dans le catalogue SneakVerse. Utiliser quand l'utilisateur veut ajouter, supprimer ou mettre à jour une paire de chaussures.
paths: "src/data/products.ts,src/components/ProductCard.tsx"
---

# Ajouter un produit au catalogue

## Quand utiliser

- L'utilisateur veut ajouter une nouvelle paire de chaussures
- Modifier le prix, la description ou les couleurs d'un produit existant
- Supprimer un produit du catalogue

## Instructions

1. Ouvrir `src/data/products.ts`
2. Ajouter un objet dans le tableau `products` avec cette structure :

```typescript
{
  id: "slug-unique",        // kebab-case, unique
  name: "Nom du modèle",
  brand: "SneakVerse",
  price: 199,
  description: "Description courte et accrocheuse.",
  image: "https://url-de-la-photo.jpg",  // photo HD de la chaussure
  colors: {
    primary: "#hex",        // couleur principale de la tige
    secondary: "#hex",      // talon, langue
    accent: "#hex",         // swoosh, détails
    sole: "#hex",           // semelle
  },
  tag: "Nouveau",           // badge affiché sur la carte
  featured: true,           // optionnel — met en avant dans le hero
}
```

3. Les couleurs `colors` contrôlent directement le rendu 3D du modèle procédural dans `ShoeModel.tsx`
4. Pour personnaliser les infos de contact (WhatsApp, email), modifier `brandConfig` dans le même fichier
5. Vérifier que le build passe : `npm run build`

## Conseils

- Utiliser des couleurs contrastées pour un rendu 3D impactant
- Garder les descriptions sous 120 caractères
- Le lien WhatsApp dans ProductCard utilise automatiquement le nom du produit
