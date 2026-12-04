/* Client-side form validation (issue #9).

   This improves the user experience only. The server (PHP) must still
   validate everything, because the browser can be bypassed.

   Usage: add data-validate to a <form>. Each field is checked using
   standard attributes plus a few data attributes:

     required                 field must not be blank
     type="email"             must look like an email address
     minlength / maxlength    text length limits
     pattern + data-pattern-message="..."   custom regex with its own message
     data-match="#other"      value must equal another field (confirm password)
     data-not-before="#start" date must not be earlier than another date field
     data-label="Name"        name used in messages (defaults to the label text)
*/
(function () {
  "use strict";

  function labelFor(field) {
    var custom = field.getAttribute("data-label");
    if (custom) { return custom; }
    if (field.id) {
      var label = document.querySelector('label[for="' + field.id + '"]');
      if (label) { return label.textContent.replace(/\*/g, "").trim(); }
    }
    return field.name || "This field";
  }

  function check(field) {
    var value = field.value.trim();
    var label = labelFor(field);

    if (field.hasAttribute("required") && value === "") {
      return label + " is required.";
    }
    if (value === "") { return ""; }

    if (field.type === "email" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
      return "Enter a valid email address.";
    }
    var min = parseInt(field.getAttribute("minlength"), 10);
    if (!isNaN(min) && value.length < min) {
      return label + " must be at least " + min + " characters.";
    }
    var max = parseInt(field.getAttribute("maxlength"), 10);
    if (!isNaN(max) && value.length > max) {
      return label + " must be at most " + max + " characters.";
    }
    var pattern = field.getAttribute("pattern");
    if (pattern && !new RegExp("^(?:" + pattern + ")$").test(value)) {
      return field.getAttribute("data-pattern-message") || label + " is not in the right format.";
    }
    var matchSel = field.getAttribute("data-match");
    if (matchSel) {
      var other = document.querySelector(matchSel);
      if (other && other.value !== field.value) {
        return label + " does not match.";
      }
    }
    var beforeSel = field.getAttribute("data-not-before");
    if (beforeSel) {
      var start = document.querySelector(beforeSel);
      if (start && start.value && value < start.value) {
        return label + " cannot be earlier than " + labelFor(start) + ".";
      }
    }
    return "";
  }

  function errorBox(field) {
    var id = (field.id || field.name) + "-error";
    var box = document.getElementById(id);
    if (!box) {
      box = document.createElement("span");
      box.id = id;
      box.className = "field-error";
      box.setAttribute("role", "alert");
      field.parentNode.appendChild(box);
    }
    return box;
  }

  function show(field, message) {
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

  function fieldsOf(form) {
    return Array.prototype.filter.call(form.elements, function (el) {
      return el.name && el.type !== "submit" && el.type !== "button" &&
             el.type !== "hidden" && el.tagName !== "FIELDSET";
    });
  }

  function init(form) {
    form.setAttribute("novalidate", "novalidate");

    fieldsOf(form).forEach(function (field) {
      field.addEventListener("blur", function () { show(field, check(field)); });
      field.addEventListener("input", function () {
        if (field.classList.contains("invalid")) { show(field, check(field)); }
      });
    });

    form.addEventListener("submit", function (e) {
      var firstBad = null;
      fieldsOf(form).forEach(function (field) {
        var message = check(field);
        show(field, message);
        if (message && !firstBad) { firstBad = field; }
      });
      if (firstBad) {
        e.preventDefault();
        firstBad.focus();
      }
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    Array.prototype.forEach.call(document.querySelectorAll("form[data-validate]"), init);
  });
})();
