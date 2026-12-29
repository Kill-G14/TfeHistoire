// Vue Profile - Profil utilisateur

import { config } from "../config.js";
import { auth } from "../utils/auth.js";
import { helpers } from "../utils/helpers.js";
import { appState } from "../store/appState.js";
import FavoriteManager from "../managers/FavoriteManager.js";
import EventManager from "../managers/EventManager.js";
import ReservationManager from "../managers/ReservationManager.js";
import { showEventDetail } from "../components/eventDetail.js";
import {
  initCancelReservationModal,
  openCancelReservationModal,
} from "../components/cancelReservationModal.js";
import { initForgotPasswordModal } from "../components/forgotPasswordModal.js";
import {
  initResetPasswordModal,
  openResetPasswordModal,
} from "../components/resetPasswordModal.js";
import { loadTemplate } from "../utils/templateLoader.js";
import { renderLoginRequiredPage } from "../components/loginModal.js";
import TicketManager from "../managers/TicketManager.js";
import { startModerationWatch } from "../utils/moderationWatcher.js";
import { t, getLanguage, translateCategory } from "../utils/i18n.js";
import { translateCountry } from "../utils/countries.js";

// Métadonnées de la vue
export const meta = {
  title: t("profile.metaTitle"),
  description: t("profile.metaDescription"),
  noindex: true,
};

// Template HTML
const templateObjects = {};

// Stocker les événements favoris et créés pour les détails
let favoriteEvents = [];
let createdEvents = [];
let userReservations = [];

// Désabonnements des mises à jour de favoris et de modération (voir utils/moderationWatcher.js)
let unsubscribeFavorites = null;
let unsubscribeMyEvents = null;

// Fonction mount (appelée lors du chargement de la vue)
export async function mount(container, params) {
  // Vérifier si l'utilisateur est connecté
  if (!appState.get("isAuthenticated")) {
    // Connexion puis retour automatique sur le profil (voir loginModal.js)
    renderLoginRequiredPage(
      container,
      t("profile.loginRequired"),
    );
    return;
  }

  // Charger le template
  Object.assign(
    templateObjects,
    await loadTemplate("assets/templates/views/profile.html"),
  );

  // Injecter le template
  const clone = templateObjects["profileView"].cloneNode(true);
  container.innerHTML = "";
  container.appendChild(clone);

  // Initialiser les modals
  await initCancelReservationModal();
  await initForgotPasswordModal();
  await initResetPasswordModal();

  // Afficher les informations utilisateur
  displayUserInfo();

  // Attacher les événements (le DOM est maintenant prêt)
  attachProfileEvents();

  // Activer la section demandée via l'URL (ex: /profile?section=reservations)
  const requestedSection = new URLSearchParams(window.location.search).get(
    "section",
  );
  if (requestedSection) {
    activateSection(requestedSection);
  }

  // Avant le chargement : si la page est quittée entre-temps, unmount peut se désabonner
  // Écouter les changements de favoris
  unsubscribeFavorites = appState.subscribe("favorites", loadFavorites);

  // Réafficher les événements créés quand un admin les approuve ou les rejette (sans F5)
  unsubscribeMyEvents = appState.subscribe("myEvents", displayMyEventsUpdate);

  // Charger et afficher les données utilisateur
  await Promise.all([
    loadFavorites(),
    loadCreatedEvents(),
    loadReservations(),
  ]);

  // Rendre les fonctions globales pour les onclick
  window.openModifyEventModal = openModifyEventModal;
  window.openDeleteEventModal = openDeleteEventModal;
}

// Afficher ou masquer les billets (un par place) d'une réservation (fonction globale pour onclick)
window.toggleTickets = async function (reservationId) {
  const list = document.getElementById(`ticket-list-${reservationId}`);
  const button = document.getElementById(`toggle-tickets-${reservationId}`);
  if (!list || !button) return;

  // Déjà chargés : on bascule simplement l'affichage
  if (list.dataset.loaded === "true") {
    const isHidden = list.classList.toggle("d-none");
    button.setAttribute("aria-expanded", String(!isHidden));
    return;
  }

  button.disabled = true;
  const result = await TicketManager.getTickets(
    reservationId,
    auth.getToken(),
  );
  button.disabled = false;

  if (!result.success) {
    helpers.showToast(result.message || t("tickets.loadError"), "error");
    return;
  }

  // Construction par le DOM : aucune donnée du serveur n'est injectée en HTML
  list.replaceChildren();
  result.data.tickets.forEach((ticket) => {
    const card = document.createElement("div");
    card.className =
      "ticket-card d-flex align-items-center gap-3 border rounded p-2 mb-2";

    const image = document.createElement("img");
    image.src = ticket.qr_image;
    image.alt = t("tickets.qrAlt", { seat: ticket.seat_number, total: ticket.seat_total });
    image.width = 96;
    image.height = 96;

    const text = document.createElement("div");
    const title = document.createElement("div");
    title.className = "fw-bold";
    title.textContent = t("tickets.seat", { seat: ticket.seat_number, total: ticket.seat_total });
    const code = document.createElement("div");
    code.className = "small text-muted";
    code.textContent = ticket.code;

    text.append(title, code);
    card.append(image, text);
    list.appendChild(card);
  });

  list.dataset.loaded = "true";
  list.classList.remove("d-none");
  button.setAttribute("aria-expanded", "true");
};

