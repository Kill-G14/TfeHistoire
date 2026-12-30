// Tri d'un tableau en cliquant sur ses en-têtes : <th data-sort="colonne">Titre</th>

// Pour ces colonnes, le premier clic affiche les plus récents en premier
const DATE_COLUMNS = ["date", "created_at", "deletion_requested_at", "last_activity_at"];

/**
 * Rend triables les colonnes marquées data-sort
 *
 * @param {string} tbodyId - Identifiant du <tbody> du tableau
 * @param {Function} onChange - Appelée après un clic, pour réafficher les lignes
 * @param {Object} options
 * @param {string|null} options.column - Colonne triée à l'ouverture (défaut : ordre d'origine)
 * @param {Object} options.values - Valeur à comparer pour une colonne, si ce n'est pas row[colonne]
 * @returns {Function} sortRows(rows) : renvoie les lignes triées, sans modifier le tableau reçu
 */
export function createTableSort(tbodyId, onChange, { column = null, values = {} } = {}) {
  const headers = document
    .getElementById(tbodyId)
    .closest("table")
    .querySelectorAll("th[data-sort]");
  let sortColumn = column;
  let isAscending = !DATE_COLUMNS.includes(column);

  function getValue(row) {
    return values[sortColumn] ? values[sortColumn](row) : row[sortColumn];
  }

  function compareRows(firstRow, secondRow) {
    const firstValue = getValue(firstRow) ?? "";
    const secondValue = getValue(secondRow) ?? "";
    const result =
      typeof firstValue === "number" && typeof secondValue === "number"
        ? firstValue - secondValue
        : String(firstValue).localeCompare(String(secondValue), "fr");
    return isAscending ? result : -result;
  }

  // Indiquer la colonne triée et le sens du tri
  function updateHeaders() {
    headers.forEach((header) => {
      const isSorted = header.dataset.sort === sortColumn;
      const direction = isAscending ? "ascending" : "descending";
      header.setAttribute("aria-sort", isSorted ? direction : "none");
      header.querySelector("i").className = !isSorted
        ? "fas fa-sort"
        : isAscending
          ? "fas fa-sort-up"
          : "fas fa-sort-down";
    });
  }

  headers.forEach((header) => {
    header.innerHTML = `<button type="button" class="sort-btn">${header.innerHTML.trim()} <i class="fas fa-sort"></i></button>`;
    header.querySelector("button").addEventListener("click", () => {
      const clickedColumn = header.dataset.sort;
      // Un deuxième clic sur la même colonne inverse l'ordre
      isAscending =
        clickedColumn === sortColumn
          ? !isAscending
          : !DATE_COLUMNS.includes(clickedColumn);
      sortColumn = clickedColumn;
      updateHeaders();
      onChange();
    });
  });
  updateHeaders();

  return (rows) => (sortColumn ? [...rows].sort(compareRows) : rows);
}
