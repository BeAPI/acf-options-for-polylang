document.querySelectorAll('.aofp-choice').forEach(control => {
	const select = control.querySelector('select');
	const preview = control.querySelector('details');
	const warning = control.querySelector('.aofp-warning');
	const update = () => {
		const removing = select.value === 'shared';
		warning.hidden = !removing;
		if (preview) preview.open = removing;
	};

	// A choice can change before this footer script loads. Otherwise keep the server's preview state.
	if (select.value === 'shared') update();
	select.addEventListener('change', update);
});
