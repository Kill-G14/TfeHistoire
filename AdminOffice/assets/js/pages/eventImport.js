// Fenêtre d'import d'événements : choix du fichier, vérification ligne par ligne, puis import
import EventManager from "../managers/EventManager.js";
import { storage, helpers } from "../utils/helpers.js";
import { geocodeAddress } from "../../../../assets/js/utils/geocoding.js";

const ALLOWED_EXTENSIONS = ["csv", "xlsx", "json"];
const MAX_FILE_SIZE = 2 * 1024 * 1024;

// Pause entre deux recherches d'adresse (limite de Nominatim : 1 requête par seconde)
const GEOCODING_DELAY = 1100;

const STATUS_BADGES = {
  ready: '<span class="badge badge-success"><i class="fas fa-check"></i> Prêt</span>',
  duplicate: '<span class="badge badge-secondary"><i class="fas fa-clone"></i> Doublon</span>',
  error: '<span class="badge badge-danger"><i class="fas fa-times"></i> Erreur</span>',
};

let selectedFile = null;
let previewRows = [];
let activeFilter = "all";
let onImportSuccess = null;

// Positions trouvées à partir des adresses, par numéro de ligne
let locations = {};
// Change à chaque nouvelle recherche ou arrêt : une recherche en cours s'interrompt si ce numéro n'est plus le sien
let locatingId = 0;

// Revenir à la première étape
function resetImport() {
  stopLocating();
  locations = {};
  selectedFile = null;
  previewRows = [];
  activeFilter = "all";
  document.getElementById("importFile").value = "";
  document.getElementById("importStatusPending").checked = true;
  document.getElementById("importStepFile").classList.remove("d-none");
  document.getElementById("importStepPreview").classList.add("d-none");
  document.getElementById("importBackBtn").classList.add("d-none");
  document.getElementById("importConfirmBtn").classList.add("d-none");
  hideError();
}

function showError(message) {
  const errorBox = document.getElementById("importError");
  errorBox.textContent = message;
  errorBox.classList.remove("d-none");
}

function hideError() {
  document.getElementById("importError").classList.add("d-none");
}

// Analyser le fichier choisi, sans rien enregistrer
async function selectFile(file) {
  hideError();

  const extension = file.name.split(".").pop().toLowerCase();
  if (extension === "xls") {
    showError(
      "L'ancien format Excel (.xls) n'est pas pris en charge. Dans Excel : Enregistrer sous > Classeur Excel (.xlsx).",
    );
    return;
  }
  if (!ALLOWED_EXTENSIONS.includes(extension)) {
    showError("Format non reconnu. Choisissez un fichier CSV, Excel (.xlsx) ou JSON.");
    return;
  }
  if (file.size > MAX_FILE_SIZE) {
    showError("Le fichier est trop volumineux (max 2 Mo).");
    return;
  }

  const dropZone = document.getElementById("importDropZone");
  dropZone.classList.add("is-loading");
  const result = await EventManager.previewImport(file, storage.getToken());
  dropZone.classList.remove("is-loading");
  // Sans cela, choisir à nouveau le même fichier (une fois corrigé) ne déclencherait rien
  document.getElementById("importFile").value = "";

  if (!result.success) {
    showError(result.message || "Erreur lors de la lecture du fichier");
    return;
  }

  selectedFile = file;
  previewRows = result.data.rows;
  showPreview();
}

function countRows(status) {
  return previewRows.filter((row) => row.status === status).length;
}

// Afficher la deuxième étape
function showPreview() {
  const readyCount = countRows("ready");

  document.getElementById("importFileName").textContent = selectedFile.name;
  document.getElementById("importCountAll").textContent = previewRows.length;
  document.getElementById("importCountReady").textContent = readyCount;
  document.getElementById("importCountDuplicate").textContent = countRows("duplicate");
  document.getElementById("importCountError").textContent = countRows("error");

  const confirmBtn = document.getElementById("importConfirmBtn");
  confirmBtn.disabled = readyCount === 0;
  setConfirmLabel();

  document.getElementById("importStepFile").classList.add("d-none");
  document.getElementById("importStepPreview").classList.remove("d-none");
  document.getElementById("importBackBtn").classList.remove("d-none");
  confirmBtn.classList.remove("d-none");
  setFilter("all");
  locateEvents();
}

// Trouver l'emplacement des événements dont le fichier ne donne pas la position
async function locateEvents() {
  const rowsToLocate = previewRows.filter(
    (row) =>
      row.status === "ready" && !(row.event.latitude && row.event.longitude),
  );
  if (rowsToLocate.length === 0) return;

  const currentId = ++locatingId;
  const knownLocations = new Map();
  document.getElementById("importLocating").classList.remove("d-none");
  document.getElementById("importConfirmBtn").disabled = true;

  for (let i = 0; i < rowsToLocate.length; i++) {
    showLocatingProgress(i, rowsToLocate.length);

    const row = rowsToLocate[i];
    const { address, city, postal_code: postalCode, country } = row.event;
    const addressKey = [address, postalCode, city, country].join("|");

    // Plusieurs événements au même endroit : une seule recherche
    if (!knownLocations.has(addressKey)) {
      const location = await geocodeAddress(address, city, postalCode, country, GEOCODING_DELAY);
      // Recherche passée, fenêtre fermée ou fichier changé entre-temps
      if (currentId !== locatingId) return;
      knownLocations.set(addressKey, location);
    }

    const location = knownLocations.get(addressKey);
    if (location.success) {
      locations[row.line] = {
        latitude: location.latitude,
        longitude: location.longitude,
      };
    }
    row.messages.push(getLocationMessage(location));
    renderPreviewRows();
  }

  stopLocating();
}

