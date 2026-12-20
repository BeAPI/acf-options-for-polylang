const { test, expect } = require('@wordpress/e2e-test-utils-playwright');

const title = '#acf-field_site_title';
const description = '#acf-field_site_description';
const notice = '#submitdiv .misc-pub-section';

test.beforeAll(async ({ requestUtils }) => {
	await requestUtils.login({ username: 'admin', password: 'password' });
});

test.beforeEach(async ({ page, requestUtils }) => {
	// Authenticate only the browser. Playwright's separate request fixture stays anonymous.
	const { cookies } = await requestUtils.request.storageState();
	await page.context().addCookies(cookies);
	await page.route('**/*', route => new URL(route.request().url()).hostname === 'localhost'
		? route.continue() : route.fulfill({ status: 204 }));
});

async function edit(admin, lang) {
	await admin.visitAdminPage('admin.php', 'page=theme-general-settings&lang=' + lang);
	const message = { all: 'untranslated options', fr: 'Français', en: 'English' };
	await expect(admin.page.locator(notice)).toContainText(message[lang]);
	await expect(admin.page.locator(notice)).toContainText('language switcher');
}

async function save(page) {
	const saved = page.waitForResponse(r => r.url().includes("message=1") && r.request().isNavigationRequest());
	await page.click('#publish');
	expect((await saved).status()).toBe(200);
	await expect(page.locator('.notice-success').first()).toBeVisible();
}

async function preview(page, lang) {
	await page.goto('/?lang=' + lang);
	await expect(page.locator('html')).toHaveAttribute('lang', lang === 'fr' ? 'fr-FR' : 'en-US');
	const blocks = page.locator('.theme-options-preview');
	await expect(blocks).toHaveCount(3);
	return { current: blocks.nth(0), shared: blocks.nth(1), strict: blocks.nth(2) };
}

test('the toolbar switches languages and each title survives a reload', async ({ page, admin }) => {
	await edit(admin, 'all');
	await page.fill(title, 'Shared team');
	await save(page);
	await edit(admin, 'fr');
	await page.fill(title, 'Équipe française');
	await save(page);
	await page.locator('#wp-admin-bar-languages').hover();
	await page.locator('#wp-admin-bar-en a').click();
	await expect(page.locator(notice)).toContainText('English');
	await page.fill(title, 'English team');
	await save(page);
	await page.reload();
	await expect(page.locator(title)).toHaveValue('English team');
	await edit(admin, 'fr');
	await expect(page.locator(title)).toHaveValue('Équipe française');
	await edit(admin, 'all');
	await expect(page.locator(title)).toHaveValue('Shared team');
	await page.fill(title, 'Updated team');
	await save(page);
	for (const [lang, text] of [['fr', 'Équipe française'], ['en', 'English team']]) {
		const { current, strict, shared } = await preview(page, lang);
		await expect(shared.locator('dd').first()).toHaveText('Updated team');
		await expect(current.locator('dd').first()).toHaveText(text);
		await expect(strict.locator('dd').first()).toHaveText(text);
	}
});

test('clearing a translation restores the public fallback only', async ({ page, admin }) => {
	await edit(admin, 'all');
	await page.fill(description, 'Description commune');
	await save(page);
	await edit(admin, 'en');
	await page.fill(description, 'Override');
	await save(page);
	await expect((await preview(page, 'en')).current).toContainText('Override');
	await edit(admin, 'en');
	await page.fill(description, '');
	await save(page);
	await expect(page.locator(description)).toHaveValue('');
	const { current, shared, strict } = await preview(page, 'en');
	await expect(current.locator('dd').nth(1)).toHaveText('Description commune');
	await expect(shared.locator('dd').nth(1)).toHaveText('Description commune');
	await expect(strict.locator('dd').nth(1)).toHaveText('');
});

test('repeater rows persist and remain independent of the shared row', async ({ page, admin }) => {
	for (const [lang, label] of [['all', 'Shared link'], ['en', 'English link']]) {
		await edit(admin, lang);
		const repeater = page.locator('[data-key="field_links_repeater"]');
		const rows = repeater.locator('.acf-row:not(.acf-clone)');
		if (!(await rows.count())) await repeater.locator('[data-event="add-row"]').last().click();
		await rows.first().locator('[data-name="label"] input').fill(label);
		await rows.first().locator('[data-name="url"] input').fill('https://example.org/' + lang);
		await save(page);
	}
	const { current, shared } = await preview(page, 'en');
	await expect(current.getByRole('link', { name: 'English link' })).toHaveAttribute('href', 'https://example.org/en');
	await expect(shared.getByRole('link', { name: 'Shared link' })).toHaveAttribute('href', 'https://example.org/all');
});

