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
	for (const [lang, enabled, text] of [['all', true, 'Shared title'], ['fr', true, 'France'], ['en', false, '0']]) {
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
