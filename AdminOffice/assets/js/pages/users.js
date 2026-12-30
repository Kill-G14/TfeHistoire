import { config } from "../../../../assets/js/config.js";
import UserManager from "../managers/UserManager.js";
import { auth } from "../utils/auth.js";
import { storage, helpers } from "../utils/helpers.js";
import { createTableSort } from "../utils/tableSort.js";

let allUsers = [];

// À l'ouverture de la page : les comptes les plus récents en premier
const sortUsers = createTableSort("usersList", renderUsers, {
  column: "created_at",
  values: {
    // Regrouper par rôle, en commençant par les admins, puis par nom
    role: (user) => {
      const roleOrder = ["Admin", "Modérateur", "Organisateur", "Utilisateur"];
      return `${roleOrder.indexOf(getRoleNames(user)[0])} ${user.name}`;
    },
  },
});

// Charger tous les utilisateurs
async function loadUsers() {
  const token = storage.getToken();
  const result = await UserManager.getAll(token);

  if (result.success) {
    allUsers = result.data;
    renderInactiveCount();
    renderUsers();
  } else {
    helpers.showToast(result.message || "Erreur lors du chargement", "error");
  }
}

// Rôles d'un utilisateur, du plus important au moins important
function getRoleNames(user) {
  const roleNames = [];
  if (user.is_admin) roleNames.push("Admin");
  if (user.is_moderator) roleNames.push("Modérateur");
  if (user.is_organizer) roleNames.push("Organisateur");
  return roleNames.length > 0 ? roleNames : ["Utilisateur"];
}

// Texte sans accent ni majuscule, pour que « helene » trouve « Hélène »
function normalizeText(text) {
  return text
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .toLowerCase();
}

// Utilisateurs correspondant à la recherche (tous les mots saisis doivent être présents)
function filterUsers() {
  const words = normalizeText(document.getElementById("userSearch").value)
    .split(/\s+/)
    .filter(Boolean);

  const inactiveOnly = document.getElementById("inactiveOnly").checked;

  return allUsers.filter((user) => {
    if (inactiveOnly && !user.planned_deletion_date) return false;
    const userText = normalizeText(
      `${user.name} ${user.email} ${getRoleNames(user).join(" ")}`,
    );
    return words.every((word) => userText.includes(word));
  });
}

// Dernière activité, et suppression prévue pour un compte inactif
function renderActivity(user) {
  const lastActivity = helpers.formatDate(user.last_activity_at);
  if (!user.planned_deletion_date) return lastActivity;

  const deletionDate = helpers.formatDate(user.planned_deletion_date);
  return user.inactivity_warned_at
    ? `${lastActivity}<br><span class="badge badge-danger">Averti, suppression le ${deletionDate}</span>`
    : `${lastActivity}<br><span class="badge badge-warning">Inactif, à avertir</span>`;
}

// Nombre de comptes concernés par la suppression pour inactivité
function renderInactiveCount() {
  const count = allUsers.filter((user) => user.planned_deletion_date).length;
  document.getElementById("inactiveCount").textContent =
    count === 0
      ? "Aucun compte inactif"
      : `${count} compte${count > 1 ? "s" : ""} inactif${count > 1 ? "s" : ""}`;
}

// Rendre les utilisateurs
function renderUsers() {
  const tbody = document.getElementById("usersList");
  const displayedUsers = sortUsers(filterUsers());

  document.getElementById("usersCount").textContent =
    displayedUsers.length === allUsers.length
      ? `${allUsers.length} utilisateur${allUsers.length > 1 ? "s" : ""}`
      : `${displayedUsers.length} sur ${allUsers.length}`;

  if (displayedUsers.length === 0) {
    tbody.innerHTML = `<tr><td colspan="7" class="text-center">${
      allUsers.length === 0
        ? "Aucun utilisateur"
        : "Aucun utilisateur ne correspond à votre recherche"
    }</td></tr>`;
    return;
  }

  tbody.innerHTML = displayedUsers
    .map(
      (user) => `
    <tr>
      <td>${user.id}</td>
      <td>${helpers.escapeHtml(user.name)}</td>
      <td>${helpers.escapeHtml(user.email)}</td>
      <td>
        ${user.is_admin ? '<span class="badge badge-danger"><i class="fas fa-shield-alt"></i> Admin</span> ' : ""}
        ${user.is_organizer ? '<span class="badge badge-primary"><i class="fas fa-calendar-plus"></i> Organisateur</span> ' : ""}
        ${user.is_moderator ? '<span class="badge badge-info"><i class="fas fa-user-shield"></i> Modérateur</span> ' : ""}
        ${!user.is_admin && !user.is_organizer && !user.is_moderator ? '<span class="badge badge-secondary">Utilisateur</span>' : ""}
      </td>
      <td>${helpers.formatDate(user.created_at)}</td>
      <td>${renderActivity(user)}</td>
      <td>
        <button class="btn btn-sm btn-info" onclick="window.editUserInfo(${user.id})">
          <i class="fas fa-edit"></i> Modifier info
        </button>
        <button class="btn btn-sm btn-primary" onclick="window.editUserRoles(${user.id})">
          <i class="fas fa-user-edit"></i> Modifier droits
        </button>
        <button class="btn btn-sm btn-secondary" onclick="window.exportUserData(${user.id})">
          <i class="fas fa-download"></i> Exporter
        </button>
        <button class="btn btn-sm btn-secondary" onclick="window.sendUserData(${user.id})">
          <i class="fas fa-paper-plane"></i> Envoyer ses données
        </button>
        <button class="btn btn-sm btn-danger" onclick="window.deleteUser(${user.id})">
          <i class="fas fa-trash"></i> Supprimer
        </button>
      </td>
    </tr>
  `,
    )
    .join("");
}

