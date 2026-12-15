#!/usr/bin/env node
/**
 * Strict gate for the WordPress Plugin Check results file.
 *
 * wordpress/plugin-check-action writes the output of
 * `wp plugin check --format=json` to plugin-check-results.txt and only reads
 * lines that *start* with "FILE: ". Anything printed to stdout before the
 * first header (for example a wpdb error block, which has no trailing newline)
 * hides that file's results from the action, so its errors never fail the job.
 *
 * This gate reads the same file structurally instead:
 *   - a line is "FILE: <path>" and the next line is that file's JSON array, or
 *   - the whole result is the CLI success line, when nothing was found.
 * WordPress database error blocks (wpdb::print_error() HTML) are reported and
 * then removed from the start of a line before it is parsed. Any other content,
 * a missing or empty file, a header without valid JSON, or an unknown result
 * type makes the gate fail, because the results can no longer be trusted.
 *
 * Exit code: 0 when the results are well formed and contain no ERROR, 1 otherwise.
 *
 * Usage: node .github/scripts/plugin-check-gate.cjs <plugin-check-results.txt>
 */
'use strict';

const fs = require('node:fs');

// Exact markup of wpdb::print_error() when errors are shown.
const WPDB_ERROR = /^<div id="error"><p class="wpdberror">.*?<\/p><\/div>/;
const SUCCESS = /^Success: Checks complete\. No errors found\./;
const TYPES = new Set(['ERROR', 'WARNING']);

/**
 * Parse the results file content.
 *
 * @param {string} content File content.
 * @return {{files: Map<string, object[]>, success: boolean, noise: string[], problems: string[]}}
 */
function parseResults(content) {
	const files = new Map();
	const noise = [];
	const problems = [];
	let success = false;

	const lines = content.split(/\r?\n/);
	for (let i = 0; i < lines.length; i++) {
		const line = stripNoise(lines[i], noise);
		if ('' === line.trim()) {
			continue;
		}

		if (SUCCESS.test(line)) {
			success = true;
			continue;
		}

		if (!line.startsWith('FILE: ')) {
			problems.push(`Line ${i + 1}: unexpected content: ${line.slice(0, 120)}`);
			continue;
		}

		const fileName = line.slice('FILE: '.length).trim();
		if ('' === fileName) {
			problems.push(`Line ${i + 1}: file header without a path.`);
		}
		if (i + 1 >= lines.length) {
			problems.push(`Line ${i + 1}: no results follow "${fileName}".`);
			break;
		}

		i++;
		let results;
		try {
			results = JSON.parse(stripNoise(lines[i], noise));
		} catch (e) {
			problems.push(`Line ${i + 1}: results for "${fileName}" are not valid JSON (${e.message}).`);
			continue;
		}
		if (!Array.isArray(results)) {
			problems.push(`Line ${i + 1}: results for "${fileName}" are not a list.`);
			continue;
		}
		for (const result of results) {
			if (!result || 'object' !== typeof result || !TYPES.has(result.type)) {
				problems.push(`Line ${i + 1}: unknown result type in "${fileName}": ${JSON.stringify(result).slice(0, 120)}`);
			}
		}
		files.set(fileName, (files.get(fileName) || []).concat(results));
	}

	if (!success && 0 === files.size && 0 === problems.length) {
		problems.push('No Plugin Check results were found: neither file results nor the success line.');
	}
	if (success && files.size > 0) {
		problems.push('The results contain both the success line and file results.');
	}

	return { files, success, noise, problems };
}

function stripNoise(line, noise) {
	let match;
	while ((match = WPDB_ERROR.exec(line))) {
		noise.push(match[0]);
		line = line.slice(match[0].length);
	}
	return line;
}

/** GitHub workflow commands need these characters escaped. */
function escapeData(value) {
	return String(value).replace(/%/g, '%25').replace(/\r/g, '%0D').replace(/\n/g, '%0A');
}

function escapeProperty(value) {
	return escapeData(value).replace(/:/g, '%3A').replace(/,/g, '%2C');
}

/**
 * Evaluate a results file and report on the console.
 *
 * @param {string} file Path to plugin-check-results.txt.
 * @param {{log: Function, error: Function}} out Output functions.
 * @return {number} Exit code.
 */
function run(file, out = console) {
	if (!file || !fs.existsSync(file)) {
		out.error(`::error title=Plugin Check gate::Results file not found: ${escapeData(file || '(none)')}`);
		return 1;
	}

	const { files, success, noise, problems } = parseResults(fs.readFileSync(file, 'utf8'));

	for (const block of noise) {
		const text = block.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
		out.log(`::warning title=Plugin Check output contained a database error::${escapeData(text)}`);
	}

	let errors = 0;
	let warnings = 0;
	for (const [fileName, results] of files) {
		for (const result of results) {
			if ('ERROR' === result.type) {
				errors++;
				out.error(
					`::error file=${escapeProperty(fileName)},line=${Number(result.line) || 0},col=${Number(result.column) || 0},title=${escapeProperty(result.code || 'Plugin Check')}::${escapeData(result.message || '')}`
				);
			} else {
				warnings++;
			}
		}
	}

	for (const problem of problems) {
		out.error(`::error title=Plugin Check gate::${escapeData(problem)}`);
	}

	out.log(`Plugin Check gate: ${errors} error(s), ${warnings} warning(s) in ${files.size} file(s)${success ? ', success line present' : ''}; ${noise.length} database error block(s) ignored; ${problems.length} format problem(s).`);

	return errors > 0 || problems.length > 0 ? 1 : 0;
}

module.exports = { parseResults, run };

if (require.main === module) {
	process.exitCode = run(process.argv[2]);
}
