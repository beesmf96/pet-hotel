---
title: OWASP check skill
description: A /owasp-check skill that audits the codebase against the OWASP Top 10:2025 and the OWASP Top 10 for LLM Applications 2026, asks before changing anything, and fixes approved findings test first.
date: 2026-12-06
pr: 92
plan: ~
---

# OWASP check skill

## Asked
"Make some sort of skill of check, based on the concept of OWASP top 10 of
LLM, and top 10 of web, so to minimize the risk."

## Done
- `.claude/skills/owasp-check/checklist.md`: each of the 20 OWASP items
  mapped to the files, patterns and project rules to check, and what counts
  as a finding. Web: OWASP Top 10:2025. LLM: the 2026 edition (published
  2026-08-04), which reorders the list (Excessive Agency is LLM03) and adds
  Hidden Context Exposure as LLM08.
- The app has no LLM feature, so the LLM half checks the AI-assisted dev
  setup: `.claude/settings.json` allow rules, skills, `CLAUDE.md`,
  `docs-src/`, MCP servers, hooks and memory. Each LLM item also says what
  to check if the app gains an LLM feature.
- Accepted risks are recorded with an `owasp-accept:` comment at the line,
  or in a table at the end of the checklist, so later runs do not ask again.
- `.claude/skills/owasp-check/SKILL.md`: branch, find what applies, run
  `composer audit`, `bun audit` and gitleaks, check every item, report all
  20 with group (Fix / Harden / Ask / Pass / N/A) and severity, stop for
  approval, then per finding: failing test, fix, commit; full checks; log
  entry; PR to `dev`. Only runs when the user types `/owasp-check`.

## Not done
- No audit was run. A quick look while writing the checklist suggests where
  the first run will spend time: the wildcard allow rules in
  `.claude/settings.json` (`Bash(git *)`, `Bash(php artisan *)`,
  `Bash(python3 *)`) have no deny list, and the CSP is in report-only mode.
- Not added to CI. The audit needs judgement and stops for approval.

## Produced
- ADR: none
- Knowledge: none
- Intake: none

## Verified
Markdown only; no PHP or JS changed. `bun run lint`: 0 errors, 5 warnings
(`vue/require-default-prop`), the same 5 as on `dev`. `composer test` and
Pint were not run locally (Docker was down); CI runs both on the PR.
