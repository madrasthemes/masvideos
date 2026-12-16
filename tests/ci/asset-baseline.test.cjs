const test = require('node:test');
const assert = require('node:assert/strict');
const { execFileSync, spawnSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

test('asset baseline rejects tracked changes, missing files and new outputs', t => {
    const root = fs.mkdtempSync(path.join(os.tmpdir(), 'masvideos-baseline-'));
    t.after(() => fs.rmSync(root, { recursive: true, force: true }));
    const git = (...args) => execFileSync('git', args, { cwd: root });
    const write = (file, content) => fs.writeFileSync(path.join(root, file), content);
    const check = (status, file) => {
        const script = path.resolve(__dirname, '../../.github/scripts/check-asset-baseline.sh');
        const result = spawnSync('bash', [script], { cwd: root, encoding: 'utf8' });
        assert.equal(result.status, status, result.stderr + result.stdout);
        assert(result.stdout.includes(file), result.stdout);
    };

    git('init', '-q');
    for (const dir of ['assets/js', 'assets/css']) {
        fs.mkdirSync(path.join(root, dir), { recursive: true });
    }
    write('assets/js/main.js', 'original');
    write('assets/css/main.css', 'original');
    write('.gitignore', 'ignored.css\n');
    git('add', '.');
    git('-c', 'user.name=Test', '-c', 'user.email=test@example.test', 'commit', '-qm', 'Fixture');
    write('unrelated.txt', 'outside scope');
    check(0, 'match');
    write('assets/js/main.js', 'modified');
    check(1, 'main.js');
    git('add', 'assets/js/main.js');
    check(1, 'main.js');
    git('restore', '--source=HEAD', '--staged', '--worktree', 'assets/js/main.js');
    fs.unlinkSync(path.join(root, 'assets/css/main.css'));
    check(1, 'main.css');
    git('restore', 'assets/css/main.css');
    write('assets/js/extra.js', 'new');
    check(1, 'extra.js');
    write('assets/css/ignored.css', 'ignored');
    fs.unlinkSync(path.join(root, 'assets/js/extra.js'));
    check(1, 'ignored.css');
});
