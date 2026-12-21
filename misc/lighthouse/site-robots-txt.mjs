/**
 * robots.txt du site analysé.
 *
 * Lighthouse lit toujours `/robots.txt` à la racine de l'origine
 * (`new URL('/robots.txt', finalDisplayedUrl)`). Un site servi dans un
 * sous-répertoire (`https://exemple.test/wordpress/cadoles`) est donc jugé
 * sur le robots.txt de l'hôte, qui peut être une page HTML générique, alors
 * que le sien est valide.
 *
 * On essaie d'abord le robots.txt du point d'entrée du site
 * (`OPTISIGHT_ROBOTS_URL`, calculé par LighthouseService), puis on retombe
 * sur celui de l'origine comme le fait Lighthouse.
 */
import {createRequire} from 'node:module';
import {pathToFileURL} from 'node:url';

const require = createRequire(import.meta.url);
let coreRobotsTxtPath;
try {
  coreRobotsTxtPath = require.resolve('lighthouse/core/gather/gatherers/seo/robots-txt.js');
} catch {
  // NODE_PATH absent du processus : repli sur l'installation globale npm.
  coreRobotsTxtPath = createRequire('/usr/local/lib/node_modules/lighthouse/package.json')
    .resolve('lighthouse/core/gather/gatherers/seo/robots-txt.js');
}
const {default: CoreRobotsTxt} = await import(pathToFileURL(coreRobotsTxtPath).href);

function isUsable(response) {
  if (!response || typeof response.content !== 'string') {
    return false;
  }

  if (!response.status || response.status < 200 || response.status > 299) {
    return false;
  }

  const content = response.content.trim();
  if (content === '') {
    return false;
  }

  // Une page d'erreur HTML servie en 200 n'est pas un robots.txt : les
  // directives ne seraient pas comprises (erreur « Syntax not understood »).
  return !/^<(!doctype|html|head|body)\b/i.test(content);
}

export default class SiteRobotsTxt extends CoreRobotsTxt {
  async getArtifact(passContext) {
    const {finalDisplayedUrl} = passContext.baseArtifacts.URL;
    const originRobotsUrl = new URL('/robots.txt', finalDisplayedUrl).href;
    const siteRobotsUrl = process.env.OPTISIGHT_ROBOTS_URL || originRobotsUrl;

    const candidates = siteRobotsUrl === originRobotsUrl
      ? [originRobotsUrl]
      : [siteRobotsUrl, originRobotsUrl];

    let lastResponse = null;
    for (const url of candidates) {
      try {
        const response = await passContext.driver.fetcher.fetchResource(url);
        lastResponse = response;
        if (isUsable(response)) {
          return response;
        }
      } catch (err) {
        lastResponse = {status: null, content: null, errorMessage: err.message};
      }
    }

    return lastResponse || {status: null, content: null, errorMessage: 'Fetch of robots.txt failed'};
  }
}
