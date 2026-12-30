import { config } from "../../../../assets/js/config.js";
import EventManager from "../managers/EventManager.js";
import { auth } from "../utils/auth.js";
import { storage, helpers } from "../utils/helpers.js";
import { createTableSort } from "../utils/tableSort.js";
import { initEventImport } from "./eventImport.js";

let allEvents = [];
let pendingEvents = null;
let pendingDeletions = [];

// Tri de chaque tableau (sans clic, l'ordre reste celui du serveur : les derniers ajouts d'abord)
const sortAllEvents = createTableSort("allEventsList", renderAllEvents, {
  values: {
    status: (event) => (event.is_pending ? 1 : event.is_approved ? 2 : 3),
  },
});
const sortApprovedEvents = createTableSort("approvedEventsList", renderApprovedEvents);
const sortPendingEvents = createTableSort("pendingEventsList", () =>
  renderPendingEvents(pendingEvents),
);
const sortModifications = createTableSort("modificationsList", () =>
  renderModifications(pendingModifications),
);
const sortDeletions = createTableSort(
  "deletionsList",
  () => renderDeletions(pendingDeletions),
  { values: { reservations_count: (del) => Number(del.reservations_count) } },
);

// Charger tous les événements
async function loadEvents() {
  const token = storage.getToken();

  // Charger tous les événements
  const allResult = await EventManager.getAll(token);
  if (allResult.success) {
    allEvents = allResult.data;
    renderAllEvents();
    renderApprovedEvents();
  }

  // Charger les événements en attente
  const pendingResult = await EventManager.getPending(token);
  if (pendingResult.success) {
    // Rafraîchissement automatique : ne rien réafficher si rien n'a changé, pour ne pas gêner la lecture
    if (JSON.stringify(pendingResult.data) !== JSON.stringify(pendingEvents)) {
      renderPendingEvents(pendingResult.data);
    }
    const count = pendingResult.data.length;
    document.getElementById("pendingCount").textContent = count;
    document.getElementById("pendingCountSidebar").textContent = count;
  }
}

// Rendre les événements en attente
function renderPendingEvents(events) {
  const tbody = document.getElementById("pendingEventsList");

  pendingEvents = events;

  if (events.length === 0) {
    tbody.innerHTML =
      '<tr><td colspan="5" class="text-center">Aucun événement en attente</td></tr>';
    return;
  }

  tbody.innerHTML = sortPendingEvents(events)
    .map((event) => `<tr><td colspan="5">${renderPendingEvent(event)}</td></tr>`)
    .join("");

  // Fichier absent du serveur : l'indiquer clairement plutôt qu'afficher une image cassée
  tbody.querySelectorAll(".pending-event-image img").forEach((image) => {
    image.addEventListener("error", () => {
      image.closest(".pending-event-image").outerHTML =
        renderMissingImage("Image introuvable sur le serveur");
    });
  });
}

function getEventImageUrl(imageName) {
  return `${config.API_URL}/imageApi.php?name=${encodeURIComponent(imageName)}`;
}

function renderMissingImage(message) {
  return `
    <div class="pending-event-image is-missing">
      <i class="fas fa-image"></i> ${message}
    </div>
  `;
}

