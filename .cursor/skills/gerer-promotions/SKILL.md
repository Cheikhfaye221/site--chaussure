---
name: gerer-promotions
description: Gérer les bannières promotionnelles, codes promo et offres spéciales du site SneakVerse.
paths: "src/data/content.ts,src/components/PromoStrip.tsx"
---

# Gérer les promotions

## Quand utiliser

- Activer/désactiver une promotion
- Changer le texte ou le code promo
- Modifier la date de fin d'offre

## Configuration

Modifier `promoConfig` dans `src/data/content.ts` :

```typescript
export const promoConfig = {
  active: true,                              // false pour masquer la bannière
  text: '🔥 -20% sur toute la collection — Code : SNEAK20',
  endDate: '2026-08-31',
}
```

## Comportement

- La bannière `PromoStrip` s'affiche en haut du site (sous l'intro)
- Texte défilant en boucle avec animation `animate-marquee-fast`
- Dégradé violet, texte blanc

## Personnalisation avancée

Pour changer les couleurs de la bannière, éditer `src/components/PromoStrip.tsx` :
- Classe `bg-gradient-to-r from-violet via-violet-light to-violet`

## Ajouter une promo sur un produit

Dans `src/data/products.ts`, modifier le champ `tag` :
```typescript
tag: "🔥 -30%",
```

Ou ajouter un champ `originalPrice` pour afficher un prix barré (nécessite modification de `ProductCard.tsx`).
