// Composant Header

import { auth } from "../utils/auth.js";
import { appState } from "../store/appState.js";
import { loadTemplate } from "../utils/templateLoader.js";
import { config } from "../config.js";

const templateObjects = {};

// Le header est re-rendu à chaque changement d'utilisateur : l'abonnement à la recherche ne se fait qu'une fois
let isSearchSyncSubscribed = false;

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

  // Rendre les actions du header
  renderHeaderActions();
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

  searchInput.addEventListener("input", (e) => {
    appState.set("searchTerm", e.target.value);
  });

  searchForm.addEventListener("submit", (e) => {
    e.preventDefault();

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