// Fiche d'un événement en attente : image, informations à vérifier, actions
function renderPendingEvent(event) {
  const image = event.image_event
    ? `
      <button type="button" class="pending-event-image" onclick="window.showEventImage(${event.id})" title="Agrandir l'image">
        <img src="${getEventImageUrl(event.image_event)}&w=480" alt="Image de l'événement" />
        <span><i class="fas fa-search-plus"></i> Agrandir</span>
      </button>
    `
    : renderMissingImage("Aucune image");

  const address = [event.address, event.postal_code, event.country]
    .filter(Boolean)
    .join(", ");

  const facts = [
    ["fa-calendar-alt", "Date", `${helpers.formatDate(event.date)} à ${helpers.formatTime(event.time)}`],
    ["fa-map-marker-alt", "Lieu", event.city, address],
    ["fa-user", "Organisateur", event.organizer_name || "Inconnu"],
    ["fa-ticket-alt", "Places", event.ticket_quantity || "Illimitées"],
    ["fa-paper-plane", "Soumis le", helpers.formatDateTime(event.created_at)],
  ];

  return `
    <article class="pending-event">
      ${image}
      <div class="pending-event-body">
        <header class="pending-event-header">
          <h4>${helpers.escapeHtml(event.title)}</h4>
          <span class="badge badge-info">${helpers.escapeHtml(event.category)}</span>
          <small class="text-muted">ID ${event.id}</small>
        </header>
        <dl class="pending-event-facts">
          ${facts
            .map(
              ([icon, label, value, detail]) => `
            <div>
              <dt><i class="fas ${icon} fa-fw"></i> ${label}</dt>
              <dd>
                ${helpers.escapeHtml(value)}
                ${detail ? `<small>${helpers.escapeHtml(detail)}</small>` : ""}
              </dd>
            </div>
          `,
            )
            .join("")}
        </dl>
        <p class="pending-event-description">${helpers.escapeHtml(event.description)}</p>
      </div>
      <div class="pending-event-actions">
        <button class="btn btn-sm btn-success admin-only" onclick="window.approveEvent(${event.id})">
          <i class="fas fa-check fa-fw"></i> Approuver
        </button>
        <button class="btn btn-sm btn-outline-secondary admin-only" onclick="window.rejectEvent(${event.id})">
          <i class="fas fa-times fa-fw"></i> Rejeter
        </button>
        <button class="btn btn-sm btn-outline-danger admin-only" onclick="window.deleteEvent(${event.id})">
          <i class="fas fa-trash fa-fw"></i> Supprimer
        </button>
      </div>
    </article>
  `;
}

// Afficher l'image d'un événement en attente en grand
window.showEventImage = function (eventId) {
  const event = pendingEvents.find((pendingEvent) => pendingEvent.id === eventId);
  if (!event) return;

  document.getElementById("eventImageTitle").textContent = event.title;
  document.getElementById("eventImageFull").src = getEventImageUrl(event.image_event);
  $("#eventImageModal").modal("show");
};

// Rendre les événements approuvés
function renderApprovedEvents() {
  const approvedEvents = allEvents.filter((e) => e.is_approved);
  const tbody = document.getElementById("approvedEventsList");

  if (approvedEvents.length === 0) {
    tbody.innerHTML =
      '<tr><td colspan="6" class="text-center">Aucun événement approuvé</td></tr>';
    return;
  }

  tbody.innerHTML = sortApprovedEvents(approvedEvents)
    .map(
      (event) => `
    <tr>
      <td>${event.id}</td>
      <td>${helpers.escapeHtml(event.title)}</td>
      <td>${helpers.formatDate(event.date)}</td>
      <td>${helpers.escapeHtml(event.city)}</td>
      <td><span class="badge badge-info">${helpers.escapeHtml(event.category)}</span></td>
      <td>
        <button class="btn btn-sm btn-danger admin-only" onclick="window.deleteEvent(${event.id})">
          <i class="fas fa-trash"></i> Supprimer
        </button>
      </td>
    </tr>
  `,
    )
    .join("");
}

// Rendre tous les événements
function renderAllEvents() {
  const tbody = document.getElementById("allEventsList");

  if (allEvents.length === 0) {
    tbody.innerHTML =
      '<tr><td colspan="6" class="text-center">Aucun événement</td></tr>';
    return;
  }

  tbody.innerHTML = sortAllEvents(allEvents)
    .map(
      (event) => `
    <tr>
      <td>${event.id}</td>
      <td>${helpers.escapeHtml(event.title)}</td>
      <td>${helpers.formatDate(event.date)}</td>
      <td>${helpers.escapeHtml(event.city)}</td>
      <td>
        ${
          event.is_pending
            ? '<span class="badge badge-warning">En attente</span>'
            : event.is_approved
              ? '<span class="badge badge-success">Approuvé</span>'
              : event.is_rejected
                ? '<span class="badge badge-danger">Rejeté</span>'
                : ""
        }
      </td>
      <td>
        ${
          event.is_pending
            ? `
          <button class="btn btn-sm btn-success admin-only" onclick="window.approveEvent(${event.id})">
            <i class="fas fa-check"></i> Approuver
          </button>
          <button class="btn btn-sm btn-warning admin-only" onclick="window.rejectEvent(${event.id})">
            <i class="fas fa-times"></i> Rejeter
          </button>
        `
            : ""
        }
        <button class="btn btn-sm btn-danger admin-only" onclick="window.deleteEvent(${event.id})">
          <i class="fas fa-trash"></i> Supprimer
        </button>
      </td>
    </tr>
  `,
    )
    .join("");
}

