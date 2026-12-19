const { test, expect } = require('@playwright/test');

// L6. Anonymous HTTP requests, without an admin language cookie.
async function read(request, params, language, title, description = 'Shared') {
	const response = await request.get('/', { params: { rest_route: '/aofp-tests/v1/options', ...params } });
	expect(response.status()).toBe(200);
	expect(await response.json()).toEqual({
		language,
		title: 'theme-general-settings/' + title,
		standard: 'options/' + title,
		description,
	});
}

test('REST selects both pages per request and leaves no previous language', async ({ request }) => {
	await read(request, {}, false, 'Common');
	await read(request, { lang: 'fr' }, 'fr', 'FR');
	await read(request, { lang: 'en' }, 'en', 'EN');
	await read(request, { lang: '' }, false, 'Common');
	await read(request, { lang: 'EN' }, 'en', 'EN');
	await read(request, {}, false, 'Common');
});

test('REST uses the resolved default for an unknown slug on the permissive route', async ({ request }) => {
	await read(request, { lang: 'zz' }, 'fr', 'FR');
});

test('REST respects slug storage and disabled fallback independently', async ({ request }) => {
	await read(request, { lang: 'fr', slug: 1 }, 'fr', 'FRslug');
	await read(request, { lang: 'en', slug: 1 }, 'en', 'ENslug');
	await read(request, { lang: 'en', strict: 1 }, 'en', 'EN', '');
	await read(request, { lang: 'en' }, 'en', 'EN');
});

test('REST options follow the request across the posts collection', async ({ request }) => {
	const pro = process.env.AOFP_POLYLANG_PRO === '1';
	for (const [lang, value] of [['', 'Common'], ['fr', 'FR'], ['en', 'EN'], ['zz', 'FR']]) {
		const params = { rest_route: '/wp/v2/posts', search: 'aofprestfixture', _fields: 'slug,aofpProbe' };
		if (lang) params.lang = lang;
		const response = await request.get('/', { params });
		const data = await response.json();
		if (pro && lang === 'zz') {
			expect(response.status()).toBe(400);
			expect(data.code).toBe('rest_invalid_param');
			continue;
		}
		expect(response.status()).toBe(200);
		const languages = pro && lang ? [lang] : ['en', 'fr'];
		expect(data.map(post => post.slug).sort()).toEqual(languages.map(code => 'aofprestfixture-' + code));
		for (const post of data) expect(post.aofpProbe).toBe('theme-general-settings/' + value);
	}
});

test('AJAX honors the field fallback switch even in the admin context', async ({ request }) => {
	for (const [extra, expected] of [['', 'Shared'], ['&strict=1', '']]) {
		const response = await request.get('/wp-admin/admin-ajax.php?action=aofp_probe&lang=en' + extra);
		expect(response.status()).toBe(200);
		expect(await response.json()).toEqual(['en', expected]);
	}
});