// Éditer les droits d'un utilisateur
window.editUserRoles = function (userId) {
  const user = allUsers.find((u) => u.id === userId);
  if (!user) return;

  // Remplir le modal
  document.getElementById("editUserId").value = user.id;
  document.getElementById("editUserName").textContent = user.name;
  document.getElementById("editUserEmail").textContent = user.email;

  document.getElementById("isAdmin").checked = user.is_admin;
  document.getElementById("isOrganizer").checked = user.is_organizer;
  document.getElementById("isModerator").checked = user.is_moderator;

  // Afficher le modal
  $("#editRolesModal").modal("show");
};

// Éditer les informations d'un utilisateur
window.editUserInfo = function (userId) {
  const user = allUsers.find((u) => u.id === userId);
  if (!user) return;

  // Remplir le modal
  document.getElementById("editInfoUserId").value = user.id;
  document.getElementById("editInfoUserName").value = user.name;
  document.getElementById("editInfoUserEmail").value = user.email;

  // Afficher le modal
  $("#editInfoModal").modal("show");
};

// Sauvegarder les droits
async function saveRoles() {
  const userId = parseInt(document.getElementById("editUserId").value);
  const roles = {
    isAdmin: document.getElementById("isAdmin").checked,
    isOrganizer: document.getElementById("isOrganizer").checked,
    isModerator: document.getElementById("isModerator").checked,
  };

  const token = storage.getToken();
  const result = await UserManager.updateRoles(userId, roles, token);

  if (result.success) {
    helpers.showToast("Droits mis à jour avec succès", "success");
    $("#editRolesModal").modal("hide");
    await loadUsers();
  } else {
    helpers.showToast(
      result.message || "Erreur lors de la mise à jour",
      "error",
    );
  }
}

// Sauvegarder les informations
async function saveInfo() {
  const userId = parseInt(document.getElementById("editInfoUserId").value);
  const name = document.getElementById("editInfoUserName").value.trim();
  const email = document.getElementById("editInfoUserEmail").value.trim();

  // Validation
  if (!name || name.length < 2) {
    helpers.showToast("Le nom doit contenir au moins 2 caractères", "error");
    return;
  }

  if (!email || !email.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/)) {
    helpers.showToast("Format d'email invalide", "error");
    return;
  }

  const token = storage.getToken();
  const result = await UserManager.updateInfo(userId, name, email, token);

  if (result.success) {
    helpers.showToast("Informations mises à jour avec succès", "success");
    $("#editInfoModal").modal("hide");
    await loadUsers();
  } else {
    helpers.showToast(
      result.message || "Erreur lors de la mise à jour",
      "error",
    );
  }
}

// Créer un utilisateur
async function saveCreateUser() {
  const name = document.getElementById("createUserName").value.trim();
  const email = document.getElementById("createUserEmail").value.trim();
  const password = document.getElementById("createUserPassword").value;

  // Validation
  if (!name || name.length < 2) {
    helpers.showToast("Le nom doit contenir au moins 2 caractères", "error");
    return;
  }

  if (!email || !email.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/)) {
    helpers.showToast("Format d'email invalide", "error");
    return;
  }

  if (!password || password.length < config.MIN_PASSWORD_LENGTH) {
    helpers.showToast(
      `Le mot de passe doit contenir au moins ${config.MIN_PASSWORD_LENGTH} caractères`,
      "error",
    );
    return;
  }

  const token = storage.getToken();
  const result = await UserManager.create(name, email, password, token);

  if (result.success) {
    helpers.showToast("Utilisateur créé avec succès", "success");
    $("#createUserModal").modal("hide");
    document.getElementById("createUserName").value = "";
    document.getElementById("createUserEmail").value = "";
    document.getElementById("createUserPassword").value = "";
    await loadUsers();
  } else {
    helpers.showToast(
      result.message || "Erreur lors de la création",
      "error",
    );
  }
}