// Approuver un événement
window.approveEvent = async function (eventId) {
  const confirmed = await helpers.showConfirm(
    "Approuver l'événement",
    "Êtes-vous sûr de vouloir approuver cet événement ? Il sera visible publiquement.",
    "Approuver",
    "Annuler",
    "warning",
  );

  if (!confirmed) return;

  const token = storage.getToken();
  const result = await EventManager.approve(eventId, token);

  if (result.success) {
    helpers.showToast("Événement approuvé avec succès", "success");
    await loadEvents();
  } else {
    helpers.showToast(
      result.message || "Erreur lors de l'approbation",
      "error",
    );
  }
};

// Rejeter un événement
window.rejectEvent = async function (eventId) {
  const confirmed = await helpers.showConfirm(
    "Rejeter l'événement",
    "Êtes-vous sûr de vouloir rejeter cet événement ? Cette action est définitive.",
    "Rejeter",
    "Annuler",
    "warning",
  );

  if (!confirmed) return;

  const token = storage.getToken();
  const result = await EventManager.reject(eventId, token);

  if (result.success) {
    helpers.showToast("Événement rejeté avec succès", "success");
    await loadEvents();
  } else {
    helpers.showToast(result.message || "Erreur lors du rejet", "error");
  }
};

// Supprimer un événement
window.deleteEvent = async function (eventId) {
  const confirmed = await helpers.showConfirm(
    "Supprimer l'événement",
    "⚠️ Attention ! Êtes-vous sûr de vouloir supprimer définitivement cet événement ? L'organisateur et les participants recevront un email. Cette action est irréversible.",
    "Supprimer",
    "Annuler",
    "danger",
  );

  if (!confirmed) return;

  const token = storage.getToken();
  const result = await EventManager.adminDelete(eventId, token);

  if (result.success) {
    helpers.showToast("Événement supprimé avec succès", "success");
    await loadEvents();
  } else {
    helpers.showToast(
      result.message || "Erreur lors de la suppression",
      "error",
    );
  }
};

// Charger les modifications en attente
async function loadModifications() {
  const token = storage.getToken();
  const result = await EventManager.getPendingModifications(token);

  if (result.success) {
    renderModifications(result.data);
    const count = result.data.length;
    document.getElementById("modificationsCount").textContent = count;
    document.getElementById("modificationsCountSidebar").textContent = count;
  } else {
    helpers.showToast(
      result.message || "Erreur lors du chargement des modifications",
      "error",
    );
  }
}

// Modifications affichées, pour retrouver une demande depuis un onclick sans y mettre de texte
let pendingModifications = [];

// Champs réellement changés par une demande (description NULL = demande antérieure, inchangée)
function getChangedFields(mod) {
  return {
    date: mod.new_date !== mod.old_date,
    time: (mod.new_time || "").slice(0, 5) !== (mod.old_time || "").slice(0, 5),
    description:
      mod.new_description !== null &&
      mod.new_description !== mod.old_description,
  };
}

// Badges listant les champs modifiés dans le tableau
function renderChangedBadges(mod) {
  const changed = getChangedFields(mod);
  const labels = [
    changed.date && "Date",
    changed.time && "Heure",
    changed.description && "Description",
  ].filter(Boolean);

  return labels.length
    ? labels
        .map((label) => `<span class="badge badge-info mr-1">${label}</span>`)
        .join("")
    : '<span class="text-muted">Aucun</span>';
}

