// Manager pour la gestion de l'authentification
import { config } from "../config.js";
import { t, getLanguage } from "../utils/i18n.js";

class AuthManager {
  constructor() {
    this.apiUrl = config.API_URL;
  }

  // Connexion
  async login(email, password) {
    try {
      const response = await fetch(`${this.apiUrl}/authApi.php`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          action: "login",
          email: email,
          password: password,
          // Langue du site retenue sur le compte : elle sert pour les e-mails
          language: getLanguage(),
        }),
      });

      return await response.json();
    } catch (error) {
      return {
        success: false,
        message: t("common.serverError"),
      };
    }
  }

  // Inscription
  async register(email, password, name, acceptTerms = false) {
    try {
      const response = await fetch(`${this.apiUrl}/authApi.php`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          action: "register",
          email: email,
          password: password,
          // Langue du site retenue sur le compte : elle sert pour les e-mails
          language: getLanguage(),
          name: name,
          accept_terms: acceptTerms,
        }),
      });

      return await response.json();
    } catch (error) {
      return {
        success: false,
        message: t("common.serverError"),
      };
    }
  }

  // Déconnexion
  async logout(token) {
    if (!token) {
      return {
        success: false,
        message: t("common.notAuthenticated"),
      };
    }

    try {
      const response = await fetch(`${this.apiUrl}/authApi.php`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          action: "logout",
          token: token,
        }),
      });

      return await response.json();
    } catch (error) {
      return {
        success: false,
        message: t("common.serverError"),
      };
    }
  }

  // Récupérer l'utilisateur actuel
  async getCurrentUser(token) {
    if (!token) {
      return {
        success: false,
        message: t("common.notAuthenticated"),
      };
    }

    try {
      const response = await fetch(`${this.apiUrl}/authApi.php`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          action: "getCurrentUser",
          token: token,
        }),
      });

      return await response.json();
    } catch (error) {
      return {
        success: false,
        message: t("common.serverError"),
      };
    }
  }

  // Changer de mot de passe
  async changePassword(token, currentPassword, newPassword) {
    if (!token) {
      return {
        success: false,
        message: t("common.notAuthenticated"),
      };
    }

    try {
      const response = await fetch(`${this.apiUrl}/authApi.php`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          action: "changePassword",
          token: token,
          currentPassword: currentPassword,
          newPassword: newPassword,
        }),
      });

      return await response.json();
    } catch (error) {
      return {
        success: false,
        message: t("common.serverError"),
      };
    }
  }

  // Demande de réinitialisation de mot de passe
  async requestPasswordReset(email) {
    try {
      const response = await fetch(`${this.apiUrl}/authApi.php`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          action: "requestPasswordReset",
          email: email,
          // Langue du site au moment de la demande : celle de l'e-mail de réinitialisation
          language: getLanguage(),
        }),
      });

      return await response.json();
    } catch (error) {
      return {
        success: false,
        message: t("common.serverError"),
      };
    }
  }

  // Langue retenue sur le compte (langue des e-mails envoyés à l'utilisateur)
  async updateLanguage(token, language) {
    if (!token) {
      return {
        success: false,
        message: t("common.notAuthenticated"),
      };
    }

    try {
      const response = await fetch(`${this.apiUrl}/authApi.php`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          action: "updateLanguage",
          token: token,
          language: language,
        }),
      });

      return await response.json();
    } catch (error) {
      return {
        success: false,
        message: t("common.serverError"),
      };
    }
  }
}

export default new AuthManager();
