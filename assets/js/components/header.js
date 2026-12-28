// Composant Header

import { auth } from "../utils/auth.js";
import { appState } from "../store/appState.js";
import { loadTemplate } from "../utils/templateLoader.js";
import { config } from "../config.js";
import { filters } from "../utils/filters.js";
import { helpers } from "../utils/helpers.js";
import EventManager from "../managers/EventManager.js";
import { showEventDetail } from "./eventDetail.js";
import { t, getLanguage, setLanguage } from "../utils/i18n.js";
import AuthManager from "../managers/AuthManager.js";
import { translateCountry } from "../utils/countries.js";

const templateObjects = {};

// Le header est re-rendu à chaque changement d'utilisateur : l'abonnement à la recherche ne se fait qu'une fois
let isSearchSyncSubscribed = false;

// Suggestions de la recherche
const SUGGESTION_MIN_LENGTH = 2;
const SUGGESTION_LIMIT = 6;
let suggestions = [];
let activeSuggestionIndex = -1;
let eventsLoading = null;
let hasFetchedEvents = false;

export async function renderHeader() {
  Object.assign(
    templateObjects,
    await loadTemplate("assets/components/header.html"),
  );

  const headerElement = document.getElementById("header");
  if (!headerElement) return;

  const clone = templateObjects["headerTemplate"].cloneNode(true);
  headerElement.innerHTML = "";
  headerElement.appendChild(clone);

  // Marquer le lien actif selon l'URL
  updateActiveNav();

  // Barre de recherche
  setupHeaderSearch();

  // Choix de la langue
  renderLanguageSelector();

  // Rendre les actions du header
  renderHeaderActions();
}

// Une entrée par langue déclarée dans config.LANGUAGES : rien à toucher ici pour en ajouter une
function renderLanguageSelector() {
  const container = document.getElementById("headerLanguage");
  if (!container) return;

  container.innerHTML = "";
  container.appendChild(templateObjects["headerLanguageTemplate"].cloneNode(true));

  const currentLanguage = getLanguage();
  document.getElementById("headerLanguageCode").textContent = currentLanguage;

  const list = document.getElementById("headerLanguageList");
  config.LANGUAGES.forEach((language) => {
    const item = templateObjects["headerLanguageItemTemplate"]
      .querySelector("li")
      .cloneNode(true);
    const button = item.querySelector("button");

    button.textContent = language.label;
    button.lang = language.code;
    if (language.code === currentLanguage) {
      button.classList.add("active");
      button.setAttribute("aria-current", "true");
    }

    button.addEventListener("click", () => selectLanguage(language.code));
    list.appendChild(item);
  });
}

async function selectLanguage(code) {
  // Connecté : la langue est retenue sur le compte, pour que les e-mails arrivent dans cette langue
  const token = auth.getToken();
  if (appState.get("isAuthenticated") && token) {
    await AuthManager.updateLanguage(token, code);
  }

  setLanguage(code);
}

// Chemin courant sans BASE_PATH, pour comparer le même chemin en local (/tfeHistoire/) et en production (/)
function getCurrentPath() {
  const basePath = config.BASE_PATH.replace(/\/$/, "");
  let currentPath = window.location.pathname;
  if (basePath && currentPath.startsWith(basePath)) {
    currentPath = currentPath.slice(basePath.length);
  }
  if (currentPath.length > 1 && currentPath.endsWith("/")) {
    currentPath = currentPath.slice(0, -1);
  }
  return currentPath;
}

function isHomePath(path) {
  return path === "/" || path === "" || path === "/index.html";
}

export function updateActiveNav() {
  const currentPath = getCurrentPath();
  const navHome = document.getElementById("navHome");
  const navMap = document.getElementById("navMap");

  if (navHome) navHome.classList.remove("active");
  if (navMap) navMap.classList.remove("active");

  if (isHomePath(currentPath) && navHome) {
    navHome.classList.add("active");
  } else if (currentPath === "/map" && navMap) {
    navMap.classList.add("active");
  }
}

