// Manager pour la gestion de l'authentification
import { postApi, postApiWithToken } from "../utils/api.js";
import { getLanguage } from "../utils/i18n.js";

const API_FILE = "authApi.php";

class AuthManager {
  // Connexion
  async login(email, password) {
    return await postApi(API_FILE, {
      action: "login",
      email,
      password,
      // Langue du site retenue sur le compte : elle sert pour les e-mails
      language: getLanguage(),
    });
  }

  // Inscription
  async register(email, password, name, acceptTerms = false) {
    return await postApi(API_FILE, {
      action: "register",
      email,
      password,
      // Langue du site retenue sur le compte : elle sert pour les e-mails
      language: getLanguage(),
      name,
      accept_terms: acceptTerms,
    });
  }

  // Déconnexion
  async logout(token) {
    return await postApiWithToken(API_FILE, token, { action: "logout" });
  }

  // Récupérer l'utilisateur actuel
  async getCurrentUser(token) {
    return await postApiWithToken(API_FILE, token, { action: "getCurrentUser" });
  }

  // Changer le nom affiché
  async updateName(token, name) {
    return await postApiWithToken(API_FILE, token, {
      action: "updateName",
      name,
    });
  }

  // Supprimer définitivement le compte, confirmé par le mot de passe
  async deleteAccount(token, password) {
    return await postApiWithToken(API_FILE, token, {
      action: "deleteAccount",
      password,
    });
  }

  // Demande de réinitialisation de mot de passe
  async requestPasswordReset(email) {
    return await postApi(API_FILE, {
      action: "requestPasswordReset",
      email,
      // Langue du site au moment de la demande : celle de l'e-mail de réinitialisation
      language: getLanguage(),
    });
  }

  // Réinitialiser le mot de passe avec le code reçu par e-mail
  async resetPassword(email, code, newPassword) {
    return await postApi(API_FILE, {
      action: "resetPassword",
      email,
      code,
      newPassword,
    });
  }

  // Langue retenue sur le compte (langue des e-mails envoyés à l'utilisateur)
  async updateLanguage(token, language) {
    return await postApiWithToken(API_FILE, token, {
      action: "updateLanguage",
      language,
    });
  }
}

export default new AuthManager();
