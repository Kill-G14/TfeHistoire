// Traductions de l'interface (multilangue)
//
// - Textes des gabarits HTML : attributs data-i18n (traduits par templateLoader au chargement)
// - Textes construits en JavaScript : t("cle.sous_cle", { param })
// - Pages longues (FAQ, conditions...) : un fichier HTML par langue dans assets/i18n/pages/<code>/
//
// Ajouter une langue : créer assets/i18n/<code>.json et assets/i18n/pages/<code>/,
// puis déclarer la langue dans config.LANGUAGES.

import { config } from "../config.js";
import { storage } from "./storage.js";

// À incrémenter à chaque modification des fichiers de traduction (cache navigateur)
const I18N_VERSION = "1.0.2";
const STORAGE_KEY = "language";

let currentLanguage = config.DEFAULT_LANGUAGE;
let translations = {};
// Langue par défaut : sert de secours pour toute clé absente d'une traduction
let fallbackTranslations = {};

async function fetchTranslations(code) {
  try {
    const response = await fetch(`assets/i18n/${code}.json?v=${I18N_VERSION}`);
    if (!response.ok) return {};
    return await response.json();
  } catch (error) {
    return {};
  }
}

function isSupported(code) {
  return config.LANGUAGES.some((language) => language.code === code);
}

// Choix mémorisé, sinon langue du navigateur, sinon langue par défaut
function detectLanguage() {
  const savedLanguage = storage.get(STORAGE_KEY);
  if (isSupported(savedLanguage)) return savedLanguage;

  const browserLanguages = navigator.languages || [navigator.language || ""];
  for (const browserLanguage of browserLanguages) {
    const code = String(browserLanguage).slice(0, 2).toLowerCase();
    if (isSupported(code)) return code;
  }

  return config.DEFAULT_LANGUAGE;
}

async function loadLanguage(code) {
  translations =
    code === config.DEFAULT_LANGUAGE
      ? fallbackTranslations
      : await fetchTranslations(code);
  currentLanguage = code;
  document.documentElement.lang = code;
}

// À appeler une fois au démarrage, avant tout rendu
export async function initI18n() {
  fallbackTranslations = await fetchTranslations(config.DEFAULT_LANGUAGE);
  await loadLanguage(detectLanguage());
}

// Mémorise la langue choisie puis recharge la page : modales, gabarits en cache et vue
// courante repartent tous dans la nouvelle langue
export function setLanguage(code) {
  if (!isSupported(code) || code === currentLanguage) return;

  storage.set(STORAGE_KEY, code);
  window.location.reload();
}

export function getLanguage() {
  return currentLanguage;
}

// Code utilisé par toLocaleDateString / Intl (ex : "fr-FR")
export function getLocale() {
  const language = config.LANGUAGES.find(
    (item) => item.code === currentLanguage,
  );
  return language ? language.locale : currentLanguage;
}

function findValue(source, key) {
  return key
    .split(".")
    .reduce(
      (value, part) =>
        value && typeof value === "object" ? value[part] : undefined,
      source,
    );
}

/**
 * Texte traduit pour une clé ("header.login").
 * - params remplace les {nom} du texte
 * - params.count choisit la forme singulier/pluriel ({ "one": "...", "other": "..." })
 * Clé introuvable : on affiche la clé, pour la repérer facilement.
 */
export function t(key, params = {}) {
  let value = findValue(translations, key);
  if (value === undefined) value = findValue(fallbackTranslations, key);
  if (value === undefined) return key;

  if (typeof value === "object" && params.count !== undefined) {
    const pluralForm = new Intl.PluralRules(getLocale()).select(params.count);
    value = value[pluralForm] ?? value.other;
  }
  if (typeof value !== "string") return key;

  return value.replace(/\{(\w+)\}/g, (match, name) =>
    params[name] !== undefined ? params[name] : match,
  );
}

// Attributs traduisibles : data-i18n-placeholder="cle" remplit placeholder, etc.
const TRANSLATABLE_ATTRIBUTES = ["placeholder", "title", "aria-label", "alt", "value"];

/**
 * Remplace les textes marqués dans un fragment ou un élément.
 * - data-i18n : texte de l'élément (pour garder une icône, mettre le texte dans un <span>)
 * - data-i18n-html : contenu HTML, réservé aux traductions qui contiennent du balisage (<strong>, <a>)
 */
export function applyTranslations(root) {
  root.querySelectorAll("[data-i18n]").forEach((element) => {
    element.textContent = t(element.dataset.i18n);
  });

  // Les fichiers de traduction font partie du projet : jamais de donnée utilisateur ici
  root.querySelectorAll("[data-i18n-html]").forEach((element) => {
    element.innerHTML = t(element.dataset.i18nHtml);
  });

  TRANSLATABLE_ATTRIBUTES.forEach((attribute) => {
    root.querySelectorAll(`[data-i18n-${attribute}]`).forEach((element) => {
      element.setAttribute(
        attribute,
        t(element.getAttribute(`data-i18n-${attribute}`)),
      );
    });
  });
}

// Les catégories sont enregistrées en français en base : seul leur affichage est traduit
export function translateCategory(category) {
  if (!category) return "";
  const key = `categories.${category}`;
  const translated = t(key);
  return translated === key ? category : translated;
}
