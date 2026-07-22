---
name: seo-referencement
description: Optimiser le référencement SEO, les meta tags et le partage social du site SneakVerse.
paths: "index.html,src/data/products.ts,public/**"
---

# SEO et référencement

## Quand utiliser

- Améliorer le référencement Google
- Configurer le partage sur réseaux sociaux
- Ajouter un favicon ou sitemap

## Meta tags principaux

Modifier `index.html` :

```html
<title>SneakVerse — Chaussures Premium en 3D</title>
<meta name="description" content="Boutique de chaussures premium avec expérience 3D immersive. Livraison 24h." />
<meta name="keywords" content="chaussures, sneakers, boutique, 3D, premium" />
<link rel="canonical" href="https://votre-domaine.fr" />
```

## Open Graph (partage Facebook/WhatsApp)

```html
<meta property="og:title" content="SneakVerse — Chaussures Premium" />
<meta property="og:description" content="Découvrez nos sneakers en expérience 3D" />
<meta property="og:image" content="https://votre-domaine.fr/og-image.jpg" />
<meta property="og:url" content="https://votre-domaine.fr" />
<meta property="og:type" content="website" />
```

## Twitter Card

```html
<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:title" content="SneakVerse" />
<meta name="twitter:description" content="Chaussures premium en 3D" />
<meta name="twitter:image" content="https://votre-domaine.fr/og-image.jpg" />
```

## Image OG

Créer une image 1200×630px et la placer dans `public/og-image.jpg`.

## Données structurées (JSON-LD)

Ajouter dans `index.html` avant `</head>` :

```html
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Store",
  "name": "SneakVerse",
  "description": "Boutique de chaussures premium",
  "url": "https://votre-domaine.fr",
  "telephone": "+33612345678"
}
</script>
```

## Bonnes pratiques

- Chaque image produit doit avoir un `alt` descriptif (déjà en place)
- Titres hiérarchiques : un seul `<h1>` par page (dans Hero)
- URLs propres si multi-pages futures
- Créer un `public/robots.txt` et `public/sitemap.xml` au déploiement
