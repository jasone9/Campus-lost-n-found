/* Shared front-end behavior (issue #9). Loaded by includes/footer.php.

   1. Delete/confirm prompts   <form data-confirm="Delete this?">
   2. Table search and sort    automatic for every <table> inside .table-scroll
   3. Form validation          automatic for every method="post" form

   Validation here only improves the user experience. PHP still validates
   everything on the server, because the browser can be bypassed.

   Opt-outs and options
     <table data-no-filter>             no search box (sorting stays)
     <table data-no-sort>               no sorting
     <th class="no-sort">               that column is not sortable
     <td data-sort-value="2026-10-01">  sort by this value instead of the text
     <form data-no-validate>            skip validation
     <form data-validate>               validate a GET form too
     field attributes: required, type="email", minlength, maxlength, min, max,
       pattern + data-pattern-message, data-match="#other-field",
       data-not-before="#start-date", data-label="Name used in messages"
*/
(function () {
  "use strict";

  function each(list, fn) { Array.prototype.forEach.call(list, fn); }

  /* ================= table search and sort ================= */

  function cellValue(cell) {
    var v = cell.getAttribute("data-sort-value");
    return (v !== null ? v : cell.textContent).trim();
  }

  function compare(a, b) {
    var numeric = /^-?[\d,]*\.?\d+$/;
    if (a !== "" && b !== "" && numeric.test(a) && numeric.test(b)) {
      return parseFloat(a.replace(/,/g, "")) - parseFloat(b.replace(/,/g, ""));
    }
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
    var direction = th.getAttribute("aria-sort") === "ascending" ? "descending" : "ascending";
    each(table.tHead.rows[0].cells, function (h) { h.removeAttribute("aria-sort"); });
    th.setAttribute("aria-sort", direction);

    var body = table.tBodies[0];
    var rows = dataRows(table);
    rows.sort(function (r1, r2) {
      var c1 = r1.cells[colIndex], c2 = r2.cells[colIndex];
      var result = compare(c1 ? cellValue(c1) : "", c2 ? cellValue(c2) : "");
      return direction === "ascending" ? result : -result;
    });
    rows.forEach(function (r) { body.appendChild(r); });
  }

  function makeSortable(table) {
    if (!table.tHead || !table.tHead.rows.length) { return; }
    table.setAttribute("data-sortable", "");
    each(table.tHead.rows[0].cells, function (th, index) {
      if (th.classList.contains("no-sort") || /^(actions?|decision)?$/i.test(th.textContent.trim())) {
        th.classList.add("no-sort");
        return;
      }
      th.setAttribute("tabindex", "0");
      th.addEventListener("click", function () { sortTable(table, index, th); });
      th.addEventListener("keydown", function (e) {
        if (e.key === "Enter" || e.key === " ") {
          e.preventDefault();
          sortTable(table, index, th);
        }
      });
    });
  }

  function filterTable(table, query, counter) {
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
    counter.textContent = "Showing " + visible + " of " + rows.length;
  }

  function addSearchBox(table) {
    var rows = dataRows(table);
    if (rows.length < 2) { return; }
    var scroll = table.closest(".table-scroll") || table;
    var tools = document.createElement("div");
    tools.className = "table-tools no-print";

    var label = document.createElement("label");
    label.textContent = "Filter table";
    var input = document.createElement("input");
    input.type = "search";
    input.placeholder = "Type to filter rows";
    input.setAttribute("aria-label", "Filter table rows");
    label.appendChild(input);

    var counter = document.createElement("span");
    counter.className = "table-count";
    counter.setAttribute("aria-live", "polite");
    counter.textContent = "Showing " + rows.length + " of " + rows.length;

    tools.appendChild(label);
    tools.appendChild(counter);
    scroll.parentNode.insertBefore(tools, scroll);
    input.addEventListener("input", function () { filterTable(table, input.value, counter); });
  }

  function initTables() {
    each(document.querySelectorAll(".table-scroll table, table[data-sortable]"), function (table) {
      if (!table.hasAttribute("data-no-sort")) { makeSortable(table); }
      if (!table.hasAttribute("data-no-filter")) { addSearchBox(table); }
    });
  }

  /* ================= form validation ================= */

  function labelText(field) {
    var custom = field.getAttribute("data-label");
    if (custom) { return custom; }
    var label = field.closest("label");
    if (!label && field.id) { label = document.querySelector('label[for="' + field.id + '"]'); }
    if (label) {
      var text = "";
      each(label.childNodes, function (n) { if (n.nodeType === 3) { text += n.nodeValue; } });
      text = text.replace(/\*/g, "").replace(/\s*\([^)]*\)/g, "").trim();
      if (text) { return text; }
    }
    return (field.name || "This field").replace(/_/g, " ");
  }

  function checkField(field) {
    var value = field.value.trim();
    var label = labelText(field);

    if (field.hasAttribute("required") && value === "") { return label + " is required."; }
    if (value === "") { return ""; }

    if (field.type === "email" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
      return "Enter a valid email address.";
    }
    var min = parseInt(field.getAttribute("minlength"), 10);
    if (!isNaN(min) && value.length < min) { return label + " must be at least " + min + " characters."; }
    var max = parseInt(field.getAttribute("maxlength"), 10);
    if (!isNaN(max) && value.length > max) { return label + " must be at most " + max + " characters."; }

    if (field.type === "date" || field.type === "number") {
      var lo = field.getAttribute("min"), hi = field.getAttribute("max");
      var num = field.type === "number";
      var v = num ? parseFloat(value) : value;
      if (lo && v < (num ? parseFloat(lo) : lo)) { return label + " must be " + lo + " or later."; }
      if (hi && v > (num ? parseFloat(hi) : hi)) { return label + " must be " + hi + " or earlier."; }
    }
    var pattern = field.getAttribute("pattern");
    if (pattern && !new RegExp("^(?:" + pattern + ")$").test(value)) {
      return field.getAttribute("data-pattern-message") || label + " is not in the right format.";
    }
    var matchSel = field.getAttribute("data-match");
    if (matchSel) {
      var other = document.querySelector(matchSel);
      if (other && other.value !== field.value) { return label + " does not match."; }
    }
    var beforeSel = field.getAttribute("data-not-before");
    if (beforeSel) {
      var start = document.querySelector(beforeSel);
      if (start && start.value && value < start.value) {
        return label + " cannot be earlier than " + labelText(start) + ".";
      }
    }
    return "";
  }

  function errorBox(field) {
    var key = field.id || field.name;
    var id = key + "-error";
    var box = document.getElementById(id);
    if (!box) {
      box = document.createElement("span");
      box.id = id;
      box.className = "field-error";
      box.setAttribute("role", "alert");
      var anchor = field.closest("label") || field;
      anchor.parentNode.insertBefore(box, anchor.nextSibling);
    }
    return box;
  }

  function showError(field, message) {
    var box = errorBox(field);
    box.textContent = message;
    if (message) {
      field.classList.add("invalid");
      field.setAttribute("aria-invalid", "true");
      field.setAttribute("aria-describedby", box.id);
    } else {
      field.classList.remove("invalid");
      field.removeAttribute("aria-invalid");
      field.removeAttribute("aria-describedby");
    }
  }

  function formFields(form) {
    return Array.prototype.filter.call(form.elements, function (el) {
      return el.name && el.type !== "submit" && el.type !== "button" &&
             el.type !== "hidden" && el.type !== "reset" && el.tagName !== "FIELDSET";
    });
  }

  function shouldValidate(form) {
    if (form.hasAttribute("data-no-validate")) { return false; }
    if (form.hasAttribute("data-validate")) { return true; }
    return (form.getAttribute("method") || "").toLowerCase() === "post" && formFields(form).length > 0;
  }

  function initForm(form) {
    form.setAttribute("novalidate", "novalidate");
    formFields(form).forEach(function (field) {
      field.addEventListener("blur", function () { showError(field, checkField(field)); });
      field.addEventListener("input", function () {
        if (field.classList.contains("invalid")) { showError(field, checkField(field)); }
      });
    });
    form.addEventListener("submit", function (e) {
      var firstBad = null;
      formFields(form).forEach(function (field) {
        var message = checkField(field);
        showError(field, message);
        if (message && !firstBad) { firstBad = field; }
      });
      if (firstBad) {
        e.preventDefault();
        firstBad.focus();
      }
    });
  }

  /* ================= confirm prompts ================= */

  function initConfirm() {
    document.addEventListener("submit", function (e) {
      var message = e.target.getAttribute && e.target.getAttribute("data-confirm");
      if (message && !e.defaultPrevented && !window.confirm(message)) {
        e.preventDefault();
      }
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initConfirm();
    initTables();
    each(document.forms, function (form) { if (shouldValidate(form)) { initForm(form); } });
  });
})();
