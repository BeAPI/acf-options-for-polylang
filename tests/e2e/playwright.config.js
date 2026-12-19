const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
	testDir: __dirname,
	outputDir: '../_output/playwright',
	timeout: 60000,
	workers: 1, // The language preference is stored on the shared admin account.
	use: {
		baseURL: 'http://127.0.0.1:8891',
		launchOptions: { executablePath: process.env.CHROMIUM_PATH },
		trace: 'retain-on-failure',
		screenshot: 'only-on-failure',
	},
});
