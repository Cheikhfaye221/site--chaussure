---
name: scene-3d
description: Modifier la scène 3D, le modèle de chaussure, les animations et les effets visuels. Utiliser pour personnaliser l'expérience immersive Three.js.
paths: "src/components/ShoeModel.tsx,src/components/Scene3D.tsx,src/components/Particles.tsx"
---

# Personnaliser la scène 3D

## Quand utiliser

- Modifier l'apparence 3D des chaussures
- Ajuster les animations (rotation, flottement)
- Changer l'éclairage, les particules ou l'environnement
- Importer un modèle GLTF/GLB à la place du modèle procédural

## Architecture

| Fichier | Rôle |
|---------|------|
| `ShoeModel.tsx` | Modèle 3D procédural de la chaussure (géométries Three.js) |
| `Scene3D.tsx` | Scène principale du hero (Canvas, lumières, ombres) |
| `Particles.tsx` | Particules dorées en arrière-plan |
| `ProductCard.tsx` | Mini-scène 3D interactive par produit (OrbitControls) |

## Modifier le modèle de chaussure

Le modèle actuel est procédural (RoundedBox, sphères, tores). Pour ajuster :
- Changer les dimensions dans les `args` de chaque géométrie
- Modifier `roughness` et `metalness` des matériaux pour le rendu
- Les couleurs viennent des props `colors` passées depuis `products.ts`

## Importer un modèle GLTF

```tsx
import { useGLTF } from '@react-three/drei'

function ShoeGLTF({ url }: { url: string }) {
  const { scene } = useGLTF(url)
  return <primitive object={scene} scale={1.5} />
}
```

Placer les fichiers `.glb` dans `public/models/` et référencer `/models/nom.glb`.

## Ajuster les animations

Dans `ShoeModel.tsx`, le hook `useFrame` contrôle :
- `rotationSpeed` — vitesse de rotation sur l'axe Y
- `floatIntensity` — amplitude du mouvement vertical
- `rotation.z` — légère inclinaison oscillante

## Éclairage

Dans `Scene3D.tsx` :
- `spotLight` blanc — lumière principale
- `spotLight` doré — accent chaud
- `pointLight` rose — lumière d'ambiance
- `Environment preset="city"` — réflexions environnementales (changer le preset : sunset, studio, warehouse…)

## Performance

- Le `dpr={[1, 2]}` limite la résolution sur mobile
- Réduire `Particles count` si les perfs sont faibles
- Utiliser `Suspense` pour le chargement des modèles GLTF
