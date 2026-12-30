// Manager pour la gestion des utilisateurs côté admin
import { postAdminApi } from "../utils/api.js";

class UserManager {
  // Récupérer tous les utilisateurs
  async getAll(token) {
    return await postAdminApi("users", "getAll", token);
  }

  // Mettre à jour les droits d'un utilisateur
  async updateRoles(userId, roles, token) {
    return await postAdminApi("users", "updateRoles", token, {
      id: userId,
      is_admin: roles.isAdmin,
      is_organizer: roles.isOrganizer,
      is_moderator: roles.isModerator,
    });
  }

  // Mettre à jour les informations d'un utilisateur (nom et email)
  async updateInfo(userId, name, email, token) {
    return await postAdminApi("users", "updateInfo", token, {
      id: userId,
      name,
      email,
    });
  }

  // Créer un utilisateur
  async create(name, email, password, token) {
    return await postAdminApi("users", "create", token, {
      name,
      email,
      password,
    });
  }

  // Supprimer un utilisateur
  async delete(userId, token) {
    return await postAdminApi("users", "delete", token, { id: userId });
  }

  // Copie des données d'un utilisateur (demande RGPD reçue par e-mail)
  async exportData(userId, token) {
    return await postAdminApi("users", "exportData", token, { id: userId });
  }

  // Envoyer cette copie à l'adresse e-mail de l'utilisateur
  async sendData(userId, token) {
    return await postAdminApi("users", "sendData", token, { id: userId });
  }

  // Avertir les comptes inactifs et supprimer ceux avertis depuis 30 jours
  async processInactive(token) {
    return await postAdminApi("users", "processInactive", token);
  }
}

// Export d'une instance singleton
export default new UserManager();