// Une ligne « actuel / proposé » de la modale de comparaison (valeurs déjà échappées)
function renderCompareRow(label, currentHtml, proposedHtml, isChanged) {
  return `
    <tr class="${isChanged ? "table-warning" : ""}">
      <th>
        ${label}
        ${isChanged ? '<br><span class="badge badge-warning">Modifié</span>' : '<br><span class="badge badge-light">Inchangé</span>'}
      </th>
      <td style="white-space: pre-wrap;">${currentHtml}</td>
      <td style="white-space: pre-wrap;">${isChanged ? `<strong>${proposedHtml}</strong>` : proposedHtml}</td>
    </tr>
  `;
}

// Ouvrir la comparaison entre l'événement actuel et la demande
window.compareModification = function (modificationId) {
  const mod = pendingModifications.find(
    (m) => Number(m.id) === Number(modificationId),
  );
  if (!mod) return;

  const changed = getChangedFields(mod);
  // Demande antérieure (description NULL) : la description proposée est l'actuelle
  const proposedDescription = mod.new_description ?? mod.old_description;

  document.getElementById("compareModificationId").value = mod.id;
  document.getElementById("compareEventTitle").textContent = mod.event_title;
  document.getElementById("compareOrganizerName").textContent =
    mod.user_name || "Inconnu";
  document.getElementById("compareOrganizerEmail").textContent =
    mod.user_email ? `(${mod.user_email})` : "";
  document.getElementById("compareRequestedAt").textContent =
    helpers.formatDateTime(mod.created_at);

  document.getElementById("compareModificationBody").innerHTML = [
    renderCompareRow(
      "Date",
      helpers.formatDate(mod.old_date),
      helpers.formatDate(mod.new_date),
      changed.date,
    ),
    renderCompareRow(
      "Heure",
      helpers.formatTime(mod.old_time),
      helpers.formatTime(mod.new_time),
      changed.time,
    ),
    renderCompareRow(
      "Description",
      mod.old_description !== null
        ? helpers.escapeHtml(mod.old_description)
        : '<em class="text-muted">Non enregistrée pour cette demande</em>',
      proposedDescription !== null
        ? helpers.escapeHtml(proposedDescription)
        : '<em class="text-muted">Non enregistrée pour cette demande</em>',
      changed.description,
    ),
  ].join("");

  $("#compareModificationModal").modal("show");
};

// Fermer la modale de comparaison, puis lancer l'action (évite d'empiler deux modales Bootstrap)
function runAfterCompareModalClosed(action) {
  const modificationId = document.getElementById("compareModificationId").value;
  $("#compareModificationModal")
    .one("hidden.bs.modal", () => action(modificationId))
    .modal("hide");
}

document
  .getElementById("btnCompareApprove")
  ?.addEventListener("click", () =>
    runAfterCompareModalClosed(window.approveModification),
  );
document
  .getElementById("btnCompareReject")
  ?.addEventListener("click", () =>
    runAfterCompareModalClosed(window.rejectModification),
  );

// Rendre les modifications en attente
function renderModifications(modifications) {
  const tbody = document.getElementById("modificationsList");

  pendingModifications = modifications;

  if (modifications.length === 0) {
    tbody.innerHTML =
      '<tr><td colspan="6" class="text-center">Aucune modification en attente</td></tr>';
    return;
  }

  tbody.innerHTML = sortModifications(modifications)
    .map(
      (mod) => `
    <tr>
      <td>${mod.id}</td>
      <td><strong>${helpers.escapeHtml(mod.event_title)}</strong></td>
      <td>
        ${helpers.escapeHtml(mod.user_name || "Inconnu")}
        ${mod.user_email ? `<br><small class="text-muted">${helpers.escapeHtml(mod.user_email)}</small>` : ""}
      </td>
      <td>${renderChangedBadges(mod)}</td>
      <td>${helpers.formatDate(mod.created_at)}</td>
      <td>
        <button class="btn btn-sm btn-primary" onclick="window.compareModification(${mod.id})">
          <i class="fas fa-exchange-alt"></i> Comparer
        </button>
        <button class="btn btn-sm btn-success admin-only" onclick="window.approveModification(${mod.id})">
          <i class="fas fa-check"></i> Approuver
        </button>
        <button class="btn btn-sm btn-danger admin-only" onclick="window.rejectModification(${mod.id})">
          <i class="fas fa-times"></i> Rejeter
        </button>
      </td>
    </tr>
  `,
    )
    .join("");
}