// Télécharger les billets d'une réservation en PDF (fonction globale pour onclick)
window.downloadTicketsPdf = async function (reservationId) {
  const button = document.getElementById(`download-tickets-${reservationId}`);
  if (button) button.disabled = true;

  const result = await TicketManager.downloadPdf(
    reservationId,
    auth.getToken(),
  );

  if (button) button.disabled = false;

  if (!result.success) {
    helpers.showToast(result.message, "error");
    return;
  }

  // Téléchargement via un lien temporaire : le PDF n'est jamais à une URL publique
  const url = URL.createObjectURL(result.blob);
  const link = document.createElement("a");
  link.href = url;
  link.download = result.filename;
  document.body.appendChild(link);
  link.click();
  link.remove();
  URL.revokeObjectURL(url);
};

// Ouvrir la modal de modification d'événement
function openModifyEventModal(eventId) {
  const event = createdEvents.find((e) => Number(e.id) === Number(eventId));
  if (!event) return;

  const modalHtml = `
    <div class="modal fade" id="modifyEventModal" tabindex="-1">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">${t("profile.modify.title")}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="${t("common.close")}"></button>
          </div>
          <div class="modal-body">
            <div class="alert alert-info">
              <i class="bi bi-info-circle"></i>
              ${t("profile.modify.notice")}
            </div>
            <form id="modifyEventForm">
              <input type="hidden" id="modifyEventId" value="${event.id}">
              <div class="row g-3 mb-3">
                <div class="col-md-6">
                  <label for="modifyDate" class="form-label">${t("eventDetail.date")}</label>
                  <input type="date" class="form-control" id="modifyDate" value="${helpers.escapeHtml(event.date)}" required>
                </div>
                <div class="col-md-6">
                  <label for="modifyTime" class="form-label">${t("eventDetail.time")}</label>
                  <input type="time" class="form-control" id="modifyTime" value="${helpers.escapeHtml(event.time)}" required>
                </div>
              </div>
              <div class="mb-3">
                <label for="modifyDescription" class="form-label">${t("profile.modify.description")}</label>
                <textarea class="form-control" id="modifyDescription" rows="8" minlength="10" maxlength="5000" required></textarea>
                <div class="form-text">${t("profile.minChars", { min: 10 })}</div>
              </div>
            </form>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">${t("common.cancel")}</button>
            <button type="button" class="btn btn-primary" id="btnConfirmModify">${t("profile.modify.submit")}</button>
          </div>
        </div>
      </div>
    </div>
  `;

  // Supprimer l'ancienne modal si elle existe
  const existingModal = document.getElementById("modifyEventModal");
  if (existingModal) {
    existingModal.remove();
  }

  // Ajouter la modal au DOM
  document.body.insertAdjacentHTML("beforeend", modalHtml);

  // Description pré-remplie via value : pas d'interprétation HTML du texte saisi par l'utilisateur
  document.getElementById("modifyDescription").value = event.description || "";

  // Afficher la modal
  const modalEl = document.getElementById("modifyEventModal");
  const modal = new bootstrap.Modal(modalEl);
  modal.show();

  // Event listener pour le bouton de confirmation
  document
    .getElementById("btnConfirmModify")
    .addEventListener("click", async () => {
      await handleModifyEvent(modal);
    });
}

// Gérer la modification d'événement
async function handleModifyEvent(modal) {
  const eventId = document.getElementById("modifyEventId").value;
  const newDate = document.getElementById("modifyDate").value;
  const newTime = document.getElementById("modifyTime").value;
  const newDescription = document
    .getElementById("modifyDescription")
    .value.trim();

  // Validation basique
  if (!newDate || !newTime || !newDescription) {
    helpers.showToast(t("profile.fillAllFields"), "error");
    return;
  }

  if (newDescription.length < 10) {
    helpers.showToast(
      t("profile.modify.descriptionMin"),
      "error",
    );
    return;
  }

  // Vérifier que la date est dans le futur
  const selectedDate = new Date(newDate);
  const today = new Date();
  today.setHours(0, 0, 0, 0);

  if (selectedDate < today) {
    helpers.showToast(t("profile.dateInFuture"), "error");
    return;
  }

  const token = auth.getToken();
  const result = await EventManager.requestModification(
    eventId,
    newDate,
    newTime,
    newDescription,
    token,
  );

  if (result.success) {
    helpers.showToast(t("profile.modify.success"), "success");
    modal.hide();
    // Recharger les événements
    await loadCreatedEvents();
    startModerationWatch();
  } else {
    // Le détail des erreurs de validation est plus utile que « Données invalides »
    const message = result.errors?.length
      ? result.errors.join(" ")
      : result.message;
    helpers.showToast(message || t("profile.requestError"), "error");
  }
}

