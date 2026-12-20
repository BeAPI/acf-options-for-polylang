document.querySelectorAll('.aofp-choice').forEach(control => {
	const select = control.querySelector('select');
	const preview = control.querySelector('details');
	const warning = control.querySelector('.aofp-warning');
	warning.hidden = true;
	select.addEventListener('change', () => {
		warning.hidden = select.value !== 'shared';
		preview.open = select.value === 'shared';
	});
});
