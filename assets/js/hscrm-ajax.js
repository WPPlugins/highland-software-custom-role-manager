/**
 * Handles AJAX requests for the plugin
 */
const hscrmTranslate =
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
                hscrmTranslate(
                "Validation errors occurred",
                "highland-software-custom-role-manager"
              )
            );
          }
        } else {
          hscrmNotify.error(
            hscrmTranslate("Save failed", "highland-software-custom-role-manager")
          );

          if (typeof hscrmStatus !== "undefined") {
            hscrmStatus.show(
              hscrmTranslate("Error saving", "highland-software-custom-role-manager"),
              "error"
            );
            hscrmStatus.hide(2000);
          }
        }

        jQuery("#hscrm-save")
          .prop("disabled", false)
          .text(hscrmTranslate("Error – Retry", "highland-software-custom-role-manager"));

        if (typeof errorCb === "function") {
          errorCb((res && res.data) || {}, res);
        }
      })
      .fail((xhr) => {
        const responseData =
          xhr && xhr.responseJSON && xhr.responseJSON.data
            ? xhr.responseJSON.data
            : {};
        // HTTP 400/409/500 responses arrive here, so apply validation
        // highlighting here as well as in the JSON success branch.
        if (Array.isArray(responseData.errors)) {
          jQuery(".hscrm-invalid").removeClass("hscrm-invalid");

          responseData.errors.forEach((error) => {
            const row = jQuery(".draggable-item").eq(error.index);
            if (!row.length) return;

            if (error.field === "roleSlug") {
              row
                .find("input.role-slug")
                .removeClass("d-none")
                .addClass("hscrm-invalid");
            }

            if (error.field === "roleName") {
              row.find("input.role-name").addClass("hscrm-invalid");
            }

            if (error.field === "groupName") {
              row.find("input.group-name").addClass("hscrm-invalid");
            }
          });

          const firstError = responseData.errors[0];
          const firstRow = firstError
            ? jQuery(".draggable-item").eq(firstError.index)
            : jQuery();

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

        const message = hscrmTranslate(
          "Server error",
          "highland-software-custom-role-manager"
        );

        hscrmNotify.error(message);

        jQuery("#hscrm-save")
          .prop("disabled", false)
          .text(hscrmTranslate("Error – Retry", "highland-software-custom-role-manager"));

        if (typeof errorCb === "function") {
          errorCb(Object.assign({}, responseData, { message: message }), xhr);
        }
      });
  },
};
