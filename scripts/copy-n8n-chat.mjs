/**
 * Downloads the pinned @n8n/chat tarball and copies its browser bundle.
 *
 * The published package already ships a browser build. This script does not
 * rebundle it and does not install the package dependency tree: Vue and the
 * design system are already inside chat.bundle.es.js. Hashed chunk names
 * change between releases, so imports are followed instead of listed by hand.
 */
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const pluginRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const targetDir = path.join(pluginRoot, 'assets', 'vendor', 'n8n-chat');
const importPattern = /(?:import\s*\(|\bfrom\s*)["'](\.[^"']+)["']/g;
const pluginPackage = JSON.parse(fs.readFileSync(path.join(pluginRoot, 'package.json'), 'utf8'));
const version = pluginPackage.dependencies?.['@n8n/chat'];

if (typeof version !== 'string' || version === '' || /^[\^~]/.test(version)) {
	console.error('Pin dependencies["@n8n/chat"] to an exact version, for example 2.5.6.');
	process.exit(1);
}

const tempDir = fs.mkdtempSync(path.join(os.tmpdir(), 'wpwc-n8n-chat-'));

try {
	execFileSync('npm', ['pack', `@n8n/chat@${version}`, '--pack-destination', tempDir], {
		stdio: 'inherit',
	});

	const tarball = fs.readdirSync(tempDir).find((name) => name.endsWith('.tgz'));

	if (!tarball) {
		console.error(`npm pack did not write a tarball for @n8n/chat@${version}.`);
		process.exit(1);
	}

	execFileSync('tar', ['-xzf', path.join(tempDir, tarball), '-C', tempDir]);

	const packageRoot = path.join(tempDir, 'package');
	const distDir = path.join(packageRoot, 'dist');
	const entryName = 'chat.bundle.es.js';
	const entryPath = path.join(distDir, entryName);

	if (!fs.existsSync(entryPath)) {
		console.error(`Missing ${entryName} in ${distDir}`);
		process.exit(1);
	}

	fs.mkdirSync(targetDir, { recursive: true });

	const kept = new Set(['index.php', '.htaccess']);
	const copied = new Set(kept);

	copyFile(distDir, entryPath, entryName, copied);
	copyFile(distDir, path.join(distDir, 'style.css'), 'style.css', copied);
	copyFile(distDir, path.join(packageRoot, 'LICENSE.md'), 'LICENSE.md', copied);

	const pending = [entryName];

	while (pending.length > 0) {
		const fileName = pending.pop();

		if (!fileName.endsWith('.js') && !fileName.endsWith('.mjs')) {
			continue;
		}

		const source = fs.readFileSync(path.join(targetDir, fileName), 'utf8');

		for (const match of source.matchAll(importPattern)) {
			const relativeName = normalizeRelative(match[1]);

			if (relativeName === null || copied.has(relativeName)) {
				continue;
			}

			const fromDist = path.join(distDir, relativeName);

			if (!isInside(distDir, fromDist) || !fs.existsSync(fromDist)) {
				console.error(`Missing imported file ${match[1]} required by ${fileName}`);
				process.exit(1);
			}

			copyFile(distDir, fromDist, relativeName, copied);
			pending.push(relativeName);
		}
	}

	for (const relativeName of listFiles(targetDir)) {
		if (!copied.has(relativeName)) {
			fs.rmSync(path.join(targetDir, relativeName), { force: true });
		}
	}

	const names = [...copied].filter((name) => !kept.has(name)).sort();

	console.log(`@n8n/chat@${version}`);
	console.log(names.join('\n'));
} finally {
	fs.rmSync(tempDir, { recursive: true, force: true });
}

/**
 * Copies one package file into the plugin vendor directory.
 *
 * @param {string} distDir Bundle directory used to reject paths outside it.
 * @param {string} from Absolute source path.
 * @param {string} relativeName Path relative to the vendor directory.
 * @param {Set<string>} copied File names already copied.
 */
function copyFile(distDir, from, relativeName, copied) {
	const destination = path.join(targetDir, relativeName);

	if (!isInside(targetDir, destination)) {
		console.error(`Refusing to write outside the vendor directory: ${relativeName}`);
		process.exit(1);
	}

	if (relativeName !== 'LICENSE.md' && !isInside(distDir, from) && path.basename(from) !== 'LICENSE.md') {
		console.error(`Refusing to copy ${relativeName} from outside the package dist.`);
		process.exit(1);
	}

	fs.mkdirSync(path.dirname(destination), { recursive: true });
	fs.copyFileSync(from, destination);
	copied.add(relativeName);
}

/**
 * Turns a relative ESM specifier into a path under the bundle directory.
 *
 * @param {string} specifier Import specifier.
 * @return {string|null} Relative file name, or null when the specifier is not a local file.
 */
function normalizeRelative(specifier) {
	if (!specifier.startsWith('./')) {
		return null;
	}

	const relativeName = path.normalize(specifier.slice(2));

	if (relativeName.startsWith('..') || path.isAbsolute(relativeName)) {
		return null;
	}

	return relativeName;
}

/**
 * Reports whether a path stays inside a directory.
 *
 * @param {string} parent Directory.
 * @param {string} child Candidate path.
 * @return {boolean} True when child is parent or a path inside it.
 */
function isInside(parent, child) {
	const relative = path.relative(parent, child);

	return relative === '' || (!relative.startsWith('..') && !path.isAbsolute(relative));
}

/**
 * Lists files under a directory using paths relative to that directory.
 *
 * @param {string} directory Directory to walk.
 * @param {string} prefix Path already walked.
 * @return {string[]} Relative file names.
 */
function listFiles(directory, prefix = '') {
	const files = [];

	for (const entry of fs.readdirSync(directory, { withFileTypes: true })) {
		const relativeName = prefix ? `${prefix}/${entry.name}` : entry.name;
		const absolute = path.join(directory, entry.name);

		if (entry.isDirectory()) {
			files.push(...listFiles(absolute, relativeName));
			continue;
		}

		files.push(relativeName);
	}

	return files;
}
