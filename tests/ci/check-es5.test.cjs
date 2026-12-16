const assert = require('node:assert/strict');
const test = require('node:test');
const checkSyntax = require('../../.github/scripts/check-es5.cjs');

test('accepts ES5 and ignores modern syntax inside strings and comments', () => {
    checkSyntax('var label = "x => x"; /* ...rest */ function read() { return label; }');
});

for (const source of [
    'const count = 1;',
    'var fn = x => x;',
    'var copy = { ...props };',
    'var name = user?.name;',
    'import foo from "foo";'
]) {
    test('rejects non-ES5 syntax in ' + source, () => {
        assert.throws(() => checkSyntax(source), SyntaxError);
    });
}
