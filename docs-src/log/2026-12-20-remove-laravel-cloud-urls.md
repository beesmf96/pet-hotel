---
title: Remove old Laravel Cloud addresses
description: Took the shut-down Laravel Cloud dev and prod addresses out of the repo and dropped the LLM08 accepted risk that covered them.
date: 2026-12-20
pr: 100
plan: ~
---

# Remove old Laravel Cloud addresses

## Asked
The weekly OWASP check (2026-12-20) still listed the old dev address in the
deployment checklist. Laravel Cloud is no longer used, so the address goes.

## Done
- Docs: `docs-src/deployment-checklist.md` no longer names the dev URL. It
  says no Cloud environment is running and keeps the branch rule (`dev` tracks
  `dev`, production tracks `main`).
- Plans: `plan-panel-path-routing.md` no longer names the old prod URL.
- OWASP check: removed the LLM08 row ("public repo names the Cloud dev URL")
  from the accepted risks in `.claude/skills/owasp-check/checklist.md`. With
  the URL gone, there is nothing left to accept.

## Not done
- Older log entries still mention "the Cloud dev URL" as history. They do not
  hold the address itself, so they stay as written.
- The rest of the deployment checklist still describes Laravel Cloud. It is a
  runbook for a future deploy, not a live address.

## Produced
- ADR: none
- Knowledge: none
- Intake: none

## Verified
- `grep -rIn "laravel.cloud"` finds no full address left; only the generic
  `*.laravel.cloud` / `https://<bucket>.laravel.cloud` patterns remain.
- Docs and plan text only; no code, so no test run.
