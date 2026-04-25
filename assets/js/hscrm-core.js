/**
 * Core controller
 * Initializes plugin and coordinates modules
 */
const hscrm = {
  /**
   * Initialize plugin
   */
  init() {
    this.bind();
    this.loadRoles();
    this.replaceUserUI();

    this.initOverlay();
    this.initSortable();
  },

  /**
   * Bind all event handlers
   */
  bind() {
    hscrmEvents.bind();
  },

  /**
   * Accessibility live region announcements
   */
  announce(message) {
    let region = jQuery("#hscrm-live-region");

    // Create region if it does not exist
    if (!region.length) {
      region = jQuery(
        '<div id="hscrm-live-region" aria-live="polite" class="screen-reader-text"></div>'
      );
      jQuery("body").append(region);
    }

    // Reset then update to trigger screen reader
    region.text("");

    setTimeout(() => {
      region.text(message);
    }, 50);
  },

  /**
   * Replace default WordPress role UI
   */
  replaceUserUI() {
    hscrmUI.replaceUserRoleRow();
  },

  /**
   * Ensure overlay is attached to body
   */
  initOverlay() {
    const overlay = jQuery("#hscrm-save-overlay");

    if (overlay.length) {
      overlay.appendTo("body");
    }
  },

  /**
   * Initialize sortable behavior for builder rows
   */
  initSortable() {
    const container = jQuery("#hscrm-options-container");

    if (!container.length) return;

    container.sortable({
      items: "> .draggable-item",
      handle: ".hscrm-drag-handle",
      placeholder: "hscrm-sort-placeholder",
      tolerance: "pointer",
      cursor: "move",
      opacity: 0.8,
    });
  },

  /**
   * Load saved roles and rebuild UI in correct order
   */
  loadRoles() {
    const container = jQuery("#hscrm-options-container");

    if (!container.length) return;

    hscrmAjax.request({ action: "hscrm_load_roles" }, function (data) {
      container.empty();

      if (!Array.isArray(data) || !data.length) {
        return;
      }

      // Preserve order
      let rows = new Array(data.length);
      let completed = 0;

      data.forEach(function (item, index) {
        hscrmUI.addRow(index, true, null, function (row) {
          if (!row) return;

          // Set type FIRST (controls visibility)
          const select = row.find(".option-type");
          select.val(item.type).trigger("change");

          // Populate values (safe now, no async needed)
          if (item.type === "role") {
            row.find(".role-name").val(item.roleName || "");
            row.find(".role-slug").val(item.roleSlug || "");

            if (Array.isArray(item.capabilities)) {
              item.capabilities.forEach((cap) => {
                row.find(`input[value="${cap}"]`).prop("checked", true);
              });
            }
          }

          if (item.type === "grouping") {
            row.find(".group-name").val(item.groupName || "");
          }

          // Store in correct index
          rows[index] = row;
          completed++;

          // When all rows are ready → render in order
          if (completed === data.length) {
            container.empty();

            rows.forEach(function (r) {
              if (r) container.append(r);
            });

            // Re-init sortable AFTER DOM rebuild
            container.sortable({
              items: "> .draggable-item",
              handle: ".hscrm-drag-handle",
            });
          }
        });
      });
    });
  },
};

/**
 * Boot on document ready
 */
jQuery(function () {
  hscrm.init();
});
