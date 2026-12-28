// Vue Conditions d'utilisation

import { loadPageTemplate } from "../utils/templateLoader.js";
import { t } from "../utils/i18n.js";
import { buildTableOfContents } from "../utils/tableOfContents.js";

// Métadonnées de la vue
export const meta = {
  title: t("pages.termsTitle"),
  description: t("pages.termsDescription"),
};

// Template HTML
let template = "";

// Fonction mount (appelée lors du chargement de la vue)
export async function mount(container, params) {
  // Charger le template
  // Page rédigée dans chaque langue : assets/i18n/pages/<langue>/terms.html
  template = await loadPageTemplate("terms");

  // Injecter le template
  container.innerHTML = template;

  // Sommaire cliquable pour naviguer dans les sections
  buildTableOfContents(container);
}

// Fonction unmount (appelée avant de quitter la vue)
export async function unmount() {
  // Pas de nettoyage nécessaire pour cette page statique
}

// Export par défaut
export default { mount, unmount, meta };
