const { defineConfig } = require('@playwright/test');

// Keep WordPress test state inside the ignored test directory.
process.env.STORAGE_STATE_PATH = require('node:path').resolve(__dirname, '../_output/storage/admin.json');

module.exports = defineConfig({
	testDir: __dirname,
	outputDir: '../_output/playwright',
	timeout: 60000,
	workers: 1, // The language preference is stored on the shared admin account.
	use: {
		baseURL: `http://localhost:${process.env.WP_ENV_TESTS_PORT || 8889}`,
		launchOptions: { executablePath: process.env.CHROMIUM_PATH },
		trace: 'retain-on-failure',
		screenshot: 'only-on-failure',
	},
});
