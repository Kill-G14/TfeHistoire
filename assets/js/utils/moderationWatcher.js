// Surveillance de la modération des événements de l'utilisateur connecté
// Seul le créateur d'un événement en attente interroge le serveur : les autres visiteurs
// ne sont pas concernés. La surveillance s'arrête d'elle-même dès qu'aucun événement n'attend.

import { auth } from "./auth.js";
import { helpers } from "./helpers.js";
import { appState } from "../store/appState.js";
import EventManager from "../managers/EventManager.js";
import { t } from "./i18n.js";

const CHECK_INTERVAL = 15000;

let timer = null;
let lastSnapshot = null;

// Un événement attend une décision de l'admin (création, modification ou suppression)
function isAwaitingModeration(event) {
  return (
    event.is_pending ||
    event.has_pending_modification ||
    event.deletion_requested
  );
}

// Lancer la surveillance (connexion, démarrage du site, création d'un événement)
export function startModerationWatch() {
  stopModerationWatch();
  document.addEventListener("visibilitychange", handleVisibilityChange);
  checkMyEvents();
}

// Arrêter la surveillance (déconnexion)
export function stopModerationWatch() {
  clearTimeout(timer);
  timer = null;
  lastSnapshot = null;
  document.removeEventListener("visibilitychange", handleVisibilityChange);
}

// Au retour sur l'onglet : vérifier tout de suite si une vérification était en attente
function handleVisibilityChange() {
  if (!document.hidden && timer) {
    clearTimeout(timer);
    checkMyEvents();
  }
}

function scheduleNextCheck() {
  clearTimeout(timer);
  timer = setTimeout(checkMyEvents, CHECK_INTERVAL);
}

async function checkMyEvents() {
  const token = auth.getToken();
  if (!token) return stopModerationWatch();

  // Onglet inactif : ne pas solliciter le serveur, on garde la vérification au chaud
  if (document.hidden) return scheduleNextCheck();

  const result = await EventManager.getMyEvents(token);
  if (!result.success) return scheduleNextCheck();

  const myEvents = result.data || [];
  const snapshot = JSON.stringify(myEvents);

  if (lastSnapshot !== null && snapshot !== lastSnapshot) {
    const previousEvents = JSON.parse(lastSnapshot);
    notifyModerationChanges(previousEvents, myEvents);
    appState.set("myEvents", myEvents);
    await refreshPublicEvents();
  } else if (lastSnapshot === null) {
    appState.set("myEvents", myEvents);
  }
  lastSnapshot = snapshot;

  // Plus rien en attente : inutile de continuer à interroger le serveur
  if (myEvents.some(isAwaitingModeration)) {
    scheduleNextCheck();
  } else {
    clearTimeout(timer);
    timer = null;
  }
}

// Un événement approuvé devient public : mettre la liste à jour pour ce seul utilisateur
async function refreshPublicEvents() {
  const result = await EventManager.getAll();
  if (result.success) {
    appState.set("events", result.data);
  }
}

// Prévenir l'utilisateur quand un de ses événements en attente est approuvé ou rejeté
function notifyModerationChanges(previousEvents, freshEvents) {
  freshEvents.forEach((event) => {
    const previous = previousEvents.find((e) => e.id === event.id);
    if (!previous || !previous.is_pending || event.is_pending) return;

    if (event.is_approved) {
      helpers.showToast(
        t("moderation.approved", { title: event.title }),
        "success",
      );
    } else if (event.is_rejected) {
      helpers.showToast(
        t("moderation.rejected", { title: event.title }),
        "warning",
      );
    }
  });
}