async function graphql(request, query) {
	const response = await request.post('/?graphql', { data: { query } });
	await expect(response).toBeOK();
	const result = await response.json();
	expect(result.errors).toBeUndefined();
	expect(result.data.viewer).toBeNull();
	return result.data;
}

test('WPGraphQL leaves the ACF group out of the anonymous schema', async ({ page, admin, request }) => {
	await edit(admin, 'fr');
	await page.fill(title, 'Preserved title');
	await save(page);
	const response = await request.post('/?graphql', {
		data: { query: '{ themeSettings(language: "fr") { contactEmail } }' },
	});
	const result = await response.json();
	expect(result.errors[0].message).toContain('Cannot query field "themeSettings"');
	const { strict } = await preview(page, 'fr');
	await expect(strict.locator('dd').first()).toHaveText('Preserved title');
});

test('WPGraphQL matches frontend fallback after clearing a translation', async ({ page, admin, request }) => {
	const query = `{
		viewer { id }
		fr: publicSiteDescription(language: "FR")
		en: publicSiteDescription(language: "en")
		again: publicSiteDescription(language: "fr")
		unknown: publicSiteDescription(language: "invalid")
	}`;
	for (const [lang, text] of [['all', 'Shared copy'], ['fr', 'Texte français'], ['en', 'English copy']]) {
		await edit(admin, lang);
		await page.fill(description, text);
		await save(page);
	}
	const before = await graphql(request, query);
	expect(before.en).toBe('English copy');
	expect(before.fr).toBe('Texte français');
	expect(before.again).toBe(before.fr);
	expect(before.unknown).toBeNull();

	await edit(admin, 'en');
	await page.fill(description, '');
	await save(page);
	const after = await graphql(request, query);
	expect(after.fr).toEqual(before.fr);
	expect(after.again).toBe(before.fr);
	expect(after.unknown).toBeNull();
	expect(after.en).toBe('Shared copy');
	const { current, strict } = await preview(page, 'en');
	await expect(current.locator('dd').nth(1)).toHaveText(after.en);
	await expect(strict.locator('dd').nth(1)).toBeEmpty();
});

test('WPGraphQL preserves an explicit false and a zero title', async ({ page, admin, request }) => {
	for (const [lang, enabled, text] of [['all', true, 'Shared title'], ['fr', true, 'France'], ['en', true, 'Before'], ['en', false, '0']]) {
		await edit(admin, lang);
		await page.fill(title, text);
		const feature = page.locator('#acf-field_enable_feature');
		if (await feature.isChecked() !== enabled) {
			await page.locator('[data-key="field_enable_feature"] .acf-switch').click();
		}
		await expect(feature).toBeChecked({ checked: enabled });
		await save(page);
	}
	const data = await graphql(request, `{
		viewer { id }
		en: publicSiteTitle(language: "EN")
		fr: publicSiteTitle(language: "fr")
		enFlag: publicFeatureEnabled(language: "en")
		frFlag: publicFeatureEnabled(language: "fr")
	}`);
	expect(data).toMatchObject({ en: '0', fr: 'France', enFlag: false, frFlag: true });
});

test('WPGraphQL rejects omitted and null languages before reading an option', async ({ request }) => {
	for (const field of ['publicSiteTitle', 'publicSiteTitle(language: null)']) {
		const response = await request.post('/?graphql', { data: { query: '{ ' + field + ' }' } });
		const result = await response.json();
		expect(result.errors[0].message).toMatch(/language|String!/);
		expect(result.data?.publicSiteTitle).toBeUndefined();
	}
});

function choice(page, field) {
	return page.locator('[name="aofp[field_' + field + ']"]');
}

