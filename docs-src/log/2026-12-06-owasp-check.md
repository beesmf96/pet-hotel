---
title: First OWASP check
description: The whole codebase checked against the OWASP Top 10:2025 and the LLM Top 10 2026; 13 findings fixed test first, including 54 dependency advisories that had turned CI red.
date: 2026-12-06
pr: 93
plan: ~
---

# First OWASP check

## Asked
Run the first `/owasp-check` (skill added in PR #92), then "go with your
suggestion": fix findings 1–11, add a production guard to the seeders, and
add the breached-password rule.

## Done
Result for all 20 items. Fix and Harden rows were fixed on this branch,
one commit each, with a failing test first where there was behaviour to
test.

| Item | Result | Severity | What |
|---|---|---|---|
| A01 Broken Access Control | Pass | — | Policies on bookings and pets; notifications scoped to the user; owner panel scoped through `getEloquentQuery()` and action `authorize()`; shared props trimmed; `is_admin` not fillable; no server-side HTTP to user URLs |
| A02 Security Misconfiguration | Fixed | Low | Seeders with the password `password` now refuse to run in production (`RefusesProduction`); `.gitignore` covers every `.env.*` except the two templates. CSP still report-only: accepted, see below |
| A03 Supply Chain | Fixed | High | 54 advisories in 16 production packages made CI's Security job fail on every PR. Updated Laravel 13.45, Filament 5.12.4, Symfony 8.2 (Guzzle stays on 7). `bun audit fix` cleared the critical dev-only `cross-spawn`. Actions pinned to commit SHAs |
| A04 Cryptographic Failures | Pass | — | `hashed` cast; signed verification links; HSTS over HTTPS; gitleaks: 255 commits, no leaks |
| A05 Injection | Fixed | Low | Raw SQL binds input, no `v-html`, no SVG uploads. A guest's name, pet name and notes could put a Markdown link or image in the owner's email; now escaped by `MailText::plain()` |
| A06 Insecure Design | Fixed | Medium | Switched-off hotels (`is_active` off) could still be booked, reviewed and queried by slug; a `PetHotel::active()` scope now backs every customer route. `Booking::confirm()` could confirm a booking cancelled after it was loaded; it now re-reads the status under a lock |
| A07 Authentication Failures | Fixed | Medium | Google sign-in linked any account with a matching email, so someone who signed up with another person's address and never confirmed it kept access; unconfirmed accounts are now sent to "Forgot password", and a reset marks the address verified. Customer sessions now end when the password changes elsewhere (`AuthenticateSession`, as the panels had). One shared password rule; in production it also refuses breached passwords |
| A08 Integrity Failures | Pass | — | Email verification route is `signed`; no `unserialize`; no `pull_request_target`; default workflow token is read-only |
| A09 Logging and Alerting | Fixed | Medium | Nothing was logged. `LogAuthEvents` now logs failed and successful sign-ins and resets; password change and Google linking log their own lines. Never a password or token |
| A10 Exceptional Conditions | Fixed | Low | `?city[]=x` crashed search with a 500 and `facilities` took any number of values; search now validates every filter |
| LLM01 Prompt Injection | Pass | — | No skill acts on untrusted text with write access and no human step |
| LLM02 Sensitive Information | Pass | — | Seed data uses `example.com` / `.test`; `settings.local.json` ignored; gitleaks in hook and CI |
| LLM03 Excessive Agency | Fixed | Medium | `.claude/settings.json` gained `deny` (merge, force push, push to main/dev, `--no-verify`, `db:wipe`) and `ask` (hard reset, `migrate:fresh`, `down -v`, root exec, `bun add`) |
| LLM04 Supply Chain | Pass | — | No `.mcp.json`; project skills reviewed in PRs; intake entries cover dependencies added since the rule began |
| LLM05 Data and Model Poisoning | Pass | — | No instruction in `CLAUDE.md`, skills or docs weakens a security rule |
| LLM06 Unbounded Consumption | Pass | — | Search paginates at 15, availability is one month; the facilities cap is under A10 |
| LLM07 Misinformation | Pass | — | `MIN_COVERAGE` only ever raised (95 → 98); no skipped tests |
| LLM08 Hidden Context Exposure | Accepted | Low | The public repo names the Cloud dev URL; see below |
| LLM09 Vector and Embedding | N/A | — | No RAG, vector store or embeddings |
| LLM10 Improper Output Handling | Pass | — | No hook or CI step runs agent output without review |

Audit output after the fixes: `composer audit` none; `bun audit --prod`
none; `bun audit` 5 moderate (dev only); gitleaks no leaks.

## Not done
- **Accepted, CSP report-only.** Switching to enforce waits until the
  report log shows no legitimate source is missing (`config/security.php`).
- **Accepted, the Cloud dev URL in the public docs.** It is reachable from the
  internet anyway, and the docs need it.
- **Accepted, 5 moderate `glob` / `minimatch` advisories.** Dev only, through
  `eslint` and `@vue/test-utils`; the fixes need major versions those do not
  allow yet. They read only our own file patterns.
- These three go in the checklist's Accepted risks table once PR #92 merges.
- **"Include administrators" on the `main` and `dev` branch rules** is still
  off. It is a GitHub setting, left to the user.
- **Lockouts are not logged.** The `throttle` middleware fires no event; a
  429 on an auth route leaves no line.
- **Admin actions in the panels are not logged** (user edits, owner attach).
- Actions pinned to SHAs no longer pick up fixes on their own. An update now
  means resolving the tag again (the tag is in a comment beside each pin).

## Produced
- ADR: none
- Knowledge: none
- Intake: none (Have I Been Pwned is an outside service, not a dependency;
  it runs only in production and fails open)

## Verified
- `composer test` (PHPUnit with pcov, as CI): 588 tests pass, lines 98.99%
  (floor 98)
- `vendor/bin/pint`: one trait-order fix, committed
- `bun run test`: 342 tests pass; `bun run lint`: 0 errors, the same 5
  `vue/require-default-prop` warnings as on `dev`
