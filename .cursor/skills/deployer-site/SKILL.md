---
name: deployer-site
description: Déployer le site SneakVerse en production sur Vercel, Netlify ou GitHub Pages.
paths: "package.json,vite.config.ts,index.html"
disable-model-invocation: true
---

# Déployer le site

## Quand utiliser

- Mettre le site en ligne pour le client
- Configurer un domaine personnalisé
- Mettre à jour le site déployé

## Prérequis

```bash
npm install
npm run build    # Vérifie que le build passe
```

Le dossier `dist/` contient le site statique prêt à déployer.

## Vercel (recommandé)

1. Connecter le repo GitHub sur [vercel.com](https://vercel.com)
2. Framework : Vite
3. Build command : `npm run build`
4. Output directory : `dist`
5. Ajouter les variables d'environnement :
   - `VITE_WHATSAPP=33612345678`

## Netlify

1. Connecter le repo sur [netlify.com](https://netlify.com)
2. Build command : `npm run build`
3. Publish directory : `dist`
4. Fichier `_redirects` dans `public/` si SPA :
   ```
   /*    /index.html   200
   ```

## GitHub Pages

Ajouter dans `vite.config.ts` :
```typescript
export default defineConfig({
  base: '/nom-du-repo/',
  // ...
})
```

Puis déployer avec GitHub Actions ou `npm run build && npx gh-pages -d dist`.

## Variables d'environnement

Créer `.env` en production :
```
VITE_WHATSAPP=33612345678
```

## Checklist avant déploiement

- [ ] `npm run build` sans erreur
- [ ] Numéro WhatsApp configuré
- [ ] Photos et textes personnalisés
- [ ] `brandConfig` mis à jour
- [ ] Test mobile et desktop
