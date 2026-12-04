/* Client-side search and sort for tables (issue #9).

   Usage:
     <input type="search" data-table-search="#items" placeholder="Search">
     <span class="table-count" data-table-count="#items"></span>
     <table class="data" id="items" data-sortable> ... </table>

   - Click a column header to sort. Click again to reverse.
   - Add class "no-sort" to a <th> to turn sorting off for that column.
   - Add data-sort-value="..." to a <td> to sort by a value other than its text.
   - Numbers and ISO dates (YYYY-MM-DD) are detected and sorted correctly.
*/
(function () {
  "use strict";

  function cellValue(cell) {
    var v = cell.getAttribute("data-sort-value");
    return (v !== null ? v : cell.textContent).trim();
  }

  function compare(a, b) {
    var na = parseFloat(a.replace(/,/g, ""));
    var nb = parseFloat(b.replace(/,/g, ""));
    var isNumA = a !== "" && !isNaN(na) && /^-?[\d,]*\.?\d+$/.test(a);
    var isNumB = b !== "" && !isNaN(nb) && /^-?[\d,]*\.?\d+$/.test(b);
    if (isNumA && isNumB) { return na - nb; }
    return a.localeCompare(b, undefined, { sensitivity: "base", numeric: true });
  }

  function dataRows(table) {
    var body = table.tBodies[0];
    if (!body) { return []; }
    return Array.prototype.filter.call(body.rows, function (r) {
      return !r.classList.contains("no-results");
    });
  }

  function sortTable(table, colIndex, th) {
    var body = table.tBodies[0];
    var current = th.getAttribute("aria-sort");
    var direction = current === "ascending" ? "descending" : "ascending";

    Array.prototype.forEach.call(table.tHead.rows[0].cells, function (h) {
      h.removeAttribute("aria-sort");
    });
    th.setAttribute("aria-sort", direction);

    var rows = dataRows(table);
    rows.sort(function (r1, r2) {
      var result = compare(cellValue(r1.cells[colIndex]), cellValue(r2.cells[colIndex]));
      return direction === "ascending" ? result : -result;
    });
    rows.forEach(function (r) { body.appendChild(r); });
  }

  function initSortable(table) {
    if (!table.tHead || !table.tHead.rows.length) { return; }
    Array.prototype.forEach.call(table.tHead.rows[0].cells, function (th, index) {
      if (th.classList.contains("no-sort")) { return; }
      th.setAttribute("tabindex", "0");
      th.setAttribute("role", "columnheader button");
      th.addEventListener("click", function () { sortTable(table, index, th); });
      th.addEventListener("keydown", function (e) {
        if (e.key === "Enter" || e.key === " ") {
          e.preventDefault();
          sortTable(table, index, th);
        }
      });
    });
  }

  function updateCount(table, visible, total) {
    var counters = document.querySelectorAll('[data-table-count="#' + table.id + '"]');
    Array.prototype.forEach.call(counters, function (el) {
      el.textContent = "Showing " + visible + " of " + total;
    });
  }

  function filterTable(table, query) {
    var q = query.trim().toLowerCase();
    var rows = dataRows(table);
    var visible = 0;
    rows.forEach(function (row) {
      var match = q === "" || row.textContent.toLowerCase().indexOf(q) !== -1;
      row.hidden = !match;
      if (match) { visible++; }
    });

    var body = table.tBodies[0];
    var empty = body.querySelector(".no-results");
    if (visible === 0 && rows.length > 0) {
      if (!empty) {
        empty = document.createElement("tr");
        empty.className = "no-results";
        var td = document.createElement("td");
        td.colSpan = table.tHead.rows[0].cells.length;
        td.textContent = "No matching rows.";
        empty.appendChild(td);
        body.appendChild(empty);
      }
    } else if (empty) {
      empty.parentNode.removeChild(empty);
    }
    updateCount(table, visible, rows.length);
  }

  function initSearch(input) {
    var table = document.querySelector(input.getAttribute("data-table-search"));
    if (!table) { return; }
    input.addEventListener("input", function () { filterTable(table, input.value); });
    updateCount(table, dataRows(table).length, dataRows(table).length);
  }

  document.addEventListener("DOMContentLoaded", function () {
    Array.prototype.forEach.call(document.querySelectorAll("table[data-sortable]"), initSortable);
    Array.prototype.forEach.call(document.querySelectorAll("[data-table-search]"), initSearch);
  });
})();