function getLocationMessage(location) {
  if (!location.success) return "Adresse introuvable : absent de la carte";
  return location.precise
    ? "Emplacement trouvé"
    : "Rue introuvable : placé au niveau de la ville sur la carte";
}

function showLocatingProgress(doneCount, totalCount) {
  // Une adresse demande 1 à 3 recherches : la durée affichée est une estimation
  const remainingSeconds = Math.ceil((totalCount - doneCount) * 1.5);
  const remainingTime =
    remainingSeconds < 60
      ? `${remainingSeconds} s`
      : `${Math.ceil(remainingSeconds / 60)} min`;

  document.getElementById("importLocatingText").textContent =
    `Recherche des emplacements : ${doneCount} sur ${totalCount} (environ ${remainingTime})`;
  document.getElementById("importLocatingBar").style.width =
    `${(doneCount / totalCount) * 100}%`;
}

// Arrêter la recherche ; les positions déjà trouvées sont conservées
function stopLocating() {
  locatingId++;
  document.getElementById("importLocating").classList.add("d-none");
  document.getElementById("importConfirmBtn").disabled =
    countRows("ready") === 0;
}

function setConfirmLabel() {
  const readyCount = countRows("ready");
  document.getElementById("importConfirmBtn").innerHTML =
    readyCount === 0
      ? "Aucun événement à importer"
      : `<i class="fas fa-file-import"></i> Importer ${readyCount} événement${readyCount > 1 ? "s" : ""}`;
}

function setFilter(filter) {
  activeFilter = filter;
  document.querySelectorAll("#importFilters button").forEach((button) => {
    const isActive = button.dataset.filter === filter;
    button.classList.toggle("active", isActive);
    button.setAttribute("aria-pressed", isActive);
  });
  renderPreviewRows();
}

function renderPreviewRows() {
  const rows = previewRows.filter(
    (row) => activeFilter === "all" || row.status === activeFilter,
  );

  document.getElementById("importPreviewList").innerHTML =
    rows
      .map(
        (row) => `
    <tr>
      <td>${row.line}</td>
      <td>${STATUS_BADGES[row.status]}</td>
      <td>${helpers.escapeHtml(row.event.title)}</td>
      <td class="text-nowrap">${helpers.escapeHtml(formatPreviewDate(row.event.date))} ${helpers.escapeHtml(row.event.time)}</td>
      <td>${helpers.escapeHtml(row.event.city)}</td>
      <td>${helpers.escapeHtml(row.event.category)}</td>
      <td class="${row.status === "error" ? "text-danger" : "text-muted"}">
        ${row.messages.map((message) => helpers.escapeHtml(message)).join("<br>")}
      </td>
    </tr>
  `,
      )
      .join("") ||
    '<tr><td colspan="7" class="text-center text-muted">Aucune ligne</td></tr>';
}

// Une date non reconnue est affichée telle qu'elle est écrite dans le fichier
function formatPreviewDate(date) {
  return /^\d{4}-\d{2}-\d{2}$/.test(date) ? helpers.formatDate(date) : date;
}

// Enregistrer les lignes valides
async function confirmImport() {
  const status = document.querySelector('input[name="importStatus"]:checked').value;
  const confirmBtn = document.getElementById("importConfirmBtn");

  hideError();
  confirmBtn.disabled = true;
  confirmBtn.innerHTML =
    '<span class="spinner-border spinner-border-sm"></span> Import en cours...';

  const result = await EventManager.importEvents(
    selectedFile,
    status,
    locations,
    storage.getToken(),
  );

  confirmBtn.disabled = false;
  setConfirmLabel();

  if (!result.success) {
    showError(result.message || "Erreur lors de l'import");
    return;
  }

  $("#importEventsModal").modal("hide");
  helpers.showToast(result.message, "success");
  await onImportSuccess(status);
}

// Initialiser la fenêtre d'import ; onSuccess est appelé après un import réussi
export function initEventImport(onSuccess) {
  onImportSuccess = onSuccess;

  document.getElementById("importEventsBtn").addEventListener("click", () => {
    resetImport();
    $("#importEventsModal").modal("show");
  });

  document.getElementById("importFile").addEventListener("change", (e) => {
    if (e.target.files.length > 0) selectFile(e.target.files[0]);
  });

  const dropZone = document.getElementById("importDropZone");
  dropZone.addEventListener("dragover", (e) => {
    e.preventDefault();
    dropZone.classList.add("is-dragover");
  });
  dropZone.addEventListener("dragleave", () => {
    dropZone.classList.remove("is-dragover");
  });
  dropZone.addEventListener("drop", (e) => {
    e.preventDefault();
    dropZone.classList.remove("is-dragover");
    if (e.dataTransfer.files.length > 0) selectFile(e.dataTransfer.files[0]);
  });

  document.querySelectorAll("#importFilters button").forEach((button) => {
    button.addEventListener("click", () => setFilter(button.dataset.filter));
  });

  document.getElementById("importBackBtn").addEventListener("click", resetImport);
  document.getElementById("importSkipLocatingBtn").addEventListener("click", stopLocating);
  $("#importEventsModal").on("hidden.bs.modal", stopLocating);
  document.getElementById("importConfirmBtn").addEventListener("click", confirmImport);
}