// Ouvrir la modal de suppression d'événement
function openDeleteEventModal(eventId, eventTitle) {
  const modalHtml = `
    <div class="modal fade delete-event-modal" id="deleteEventModal" tabindex="-1" aria-labelledby="deleteEventModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <span class="delete-event-icon" aria-hidden="true"><i class="bi bi-trash3"></i></span>
            <div class="delete-event-heading">
              <h5 class="modal-title" id="deleteEventModalLabel">${t("profile.delete.title")}</h5>
              <p class="delete-event-name">${helpers.escapeHtml(eventTitle)}</p>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="${t("common.close")}"></button>
          </div>
          <div class="modal-body">
            <form id="deleteEventForm">
              <input type="hidden" id="deleteEventId" value="${eventId}">
              <label for="deletionMessage" class="form-label">${t("profile.delete.messageLabel")} <span class="text-danger">*</span></label>
              <p class="delete-event-help" id="deletionMessageHelp">${t("profile.delete.explain")}</p>
              <textarea
                class="form-control"
                id="deletionMessage"
                rows="5"
                maxlength="2000"
                required
                aria-describedby="deletionMessageHelp deletionMessageError"
                placeholder="${t("profile.delete.messagePlaceholder")}"></textarea>
              <div class="invalid-feedback" id="deletionMessageError" role="alert"></div>
              <div class="form-text">${t("profile.minChars", { min: 20 })}</div>
            </form>
            <div class="delete-event-notice">
              <i class="bi bi-info-circle" aria-hidden="true"></i>
              <span>${t("profile.delete.notice")}</span>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">${t("common.cancel")}</button>
            <button type="button" class="btn btn-danger" id="btnConfirmDelete">${t("profile.delete.submit")}</button>
          </div>
        </div>
      </div>
    </div>
  `;

  // Supprimer l'ancienne modal si elle existe
  const existingModal = document.getElementById("deleteEventModal");
  if (existingModal) {
    existingModal.remove();
  }

  // Ajouter la modal au DOM
  document.body.insertAdjacentHTML("beforeend", modalHtml);

  // Afficher la modal
  const modalEl = document.getElementById("deleteEventModal");
  const modal = new bootstrap.Modal(modalEl);

  // Retirer le focus avant la fermeture (validation, annulation ou croix) pour éviter l'avertissement aria-hidden
  modalEl.addEventListener("hide.bs.modal", () => {
    if (modalEl.contains(document.activeElement)) {
      document.activeElement.blur();
    }
  });

  modal.show();

  // Event listener pour le bouton de confirmation
  document
    .getElementById("btnConfirmDelete")
    .addEventListener("click", async () => {
      await handleDeleteEvent(modal);
    });

  // L'erreur disparaît dès que l'utilisateur corrige son message
  document.getElementById("deletionMessage").addEventListener("input", (e) => {
    e.target.classList.remove("is-invalid");
  });
}

// Gérer la suppression d'événement
async function handleDeleteEvent(modal) {
  const eventId = document.getElementById("deleteEventId").value;
  const messageInput = document.getElementById("deletionMessage");
  const deletionMessage = messageInput.value.trim();

  // Validation
  if (!deletionMessage || deletionMessage.length < 20) {
    document.getElementById("deletionMessageError").textContent = t(
      "profile.delete.messageMin",
    );
    messageInput.classList.add("is-invalid");
    messageInput.focus();
    return;
  }

  const token = auth.getToken();
  const result = await EventManager.requestDeletion(
    eventId,
    deletionMessage,
    token,
  );

  if (result.success) {
    helpers.showToast(t("profile.delete.success"), "success");
    modal.hide();
    // Recharger les événements
    await loadCreatedEvents();
    startModerationWatch();
  } else {
    helpers.showToast(result.message || t("profile.requestError"), "error");
  }
}

// Fonction unmount (appelée avant de quitter la vue)
export async function unmount() {
  if (unsubscribeFavorites) {
    unsubscribeFavorites();
    unsubscribeFavorites = null;
  }

  if (unsubscribeMyEvents) {
    unsubscribeMyEvents();
    unsubscribeMyEvents = null;
  }

  // Nettoyer les fonctions globales
  delete window.openModifyEventModal;
  delete window.openDeleteEventModal;
}

