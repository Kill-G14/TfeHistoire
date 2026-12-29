import UserManager from "../managers/UserManager.js";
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

// Vérifier l'authentification
async function checkAuth() {
  const token = storage.getToken();
  if (!token) {
    window.location.href = "login.html";
    return;
  }
}

// Charger tous les utilisateurs
async function loadUsers() {
  const token = storage.getToken();
  const result = await UserManager.getAll(token);

  if (result.success) {
    allUsers = result.data;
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

  return allUsers.filter((user) => {
    const userText = normalizeText(
      `${user.name} ${user.email} ${getRoleNames(user).join(" ")}`,
    );
    return words.every((word) => userText.includes(word));
  });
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
    tbody.innerHTML = `<tr><td colspan="6" class="text-center">${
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
      <td>
        <button class="btn btn-sm btn-info" onclick="window.editUserInfo(${user.id})">
          <i class="fas fa-edit"></i> Modifier info
        </button>
        <button class="btn btn-sm btn-primary" onclick="window.editUserRoles(${user.id})">
          <i class="fas fa-user-edit"></i> Modifier droits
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

  if (!password || password.length < 8) {
    helpers.showToast(
      "Le mot de passe doit contenir au moins 8 caractères",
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

// Supprimer un utilisateur
window.deleteUser = async function (userId) {
  const confirmed = await helpers.showConfirm(
    "Supprimer l'utilisateur",
    "⚠️ Attention ! Êtes-vous sûr de vouloir supprimer définitivement cet utilisateur ? Cette action est irréversible.",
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

// Déconnexion
function logout() {
  storage.removeToken();
  window.location.href = "login.html";
}

// Initialisation
async function init() {
  await checkAuth();
  await loadUsers();

  // Event listener pour la déconnexion
  document.getElementById("logoutBtn").addEventListener("click", (e) => {
    e.preventDefault();
    logout();
  });

  // Recherche dans le tableau
  document.getElementById("userSearch").addEventListener("input", renderUsers);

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
