/**
 * Handles UI rendering and DOM interactions
 */
const hscrmUI = {
  /**
   * Replace default WordPress role UI with custom checkbox UI
   */
  replaceUserRoleRow() {
    const customRow = jQuery(".hscrm-role-row");

    if (!customRow.length) return;

    const wpRow = jQuery("tr.user-role-wrap");

    if (wpRow.length) {
      wpRow.replaceWith(customRow);
      return;
    }

    const roleSelect = jQuery("#role");

    if (roleSelect.length) {
      const roleRow = roleSelect.closest("tr");
      roleRow.after(customRow);
      roleRow.remove();
      return;
    }

    const table = jQuery(".form-table").first();

    if (table.length && !table.find(".hscrm-role-row").length) {
      table.append(customRow);
    }
  },

  /**
   * Toggle capability panel visibility
   */
  setCapsVisibility(row, show) {
    const caps = row.find('[id^="caps_"]');
    const btn = row.find(".hscrm-toggle-caps");

    btn.data("open", show);

    if (show) {
      caps.stop(true, true).slideDown(150);
      btn.text(
        __("Hide Capabilities", "highland-software-custom-role-manager")
      );
    } else {
      caps.stop(true, true).slideUp(150);
      btn.text(
        __("Show Capabilities", "highland-software-custom-role-manager")
      );
    }
  },

  updateRoleCount(row, slug) {
    const countWrap = row.find(".hscrm-role-user-count");

    if (!slug) {
      countWrap.addClass("d-none").text("");

      return;
    }

    hscrmAjax.request(
      {
        action: "hscrm_get_role_count",
        role: slug,
      },
      (res) => {
        if (!res) {
          return;
        }

        countWrap
          .removeClass("d-none")
          .text(res.count > 0 ? "Users in role: " + res.count : "Unused Role");
      }
    );
  },
  /**
   * Add a new builder row via AJAX
   */
  addRow(rowCount, isLoading, announce, cb) {
    hscrmAjax.request({ action: "hscrm_add_row", idx: rowCount }, (res) => {
      if (!res || !res.html) return;

      const el = jQuery(res.html);

      // ALWAYS append
      jQuery("#hscrm-options-container").append(el);

      if (typeof cb === "function") {
        cb(el);
      }
    });
  },

  /**
   * Remove a builder row
   */
  removeRow(el, announce) {
    const row = jQuery(el).closest(".draggable-item");

    if (!row.length) return;

    row.remove();

    if (typeof announce === "function") {
      announce(__("Row removed", "highland-software-custom-role-manager"));
    }
  },

  /**
   * Handle type change (role or grouping)
   * Dynamically injects input fields based on selected type
   */
  handleTypeChange: function (selectEl) {
    const row = selectEl.closest(".draggable-item");
    const type = selectEl.val();

    // Remove previously injected dynamic fields
    row.find(".hscrm-dynamic").remove();

    // Role type: add name and slug fields
    if (type === "role") {
      row
        .find(".hscrm__row--header")
        .after(
          '<div class="hscrm-dynamic">' +
            '<div class="hscrm__col">' +
            '<input type="text" class="role-name" placeholder="' +
            __("Role Name", "highland-software-custom-role-manager") +
            '">' +
            "</div>" +
            '<div class="hscrm__col">' +
            '<input type="text" class="role-slug" placeholder="' +
            __("Role Slug", "highland-software-custom-role-manager") +
            '">' +
            "</div>" +
            "</div>"
        );
    }

    // Grouping type: add group name field
    if (type === "grouping") {
      row
        .find(".hscrm__row--header")
        .after(
          '<div class="hscrm-dynamic">' +
            '<div class="hscrm__col">' +
            '<input type="text" class="group-name" placeholder="' +
            __("Group Name", "highland-software-custom-role-manager") +
            '">' +
            "</div>" +
            "</div>"
        );
    }
  },
}; // FIX: properly close object

/**
 * Handles save status overlay
 */
const hscrmStatus = {
  show(message, type = "loading") {
    const overlay = jQuery("#hscrm-save-overlay");
    const text = overlay.find(".hscrm-save-text");

    if (!overlay.length) return;

    text.removeClass("success error loading").addClass(type);
    text.text(message);

    overlay.css("display", "flex").stop(true, true).fadeIn(150);
  },

  hide(delay = 1200) {
    const overlay = jQuery("#hscrm-save-overlay");

    if (!overlay.length) return;

    setTimeout(function () {
      overlay.fadeOut(200, function () {
        overlay.css("display", "none");
      });
    }, delay);
  },
};

/**
 * Toast-style notifications
 */
const hscrmNotify = {
  show(message, type = "info", timeout = 2000) {
    let el = jQuery("#hscrm-toast");

    if (!el.length) {
      el = jQuery('<div id="hscrm-toast" class="hscrm-toast"></div>');
      jQuery("body").append(el);
    }

    el.removeClass("success error info")
      .addClass(type)
      .text(message)
      .stop(true, true)
      .fadeIn(150);

    if (timeout) {
      setTimeout(function () {
        el.fadeOut(200);
      }, timeout);
    }
  },

  loading(message) {
    this.show(
      message || __("Saving...", "highland-software-custom-role-manager"),
      "info",
      0
    );
  },

  success(message) {
    this.show(
      message || __("Saved", "highland-software-custom-role-manager"),
      "success",
      1500
    );
  },

  error(message) {
    this.show(
      message || __("Error saving", "highland-software-custom-role-manager"),
      "error",
      3000
    );
  },
};