// Attacher les événements de la page profil
function attachProfileEvents() {
  // Bouton de confirmation de réinitialisation du mot de passe
  const btnConfirmPasswordReset = document.getElementById(
    "btnConfirmPasswordReset",
  );
  if (btnConfirmPasswordReset) {
    btnConfirmPasswordReset.addEventListener(
      "click",
      handleConfirmPasswordReset,
    );
  }

  // Navigation entre sections via les stat cards
  initSectionNavigation();
}

// Initialiser la navigation entre sections
function initSectionNavigation() {
  const statButtons = document.querySelectorAll(".stat-card-btn");

  if (statButtons.length === 0) return;

  statButtons.forEach((button) => {
    const section = button.getAttribute("data-section");

    button.addEventListener("click", function (e) {
      e.preventDefault();
      e.stopPropagation();
      activateSection(section);
    });
  });
}

// Activer une section du profil (bouton actif + affichage), utilisable au clic
// ou pour pré-sélectionner un onglet à l'arrivée (ex: ?section=reservations)
function activateSection(section) {
  const statButtons = document.querySelectorAll(".stat-card-btn");
  const targetElement = document.getElementById(`section-${section}`);
  if (!targetElement) return;

  // Retirer la classe active de tous les boutons, puis l'ajouter au bon
  statButtons.forEach((btn) => {
    btn.classList.remove("active");
    btn.setAttribute("aria-selected", "false");
  });
  const matchingButton = document.querySelector(
    `.stat-card-btn[data-section="${section}"]`,
  );
  if (matchingButton) {
    matchingButton.classList.add("active");
    matchingButton.setAttribute("aria-selected", "true");
  }

  // Cacher toutes les sections puis afficher celle ciblée
  document.querySelectorAll(".profile-section").forEach((sec) => {
    sec.style.display = "none";
  });
  targetElement.style.display = "block";
}

// Gérer la confirmation de réinitialisation du mot de passe
async function handleConfirmPasswordReset() {
  const user = auth.getUser();
  if (!user || !user.email) {
    helpers.showToast(t("profile.notLoggedIn"), "error");
    return;
  }

  const btnConfirm = document.getElementById("btnConfirmPasswordReset");
  if (!btnConfirm) return;

  // Désactiver le bouton
  btnConfirm.disabled = true;
  btnConfirm.innerHTML =
    `<i class="bi bi-hourglass-split me-2"></i>${t("common.sending")}`;

  try {
    // Envoyer la demande de réinitialisation
    const apiUrl = config.API_URL;
    const response = await fetch(`${apiUrl}/authApi.php`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        action: "requestPasswordReset",
        email: user.email,
        // Langue du site au moment de la demande : celle de l'e-mail envoyé
        language: getLanguage(),
      }),
    });

    const data = await response.json();

    if (data.success) {
      // Fermer la modal de confirmation
      const modal = bootstrap.Modal.getInstance(
        document.getElementById("changePasswordModal"),
      );
      if (modal) modal.hide();

      // Ouvrir la modal de réinitialisation une fois la confirmation fermée
      const openReset = () => {
        openResetPasswordModal(user.email);
        helpers.showToast(t("profile.codeSent"), "success");
      };
      if (modal) {
        helpers.closeModalThen(modal, openReset);
      } else {
        openReset();
      }
    } else {
      helpers.showToast(data.message, "error");
      btnConfirm.disabled = false;
      btnConfirm.innerHTML = `<i class="bi bi-check-circle me-2"></i>${t("common.yes")}`;
    }
  } catch (error) {
    helpers.showToast(t("common.serverError"), "error");
    btnConfirm.disabled = false;
    btnConfirm.innerHTML = `<i class="bi bi-check-circle me-2"></i>${t("common.yes")}`;
  }
}

// Afficher les informations utilisateur
function displayUserInfo() {
  const user = appState.get("user");
  const userNameEl = document.getElementById("userName");
  const userEmailEl = document.getElementById("userEmail");

  if (userNameEl && user) {
    userNameEl.textContent = user.name || t("profile.defaultUserName");
  }

  if (userEmailEl && user) {
    userEmailEl.textContent = user.email || "";
  }

  updateStat("statFavorites", (appState.get("favorites") || []).length);
}

// Mettre à jour un compteur en haut du profil
function updateStat(elementId, count) {
  const element = document.getElementById(elementId);
  if (element) element.textContent = count;
}

// Charger les événements créés par l'utilisateur
async function loadCreatedEvents() {
  const token = auth.getToken();
  if (!token) return;

  const eventsContainer = document.getElementById("userEvents");
  if (!eventsContainer) return;

  // Afficher un loader
  eventsContainer.innerHTML = `
    <div class="text-center py-4">
      <div class="spinner-border text-primary" role="status">
        <span class="visually-hidden">${t("common.loading")}</span>
      </div>
    </div>
  `;

  // Récupérer les événements créés
  const result = await EventManager.getMyEvents(token);

  if (result.success && result.data && result.data.length > 0) {
    createdEvents = result.data;
    displayCreatedEvents(createdEvents);
    updateStat("statEvents", createdEvents.length);
  } else {
    // Aucun événement créé
    createdEvents = [];
    updateStat("statEvents", 0);
    eventsContainer.innerHTML = `
      <div class="empty-state-small">
        <i class="bi bi-calendar-x text-muted fs-1 mb-2"></i>
        <p class="text-muted mb-3">${t("profile.noEvents")}</p>
      </div>
    `;
  }
}