test('F5.1–4 and G2.7: cancel, customize and restore one translation', async ({ admin, page, request }) => {
	await edit(admin, 'all');
	await expect(page.locator('.aofp-choice')).toHaveCount(0);
	await page.fill(title, 'Welcome');
	await page.fill(description, 'Welcome');
	await save(page);
	await edit(admin, 'fr');
	await page.fill(title, 'Bonjour');
	await choice(page, 'site_description').selectOption('shared');
	await save(page);
	await edit(admin, 'en');
	const titleChoice = choice(page, 'site_title');
	await titleChoice.selectOption('auto');
	await page.fill(title, 'Hello');
	await page.fill(description, 'News');
	await save(page);
	const warning = page.locator('[data-key="field_site_title"] .aofp-warning');
	await expect(titleChoice.locator('option:checked')).toHaveText('Automatic · currently using this translation');
	await expect(warning).toBeHidden();
	await titleChoice.selectOption({ label: 'Remove translation and follow All languages' });
	await expect(warning).toBeVisible();
	await expect(warning).toHaveText('Saving deletes this translation. Future changes in All languages will appear here.');
	await expect(page.locator('[data-key="field_site_title"] summary')).toHaveText('Preview from All languages');
	await expect(page.locator('[data-key="field_site_title"] details div')).toBeVisible();
	await expect(page.locator('[data-key="field_site_title"] details div')).toHaveText('Welcome');
	await page.reload();
	await expect(page.locator(title)).toHaveValue('Hello');
	await choice(page, 'site_title').selectOption('shared');
	await save(page);
	await expect(page.locator(title)).toHaveValue('');
	await expect(titleChoice.locator('option:checked')).toHaveText('Automatic · currently using All languages');
	await titleChoice.selectOption({ label: 'Keep this language’s value, even if empty' });
	await save(page);
	await expect(titleChoice).toHaveValue('custom');
	await expect(titleChoice.locator('option:checked')).toHaveText('Keep this language’s value, even if empty');
	let blocks = await preview(page, 'en');
	await expect(blocks.current.locator('dd').first()).toBeEmpty();
	await expect(blocks.shared.locator('dd').first()).toHaveText('Welcome');
	await edit(admin, 'en');
	await choice(page, 'site_title').selectOption('shared');
	await save(page);
	blocks = await preview(page, 'en');
	await expect(blocks.current.locator('dd').first()).toHaveText('Welcome');
	await expect(blocks.current.locator('dd').nth(1)).toHaveText('News');
	await edit(admin, 'all');
	await page.fill(title, 'Home');
	await save(page);
	await edit(admin, 'en');
	await choice(page, 'site_description').selectOption('custom');
	await page.fill(description, '');
	await save(page);
	await page.reload();
	await expect(titleChoice.locator('option:checked')).toHaveText('Automatic · currently using All languages');
	await expect(choice(page, 'site_description')).toHaveValue('custom');
	blocks = await preview(page, 'en');
	await expect(blocks.current.locator('dd').first()).toHaveText('Home');
	await expect(blocks.current.locator('dd').nth(1)).toBeEmpty();
	await expect((await preview(page, 'fr')).current.locator('dd').first()).toHaveText('Bonjour');
	const result = await graphql(request, `{
		viewer { id }
		en: publicSiteDescription(language: "en")
		fr: publicSiteDescription(language: "fr")
	}`);
	expect(result).toMatchObject({ en: '', fr: 'Welcome' });
	await edit(admin, 'en');
	await choice(page, 'site_description').selectOption('shared');
	await save(page);
});

test('F4.3 and F5.6: one choice controls all rows without an inline preview', async ({ admin, page }) => {
	const repeater = page.locator('[data-key="field_links_repeater"]');
	const rows = repeater.locator('.acf-row:not(.acf-clone)');
	const mode = choice(page, 'links_repeater');
	await edit(admin, 'all');
	for (const [index, label] of ['First link', 'Second link'].entries()) {
		if (await rows.count() <= index) await repeater.locator('[data-event="add-row"]').last().click();
		await rows.nth(index).locator('[data-name="label"] input').fill(label);
		await rows.nth(index).locator('[data-name="url"] input').fill('https://example.org/' + index);
	}
	await save(page);
	await edit(admin, 'en');
	await mode.selectOption('shared');
	await expect(repeater.locator('.aofp-choice')).toHaveCount(1);
	const output = repeater.locator('.aofp-choice');
	await expect(output.locator('details')).toHaveCount(0);
	await expect(output).not.toContainText('First link');
	await expect(output.locator('.aofp-warning')).toBeVisible();
	await save(page);
	await waitForEditor(page);
	await expect(rows).toHaveCount(0);
	await repeater.locator('[data-event="add-row"]').last().click();
	await rows.first().locator('[data-name="label"] input').fill('Local link');
	await save(page);
	await waitForEditor(page);
	await mode.selectOption({ label: 'Keep this language’s value, even if empty' });
	// Scrolling after hover hides ACF's row actions when the row is partly offscreen.
	await rows.first().evaluate(row => row.scrollIntoView({ block: 'center', behavior: 'instant' }));
	await rows.first().locator('.acf-row-handle.remove').hover();
	await rows.first().locator('[data-event="remove-row"]').click();
	await page.locator('.acf-tooltip [data-event="confirm"]').click();
	await expect(rows).toHaveCount(0);
	await save(page);
	await expect(mode).toHaveValue('custom');
	const blocks = await preview(page, 'en');
	await expect(blocks.current.locator('dd').last()).toHaveText('None');
	await expect(blocks.shared.locator('dd').last().locator('a')).toHaveCount(2);
	await edit(admin, 'en');
	await mode.selectOption('shared');
	await save(page);
	await expect((await preview(page, 'en')).current.locator('dd').last().locator('a')).toHaveCount(2);
});