// Approuver une modification
window.approveModification = async function (modificationId) {
  const confirmed = await helpers.showConfirm(
    "Approuver la modification",
    "Êtes-vous sûr de vouloir approuver cette modification ? La date, l'heure et la description de l'événement seront mises à jour. Si la date ou l'heure change, les participants recevront un email.",
    "Approuver",
    "Annuler",
    "warning",
  );

  if (!confirmed) return;

  const token = storage.getToken();
  const result = await EventManager.approveModification(modificationId, token);

  if (result.success) {
    helpers.showToast("Modification approuvée avec succès", "success");
    await loadModifications();
    await loadEvents();
  } else {
    helpers.showToast(
      result.message || "Erreur lors de l'approbation",
      "error",
    );
  }
};

// Rejeter une modification
window.rejectModification = async function (modificationId) {
  const reason = await helpers.showPrompt(
    "Rejeter la modification",
    "Veuillez indiquer la raison du rejet :",
    "Entrez la raison...",
  );

  if (!reason) return;

  const token = storage.getToken();
  const result = await EventManager.rejectModification(
    modificationId,
    reason,
    token,
  );

  if (result.success) {
    helpers.showToast("Modification rejetée avec succès", "success");
    await loadModifications();
    await loadEvents();
  } else {
    helpers.showToast(result.message || "Erreur lors du rejet", "error");
  }
};

// Charger les suppressions en attente
async function loadDeletions() {
  const token = storage.getToken();
  const result = await EventManager.getPendingDeletions(token);

  if (result.success) {
    renderDeletions(result.data);
    const count = result.data.length;
    document.getElementById("deletionsCount").textContent = count;
    document.getElementById("deletionsCountSidebar").textContent = count;
  } else {
    helpers.showToast(
      result.message || "Erreur lors du chargement des suppressions",
      "error",
    );
  }
}

// Rendre les suppressions en attente
function renderDeletions(deletions) {
  const tbody = document.getElementById("deletionsList");

  pendingDeletions = deletions;

  if (deletions.length === 0) {
    tbody.innerHTML =
      '<tr><td colspan="8" class="text-center">Aucune demande de suppression</td></tr>';
    return;
  }

  tbody.innerHTML = sortDeletions(deletions)
    .map(
      (del) => `
    <tr>
      <td>${del.id}</td>
      <td><strong>${helpers.escapeHtml(del.title)}</strong></td>
      <td>${helpers.escapeHtml(del.user_name || "Inconnu")}</td>
      <td>${helpers.formatDate(del.date)}</td>
      <td>
        <button class="btn btn-sm btn-outline-info" onclick="window.showDeletionMessage(${del.id})">
          <i class="fas fa-eye"></i> Voir message
        </button>
      </td>
      <td><span class="badge badge-warning">${del.reservations_count || 0}</span></td>
      <td>${helpers.formatDate(del.deletion_requested_at)}</td>
      <td>
        <button class="btn btn-sm btn-success admin-only" onclick="window.approveDeletion(${del.id})">
          <i class="fas fa-check"></i> Approuver
        </button>
        <button class="btn btn-sm btn-danger admin-only" onclick="window.rejectDeletion(${del.id})">
          <i class="fas fa-times"></i> Rejeter
        </button>
      </td>
    </tr>
  `,
    )
    .join("");
}

// Retrouver une demande de suppression depuis un onclick (qui ne contient que l'identifiant)
function findPendingDeletion(eventId) {
  return pendingDeletions.find((del) => Number(del.id) === Number(eventId));
}

