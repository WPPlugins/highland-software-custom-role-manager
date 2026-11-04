/**
 * Handles AJAX requests for the plugin
 */
const __ =
  (window.wp && wp.i18n && wp.i18n.__) ||
  function (s) {
    return s;
  };

const hscrmAjax = {
  request(data, cb, errorCb) {
    const payload = {
      ...data,
      nonce: hscrm_ajax_object.nonce,
    };

    // Ensure rows always exists for save action
    if (payload.action === "hscrm_save_roles" && !Array.isArray(payload.rows)) {
      payload.rows = [];
    }

    jQuery
      .post(hscrm_ajax_object.ajax_url, payload)
      .done((res) => {
        /**
         * SUCCESS
         */
        if (res && res.success) {
          if (typeof cb === "function") {
            cb(res.data);
          }
          return;
        }

        /**
         * ERROR HANDLING
         */
        jQuery(".hscrm-invalid").removeClass("hscrm-invalid");

        if (res && res.data && Array.isArray(res.data.errors)) {
          res.data.errors.forEach((err) => {
            hscrmNotify.error(err.message);

            const row = jQuery(".draggable-item").eq(err.index);
            if (!row.length) return;

            if (err.field === "roleSlug") {
              row.find(".role-slug").addClass("hscrm-invalid");
            }

            if (err.field === "roleName") {
              row.find(".role-name").addClass("hscrm-invalid");
            }
          });

          const firstError = res.data.errors[0];

          if (firstError) {
            const firstRow = jQuery(".draggable-item").eq(firstError.index);

            if (firstRow.length) {
              jQuery("html, body").animate(
                { scrollTop: firstRow.offset().top - 100 },
                300
              );

              setTimeout(() => {
                firstRow.find("input:visible").first().focus();
              }, 350);
            }
          }

          if (typeof hscrm !== "undefined") {
            hscrm.announce(
              __(
                "Validation errors occurred",
                "highland-software-custom-role-manager"
              )
            );
          }
        } else {
          hscrmNotify.error(
            __("Save failed", "highland-software-custom-role-manager")
          );

          if (typeof hscrmStatus !== "undefined") {
            hscrmStatus.show(
              __("Error saving", "highland-software-custom-role-manager"),
              "error"
            );
            hscrmStatus.hide(2000);
          }
        }

        jQuery("#hscrm-save")
          .prop("disabled", false)
          .text(__("Error – Retry", "highland-software-custom-role-manager"));

        if (typeof errorCb === "function") {
          errorCb((res && res.data) || {}, res);
        }
      })
      .fail((xhr) => {
        hscrmNotify.error(
          __("Server error", "highland-software-custom-role-manager")
        );

        jQuery("#hscrm-save")
          .prop("disabled", false)
          .text(__("Error – Retry", "highland-software-custom-role-manager"));

        if (typeof errorCb === "function") {
          errorCb(
            { message: __("Server error", "highland-software-custom-role-manager") },
            xhr
          );
        }
      });
  },
};
