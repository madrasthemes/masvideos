#!/usr/bin/env bash
# Run from the repository root after a clean Grunt build.
set -euo pipefail

paths=(assets/js assets/css)
status=0
git diff --exit-code --stat HEAD -- "${paths[@]}" || status=$?
# Include ignored files too. A new generated file needs to ship even if ignored.
extra=$(git ls-files --others -- "${paths[@]}")
if [[ -n "$extra" ]]; then
    printf 'Untracked frontend files:\n%s\n' "$extra"
    status=1
fi

if ((status)); then
    echo 'Frontend assets differ from the committed baseline.'
    echo 'Run npm ci and ./node_modules/.bin/grunt js css, review the outputs and commit intentional changes.'
    exit "$status"
fi
echo 'Rebuilt JavaScript and CSS match the committed baseline.'