// Télécharger les données d'un utilisateur
window.exportUserData = async function (userId) {
  const result = await UserManager.exportData(userId, storage.getToken());

  if (!result.success) {
    helpers.showToast(result.message || "Erreur lors de l'export", "error");
    return;
  }

  const file = new Blob([JSON.stringify(result.data, null, 2)], {
    type: "application/json",
  });
  const url = URL.createObjectURL(file);
  const link = document.createElement("a");
  link.href = url;
  link.download = `donnees-utilisateur-${userId}.json`;
  link.click();
  URL.revokeObjectURL(url);
};

// Envoyer ses données à l'utilisateur, quand il en fait la demande
window.sendUserData = async function (userId) {
  const user = allUsers.find((u) => u.id === userId);
  if (!user) return;

  const confirmed = await helpers.showConfirm(
    "Envoyer les données",
    `Une copie de ses données sera envoyée à ${helpers.escapeHtml(user.name)}, à l'adresse ${helpers.escapeHtml(user.email)}.`,
    "Envoyer",
    "Annuler",
    "info",
  );
  if (!confirmed) return;

  const result = await UserManager.sendData(userId, storage.getToken());
  helpers.showToast(
    result.message || "Erreur lors de l'envoi",
    result.success ? "success" : "error",
  );
};

// Lancer le contrôle des comptes inactifs sans attendre le passage quotidien
async function processInactive() {
  const confirmed = await helpers.showConfirm(
    "Contrôle des comptes inactifs",
    "Les comptes bientôt inactifs depuis 3 ans recevront un e-mail d'avertissement. Ceux avertis depuis 30 jours seront supprimés définitivement (10 comptes au plus de chaque type par passage).",
    "Lancer",
    "Annuler",
    "warning",
  );
  if (!confirmed) return;

  const button = document.getElementById("processInactiveBtn");
  button.disabled = true;
  const result = await UserManager.processInactive(storage.getToken());
  button.disabled = false;

  if (result.success) {
    helpers.showToast(
      `Comptes avertis : ${result.data.warned}, supprimés : ${result.data.deleted}`,
      "success",
    );
    await loadUsers();
  } else {
    helpers.showToast(result.message || "Erreur lors du contrôle", "error");
  }
}

// Supprimer un utilisateur
window.deleteUser = async function (userId) {
  const confirmed = await helpers.showConfirm(
    "Supprimer l'utilisateur",
    "⚠️ Cette action est irréversible. Les données personnelles de cet utilisateur seront effacées définitivement, ses réservations et événements à venir annulés, et les participants prévenus par e-mail.",
    "Supprimer",
    "Annuler",
    "danger",
  );

  if (!confirmed) return;

  const token = storage.getToken();
  const result = await UserManager.delete(userId, token);

  if (result.success) {
    helpers.showToast("Utilisateur supprimé avec succès", "success");
    await loadUsers();
  } else {
    helpers.showToast(
      result.message || "Erreur lors de la suppression",
      "error",
    );
  }
};

// Initialisation
async function init() {
  if (!(await auth.requireAuth(true))) return;
  await loadUsers();

  // Event listener pour la déconnexion
  document.getElementById("logoutBtn").addEventListener("click", (e) => {
    e.preventDefault();
    auth.logout();
  });

  // Recherche dans le tableau
  document.getElementById("userSearch").addEventListener("input", renderUsers);

  // Comptes inactifs
  document
    .getElementById("inactiveOnly")
    .addEventListener("change", renderUsers);
  document
    .getElementById("processInactiveBtn")
    .addEventListener("click", processInactive);

  // Event listener pour sauvegarder les droits
  document.getElementById("saveRolesBtn").addEventListener("click", saveRoles);

  // Event listener pour sauvegarder les informations
  document.getElementById("saveInfoBtn").addEventListener("click", saveInfo);

  // Event listener pour ouvrir la modale de création d'utilisateur
  document.getElementById("addUserBtn").addEventListener("click", () => {
    document.getElementById("createUserName").value = "";
    document.getElementById("createUserEmail").value = "";
    document.getElementById("createUserPassword").value = "";
    $("#createUserModal").modal("show");
  });

  // Event listener pour sauvegarder le nouvel utilisateur
  document
    .getElementById("saveCreateUserBtn")
    .addEventListener("click", saveCreateUser);
}

// Lancer l'initialisation
if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", init);
} else {
  init();
}
