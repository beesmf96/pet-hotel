---
title: OWASP accepted risks recorded
description: The three risks accepted in the first OWASP check now sit in the checklist's Accepted risks table, so the next run does not report them again.
date: 2026-12-08
pr: 96
plan: ~
---

# OWASP accepted risks recorded

## Asked
"yes do 1 for now": the follow-up left open in
`2026-12-06-owasp-check.md`, to put its accepted risks in the checklist.

## Done
Three rows in the "Accepted risks" table of
`.claude/skills/owasp-check/checklist.md`:

- **A02**: CSP report-only
- **LLM08**: Cloud dev URL in the public docs
- **A03**: moderate dev-only `minimatch` / `glob` advisories (4 now, down
  from 5 after PR #94)

Each row says when the risk should be reported again (for example, the CSP
report log reviewed and clean, or an advisory reaching production
dependencies), so an acceptance does not hide a change.

## Not done
- Guzzle 8 and its companions (promises 3, psr7 3, phpseclib 4) are still
  held; they need a manual Google sign-in and photo upload test.
- Lockouts and panel admin actions are still not logged, and "Include
  administrators" on the branch rules is still off.

## Produced
- ADR: none
- Knowledge: none
- Intake: none

## Verified
Docs only; no code changed. The table renders as four columns per row.
