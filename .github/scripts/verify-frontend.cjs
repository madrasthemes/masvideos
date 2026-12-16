// Run from the repo root in an isolated CI checkout. Never trust prebuilt files.
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const postcss = require('postcss');

function files(directory, pattern) {
    return fs.readdirSync(directory).filter(name => pattern.test(name))
        .map(name => directory + '/' + name);
}

const blocks = files('assets/esnext/blocks', /\.js$/)
    .map(file => file.replace('/esnext/', '/js/'));
const sources = ['assets/js', 'assets/js/admin', 'assets/js/frontend']
    .flatMap(dir => files(dir, /\.js$/)).filter(file => !file.endsWith('.min.js'));
const minified = [...blocks, ...sources].map(file => file.replace(/\.js$/, '.min.js'));
const styles = files('assets/sass', /^[^_].*\.scss$/)
    .map(file => file.replace('/sass/', '/css/').replace(/\.scss$/, '.css'));
// normalize.css is an input. Grunt generates its RTL counterpart.
const rtl = [...styles, 'assets/css/normalize.css'].map(file => file.replace(/\.css$/, '-rtl.css'));
const outputs = [...blocks, ...minified, ...styles, ...rtl];
assert(blocks.length && sources.length && styles.length, 'Missing frontend sources');
assert(outputs.includes('assets/js/frontend/edit-video.min.js'));
assert(outputs.includes('assets/css/masvideos.css'));

// A deleted source must not leave a stale bundle that survives cleanup.
// Only inspect Grunt-managed directories. Third-party subdirectories are inputs.
const managed = [
    ...['assets/js', 'assets/js/admin', 'assets/js/frontend'].flatMap(dir => files(dir, /\.min\.js$/)),
    ...files('assets/js/blocks', /\.js$/),
    ...files('assets/css', /\.css$/).filter(file => file !== 'assets/css/normalize.css')
];
assert.deepEqual(managed.filter(file => !outputs.includes(file)), [],
    'Unexpected generated files. Remove stale outputs or update the build inventory.');

if (process.argv[2] === '--clean') {
    assert.equal(process.env.GITHUB_ACTIONS, 'true', 'Cleanup requires a disposable CI checkout');
    for (const file of outputs) fs.rmSync(file, { force: true });
} else {
    for (const file of outputs) {
        const content = fs.readFileSync(file, 'utf8').trim();
        assert(content, 'Empty output ' + file);
        if (file.endsWith('.js')) {
            new vm.Script(content, { filename: file });
        } else {
            const root = postcss.parse(content, { from: file });
            assert(root.nodes.some(node => node.type === 'rule' || node.type === 'atrule'),
                'No CSS rules in ' + file);
        }
    }
    console.log('Validated ' + outputs.length + ' freshly built assets');
}
