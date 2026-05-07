document.addEventListener('click', function (event) {
	var button = event.target.closest('[data-demo-validate]');

	if (!button) {
		return;
	}

	var form = button.closest('.sitefix-demo-form');

	if (form) {
		form.classList.add('is-validated');
	}
});