// Mise à jour poussée par la surveillance de modération : réaffichage sans loader
function displayMyEventsUpdate(myEvents) {
  if (JSON.stringify(myEvents) === JSON.stringify(createdEvents)) return;

  if (myEvents.length === 0) {
    createdEvents = [];
    loadCreatedEvents(); // gère l'état vide
    return;
  }

  createdEvents = myEvents;
  displayCreatedEvents(createdEvents);
  updateStat("statEvents", createdEvents.length);
}

// Bandeau image en haut des cartes du profil : miniature, catégorie et badge optionnel (statut)
// alt vide : le titre de l'événement est déjà lu juste en dessous
function profileCardImage(event, badgeHtml = "") {
  return `
    <div class="profile-card-image">
      <img src="${helpers.escapeHtml(event.thumbnail || event.image)}" alt="" loading="lazy" />
      ${event.category ? `<span class="badge profile-card-category">${helpers.escapeHtml(translateCategory(event.category))}</span>` : ""}
      ${badgeHtml ? `<div class="profile-card-status">${badgeHtml}</div>` : ""}
    </div>
  `;
}

// Afficher les événements créés
function displayCreatedEvents(events) {
  const eventsContainer = document.getElementById("userEvents");
  if (!eventsContainer) return;

  eventsContainer.innerHTML = `
    <div class="profile-cards-grid">
      ${events
        .map((event) => {
          // Déterminer le statut de l'événement
          let statusBadge = "";
          if (event.deletion_requested) {
            statusBadge =
              `<span class="badge bg-dark"><i class="bi bi-trash me-1"></i>${t("profile.status.deletionPending")}</span>`;
          } else if (event.has_pending_modification) {
            statusBadge =
              `<span class="badge bg-info text-dark"><i class="bi bi-pencil me-1"></i>${t("profile.status.modificationPending")}</span>`;
          } else if (event.is_pending) {
            statusBadge =
              `<span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>${t("profile.status.pending")}</span>`;
          } else if (event.is_approved) {
            statusBadge =
              `<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>${t("profile.status.approved")}</span>`;
          } else if (event.is_rejected) {
            statusBadge =
              `<span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>${t("profile.status.rejected")}</span>`;
          }

          // Boutons d'action selon le statut
          let actionButtons = `
            <button class="btn btn-primary btn-sm flex-grow-1" 
                    onclick="event.stopPropagation(); viewCreatedEventDetails(${event.id})">
              <i class="bi bi-eye"></i> ${t("eventCard.details")}
            </button>
          `;

          // Si l'événement est approuvé et n'a pas de modification/suppression en attente
          if (
            event.is_approved &&
            !event.has_pending_modification &&
            !event.deletion_requested
          ) {
            actionButtons = `
              <button class="btn btn-primary btn-sm" 
                      onclick="event.stopPropagation(); viewCreatedEventDetails(${event.id})">
                <i class="bi bi-eye"></i> ${t("map.details")}
              </button>
              <button class="btn btn-warning btn-sm" 
                      onclick="event.stopPropagation(); openModifyEventModal(${event.id})">
                <i class="bi bi-pencil"></i> ${t("profile.modifyButton")}
              </button>
              <button class="btn btn-danger btn-sm" 
                      onclick="event.stopPropagation(); openDeleteEventModal(${event.id}, '${helpers.escapeHtml(event.title.replace(/\\/g, "\\\\").replace(/'/g, "\\'"))}')">
                <i class="bi bi-trash"></i> ${t("profile.deleteButton")}
              </button>
            `;
          }

          return `
        <div class="favorite-card-wrapper" id="created-event-${event.id}">
          <div class="card h-100 shadow-sm hover-card profile-event-card"
               onclick="viewCreatedEventDetails(${event.id})"
               style="cursor: pointer; transition: transform 0.2s, box-shadow 0.2s;">
            ${profileCardImage(event, statusBadge)}
            <div class="card-body">
              <h5 class="card-title text-primary mb-3">${helpers.escapeHtml(event.title)}</h5>

              <div class="mb-3">
                <div class="d-flex align-items-center gap-2 mb-2">
                  <i class="bi bi-geo-alt text-muted"></i>
                  <span class="small">${helpers.escapeHtml(event.city)}, ${helpers.escapeHtml(translateCountry(event.country))}</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                  <i class="bi bi-calendar3 text-muted"></i>
                  <span class="small">${helpers.formatDate(event.date)}</span>
                </div>
              </div>

              <div class="d-flex gap-2">
                ${actionButtons}
              </div>
            </div>
          </div>
        </div>
        `;
        })
        .join("")}
    </div>
  `;
}