async function waitForEditor(page) {
	// The success notice can render before ACF attaches its repeater handlers.
	await page.waitForLoadState('load');
	await page.evaluate(() => new Promise(resolve => window.jQuery(() => resolve())));
}

test('F5.9: the deletion warning stays hidden without the choices script', async ({ admin, page }) => {
	const warning = page.locator('[data-key="field_site_title"] .aofp-warning');
	const mode = choice(page, 'site_title');
	await edit(admin, 'en');
	await mode.selectOption('shared');
	await expect(warning).toBeVisible();
	await mode.selectOption('custom');
	await expect(warning).toBeHidden();
	await mode.selectOption('shared');
	await expect(warning).toBeVisible();
	await mode.selectOption('auto');
	await expect(warning).toBeHidden();

	const script = page.waitForRequest('**/assets/choices.js*');
	await page.route('**/assets/choices.js*', route => route.abort());
	await page.reload();
	await script;
	await expect(warning).toHaveCount(1);
	await expect(warning).toBeHidden();
});

test('F5.9: selecting removal before script initialization opens the preview', async ({ admin, page }) => {
	await edit(admin, 'en');
	let release;
	const ready = new Promise(resolve => { release = resolve; });
	await page.route('**/assets/choices.js*', async route => {
		await ready;
		await route.continue();
	});
	await page.reload({ waitUntil: 'commit' });
	const warning = page.locator('[data-key="field_site_title"] .aofp-warning');
	const preview = page.locator('[data-key="field_site_title"] details');
	try {
		await expect(warning).toHaveCount(1);
		await expect(warning).toBeHidden();
		await preview.evaluate(details => { details.open = false; });
		await choice(page, 'site_title').selectOption('shared');
	} finally {
		release();
	}
	await expect(warning).toBeVisible();
	await expect(preview.locator('div')).toBeVisible();
});

test('F5.11: open the same page in All languages without losing unsaved edits', async ({ admin, page }) => {
	await edit(admin, 'en');
	await page.fill(title, 'Unsaved English draft');
	const gallery = page.locator('[data-key="field_gallery"] .aofp-choice');
	await expect(gallery.locator('details')).toHaveCount(0);
	await expect(gallery).toContainText('Preview unavailable for this field type.');
	const link = gallery.getByRole('link', { name: /View the shared value in All languages/ });
	const popup = page.waitForEvent('popup');
	await link.click();
	const shared = await popup;
	try {
		await expect(shared).toHaveURL(url => url.searchParams.get('page') === 'theme-general-settings' && url.searchParams.get('lang') === 'all');
		await expect(shared.locator(notice)).toContainText('untranslated options');
		await expect(shared.locator('.aofp-choice')).toHaveCount(0);
	} finally {
		await shared.close();
	}
	await expect(page.locator(title)).toHaveValue('Unsaved English draft');
	await expect(page.locator(notice)).toContainText('English');
});

test('F5.12: a shared tab cannot redirect AJAX or saves from an implicit language', async ({ admin, page }) => {
	await edit(admin, 'all');
	await page.fill(title, 'Shared before opening');
	await save(page);
	await edit(admin, 'en');
	await choice(page, 'site_title').selectOption('auto');
	await page.fill(title, 'English before opening');
	await save(page);
	await admin.visitAdminPage('admin.php', 'page=theme-general-settings&source=editor');
	await expect(page.locator(notice)).toContainText('English');
	await page.fill(title, 'English after opening');
	await choice(page, 'site_title').selectOption('custom');
	const popup = page.waitForEvent('popup');
	await page.locator('[data-key="field_gallery"] .aofp-choice a').click();
	const shared = await popup;
	await expect(shared.locator(notice)).toContainText('untranslated options');
	const language = await page.evaluate(async () => {
		const data = window.acf.prepareForAjax({ action: 'aofp_editor_language' });
		return await window.jQuery.post(window.ajaxurl, data);
	});
	expect.soft(language).toBe('en');
	await save(page);
	await expect.soft(page.locator(notice)).toContainText('English', { timeout: 1500 });
	expect(new URL(page.url()).searchParams.get('source')).toBe('editor');
	await shared.reload();
	await expect.soft(shared.locator(title)).toHaveValue('Shared before opening', { timeout: 1500 });
	await shared.close();
	await edit(admin, 'en');
	await expect(page.locator(title)).toHaveValue('English after opening');
	await expect(choice(page, 'site_title')).toHaveValue('custom');
});
