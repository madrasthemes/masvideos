// Parse browser-delivered scripts without executing them. Build inputs in
// assets/esnext and Node tooling are intentionally outside this ES5 contract.
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const acorn = require('acorn');

function checkSyntax(source) {
    acorn.parse(source, { ecmaVersion: 5, sourceType: 'script' });
}

if (require.main === module) {
    const root = 'assets/js';
    const files = fs.readdirSync(root, { recursive: true })
        .filter(file => file.endsWith('.js')).sort();
    assert(files.length, 'No browser scripts found');

    // Check both SCRIPT_DEBUG variants for every block entry point.
    for (const entry of fs.readdirSync('assets/esnext/blocks').filter(f => f.endsWith('.js'))) {
        for (const name of [entry, entry.replace(/\.js$/, '.min.js')]) {
            assert(files.includes(path.join('blocks', name)), 'Missing block bundle ' + name);
        }
    }

    let failures = 0;
    for (const file of files) {
        const filename = path.join(root, file);
        const source = fs.readFileSync(filename, 'utf8');
        try {
            assert(source.trim(), 'Empty script');
            checkSyntax(source);
        } catch (error) {
            console.error(filename + ' failed ES5 validation: ' + error.message);
            failures++;
        }
    }
    console.log('ES5 syntax: ' + (files.length - failures) + '/' + files.length + ' scripts passed');
    if (failures) process.exitCode = 1;
}

module.exports = checkSyntax;