// Afficher le message de suppression
window.showDeletionMessage = function (eventId) {
  const deletion = findPendingDeletion(eventId);
  if (!deletion) return;

  helpers.showAlert(
    "Message d'excuse et d'explication",
    deletion.deletion_message,
    "info",
    "Fermer",
  );
};

// Approuver une suppression
window.approveDeletion = async function (eventId) {
  const deletion = findPendingDeletion(eventId);
  if (!deletion) return;

  const adminMessage = await helpers.showPrompt(
    "Approuver la suppression",
    `Êtes-vous sûr de vouloir approuver la suppression de l'événement "${helpers.escapeHtml(deletion.title)}" ?<br><br>Vous pouvez ajouter un message supplémentaire qui sera envoyé aux participants (optionnel) :`,
    "Message administrateur (optionnel)...",
    false,
  );

  if (adminMessage === null) return; // Annulé

  const confirmed = await helpers.showConfirm(
    "Confirmation finale",
    "L'événement sera supprimé et tous les acheteurs de billets recevront un email. Confirmer ?",
    "Confirmer",
    "Annuler",
    "danger",
  );

  if (!confirmed) return;

  const token = storage.getToken();
  const result = await EventManager.approveDeletion(
    eventId,
    adminMessage,
    token,
  );

  if (result.success) {
    helpers.showToast("Suppression approuvée avec succès", "success");
    await loadDeletions();
    await loadEvents();
  } else {
    helpers.showToast(
      result.message || "Erreur lors de l'approbation",
      "error",
    );
  }
};

// Rejeter une suppression
window.rejectDeletion = async function (eventId) {
  const reason = await helpers.showPrompt(
    "Rejeter la suppression",
    "Veuillez indiquer la raison du rejet :",
    "Entrez la raison...",
  );

  if (!reason) return;

  const token = storage.getToken();
  const result = await EventManager.rejectDeletion(eventId, reason, token);

  if (result.success) {
    helpers.showToast("Suppression rejetée avec succès", "success");
    await loadDeletions();
    await loadEvents();
  } else {
    helpers.showToast(result.message || "Erreur lors du rejet", "error");
  }
};

// Initialisation
async function init() {
  if (!(await auth.requireAuth())) return;
  await loadEvents();
  await loadModifications();
  await loadDeletions();

  // Mettre à jour le hash dans l'URL quand on change d'onglet
  $('a[data-toggle="tab"]').on("shown.bs.tab", function (e) {
    const activeHash = e.target.getAttribute("href");
    window.location.hash = activeHash;
    // Le menu de gauche et les onglets du haut mènent aux mêmes listes : garder les deux synchronisés
    document.querySelectorAll('a[data-toggle="tab"]').forEach((link) => {
      link.classList.toggle("active", link.getAttribute("href") === activeHash);
    });
  });

  // Activer l'onglet en fonction du hash dans l'URL
  const hash = window.location.hash;
  if (hash) {
    const tabTrigger = document.querySelector(`a[href="${hash}"]`);
    if (tabTrigger) {
      // Utiliser jQuery pour activer l'onglet (Bootstrap 4 + jQuery)
      $(tabTrigger).tab("show");
    }
  }

  // Event listener pour la déconnexion
  document.getElementById("logoutBtn").addEventListener("click", (e) => {
    e.preventDefault();
    auth.logout();
  });

  // Import de fichier : afficher ensuite l'onglet où se trouvent les nouveaux événements
  initEventImport(async (status) => {
    await loadEvents();
    $(status === "approved" ? "#approved-tab" : "#pending-tab").tab("show");
  });

  // Rafraîchir automatiquement les listes (nouveaux événements, actions d'autres admins)
  let isPolling = false;
  setInterval(async () => {
    if (isPolling) return; // évite les appels qui se chevauchent si le réseau est lent
    isPolling = true;
    // Session expirée pendant que la page est ouverte : retour à la connexion
    if (await auth.requireAuth()) {
      await loadEvents();
      await loadModifications();
      await loadDeletions();
    }
    isPolling = false;
  }, 20000);
}

// Lancer l'initialisation
if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", init);
} else {
  init();
}
