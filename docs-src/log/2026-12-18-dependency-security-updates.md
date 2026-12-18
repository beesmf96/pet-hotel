---
title: Dependency security updates (December)
description: Patch and minor updates that clear the advisories composer audit started reporting after December 9.
date: 2026-12-18
pr: 99
plan: ~
---

# Dependency security updates (December)

## Asked
CI's dependency audit started failing on every PR to `dev` (first seen on a
docs-only PR): `composer audit` reported 41 advisories in 10 packages, none
introduced by that PR. Update the affected packages so the audit passes again.

## Done
- PHP only, all within their current major: `laravel/framework` 13.48.0,
  `guzzlehttp/guzzle` 7.19.1 and `guzzlehttp/psr7` 2.13.8, `nette/php-generator`
  4.2.5, and the Symfony 8.2 components to 8.2.1/8.2.2 (`http-foundation`,
  `http-kernel`, `mime`, `mailer`, `routing`, `html-sanitizer`,
  `error-handler` and their siblings). Composer also took patch/minor
  releases of `monolog`, `carbon`, `league/commonmark` and `laravel/prompts`
  that the new framework version allowed. Only `composer.lock` changed.
- The highest-severity items were in Symfony `http-foundation`, `http-kernel`,
  `mime` and `html-sanitizer`, and in Guzzle.

## Not done
- **Guzzle 8, guzzlehttp/promises 3, psr7 3 and phpseclib 4 stay held**, as in
  the October and December 7 updates: the Guzzle advisory is fixed in 7.19.1,
  so the hold did not need to move. Socialite stays at 5.30.
- **JS dependencies** untouched; `bun audit` was not failing.

## Produced
- ADR: none
- Knowledge: none
- Intake: none (no new dependency)

## Verified
- `composer audit`: no advisories (41 before).
- `composer test`: 588 passed. `vendor/bin/pint --test`: pass.
- Not checked: a real Google login, a real bucket upload, and real mail
  delivery through the updated `symfony/mailer`.