// Voir les détails d'un événement créé (fonction globale pour onclick)
window.viewCreatedEventDetails = function (eventId) {
  const event = createdEvents.find((e) => Number(e.id) === Number(eventId));
  if (event) {
    showEventDetail(event);
  } else {
    helpers.showToast(t("profile.eventNotFound"), "error");
  }
};

// Charger les favoris
async function loadFavorites() {
  const token = auth.getToken();
  if (!token) return;

  const favoritesContainer = document.getElementById("userFavorites");
  if (!favoritesContainer) return;

  // Afficher un loader
  favoritesContainer.innerHTML = `
    <div class="text-center py-4">
      <div class="spinner-border text-primary" role="status">
        <span class="visually-hidden">${t("common.loading")}</span>
      </div>
    </div>
  `;

  // Récupérer les favoris avec détails
  const result = await FavoriteManager.getByUserWithDetails(token);

  if (result.success && result.data && result.data.length > 0) {
    // Transformer les événements pour avoir le bon format d'image
    const transformedEvents = helpers.transformEvents(result.data);
    favoriteEvents = transformedEvents; // Stocker pour les détails
    displayFavorites(transformedEvents);
    updateStat("statFavorites", transformedEvents.length);
  } else {
    // Aucun favori
    favoriteEvents = [];
    updateStat("statFavorites", 0);
    favoritesContainer.innerHTML = `
      <div class="empty-state-small">
        <i class="bi bi-heart text-muted fs-1 mb-2"></i>
        <p class="text-muted mb-0">${t("profile.noFavorites")}</p>
      </div>
    `;
  }
}

// Afficher les favoris
function displayFavorites(favorites) {
  const favoritesContainer = document.getElementById("userFavorites");
  if (!favoritesContainer) return;

  favoritesContainer.innerHTML = `
    <div class="profile-cards-grid">
      ${favorites
        .map((event) => {
          return `
        <div class="favorite-card-wrapper" id="favorite-card-${event.id}">
          <div class="card h-100 shadow-sm hover-card profile-event-card"
               onclick="viewEventDetails(${event.id})"
               style="cursor: pointer; transition: transform 0.2s, box-shadow 0.2s;">
            ${profileCardImage(event)}
            <div class="card-body">
              <h5 class="card-title text-primary mb-3">${helpers.escapeHtml(event.title)}</h5>

              <div class="mb-3">
                <div class="d-flex align-items-center gap-2 mb-2">
                  <i class="bi bi-geo-alt text-muted"></i>
                  <span>${helpers.escapeHtml(event.city)}, ${helpers.escapeHtml(translateCountry(event.country))}</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                  <i class="bi bi-calendar3 text-muted"></i>
                  <span>${helpers.formatDate(event.date)}</span>
                </div>
              </div>

              <div class="d-flex gap-2">
                <button class="btn btn-primary btn-sm flex-grow-1" 
                        onclick="event.stopPropagation(); viewEventDetails(${event.id})">
                  <i class="bi bi-eye"></i> ${t("eventCard.details")}
                </button>
                <button class="btn btn-outline-danger btn-sm" 
                        onclick="event.stopPropagation(); removeFavoriteFromProfile(${event.id}, this)"
                        id="remove-fav-${event.id}"
                        title="${t("eventCard.removeFavorite")}">
                  <i class="bi bi-trash"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
        `;
        })
        .join("")}
    </div>
  `;
}

// Voir les détails d'un événement (fonction globale pour onclick)
window.viewEventDetails = function (eventId) {
  const event = favoriteEvents.find((e) => e.id === eventId);
  if (event) {
    showEventDetail(event);
  } else {
    helpers.showToast(t("profile.eventNotFound"), "error");
  }
};

// Fonction globale pour retirer un favori depuis le profil
window.removeFavoriteFromProfile = async function (eventId, btnElement) {
  if (btnElement.disabled) return;

  const token = auth.getToken();

  // Désactiver le bouton pendant le traitement
  btnElement.disabled = true;
  btnElement.innerHTML =
    `<span class="spinner-border spinner-border-sm"></span> ${t("profile.removing")}`;

  const result = await FavoriteManager.remove(eventId, token);

  if (result.success) {
    helpers.showToast(t("eventCard.favoriteRemoved"), "success");

    // Mettre à jour le state : la liste se recharge d'elle-même (voir l'abonnement dans mount)
    const updateFavorites = () => {
      const userFavorites = appState.get("favorites") || [];
      appState.set(
        "favorites",
        userFavorites.filter((fav) => fav.event_id != eventId),
      );
    };

    // Animation de suppression de la carte
    const card = document.getElementById(`favorite-card-${eventId}`);
    if (card) {
      card.style.transition = "opacity 0.3s, transform 0.3s";
      card.style.opacity = "0";
      card.style.transform = "scale(0.8)";

      setTimeout(updateFavorites, 300);
    } else {
      updateFavorites();
    }
  } else {
    helpers.showToast(result.message || t("common.error"), "error");
    btnElement.disabled = false;
    btnElement.innerHTML = `<i class="bi bi-trash"></i> ${t("eventCard.removeFavorite")}`;
  }
};

