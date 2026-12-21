import path from 'node:path';

/**
 * Configuration Lighthouse d'OptiSight : remplace le gatherer RobotsTxt par
 * celui qui lit d'abord le robots.txt du sous-répertoire du site analysé
 * (cf. site-robots-txt.mjs). Le gatherer est désigné par son chemin (forme
 * chaîne) : Lighthouse fusionne les définitions d'artefacts et remplace la
 * chaîne `seo/robots-txt` par défaut, là où un objet échouerait.
 */
const config = {
  extends: 'lighthouse:default',
  artifacts: [
    {
      id: 'RobotsTxt',
      gatherer: path.join(import.meta.dirname, 'site-robots-txt.mjs'),
    },
  ],
};

export default config;
