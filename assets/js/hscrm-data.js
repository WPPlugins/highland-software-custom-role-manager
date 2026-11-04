/**
 * Handles data collection, validation, and normalization
 * for the role builder UI
 */

const hscrmData = {
  /**
   * Collect all builder rows into structured data
   */
  collectData() {
    const data = [];

    jQuery("#hscrm-options-container")
      .children(".draggable-item")
      .each(function () {
        const row = jQuery(this);
        const type = row.find(".option-type").val();

        if (!type) return;

        // ALWAYS declare first
        const item = { type };

        // =====================
        // ROLE
        // =====================
        if (type === "role") {
          const name = row.find(".role-name").val()?.trim();
          const slug = row.find(".role-slug").val()?.trim();
          const id = row.find(".role-id").val()?.trim();

          if (!name && !slug) return;

          item.roleName = name;
          item.roleSlug = slug;
          item.id = id;

          const caps = [];

          row.find(".hscrm-cap-grid input:checked").each(function () {
            caps.push(jQuery(this).val());
          });

          item.capabilities = caps;
        }

        // =====================
        // GROUPING
        // =====================
        if (type === "grouping") {
          const name = row.find("input.group-name").val()?.trim();

          if (!name) return;

          item.groupName = name;
        }

        // =====================
        // SEPARATOR
        // =====================
        if (type === "separator") {
          // nothing extra needed
        }

        data.push(item);
      });

    return data;
  },

  /**
   * Validate duplicate Role Names and slugs
   * Also prevents modification of core roles
   */
  checkDuplicates() {
    let hasError = false;

    const names = {};
    const slugs = {};

    const defaultRoles = [
      "administrator",
      "editor",
      "author",
      "contributor",
      "subscriber",
    ];

    const existingRoles = window.hscrmRoles || {};

    // Reset previous validation state
    jQuery(".hscrm-inline-error").remove();
    jQuery("input.role-name, input.role-slug").removeClass("hscrm-invalid");

    jQuery(".draggable-item").each(function () {
      const row = jQuery(this);

      const inputName = row.find("input.role-name");
      const inputSlug = row.find("input.role-slug");

      const name = (inputName.val() || "").trim().toLowerCase();
      const slug = (inputSlug.val() || "").trim().toLowerCase();

      // Fallback if layout structure changes
      const colName = inputName.closest(".hscrm__col").length
        ? inputName.closest(".hscrm__col")
        : inputName.parent();

      const colSlug = inputSlug.closest(".hscrm__col").length
        ? inputSlug.closest(".hscrm__col")
        : inputSlug.parent();

      // =========================
      // Role Name VALIDATION
      // =========================
      if (name) {
        if (!names[name]) {
          names[name] = [row];
        } else {
          names[name].push(row);

          // Mark all duplicates
          names[name].forEach((dupRow) => {
            const dupInput = dupRow.find("input.role-name");

            const dupCol = dupInput.closest(".hscrm__col").length
              ? dupInput.closest(".hscrm__col")
              : dupInput.parent();

            dupInput.addClass("hscrm-invalid");

            dupCol.find(".hscrm-inline-error").remove();

            dupCol.append(
              '<div class="hscrm-error hscrm-inline-error" style="margin-top:4px;">' +
                __(
                  "Duplicate Role Name",
                  "highland-software-custom-role-manager"
                ) +
                "</div>"
            );

            dupRow.data("nameInvalid", true);
          });

          hasError = true;
        }
      }

      // =========================
      // SLUG VALIDATION
      // =========================
      if (slug) {
        const originalSlug = inputSlug.data("originalSlug") || "";

        // Prevent modifying core roles
        if (defaultRoles.includes(slug)) {
          // Allow if unchanged (editing existing role)
          if (slug !== originalSlug) {
            hasError = true;

            inputSlug.addClass("hscrm-invalid");

            colSlug.append(
              '<div class="hscrm-error hscrm-inline-error" style="margin-top:4px;">' +
                __(
                  "Default role cannot be modified",
                  "highland-software-custom-role-manager"
                ) +
                "</div>"
            );

            row.data("slugInvalid", true);
            return;
          }
        }

        // Duplicate slug in current UI
        if (!slugs[slug]) {
          slugs[slug] = [row];
        } else {
          slugs[slug].push(row);

          // Mark ALL duplicate rows
          slugs[slug].forEach((dupRow) => {
            const dupInput = dupRow.find("input.role-slug");

            const dupCol = dupInput.closest(".hscrm__col").length
              ? dupInput.closest(".hscrm__col")
              : dupInput.parent();

            dupInput.addClass("hscrm-invalid");

            dupCol.find(".hscrm-inline-error").remove();

            dupCol.append(
              '<div class="hscrm-error hscrm-inline-error" style="margin-top:4px;">' +
                __(
                  "Duplicate Role Slug",
                  "highland-software-custom-role-manager"
                ) +
                "</div>"
            );

            dupRow.data("slugInvalid", true);
          });

          hasError = true;
        }
      }
    });

    return !hasError;
  },

  /**
   * Normalize slug string
   * Ensures consistent formatting for role identifiers
   */
  sanitizeSlug(str) {
    return (str || "")
      .toLowerCase()
      .trim()
      .replace(/[^a-z0-9_\s]/g, "") // allow underscore
      .replace(/\s+/g, "_") // spaces → underscore
      .replace(/_+/g, "_") // collapse multiple _
      .replace(/^_+|_+$/g, ""); // trim leading/trailing _
  },

  /**
   * Debounced duplicate check trigger
   * Prevents excessive validation calls during typing
   */
  triggerDuplicateCheck(input) {
    // Clear existing timer to debounce
    clearTimeout(input.data("dupTimer"));

    input.data(
      "dupTimer",
      setTimeout(() => {
        hscrmData.checkDuplicates();
      }, 250)
    );
  },
};
