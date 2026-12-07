---
title: Minor dependency updates (December)
description: Patch and minor updates for PHP and JS packages after the OWASP check; majors stay for their own PR.
date: 2026-12-07
pr: 94
plan: ~
---

# Minor dependency updates (December)

## Asked
After the OWASP check found many packages behind, update the minor and patch
releases first, in their own PR, and the majors later.

## Done
- PHP: `inertiajs/inertia-laravel` 3.8, `laravel/sanctum` 4.5,
  `laravel/tinker` 3.2, `laravel/pail` 1.3, `laravel/pint`, `laravel/pao`,
  `nunomaduro/collision`, Filament 5.12.5, PHPUnit 12.5.47, `aws/aws-sdk-php`
  3.412 and other dependencies within their major. Filament's published
  assets refreshed with it.
- JS: `vue` 3.5.47, `@inertiajs/vue3` 3.11, `vite` 8.4, `tailwindcss` and
  `@tailwindcss/vite` 4.3.5, `@vitejs/plugin-vue` 6.1, `eslint` 10.16,
  `eslint-plugin-vue`, `prettier` 3.10, `@vue/test-utils` 2.6,
  `laravel-vite-plugin`. `bun update` raised the floors in `package.json`.

## Not done
- **Guzzle, its promises and psr7, and phpseclib stay on their majors**, held
  with `--with` as in the October update. Socialite therefore stays at 5.30.
- **Majors:** PHPUnit 13, Vitest 5 with `@vitest/coverage-v8` 5, jsdom 31,
  concurrently 10. A separate PR.
- **Pinned on purpose:** `@playwright/test` 1.64 and the Bricolage font 5.3.0.
- **4 moderate dev-only advisories** (`glob`, `minimatch` through `eslint` and
  `js-beautify`) remain; the fixes need majors those do not allow.

## Produced
- ADR: none
- Knowledge: none
- Intake: none

## Verified
- `composer test`: 588 passed. `composer audit`: no advisories.
- `bun run test`: 342 passed. `bun run lint`: 0 errors, the same 5 old
  warnings. `bun run build`: pass. `bun audit --prod`: no vulnerabilities.
- `bun run design:capture`: 8 passed, so customer pages load on the new Vue
  and Inertia.
- Not checked: a real Google login and a real bucket upload.