// La recherche passe par appState ("searchTerm") : l'accueil s'y abonne tant qu'il est affiché
function setupHeaderSearch() {
  const searchForm = document.getElementById("headerSearchForm");
  const searchInput = document.getElementById("headerSearch");
  if (!searchForm || !searchInput) return;

  // Le terme survit au re-rendu du header (connexion, déconnexion)
  searchInput.value = appState.get("searchTerm") || "";
  suggestions = [];
  activeSuggestionIndex = -1;

  searchInput.addEventListener("input", (e) => {
    appState.set("searchTerm", e.target.value);
    updateSuggestions();
  });

  searchInput.addEventListener("focus", updateSuggestions);
  searchInput.addEventListener("keydown", handleSearchKeydown);

  // Le focus quitte la recherche (clic ailleurs, Tab) : les suggestions se ferment
  searchForm.addEventListener("focusout", (e) => {
    if (!searchForm.contains(e.relatedTarget)) {
      closeSuggestions();
    }
  });

  searchForm.addEventListener("submit", (e) => {
    e.preventDefault();
    closeSuggestions();

    // Hors de l'accueil, Entrée y mène avec la recherche déjà appliquée
    if (!isHomePath(getCurrentPath())) {
      window.router.navigate("./");
      return;
    }

    document
      .getElementById("eventsSection")
      ?.scrollIntoView({ behavior: "smooth", block: "start" });
  });

  // Le terme peut être vidé ailleurs (bouton « Réinitialiser les filtres » de l'accueil)
  if (!isSearchSyncSubscribed) {
    appState.subscribe("searchTerm", (value) => {
      const input = document.getElementById("headerSearch");
      if (input && input.value !== (value || "")) {
        input.value = value || "";
      }
    });
    isSearchSyncSubscribed = true;
  }
}

// Événements proposés : ceux du state, sinon chargés une seule fois
// (arrivée directe sur une page qui ne les charge pas, comme le profil)
async function getSearchableEvents() {
  const events = appState.get("events") || [];
  if (events.length > 0 || hasFetchedEvents) return events;

  if (!eventsLoading) {
    eventsLoading = EventManager.getAll()
      .then((result) => {
        hasFetchedEvents = true;
        if (result.success && Array.isArray(result.data)) {
          appState.set("events", result.data);
        }
        return appState.get("events") || [];
      })
      .finally(() => {
        eventsLoading = null;
      });
  }
  return eventsLoading;
}

async function updateSuggestions() {
  const searchInput = document.getElementById("headerSearch");
  const resultsList = document.getElementById("headerSearchResults");
  const emptyMessage = document.getElementById("headerSearchEmpty");
  const showAllButton = document.getElementById("headerSearchAll");
  if (!searchInput || !resultsList || !emptyMessage || !showAllButton) return;

  const term = searchInput.value.trim();
  if (term.length < SUGGESTION_MIN_LENGTH) {
    closeSuggestions();
    return;
  }

  const events = await getSearchableEvents();

  // La saisie a pu changer (ou le focus partir) pendant le chargement
  if (searchInput.value.trim() !== term || document.activeElement !== searchInput) return;

  // Même correspondance que la liste de l'accueil, les plus proches en premier
  const matches = filters
    .filterEventsCustom(events, term, "all", "all")
    .sort((a, b) => String(a.date).localeCompare(String(b.date)));

  suggestions = matches.slice(0, SUGGESTION_LIMIT);
  activeSuggestionIndex = -1;
  searchInput.removeAttribute("aria-activedescendant");

  resultsList.innerHTML = "";
  suggestions.forEach((event, index) => {
    resultsList.appendChild(createSuggestionItem(event, index));
  });

  emptyMessage.hidden = matches.length > 0;
  emptyMessage.textContent = t("header.noResult", { term });

  showAllButton.hidden = matches.length === 0;
  showAllButton.textContent = t("header.showResults", { count: matches.length });

  openSuggestions();
}

function createSuggestionItem(event, index) {
  const item = templateObjects["headerSearchResultTemplate"]
    .querySelector("li")
    .cloneNode(true);

  item.id = `headerSearchOption-${index}`;
  item.querySelector(".header-search-result-img").src = event.thumbnail || event.image || "";
  item.querySelector(".header-search-result-title").textContent = event.title;

  const place = [event.city, translateCountry(event.country)].filter(Boolean).join(", ");
  const date = helpers.formatDate(event.date);
  item.querySelector(".header-search-result-meta").textContent = [place, date]
    .filter(Boolean)
    .join(" · ");

  // mousedown : garder le focus dans le champ, sinon focusout fermerait la liste avant le clic
  item.addEventListener("mousedown", (e) => e.preventDefault());
  item.addEventListener("click", () => selectSuggestion(index));

  return item;
}

