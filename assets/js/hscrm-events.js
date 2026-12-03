/**
 * Handles all event bindings and user interactions
 */
const hscrmEvents = {
  bind() {
    let hscrmAllowUnload = false;

    /**
     * =========================
     * ADD ROW
     * =========================
     */
    jQuery(document).on("click", "#hscrm-add-first-row", function () {
      // Determine current row count for indexing
      const count = jQuery("#hscrm-options-container .draggable-item").length;

      hscrmUI.addRow(count, false, hscrm.announce, (row) => {
        const list = jQuery("#hscrm-options-container");

        if (list.length && row && row.length) {
          const targetScroll = Math.max(
            0,
            list.scrollTop() + row.position().top - 16
          );

          list.stop(true).animate({ scrollTop: targetScroll }, 300);
          row.find(".option-type").trigger("focus");
        }
      });
    });

    /**
     * =========================
     * REMOVE ROW
     * =========================
     */
    jQuery(document).on("click", ".remove-row", function (e) {
      const row = jQuery(this).closest(".draggable-item");

      /*
       * Prevent deleting roles assigned to users
       */
      if (
        row.data("role-in-use") === 1 ||
        row.attr("data-role-in-use") === "1"
      ) {
        hscrmNotify.error(
          __(
            "This role is currently assigned to users and cannot be removed.",
            "highland-software-custom-role-manager"
          )
        );

        e.preventDefault();
        return false;
      }

      hscrmUI.removeRow(this, hscrm.announce);
    });

    /**
     * =========================
     * OPTION TYPE CHANGE (UI VISIBILITY)
     * =========================
     */
    jQuery(document).on("change", ".option-type", function () {
      const row = jQuery(this).closest(".draggable-item");
      const type = jQuery(this).val();

      // Reset all conditional fields
      row.find(".role-name, .group-name, .role-slug").addClass("d-none");
      row.find(".hscrm-cap-presets").addClass("d-none");

      // Show relevant fields based on type
      if (type === "role") {
        row.find(".role-name").removeClass("d-none");
        row.find(".role-slug").removeClass("d-none");
        row.find(".hscrm-cap-presets").removeClass("d-none");
      }

      if (type === "grouping") {
        row.find(".group-name").removeClass("d-none");
      }
      // separator has no inputs
    });

    /**
     * =========================
     * OPTION TYPE CHANGE (DYNAMIC FIELDS)
     * =========================
     */
    jQuery(document).on("change", ".option-type", function () {
      hscrmUI.handleTypeChange(jQuery(this));
    });

    /**
     * =========================
     * CAPABILITY TOGGLE
     * =========================
     */
    jQuery(document).on("click", ".hscrm-toggle-caps", function () {
      const row = jQuery(this).closest(".draggable-item");
      const open = jQuery(this).data("open") === true;

      hscrmUI.setCapsVisibility(row, !open);
    });

    /**
     * =========================
     * SEARCH FOCUS AUTO OPEN
     * =========================
     */
    jQuery(document).on("focus", ".hscrm-cap-search", function () {
      const row = jQuery(this).closest(".draggable-item");

      const btn = row.find(".hscrm-toggle-caps");

      const open = btn.data("open") === true;

      /*
       * Open capabilities if closed
       */
      if (!open) {
        hscrmUI.setCapsVisibility(row, true);
      }
    });

    /**
     * =========================
     * CAPABILITY SEARCH
     * =========================
     */
    jQuery(document).on("input", ".hscrm-cap-search", function () {
      const term = jQuery(this).val().toLowerCase();

      const row = jQuery(this).closest(".draggable-item");

      row.find(".hscrm-cap-item").each(function () {
        const text = jQuery(this).text().toLowerCase();

        jQuery(this).toggle(text.indexOf(term) > -1);
      });
    });

    /**
     * =========================
     * PRESET BUTTONS
     * =========================
     */
    jQuery(document).on("click", ".hscrm-cap-btn", function () {
      const role = jQuery(this).data("role");
      const row = jQuery(this).closest(".draggable-item");

      // Edge case: roles not loaded or invalid role key
      if (!window.hscrmRoles || !window.hscrmRoles[role]) {
        return;
      }

      const caps = window.hscrmRoles[role];

      // Clear all selected capabilities first
      row.find('.hscrm-cap-grid input[type="checkbox"]').prop("checked", false);

      // Apply preset capabilities
      caps.forEach((cap) => {
        row
          .find('.hscrm-cap-grid input[value="' + cap + '"]')
          .prop("checked", true);
      });

      // Ensure panel is visible after applying preset
      hscrmUI.setCapsVisibility(row, true);
    });

    /**
     * =========================
     * AUTO SLUG GENERATION
     * =========================
     */
    jQuery(document).on("input", "input.role-name", function () {
      const row = jQuery(this).closest(".draggable-item");
      const slugInput = row.find("input.role-slug");

      // Do not override manually edited slugs
      if (row.data("slugManuallyEdited")) return;

      const name = jQuery(this).val();

      const slug = name
        .toLowerCase()
        .replace(/[^a-z0-9_\s-]/g, "")
        .replace(/\s+/g, "_");

      slugInput.val(slug);
    });

    const HSCRM_CORE_ROLES = [
      "administrator",
      "editor",
      "author",
      "contributor",
      "subscriber",
    ];

    jQuery(document).on("input", ".role-slug", function () {
      const input = jQuery(this);
      const row = input.closest(".draggable-item");
      const value = input.val().trim().toLowerCase();

      if (HSCRM_CORE_ROLES.includes(value)) {
        input.addClass("hscrm-invalid");
      } else {
        input.removeClass("hscrm-invalid");
      }

      /*
       * Hide count while editing
       */
      row.find(".hscrm-role-user-count").addClass("d-none");

      /*
       * Debounced role count update
       */
      clearTimeout(input.data("roleCountTimer"));

      input.data(
        "roleCountTimer",

        setTimeout(() => {
          if (!value) {
            return;
          }

          /*
           * Skip core roles
           */
          if (HSCRM_CORE_ROLES.includes(value)) {
            return;
          }

          hscrmUI.updateRoleCount(row, value);
        }, 400)
      );
    });

    jQuery(document).on("blur", ".role-slug", function () {
      const input = jQuery(this);
      const value = input.val().trim().toLowerCase();

      if (HSCRM_CORE_ROLES.includes(value)) {
        input.val(""); // clear immediately

        hscrmNotify.error(
          __(
            "Default roles cannot be modified",
            "highland-software-custom-role-manager"
          )
        );
      }
    });

    /**
     * =========================
     * MANUAL SLUG EDIT + VALIDATION
     * =========================
     */
    jQuery(document).on("blur", "input.role-slug", function () {
      const input = jQuery(this);
      const row = input.closest(".draggable-item");
      const col = input.closest(".hscrm-col");

      // Mark slug as manually edited
      row.data("slugManuallyEdited", true);

      let slug = input.val();

      // Normalize slug format
      const cleanSlug = hscrmData.sanitizeSlug(slug);

      if (slug !== cleanSlug) {
        input.val(cleanSlug);
      }

      slug = cleanSlug;

      // Reset validation state
      row.data("slugInvalid", false);
      col.find(".hscrm-slug-error").remove();
      input.removeClass("hscrm-invalid");

      if (!slug) return;

      /*
       * Duplicate slug already found in the builder.
       * Don't also perform server validation.
       */
      if (!hscrmData.checkDuplicates()) {
        return;
      }

      // Debounce AJAX validation
      clearTimeout(input.data("slugTimer"));

      input.data(
        "slugTimer",
        setTimeout(() => {
          hscrmAjax.request(
            {
              action: "hscrm_check_role_slug",
              slug: slug,
            },
            (res) => {
              // Edge case: invalid response
              if (!res) return;

              let message = "";

              const originalSlug = input.data("originalSlug") || "";

              // Allow unchanged slug
              if (slug === originalSlug) {
                row.data("slugInvalid", false);
                input.removeClass("hscrm-invalid");
                col.find(".hscrm-slug-error").remove();
                return;
              }

              // Server validation responses
              if (res.is_default) {
                message = __(
                  "Default role cannot be modified",
                  "highland-software-custom-role-manager"
                );
              } else if (res.exists) {
                message = __(
                  "Role already exists",
                  "highland-software-custom-role-manager"
                );
              }

              if (message) {
                row.data("slugInvalid", true);
                input.addClass("hscrm-invalid");

                col.append(
                  '<div class="hscrm-error hscrm-slug-error" style="margin-top:4px;">' +
                    message +
                    "</div>"
                );
              } else {
                row.data("slugInvalid", false);
                input.removeClass("hscrm-invalid");
                col.find(".hscrm-slug-error").remove();
              }
            }
          );
        }, 300)
      );
    });

    /**
     * Ensure slug is generated on blur if not manually edited
     */
    jQuery(document).on("blur", "input.role-name", function () {
      const input = jQuery(this);
      const row = input.closest(".draggable-item");
      const slugInput = row.find("input.role-slug");

      if (row.data("slugManuallyEdited")) return;

      const name = input.val().trim();
      if (!name) return;

      const slug = hscrmData.sanitizeSlug(name);

      // Trigger input event to run validation
      slugInput.val(slug).trigger("input");
    });

    /**
     * =========================
     * DUPLICATE VALIDATION
     * =========================
     */

    // Full validation on blur
    jQuery(document).on(
      "blur",
      "input.role-name, input.role-slug",
      function () {
        hscrmData.checkDuplicates();
      }
    );

    // Debounced validation during typing
    jQuery(document).on("input", "input.role-name", function () {
      const input = jQuery(this);

      clearTimeout(input.data("dupTimer"));

      input.data(
        "dupTimer",
        setTimeout(() => {
          hscrmData.checkDuplicates();
        }, 300)
      );
    });

    /**
     * =========================
     * SAVE HANDLER
     * =========================
     */
    jQuery(document).on("click", "#hscrm-save", function () {
      const btn = jQuery(this);

      // Collect data FIRST
      const rows = hscrmData.collectData() || [];

      const hasCoreRole = rows.some(
        (r) => r.type === "role" && HSCRM_CORE_ROLES.includes(r.roleSlug)
      );

      if (hasCoreRole) {
        hscrmNotify.error(
          __(
            "Default roles cannot be modified",
            "highland-software-custom-role-manager"
          )
        );
        return;
      }

      // Empty guard (allow empty array, only block invalid data)
      if (!Array.isArray(rows)) {
        hscrmNotify.error(
          __("Invalid data", "highland-software-custom-role-manager")
        );

        jQuery("html, body").animate(
          { scrollTop: jQuery("#hscrm-options-container").offset().top - 100 },
          300
        );

        return;
      }

      // Validate only when roles exist
      if (rows.length && !hscrmData.checkDuplicates()) {
        return;
      }
      const saveRows = (confirmDestructive) => {
        btn
          .prop("disabled", true)
          .text(__("Saving...", "highland-software-custom-role-manager"));

        hscrmAjax.request(
          {
            action: "hscrm_save_roles",
            rows: rows,
            roles_json: JSON.stringify(rows),
            confirm_destructive: confirmDestructive ? 1 : 0,
            preserve_roles_on_uninstall: jQuery("#hscrm-preserve-roles").prop(
              "checked"
            )
              ? 1
              : 0,
          },
          (result) => {
            btn.text(__("Saved", "highland-software-custom-role-manager"));

            clearDirty();

            if (result && result.snapshot_id && result.removed > 0) {
              jQuery("#hscrm-undo-save").show();
            }

            setTimeout(() => {
              btn
                .prop("disabled", false)
                .text(__("Save", "highland-software-custom-role-manager"));
            }, 1500);
          },
          (error) => {
            btn
              .prop("disabled", false)
              .text(__("Save", "highland-software-custom-role-manager"));

            if (error && error.requires_confirmation) {
              const removed = (error.removed_roles || [])
                .map((role) => `${role.name} (${role.user_count} users)`)
                .join("\n");

              const confirmed = window.confirm(
                __(
                  "This will remove the following roles and reassign affected users to the default role:\n\n",
                  "highland-software-custom-role-manager"
                ) +
                  removed +
                  "\n\n" +
                  __(
                    "A recovery snapshot will be created. Continue?",
                    "highland-software-custom-role-manager"
                  )
              );

              if (confirmed) {
                saveRows(true);
              }
              return;
            }

            if (error && error.message) {
              hscrmNotify.error(error.message);
            }
          }
        );
      };

      saveRows(false);
    });

    jQuery(document).on("click", "#hscrm-undo-save", function () {
      const undoBtn = jQuery(this);

      undoBtn.prop("disabled", true);

      hscrmAjax.request(
        { action: "hscrm_restore_last_snapshot" },
        (result) => {
          undoBtn.hide().prop("disabled", false);
          clearDirty();

          if (typeof hscrm !== "undefined") {
            hscrm.loadRoles();
          }

          hscrmNotify.success(
            result && result.message
              ? result.message
              : __(
                  "The previous role configuration was restored.",
                  "highland-software-custom-role-manager"
                )
          );
        },
        (error) => {
          undoBtn.prop("disabled", false);

          if (error && error.message) {
            hscrmNotify.error(error.message);
          }
        }
      );
    });

    /**
     * =========================
     * DIRTY STATE TRACKING
     * =========================
     */

    let hscrmDirty = false;

    // Mark dirty on any change
    jQuery(document).on("input change", "input, select", function () {
      hscrmDirty = true;
      attachBeforeUnload();
    });

    function clearDirty() {
      hscrmDirty = false;
      detachBeforeUnload();
    }

    // Core loads saved roles asynchronously and needs to clear this state
    // after the initial render. Expose only this narrow helper instead of
    // leaking the entire dirty-state implementation.
    window.hscrmClearDirty = clearDirty;

    /**
     * Warn user before leaving page if unsaved changes exist
     */
    let beforeUnloadAttached = false;

    function attachBeforeUnload() {
      if (beforeUnloadAttached) {
        return;
      }

      beforeUnloadAttached = true;

      window.addEventListener("beforeunload", beforeUnloadHandler);
    }

    function beforeUnloadHandler(e) {
      if (hscrmAllowUnload) {
        return;
      }

      if (!hscrmDirty) {
        return;
      }

      e.preventDefault();
      e.returnValue = "";
    }

    function detachBeforeUnload() {
      if (!beforeUnloadAttached) {
        return;
      }

      window.removeEventListener("beforeunload", beforeUnloadHandler);

      beforeUnloadAttached = false;
    }

    // Allow unload on form submit
    jQuery(document).on("submit", "form", function () {
      hscrmAllowUnload = true;
    });

    /**
     * =========================
     * REVIEW NOTICE ACTIONS
     * =========================
     */
    jQuery(document).on("click", ".hscrm-review-done", function () {
      hscrmAjax.request({ action: "hscrm_dismiss_review_notice" }, () => {
        jQuery(".hscrm-review-notice").fadeOut();
      });
    });

    jQuery(document).on("input", ".role-name, .role-slug", function () {
      jQuery(this).removeClass("hscrm-invalid");
    });

    jQuery(document).on("click", ".hscrm-review-later", function () {
      hscrmAjax.request({ action: "hscrm_remind_review_notice" }, () => {
        jQuery(".hscrm-review-notice").fadeOut();
      });
    });
  },
};
