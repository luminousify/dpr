import inertia from '@inertiajs/vite';
import babel from '@rolldown/plugin-babel';
import tailwindcss from '@tailwindcss/vite';
import react, { reactCompilerPreset } from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
	plugins: lazyPlugins(() => [
		laravel({
			input: ['resources/css/app.css', 'resources/js/app.tsx'],
			refresh: true,
			fonts: [
				bunny('Instrument Sans', {
					weights: [400, 500, 600, 700],
				}),
			],
		}),
		inertia(),
		react(),
		babel({
			presets: [reactCompilerPreset()],
		}),
		tailwindcss(),
	]),
	server: {
		watch: {
			ignored: ['**/vendor/**', '**/storage/**'],
		},
	},
	lint: {
		ignorePatterns: [
			'vendor/**',
			'node_modules/**',
			'public/**',
			'bootstrap/ssr/**',
			'resources/js/components/ui/*',
		],
		options: {
			denyWarnings: true,
			typeAware: true,
		},
	},
	fmt: {
		printWidth: 100,
		tabWidth: 4,
		singleQuote: true,
		semi: true,
		singleAttributePerLine: false,
		htmlWhitespaceSensitivity: 'css',
		ignorePatterns: [
			'composer.json',
			'package.json',
			'package-lock.json',
			'public/**',
			'resources/js/components/ui/*',
			'tests/Fixtures/**',
			'*.md',
		],
		sortTailwindcss: {
			functions: ['clsx', 'cn', 'cva'],
			stylesheet: 'resources/css/app.css',
		},
	},
});
