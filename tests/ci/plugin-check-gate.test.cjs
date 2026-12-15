// Tests for .github/scripts/plugin-check-gate.cjs. No dependencies.
// Run with: node --test tests/ci/plugin-check-gate.test.cjs
//
// Fixtures in tests/ci/fixtures are unmodified plugin-check-results.txt
// artifacts from CI: 1.3.6 (no errors) and 79de242 (five errors hidden by a
// wpdb error block printed before the first "FILE: " header).
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { run } = require('../../.github/scripts/plugin-check-gate.cjs');

const fixtures = path.join(__dirname, 'fixtures');
const DB_ERROR = '<div id="error"><p class="wpdberror"><strong>WordPress database error:</strong> [Table &#039;wordpress.wp_pc_masvideos_attribute_taxonomies&#039; doesn&#039;t exist]<br /><code>SELECT * FROM wp_pc_masvideos_attribute_taxonomies WHERE attribute_name != &#039;&#039; ORDER BY attribute_name ASC;</code></p></div>';
const ERROR_ROW = { line: 3, column: 1, type: 'ERROR', code: 'X.Error', message: 'Bad' };
const WARNING_ROW = { line: 4, column: 1, type: 'WARNING', code: 'X.Warning', message: 'FILE: looks like a header' };

function gate(file) {
	const lines = [];
	const code = run(file, { log: (l) => lines.push(l), error: (l) => lines.push(l) });
	return { code, output: lines.join('\n') };
}

function gateContent(content) {
	const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'pc-gate-'));
	const file = path.join(dir, 'plugin-check-results.txt');
	fs.writeFileSync(file, content);
	try {
		return gate(file);
	} finally {
		fs.rmSync(dir, { recursive: true, force: true });
	}
}

test('passes the 1.3.6 artifact: success line behind a database error block', () => {
	const { code, output } = gate(path.join(fixtures, 'ci-1.3.6-no-errors.txt'));
	assert.equal(code, 0);
	assert.match(output, /0 error\(s\)/);
	assert.match(output, /1 database error block\(s\) ignored/);
});

test('fails the 79de242 artifact: five errors in the first, prefixed file block', () => {
	const { code, output } = gate(path.join(fixtures, 'ci-79de242-five-errors.txt'));
	assert.equal(code, 1);
	assert.match(output, /5 error\(s\)/);
	assert.equal((output.match(/::error file=includes\/import\/abstract-masvideos-movie-importer\.php,line=/g) || []).length, 5);
	for (const line of [577, 737, 755, 778]) {
		assert.match(output, new RegExp(`line=${line},`));
	}
});

test('passes a plain success line', () => {
	assert.equal(gateContent('Success: Checks complete. No errors found.\n').code, 0);
});

test('passes warnings only, even when a message looks like a header', () => {
	const { code, output } = gateContent(`FILE: a.php\n${JSON.stringify([WARNING_ROW])}\n`);
	assert.equal(code, 0);
	assert.match(output, /0 error\(s\), 1 warning\(s\)/);
});

test('fails on an error in a later file block', () => {
	const content = `FILE: a.php\n${JSON.stringify([WARNING_ROW])}\nFILE: b.php\n${JSON.stringify([ERROR_ROW])}\n`;
	assert.equal(gateContent(content).code, 1);
});

test('fails on an error behind more than one database error block', () => {
	assert.equal(gateContent(`${DB_ERROR}${DB_ERROR}FILE: a.php\n${JSON.stringify([ERROR_ROW])}\n`).code, 1);
});

test('fails when the results file is missing', () => {
	const { code, output } = gate(path.join(os.tmpdir(), 'pc-gate-does-not-exist.txt'));
	assert.equal(code, 1);
	assert.match(output, /Results file not found/);
});

test('fails on an empty file and on a file with only a database error', () => {
	assert.equal(gateContent('').code, 1);
	assert.equal(gateContent(`${DB_ERROR}\n`).code, 1);
});

test('fails on malformed results', () => {
	const cases = {
		'truncated JSON': `FILE: a.php\n[{"type":"ERROR"\n`,
		'header without results': 'FILE: a.php\n',
		'results that are not a list': 'FILE: a.php\n{"type":"ERROR"}\n',
		'unknown result type': `FILE: a.php\n${JSON.stringify([{ type: 'NOTICE' }])}\n`,
		'unexpected text': 'Fatal error: Allowed memory size exhausted\n',
		'text before a header on the same line': `PHP Warning: x FILE: a.php\n${JSON.stringify([ERROR_ROW])}\n`,
		'success line and results together': `Success: Checks complete. No errors found.\nFILE: a.php\n${JSON.stringify([WARNING_ROW])}\n`,
	};
	for (const [name, content] of Object.entries(cases)) {
		assert.equal(gateContent(content).code, 1, name);
	}
});