function selectSuggestion(index) {
  const event = suggestions[index];
  if (!event) return;

  closeSuggestions();
  showEventDetail(event);
}

function setActiveSuggestion(index) {
  const searchInput = document.getElementById("headerSearch");
  const items = document.querySelectorAll("#headerSearchResults .header-search-result");

  activeSuggestionIndex = index;
  items.forEach((item, itemIndex) => {
    const isActive = itemIndex === index;
    item.classList.toggle("active", isActive);
    item.setAttribute("aria-selected", String(isActive));
    if (isActive) item.scrollIntoView({ block: "nearest" });
  });

  if (searchInput) {
    if (index >= 0) {
      searchInput.setAttribute("aria-activedescendant", `headerSearchOption-${index}`);
    } else {
      searchInput.removeAttribute("aria-activedescendant");
    }
  }
}

// Flèches : parcourir les suggestions ; Entrée : ouvrir la suggestion choisie ; Échap : fermer
function handleSearchKeydown(e) {
  const panel = document.getElementById("headerSearchPanel");
  const isOpen = panel && !panel.hidden;

  if (e.key === "ArrowDown" || e.key === "ArrowUp") {
    if (!isOpen) {
      updateSuggestions();
      return;
    }
    if (suggestions.length === 0) return;

    e.preventDefault();
    const step = e.key === "ArrowDown" ? 1 : -1;
    const nextIndex =
      (activeSuggestionIndex + step + suggestions.length) % suggestions.length;
    setActiveSuggestion(nextIndex);
  } else if (e.key === "Enter" && isOpen && activeSuggestionIndex >= 0) {
    e.preventDefault();
    selectSuggestion(activeSuggestionIndex);
  } else if (e.key === "Escape" && isOpen) {
    // Sans preventDefault, Échap viderait aussi le champ (input type="search")
    e.preventDefault();
    closeSuggestions();
  }
}

function openSuggestions() {
  const panel = document.getElementById("headerSearchPanel");
  const searchInput = document.getElementById("headerSearch");
  if (panel) panel.hidden = false;
  if (searchInput) searchInput.setAttribute("aria-expanded", "true");
}

function closeSuggestions() {
  const panel = document.getElementById("headerSearchPanel");
  const searchInput = document.getElementById("headerSearch");
  if (panel) panel.hidden = true;
  if (searchInput) {
    searchInput.setAttribute("aria-expanded", "false");
    searchInput.removeAttribute("aria-activedescendant");
  }
  activeSuggestionIndex = -1;
}

// Initiales affichées dans la pastille du menu compte (« Jean Dupont » → « JD »)
function getInitials(name) {
  const words = String(name || "").trim().split(/\s+/).filter(Boolean);
  if (words.length === 0) return "";
  const first = words[0].charAt(0);
  const last = words.length > 1 ? words[words.length - 1].charAt(0) : "";
  return (first + last).toUpperCase();
}

function renderHeaderActions() {
  const headerActions = document.getElementById("headerActions");
  if (!headerActions) return;

  headerActions.innerHTML = "";

  const isLoggedIn = appState.get("isAuthenticated");
  const templateKey = isLoggedIn
    ? "headerActionsLoggedIn"
    : "headerActionsLoggedOut";
  const clone = templateObjects[templateKey].cloneNode(true);

  headerActions.appendChild(clone);

  // Attacher les événements
  if (isLoggedIn) {
    // Sans nom exploitable, la pastille garde l'icône par défaut du template
    const initials = getInitials(appState.get("user")?.name);
    const avatar = document.getElementById("headerAccountAvatar");
    if (avatar && initials) {
      avatar.textContent = initials;
    }

    const btnLogout = document.getElementById("btnLogout");
    if (btnLogout) {
      btnLogout.addEventListener("click", async () => {
        await auth.logout();
        appState.set("user", null);
        appState.set("isAuthenticated", false);
        window.router.navigate("./");
      });
    }
  } else {
    const btnLogin = document.getElementById("btnLogin");
    if (btnLogin) {
      btnLogin.addEventListener("click", () => {
        // Déclencher l'ouverture du modal de connexion
        const event = new CustomEvent("openLoginModal");
        window.dispatchEvent(event);
      });
    }
  }
}
