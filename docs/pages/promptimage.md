# Prompts d'illustration — plaquette OptiSight

Cinq visuels à générer, puis à déposer dans `docs/pages/img/` sous les noms indiqués
(quatre illustrations + un logo qui remplace `docs/pages/logo.png`).
Charte Cadoles 2024 : bleu marine `#0F2F3F`, cyan `#6FC7E2`, azur `#329ACA`, orange `#FF974A`,
secondaires `#214DA9`, `#65C148`, `#FFEB3D`, `#FF2F17`, `#FB3199`.
Style : photographie éditoriale nette, lumière froide, surfaces mates, pas de dégradé décoratif,
pas de verre dépoli. **Aucun logo, aucune marque, aucun texte lisible, aucun visage reconnaissable.**

Négatif commun à tous les prompts :
`logo, brand, trademark, apple, microsoft, google, wordmark, text overlay, watermark, signature, readable letters, real UI labels, glossy plastic, purple gradient, neon haze, distortion, extra fingers, blurry`

---

## 1. `docs/pages/img/hero-audit.jpg` — bandeau d'accueil

Format : **16:9**, 1600 × 900 minimum (1920 × 1080 recommandé).

```
Editorial wide photograph of a clean analyst workspace seen at a slight angle: plain dark monitor showing abstract out-of-focus data visualisation with soft cyan and orange chart lines, notebook, simple pen, glass of water, pale desk surface. Cold soft daylight from the left, navy and cyan tones, single small orange accent. No readable text or numbers on screen, no logos, no brands, no people, no faces. Institutional, technical, matte, sharp focus.
```

## 2. `docs/pages/img/analysis-scores.jpg` — moteurs d'analyse

Format : **16:9**, 1280 × 720 minimum.

```
Editorial photograph of three translucent-free matte paper cards laid on a pale desk, each showing a simple abstract gauge or horizontal bar chart drawn in cyan, azure and one orange bar, no readable numbers or words. Cold daylight, soft shadows, neutral office background, precise and orderly. No screens with text, no logos, no brand marks, no people.
```

## 3. `docs/pages/img/findings-inspect.jpg` — diagnostic mesuré

Format : **16:9**, 1280 × 720 minimum.

```
Close-up editorial photograph of a magnifying glass resting over a printed interface wireframe on a pale desk, abstract boxes and a colour swatch strip in cyan, navy and orange, grid lines only, no readable text. Cold soft light, shallow depth of field, matte paper, technical and precise. No logos, no brands, no people, no real UI screens.
```

## 4. `docs/pages/img/findings-prioritize.jpg` — priorisation des corrections

Format : **16:9**, 1280 × 720 minimum.

```
Editorial photograph of an open plain paper notebook on a pale desk with an unordered list of horizontal lines, a few lines marked with simple orange checkmarks, a cyan sticky flag at the top of the page, simple pen beside it. Abstract lines only, no readable words, no numbers. Cold soft daylight, shallow depth of field, matte paper, orderly and calm. No logos, no brands, no people, no screens, no real UI.
```

---

## Logo (`docs/pages/logo.png`) — voir section 5 ci-dessous

## 5. `docs/pages/logo.png` — logo / icône OptiSight

Format : **carré 1:1**, 512 × 512 px minimum (1024 × 1024 recommandé), **PNG à fond transparent**.
Le rendu doit rester lisible à 40 px (taille d'affichage dans l'en-tête) et à 16 px (favicon).
Palette stricte : marine `#0F2F3F`, cyan `#6FC7E2`, azur `#329ACA`, orange `#FF974A` en seul accent.

```
Flat vector app icon for "OptiSight", a web accessibility and quality auditing tool. A clean geometric badge: rounded square in deep navy #0F2F3F with a subtle azure #329ACA inner ring; inside, a stylised eye formed by a cyan #6FC7E2 almond and a navy pupil, combined with a simple ascending gauge bar or checkmark stroke in orange #FF974A as the single accent. Minimal, precise, symmetric, solid flat fills only, no gradient, no shadow, no bevel, no glossy effect. Transparent background outside the badge, generous padding (~12% margin), no text, no letters, no wordmark, no photo, no person. Crisp edges, crisp at small size, institutional, trustworthy, modern open-source brand mark.
```

Négatif spécifique au logo (à utiliser à la place du négatif commun, qui interdit « logo ») :
`text, letters, wordmark, typography, gradient, drop shadow, bevel, 3D, glossy highlight, photographic, realistic, hands, face, person, cluttered details, thin hairlines, more than 3 colours, off-brand purple, pink, green, red, cropped shape, white background, checkered transparency pattern, watermark, extra circles, distorted symmetry`

Variante monochrome (optionnelle, pour favicon ou fond sombre) : même prompt en remplaçant les couleurs
par `single flat white #F2F7F9 shape on transparent background, one solid colour only`.

Après génération : exporter en PNG transparent 512 × 512 (ou 1024 × 1024) et l'enregistrer **à la fois**
dans `docs/pages/logo.png` (remplace l'actuel) et `docs/pages/img/logo-optisight.png` (source haute
résolution, facultatif).

---

## Intégration

Les images sont attendues aux emplacements existants dans `docs/pages/index.html` :

| Fichier | Emplacement | Cadre |
|---|---|---|
| `hero-audit.jpg` | bandeau d'accueil (fond) | 16:9 |
| `analysis-scores.jpg` | carte « Des mesures reproductibles » | 16:9 |
| `findings-inspect.jpg` | carte « Nommer la cause » | 16:9 |
| `findings-prioritize.jpg` | carte « Un plan de correction ordonné » | 16:9 |
| `logo.png` | logo de l'en-tête (40 px) | carré transparent |

Les cadres recadrent en `object-fit: cover` : cadrer le sujet au centre.
Le logo est affiché en `object-fit: contain` sur fond transparent (pas de cadre ni de fond ajouté).
