const { test, expect } = require('@playwright/test');

const settings = '/wp-admin/admin.php?page=theme-general-settings';
const title = '#acf-field_site_title';
const description = '#acf-field_site_description';
const notice = '#submitdiv .misc-pub-section';

test.beforeEach(async ({ page }) => {
	await page.route('**/*', route => new URL(route.request().url()).hostname === '127.0.0.1'
		? route.continue() : route.abort());
	await page.goto('/wp-login.php');
	await page.fill('#user_login', 'admin');
	await page.fill('#user_pass', 'password');
	await page.click('#wp-submit');
	await page.waitForURL('**/wp-admin/**'); // First login may open the Polylang wizard.
});

async function edit(page, lang) {
	await page.goto(settings + '&lang=' + lang);
	const message = { all: 'untranslated options', fr: 'Français', en: 'English' };
	await expect(page.locator(notice)).toContainText(message[lang]);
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

test('the toolbar switches languages and each title survives a reload', async ({ page }) => {
	await edit(page, 'fr');
	await page.fill(title, 'Équipe française');
	await save(page);
	await page.locator('#wp-admin-bar-languages').hover();
	await page.locator('#wp-admin-bar-en a').click();
	await expect(page.locator(notice)).toContainText('English');
	await page.fill(title, 'English team');
	await save(page);
	await page.reload();
	await expect(page.locator(title)).toHaveValue('English team');
	await edit(page, 'fr');
	await expect(page.locator(title)).toHaveValue('Équipe française');
	for (const [lang, text] of [['fr', 'Équipe française'], ['en', 'English team']]) {
		const { current, strict } = await preview(page, lang);
		await expect(current.locator('dd').first()).toHaveText(text);
		await expect(strict.locator('dd').first()).toHaveText(text);
	}
});

test('clearing a translation restores the public fallback only', async ({ page }) => {
	await edit(page, 'all');
	await page.fill(description, 'Description commune');
	await save(page);
	await edit(page, 'en');
	await page.fill(description, 'Override');
	await save(page);
	await expect((await preview(page, 'en')).current).toContainText('Override');
	await edit(page, 'en');
	await page.fill(description, '');
	await save(page);
	await expect(page.locator(description)).toHaveValue('');
	const { current, shared, strict } = await preview(page, 'en');
	await expect(current).toContainText('Description commune');
	await expect(shared).toContainText('Description commune');
	await expect(strict.locator('dd').nth(1)).toHaveText('');
});

test('repeater rows persist and remain independent of the shared row', async ({ page }) => {
	for (const [lang, label] of [['all', 'Shared link'], ['en', 'English link']]) {
		await edit(page, lang);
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

test('WPGraphQL resolves both languages in the same anonymous request', async ({ page, request }) => {
	for (const lang of ['fr', 'en']) {
		await edit(page, lang);
		await page.fill('#acf-field_contact_email', lang + '@example.org');
		await save(page);
	}
	const response = await request.post('/?graphql', {
		data: { query: `{
			fr: themeSettings(language: "FR") { contactEmail }
			en: themeSettings(language: "en") { contactEmail }
			again: themeSettings(language: "FR") { contactEmail }
		}` },
	});
	await expect(response).toBeOK();
	const result = await response.json();
	expect(result.errors).toBeUndefined();
	expect(result.data).toEqual({
		fr: { contactEmail: 'fr@example.org' },
		en: { contactEmail: 'en@example.org' },
		again: { contactEmail: 'fr@example.org' },
	});
});
