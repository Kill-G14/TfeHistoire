// ============================================
// Template Loader avec versioning automatique
// ============================================

import { config } from "../config.js";
import { applyTranslations, getLanguage } from "./i18n.js";

// Version actuelle des templates (à incrémenter à chaque modification)
const TEMPLATE_VERSION = "1.0.6";

/**
 * Charge un template HTML avec versioning pour éviter les problèmes de cache
 * @param {string} path - Chemin vers le template (ex: "assets/templates/views/home.html")
 * @returns {Promise<Object>} Objet contenant les templates par ID
 */
// Gabarits déjà demandés : évite de refaire la même requête à chaque rendu.
// Les textes data-i18n y sont déjà traduits (un changement de langue recharge la page).
const templateCache = new Map();

export async function loadTemplate(path) {
  if (!templateCache.has(path)) {
    templateCache.set(path, fetchTemplates(path));
  }

  try {
    return await templateCache.get(path);
  } catch (error) {
    // Échec réseau : on ne garde pas l'erreur en cache, la prochaine tentative repart de zéro
    templateCache.delete(path);
    throw error;
  }
}

async function fetchTemplates(path) {
  // Ajouter le versioning à l'URL
  const versionedPath = `${path}?v=${TEMPLATE_VERSION}`;

  const response = await fetch(versionedPath);
  const htmlContent = await response.text();
  const parser = new DOMParser();
  const templateDoc = parser.parseFromString(htmlContent, "text/html");
  const templates = templateDoc.querySelectorAll("template");

  const templateObjects = {};
  templates.forEach((template) => {
    const templateId = template.id;
    applyTranslations(template.content);
    templateObjects[templateId] = template.content;
  });

  return templateObjects;
}

/**
 * Charge un template HTML simple (sans balises <template>)
 * @param {string} path - Chemin vers le fichier HTML
 * @returns {Promise<string>} Contenu HTML du template, textes data-i18n traduits
 */
export async function loadHTMLTemplate(path) {
  // Ajouter le versioning à l'URL
  const versionedPath = `${path}?v=${TEMPLATE_VERSION}`;

  const response = await fetch(versionedPath);
  const htmlContent = await response.text();

  const wrapper = document.createElement("template");
  wrapper.innerHTML = htmlContent;
  applyTranslations(wrapper.content);
  return wrapper.innerHTML;
}

/**
 * Charge une page de contenu rédigée dans chaque langue (FAQ, conditions, confidentialité...)
 * Page pas encore traduite : on affiche la version de la langue par défaut.
 * @param {string} name - Nom du fichier sans extension (ex: "terms")
 * @returns {Promise<string>} Contenu HTML de la page
 */
export async function loadPageTemplate(name) {
  const language = getLanguage();
  const response = await fetch(
    `assets/i18n/pages/${language}/${name}.html?v=${TEMPLATE_VERSION}`,
  );
  const htmlContent = await response.text();

  // Fichier absent : le .htaccess renvoie index.html (statut 200), reconnaissable à son doctype
  const isMissing =
    !response.ok || htmlContent.trimStart().toLowerCase().startsWith("<!doctype");
  if (!isMissing || language === config.DEFAULT_LANGUAGE) {
    return htmlContent;
  }

  const fallbackResponse = await fetch(
    `assets/i18n/pages/${config.DEFAULT_LANGUAGE}/${name}.html?v=${TEMPLATE_VERSION}`,
  );
  return await fallbackResponse.text();
}

/**
 * Met à jour la version des templates (pour usage futur)
 * @returns {string} Version actuelle
 */
export function getTemplateVersion() {
  return TEMPLATE_VERSION;
}
