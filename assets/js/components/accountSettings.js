// Gestion du compte depuis le profil : changer de nom, supprimer son compte
import AuthManager from "../managers/AuthManager.js";
import { appState } from "../store/appState.js";
import { auth } from "../utils/auth.js";
import { helpers } from "../utils/helpers.js";
import { t } from "../utils/i18n.js";

// À appeler une fois le template du profil affiché
export function initAccountSettings() {
  const nameModal = document.getElementById("changeNameModal");
  const deleteModal = document.getElementById("deleteAccountModal");

  nameModal.addEventListener("show.bs.modal", () => {
    document.getElementById("newUserName").value = auth.getUser()?.name || "";
  });
  // Ne pas garder un mot de passe saisi dans une fenêtre refermée
  deleteModal.addEventListener("hidden.bs.modal", () => {
    document.getElementById("deleteAccountForm").reset();
  });

  document
    .getElementById("changeNameForm")
    .addEventListener("submit", handleNameSubmit);
  document
    .getElementById("deleteAccountForm")
    .addEventListener("submit", handleDeleteSubmit);
}

async function handleNameSubmit(event) {
  event.preventDefault();
  const name = document.getElementById("newUserName").value.trim();
  const button = document.getElementById("btnSaveName");

  if (name.length < 2) {
    helpers.showToast(t("account.nameTooShort"), "error");
    return;
  }

  button.disabled = true;
  const result = await AuthManager.updateName(auth.getToken(), name);
  button.disabled = false;

  if (!result.success) {
    helpers.showToast(result.message, "error");
    return;
  }

  auth.setUser(result.data);
  appState.set("user", result.data);
  document.getElementById("userName").textContent = result.data.name;
  bootstrap.Modal.getInstance(document.getElementById("changeNameModal")).hide();
  helpers.showToast(t("account.nameSaved"), "success");
}

async function handleDeleteSubmit(event) {
  event.preventDefault();
  const password = document.getElementById("deleteAccountPassword").value;
  const button = document.getElementById("btnConfirmDeleteAccount");

  if (!password) {
    helpers.showToast(t("account.passwordRequired"), "error");
    return;
  }

  button.disabled = true;
  const result = await AuthManager.deleteAccount(auth.getToken(), password);
  button.disabled = false;

  if (!result.success) {
    helpers.showToast(result.message, "error");
    return;
  }

  const modal = bootstrap.Modal.getInstance(
    document.getElementById("deleteAccountModal"),
  );
  // Fermer avant de quitter la page : sinon le fond grisé reste affiché
  helpers.closeModalThen(modal, async () => {
    await auth.logout();
    appState.set("user", null);
    appState.set("isAuthenticated", false);
    window.router.navigate("./");
    helpers.showToast(t("account.deleted"), "success");
  });
}