// Charger les réservations de l'utilisateur
async function loadReservations() {
  const token = auth.getToken();
  if (!token) return;

  const reservationsContainer = document.getElementById("userReservations");
  if (!reservationsContainer) return;

  // Afficher un loader
  reservationsContainer.innerHTML = `
    <div class="text-center py-4">
      <div class="spinner-border text-primary" role="status">
        <span class="visually-hidden">${t("common.loading")}</span>
      </div>
    </div>
  `;

  // Récupérer les réservations de l'utilisateur
  const result = await ReservationManager.getMyReservations(token);

  if (result.success && result.data && result.data.length > 0) {
    // Garder uniquement les réservations confirmées (exclure les annulées)
    userReservations = result.data.filter(
      (reservation) => reservation.status === "confirmed",
    );

    if (userReservations.length > 0) {
      displayReservations(userReservations);

      // Mettre à jour le compteur
      const statReservations = document.getElementById("statReservations");
      if (statReservations) {
        statReservations.textContent = userReservations.length;
      }
    } else {
      // Aucune réservation confirmée
      reservationsContainer.innerHTML = `
        <div class="empty-state-small">
          <i class="bi bi-ticket-perforated text-muted fs-1 mb-2"></i>
          <p class="text-muted mb-3">${t("profile.noActiveReservations")}</p>
          <a href="/" data-link class="btn btn-primary btn-sm">
            <i class="bi bi-calendar-event"></i> ${t("home.discover")}
          </a>
        </div>
      `;

      // Mettre à jour le compteur à 0
      const statReservations = document.getElementById("statReservations");
      if (statReservations) {
        statReservations.textContent = "0";
      }
    }
  } else {
    // Aucune réservation
    reservationsContainer.innerHTML = `
      <div class="empty-state-small">
        <i class="bi bi-ticket-perforated text-muted fs-1 mb-2"></i>
        <p class="text-muted mb-3">${t("profile.noReservations")}</p>
        <a href="/" data-link class="btn btn-primary btn-sm">
          <i class="bi bi-calendar-event"></i> ${t("home.discover")}
        </a>
      </div>
    `;

    // Mettre à jour le compteur à 0
    const statReservations = document.getElementById("statReservations");
    if (statReservations) {
      statReservations.textContent = "0";
    }
  }
}

