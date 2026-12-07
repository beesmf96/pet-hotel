---
title: Major test tooling updates (December)
description: PHPUnit 13, Vitest 5, jsdom 31 and concurrently 10; no test or config change was needed.
date: 2026-12-07
pr: 95
plan: ~
---

# Major test tooling updates (December)

## Asked
After PR #94 (minor and patch updates) merged, "yes go": the major updates
held back from it, in their own PR.

## Done
| Package | From | To | Change needed |
|---|---|---|---|
| phpunit/phpunit | 12.5 | 13.5 | None. php-code-coverage 12 → 14 and the `sebastian/*` majors came with it |
| vitest, @vitest/coverage-v8 | 4.1 | 5.1 | None |
| jsdom | 29 | 31 | None |
| concurrently | 9 | 10 | None. Now needs Node 22+ |

All four are dev-only. Nothing that runs in production changed.

## Not done
- **Guzzle 8, guzzlehttp/promises 3, psr7 3, phpseclib 4** are still held,
  as in October. Google sign-in and photo uploads use them and the tests do
  not exercise either for real. Socialite stays at 5.30 because of this.
- **Playwright and the Bricolage font** stay pinned to exact versions.
- **4 moderate `minimatch` advisories** (dev only) are unchanged.

## Produced
- ADR: none
- Knowledge: none
- Intake: none (version upgrades of packages already in use)

## Verified
- `composer test`: 588 tests pass on PHPUnit 13.5.1, no deprecations or
  warnings with `--display-deprecations --display-phpunit-deprecations`
- Coverage as CI runs it (pcov, clover): lines 98.99% (1769/1787), the
  same as before. CI's gate script parses the new clover file
- `vendor/bin/pint --test`: pass
- `bun run test --run --coverage`: 342 tests pass; the coverage table is
  identical to Vitest 4 (lines 97.36%)
- `bun run lint`: 0 errors, the same 5 warnings
- `bun run build`: pass
- `bun audit --prod`: none; `bun audit`: 4 moderate, as before
- `bunx concurrently` with the `composer dev` flags (colours, names,
  `--kill-others`): works
