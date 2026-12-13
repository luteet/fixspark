// Booking form: custom selects (SlimSelect from libs.min.js), service
// preselection and the demo submit handler.
//
// The native <select> stays in the form as the value holder; the library
// renders its control right next to it.

const serviceSelect = document.getElementById("service");
const brandSelect = document.getElementById("brand");

// Marks the SlimSelect control that replaced a hidden native <select>.

export function setSelectError(selectElement, isError) {
	const field = selectElement ? selectElement.closest(".form-card__field") : null;
	const slimMain = field ? field.querySelector(".ss-main") : null;

	if (!slimMain) return;

	slimMain.setAttribute("aria-invalid", isError ? "true" : "false");

	if (isError) slimMain.focus();
}

export function setServiceError(isError) {
	setSelectError(serviceSelect, isError);
}

function createSelectControl(selectElement) {
	if (!window.SlimSelect || !selectElement) return null;

	return new window.SlimSelect({
		select: selectElement,
		settings: {
			showSearch: false,
			allowDeselect: false
		},
		events: {
			afterChange: function () {
				setSelectError(selectElement, false);
			}
		}
	});
}

const serviceSelectControl = createSelectControl(serviceSelect);

createSelectControl(brandSelect);

// Puts a service into the booking form. Used by the header dropdown links and
// by the service page's own data-preselect-service attribute.

export function selectService(name) {
	if (!serviceSelect || !name) return;

	if (serviceSelectControl) {
		serviceSelectControl.setSelected(name);
	} else {
		serviceSelect.value = name;
	}
}

const form = document.getElementById("booking-form");
const statusElement = document.getElementById("form-status");

export function initBookingForm() {
	// Service page: preselect the page's own service in the booking form.
	// The page opts in with data-preselect-service="<option label>" on <main>.

	const preselectRoot = document.querySelector("[data-preselect-service]");

	if (preselectRoot) selectService(preselectRoot.getAttribute("data-preselect-service"));

	// Booking form (preview only)

	if (!form || !statusElement) return;

	form.addEventListener("submit", function (event) {
		event.preventDefault();

		if (!form.checkValidity()) {
			// the native <select> is hidden by SlimSelect, so browsers cannot
			// anchor a validation bubble to it — flag the custom controls instead
			if (serviceSelect && !serviceSelect.checkValidity()) setServiceError(true);

			if (brandSelect && !brandSelect.checkValidity()) setSelectError(brandSelect, true);

			const invalidControl = form.querySelector(":invalid:not(select)");

			if (invalidControl) invalidControl.reportValidity();

			return;
		}

		statusElement.hidden = false;
		statusElement.textContent = "This preview form is not connected yet. Call (619) 555-0142 and we will book you in directly.";
		statusElement.focus();
	});
}
