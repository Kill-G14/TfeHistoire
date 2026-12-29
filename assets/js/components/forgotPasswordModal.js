import { config } from "../config.js";
import { helpers } from "../utils/helpers.js";
import {
  initResetPasswordModal,
  openResetPasswordModal,
} from "./resetPasswordModal.js";
import { loadTemplate } from "../utils/templateLoader.js";
import { t, getLanguage } from "../utils/i18n.js";

const templateObjects = {};

/**
 * Initialiser la modal de mot de passe oublié
 */
export async function initForgotPasswordModal() {
  Object.assign(
    templateObjects,
    await loadTemplate("assets/components/forgotPasswordModal.html"),
  );

  // Vérifier si le modal existe déjà
  let modalContainer = document.getElementById("forgotPasswordModalContainer");
  if (!modalContainer) {
    modalContainer = document.createElement("div");
    modalContainer.id = "forgotPasswordModalContainer";
    document.body.appendChild(modalContainer);
  }

  modalContainer.innerHTML = "";
  const clone = templateObjects["forgotPasswordModalTemplate"].cloneNode(true);
  modalContainer.appendChild(clone);

  attachForgotPasswordEvents();
}

/**
 * Démarrer la réinitialisation depuis n'importe quelle page, visiteur déconnecté compris
 */
export async function startForgotPassword() {
  await initForgotPasswordModal();
  await initResetPasswordModal();
  openForgotPasswordModal();
}

/**
 * Ouvrir la modal de mot de passe oublié
 */
function openForgotPasswordModal() {
  const modal = document.getElementById("forgotPasswordModal");
  if (!modal) return;

  // Réinitialiser le formulaire
  const form = document.getElementById("forgotPasswordForm");
  if (form) form.reset();

  // Cacher l'alerte
  const alert = document.getElementById("forgotPasswordAlert");
  if (alert) {
    alert.classList.add("d-none");
  }

  // Ouvrir la modal
  const bsModal = new bootstrap.Modal(modal);
  bsModal.show();
}

/**
 * Attacher les événements
 */
function attachForgotPasswordEvents() {
  const btnSend = document.getElementById("btnSendResetCode");
  if (!btnSend) return;

  btnSend.addEventListener("click", handleSendCode);

  // Validation du formulaire
  const form = document.getElementById("forgotPasswordForm");
  if (form) {
    form.addEventListener("submit", (e) => {
      e.preventDefault();
      handleSendCode();
    });
  }
}

/**
 * Envoyer le code de réinitialisation
 */
async function handleSendCode() {
  const form = document.getElementById("forgotPasswordForm");
  const email = document.getElementById("forgotPasswordEmail").value.trim();
  const alert = document.getElementById("forgotPasswordAlert");
  const btnSend = document.getElementById("btnSendResetCode");

  // Validation
  if (!form.checkValidity()) {
    form.classList.add("was-validated");
    return;
  }

  if (!email) {
    showAlert(t("forgotPassword.emailRequired"), "danger");
    return;
  }

  // Désactiver le bouton
  btnSend.disabled = true;
  btnSend.innerHTML =
    `<i class="bi bi-hourglass-split me-2"></i>${t("common.sending")}`;

  try {
    const apiUrl = config.API_URL;
    const response = await fetch(`${apiUrl}/authApi.php`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        action: "requestPasswordReset",
        email: email,
        // Langue du site au moment de la demande : celle de l'e-mail envoyé
        language: getLanguage(),
      }),
    });

    const data = await response.json();

    if (data.success) {
      // Le message de succès est un toast : l'alerte disparaît avec le modal
      helpers.showToast(t("resetPassword.codeSent"), "success");

      // Retirer le focus pour éviter les warnings aria-hidden
      if (document.activeElement) {
        document.activeElement.blur();
      }

      // Fermer la modal actuelle puis ouvrir celle de réinitialisation
      const modal = bootstrap.Modal.getInstance(
        document.getElementById("forgotPasswordModal"),
      );
      if (modal) {
        helpers.closeModalThen(modal, () => openResetPasswordModal(email));
      } else {
        openResetPasswordModal(email);
      }
    } else {
      showAlert(data.message, "danger");
      btnSend.disabled = false;
      btnSend.innerHTML = `<i class="bi bi-send-fill me-2"></i>${t("forgotPassword.sendCode")}`;
    }
  } catch (error) {
    showAlert(t("common.serverError"), "danger");
    btnSend.disabled = false;
    btnSend.innerHTML = `<i class="bi bi-send-fill me-2"></i>${t("forgotPassword.sendCode")}`;
  }
}

/**
 * Afficher une alerte
 */
function showAlert(message, type) {
  const alert = document.getElementById("forgotPasswordAlert");
  if (!alert) return;

  alert.className = `alert alert-${type}`;
  alert.textContent = message;
  alert.classList.remove("d-none");
}
