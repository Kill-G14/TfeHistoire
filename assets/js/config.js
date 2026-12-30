/**
 * Configuration centralisée de l'application MemoriaEventia
 *
 * Détection automatique de l'environnement selon le hostname :
 * aucune modification manuelle nécessaire entre local et production.
 *
 * Attention : la balise <base> de index.html utilise la même détection
 * (production = memoriaeventia.com). Les deux doivent rester cohérents.
 */

// Détection de l'environnement
const hostname = window.location.hostname;
const isProduction =
  hostname === "memoriaeventia.com" || hostname === "www.memoriaeventia.com";

// Dossier du projet sous WAMP (localhost/tfeHistoire)
const LOCAL_BASE_PATH = "/tfeHistoire/";

export const config = {
  // URL de l'API : en local, on reste sur l'hôte utilisé (localhost, 127.0.0.1 ou IP du PC)
  API_URL: isProduction
    ? "https://memoriaeventia.com/BackEnd/Api"
    : `${window.location.origin}${LOCAL_BASE_PATH}BackEnd/Api`,

  // Base path pour le routing
  BASE_PATH: isProduction ? "/" : LOCAL_BASE_PATH,

  // Langues proposées (une ligne + assets/i18n/<code>.json + assets/i18n/pages/<code>/ par langue)
  LANGUAGES: [
    { code: "fr", label: "Français", locale: "fr-FR" },
    { code: "nl", label: "Nederlands", locale: "nl-BE" },
    { code: "en", label: "English", locale: "en-GB" },
    { code: "de", label: "Deutsch", locale: "de-DE" },
    { code: "es", label: "Español", locale: "es-ES" },
    { code: "it", label: "Italiano", locale: "it-IT" },
  ],

  // Langue de secours (texte des gabarits HTML et traductions manquantes)
  DEFAULT_LANGUAGE: "fr",

  // Même règle que UserValidator::MIN_PASSWORD_LENGTH côté serveur
  MIN_PASSWORD_LENGTH: 8,
};