// Afficher les réservations (même carte que les favoris : cliquable pour voir l'événement)
function displayReservations(reservations) {
  const reservationsContainer = document.getElementById("userReservations");
  if (!reservationsContainer) return;

  reservationsContainer.innerHTML = `
    <div class="profile-cards-grid">
      ${reservations
        .map((reservation) => {
          // Déterminer le statut de la réservation
          let statusBadge = "";
          let statusClass = "";

          if (reservation.status === "confirmed") {
            statusBadge =
              `<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>${t("profile.status.confirmed")}</span>`;
          } else if (reservation.status === "cancelled") {
            statusBadge =
              `<span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>${t("profile.status.cancelled")}</span>`;
            statusClass = "border-danger";
          }

          const reservationDate = helpers.formatDate(reservation.created_at);
          const eventDate = helpers.formatDate(reservation.event_date);

          return `
        <div class="favorite-card-wrapper" id="reservation-card-${reservation.id}">
          <div class="card h-100 shadow-sm hover-card profile-event-card ${statusClass}"
               onclick="viewReservationEventDetails(${reservation.event_id})"
               style="cursor: pointer; transition: transform 0.2s, box-shadow 0.2s;">
            ${profileCardImage(
              { thumbnail: helpers.getImageUrl(reservation.event_image, 480) },
              statusBadge,
            )}
            <div class="card-body">
              <h5 class="card-title text-primary mb-3">${helpers.escapeHtml(reservation.event_title)}</h5>

              <div class="mb-3">
                <div class="d-flex align-items-center gap-2 mb-2">
                  <i class="bi bi-geo-alt text-muted"></i>
                  <span>${helpers.escapeHtml(reservation.event_city)}, ${helpers.escapeHtml(reservation.event_address)}</span>
                </div>
                <div class="d-flex align-items-center gap-2 mb-2">
                  <i class="bi bi-calendar3 text-muted"></i>
                  <span>${t("profile.dateAtTime", { date: eventDate, time: helpers.formatTime(reservation.event_time) })}</span>
                </div>
                <div class="d-flex align-items-center gap-2 mb-2">
                  <i class="bi bi-ticket-perforated text-muted"></i>
                  <span>${t("reservation.seatCount", { count: reservation.quantity })}</span>
                </div>
                <div class="d-flex align-items-center gap-2 mb-2">
                  <i class="bi bi-clock-history text-muted"></i>
                  <span class="small text-muted">${t("profile.reservedOn", { date: reservationDate })}</span>
                </div>
                ${
                  reservation.organizer_name
                    ? `<div class="d-flex align-items-center gap-2">
                  <i class="bi bi-person-badge text-muted"></i>
                  <span class="small">${t("profile.organizer")} ${helpers.escapeHtml(reservation.organizer_name)}${
                    reservation.organizer_email
                      ? ` &middot; <a href="mailto:${helpers.escapeHtml(reservation.organizer_email)}" onclick="event.stopPropagation()">${helpers.escapeHtml(reservation.organizer_email)}</a>`
                      : ""
                  }</span>
                </div>`
                    : ""
                }
              </div>

              ${
                reservation.status === "confirmed"
                  ? `
              <div class="mb-3" onclick="event.stopPropagation()">
                <div class="d-flex gap-2">
                  <button class="btn btn-outline-primary btn-sm flex-grow-1"
                          onclick="toggleTickets(${reservation.id})"
                          id="toggle-tickets-${reservation.id}"
                          aria-expanded="false"
                          aria-controls="ticket-list-${reservation.id}">
                    <i class="bi bi-qr-code"></i> ${t("tickets.show")}
                  </button>
                  <button class="btn btn-outline-secondary btn-sm"
                          onclick="downloadTicketsPdf(${reservation.id})"
                          id="download-tickets-${reservation.id}"
                          title="${t("tickets.downloadPdf")}">
                    <i class="bi bi-file-earmark-pdf"></i> PDF
                  </button>
                </div>
                <div class="ticket-list d-none mt-3" id="ticket-list-${reservation.id}"></div>
              </div>
              `
                  : ""
              }
              <div class="d-flex gap-2">
                <button class="btn btn-primary btn-sm flex-grow-1"
                        onclick="event.stopPropagation(); viewReservationEventDetails(${reservation.event_id})">
                  <i class="bi bi-eye"></i> ${t("eventCard.details")}
                </button>
                ${
                  reservation.status === "confirmed"
                    ? `
                <button class="btn btn-outline-danger btn-sm"
                        onclick="event.stopPropagation(); cancelReservation(${reservation.id})"
                        id="cancel-reservation-${reservation.id}"
                        title="${t("cancelReservation.title")}"
                        aria-label="${t("cancelReservation.title")}">
                  <i class="bi bi-x-circle"></i>
                </button>
                `
                    : ""
                }
              </div>
            </div>
          </div>
        </div>
        `;
        })
        .join("")}
    </div>
  `;
}

// Voir les détails de l'événement d'une réservation (fonction globale pour onclick)
window.viewReservationEventDetails = async function (eventId) {
  // Le détail attend un événement complet : la réservation ne contient qu'un résumé
  const result = await EventManager.getById(eventId);

  if (result.success && result.data) {
    showEventDetail(result.data);
  } else {
    helpers.showToast(t("profile.eventUnavailable"), "error");
  }
};

// Fonction globale pour annuler une réservation
window.cancelReservation = function (reservationId) {
  // Trouver les informations de la réservation
  const reservation = userReservations.find((r) => r.id === reservationId);

  if (!reservation) {
    helpers.showToast(t("profile.reservationNotFound"), "error");
    return;
  }

  // Préparer les informations de l'événement pour la modal
  const eventInfo = {
    name: reservation.event_title,
    date: reservation.event_date,
    location: `${reservation.event_city} - ${reservation.event_address}`,
  };

  // Ouvrir la modal de confirmation avec un callback
  openCancelReservationModal(reservationId, eventInfo, async (resId) => {
    const btnElement = document.getElementById(`cancel-reservation-${resId}`);
    if (!btnElement || btnElement.disabled) return false;

    const token = auth.getToken();
    if (!token) {
      helpers.showToast(t("profile.mustBeLoggedIn"), "error");
      return false;
    }

    // Désactiver le bouton pendant le traitement
    btnElement.disabled = true;
    btnElement.innerHTML =
      '<span class="spinner-border spinner-border-sm"></span>';

    const result = await ReservationManager.cancel(resId, token);

    if (result.success) {
      // Message du front : celui de l'API reste en français
      helpers.showToast(t("profile.reservationCancelled"), "success");
      // Recharger les réservations
      await loadReservations();
    } else {
      helpers.showToast(result.message, "error");
      btnElement.disabled = false;
      btnElement.innerHTML =
        '<i class="bi bi-x-circle"></i>';
      // La modal de confirmation reste ouverte
      return false;
    }
  });
};

// Export par défaut
export default { mount, unmount, meta };
