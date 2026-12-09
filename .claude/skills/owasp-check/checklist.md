# OWASP checklist for Pet Hotel

Two lists, mapped to this codebase:

- **Part A — web app:** OWASP Top 10:2025 (top10.owasp.org/2025).
- **Part B — LLM:** OWASP Top 10 for LLM Applications, 2026 edition
  (published 2026-08-04, genai.owasp.org). The app has no LLM feature today,
  so Part B checks the **AI-assisted development setup**: Claude Code,
  `CLAUDE.md`, `.claude/`, skills, hooks, MCP servers and memory. If the app
  ever calls an LLM (step 2 of SKILL.md finds it), apply Part B to that
  feature too, using the "If the app gains an LLM feature" lines.

When OWASP publishes a new edition, update the item names and numbers here in
their own PR, and say so in that PR's log entry.

Each item lists **where to look** and **what counts as a finding**. An item
with no finding is reported as "pass" with one line of evidence (a file:line
or a command's output). It is not left blank.

The repo is **public** (GitHub Pages serves `main:/docs`). Treat every
committed file, including `CLAUDE.md`, `.claude/` and `docs-src/`, as
readable by anyone.

---

## Part A — Web (OWASP Top 10:2025)

### A01 Broken Access Control (includes SSRF)
Where:
- `routes/web.php`: every route that is not public sits in an `auth` (and
  `verified` where needed) group.
- `app/Policies/` and every controller action that loads a record by id or
  slug: it calls `authorize()` / `Gate`, or scopes the query to
  `$request->user()`.
- Filament: `canAccessPanel()` on `User` (`/admin` → `is_admin`, `/owner` →
  `ownedHotels()->exists()`). Every owner-panel resource and page scopes
  `getEloquentQuery()` or its data to the owner's hotel
  (`ResolvesOwnerHotel`). Check relation managers, actions, widgets and
  bulk actions too, not only the table query.
- Inertia shared props (`HandleInertiaRequests::share()`) and page props:
  no field the viewer should not see (other users' emails, `is_admin`,
  `google_id`, tokens). Check `$hidden` on models that are passed whole.
- Mass assignment: `is_admin`, `password`, `user_id`, `status` and hotel
  ownership are not in `$fillable`, or every write path sets them on purpose.
- Redirects to a user-given URL (`intended`, `redirect`, `return_to`) stay
  on the app's own host.
- SSRF: any server-side HTTP call (`Http::`, Guzzle, `file_get_contents`
  on a URL) uses a fixed host, never one from user input.

Finding: a user can read or change another user's pet, booking, review or
notification; an owner can reach another hotel's data; a customer can reach
a panel; a prop leaks private fields.

### A02 Security Misconfiguration
Where:
- `.env.example` and `docs-src/deployment-checklist.md`: production values
  for `APP_DEBUG=false`, `APP_ENV=production`, `SESSION_SECURE_COOKIE`,
  `SESSION_ENCRYPT`, `SESSION_SAME_SITE`.
- `config/security.php` and `SecurityHeaders`: the CSP mode (report vs
  enforce), `'unsafe-eval'` limited to Filament requests, `img-src` built
  from `config('filesystems.photos')`.
- `config/sanctum.php` stateful domains, `config/cors.php` (if present).
- `docker/` nginx config: no directory listing, no `.env` or `.git` served,
  `public/` is the web root.
- The `s3` disk never sets `visibility` (CLAUDE.md; R2 rejects public ACLs).

Finding: a production default that is unsafe and not covered by the
deployment checklist; a header weaker than the comment beside it claims.

### A03 Software Supply Chain Failures
Where:
- Run `composer audit` and `bun audit`. Report every advisory with its
  package, severity and whether it reaches production or only dev tools.
- Every direct dependency in `composer.json`, `package.json`, the Docker
  images and `.github/workflows/*.yml` has an entry in `docs-src/intake/`.
- GitHub Actions are pinned to a full commit SHA or an exact version tag.
- Lock files (`composer.lock`, `bun.lock`) are committed and match.
- `.githooks/pre-commit` (gitleaks) and the CI gitleaks step still run.

Finding: an advisory reaching production code; a dependency with no intake
entry; an action on a moving tag (`@main`, `@v3` when a SHA is the rule).

### A04 Cryptographic Failures
Where:
- Passwords use Laravel's `hashed` cast or `Hash::make()`; nothing stores or
  logs a plain password or token.
- `APP_KEY` is never committed (gitleaks covers the history).
- Password reset and email verification use Laravel's signed / hashed
  tokens with an expiry (`config/auth.php`).
- HSTS is sent over HTTPS (`SecurityHeaders`).

Finding: a secret, token or personal data stored or sent in clear text, or
compared with `==` instead of `hash_equals()`.

### A05 Injection (includes XSS)
Where:
- `grep -rn "whereRaw\|selectRaw\|orderByRaw\|havingRaw\|DB::raw\|DB::select\|DB::statement" app`:
  every raw fragment binds user input with `?`, never string concatenation
  or interpolation. Sort and column names come from a fixed `match`, never
  straight from the request.
- `grep -rn "v-html" resources/js` (excluding tests) and `{!! ... !!}` in
  Blade: each one renders only trusted, escaped content.
- Filament columns or entries using `->html()` or `HtmlString` on user text
  (hotel descriptions, reviews, pet notes).
- `exec`, `shell_exec`, `proc_open`, `Process::` with any user input.
- Uploads: validated with `image` / `mimes` and a max size; no SVG accepted
  (SVG can carry script); stored under a generated name, not the client's.

Finding: user input reaches SQL, HTML, a shell or a file path unescaped.

### A06 Insecure Design
Where: the business rules an attacker would race or skip.
- Capacity: `Booking::confirm()` checks under a lock on the hotel row; no
  other path sets `status` to confirmed.
- Status changes go through `confirm()` / `cancel()`; a customer cannot set
  a status the flow does not allow (for example confirm their own request).
- A pet can only be booked by its owner, and only once a night.
- Prices are read from the server (`pet_hotel_pricing`), never from the
  request; totals are summed in sen.
- A review is only allowed for the user's own completed booking, once.
- Rate limits: `throttle` on guest auth routes (CLAUDE.md: `5,1`), reviews,
  the CSP report endpoint, and any endpoint that sends email.

Finding: a rule enforced only in the Vue page, not on the server; a race
that lets capacity go below zero; a price or owner taken from the request.

### A07 Authentication Failures
Where:
- Login, register, password reset and Google OAuth controllers.
- Google login: an existing account is linked by email only when Google says
  the email is verified; otherwise it is an account takeover path.
- A null `users.password` is the only OAuth-only signal (CLAUDE.md); no
  random password is written.
- Session is regenerated on login and invalidated on logout; password change
  logs out other sessions or says why not.
- Error messages do not reveal whether an email is registered (login and
  forgot-password give the same answer).
- Password rules (`Password::defaults()`) are set and applied on register,
  reset and change.

Finding: account takeover, user enumeration, a session fixation path, or a
weak password rule on one of the three forms.

### A08 Software or Data Integrity Failures
Where:
- Queued jobs and notifications: no `unserialize()` of user data; job
  payloads carry ids, not whole user-supplied objects.
- Signed routes (`URL::signedRoute`) for any link in an email that changes
  state; `signed` middleware on the receiving route.
- CI: the workflow does not run code from a pull request with write
  secrets (`pull_request_target` with checkout of the PR head).
- The build (`bun run build`) runs only from committed source.

Finding: a state change reachable through an unsigned email link; a
workflow that exposes secrets to forked PRs.

### A09 Security Logging and Alerting Failures
Where:
- Failed logins, lockouts, password resets, admin actions (user edits,
  hotel owner attach/detach) leave a log line or a record.
- Logs never contain passwords, tokens, full card-like data or session ids.
- The CSP report endpoint stores or logs reports somewhere someone reads.
- Failed queue jobs land in `failed_jobs` (booking emails are the only
  notice a customer gets — CLAUDE.md).

Finding: a security event with no trace; a secret or personal data in logs.

### A10 Mishandling of Exceptional Conditions
Where:
- `bootstrap/app.php` `withExceptions()`: production shows a generic error,
  no stack trace or SQL.
- Code that checks access or capacity fails **closed**: on an exception it
  denies, it does not carry on.
- Multi-step writes (booking + availability, confirm + notify) use a
  transaction; a failed step does not leave half a booking.
- `catch` blocks that swallow an exception (`catch (\Throwable) {}`) without
  logging it.
- Missing records give 404, not 500; validation errors never echo raw input
  into HTML.

Finding: an error path that leaks internals, skips a check, or leaves data
inconsistent.

---

## Part B — LLM (OWASP Top 10 for LLM Applications 2026)

Scope today: Claude Code and everything that steers it. Check
`.claude/settings.json`, `.claude/settings.local.json` (gitignored — check
only that it stays ignored), `.claude/skills/`, `.claude/plans/`,
`CLAUDE.md`, `docs-src/` (Claude reads it as instructions), `.mcp.json` if
present, hooks, and `.githooks/`.

### LLM01 Prompt Injection
Where:
- Untrusted text the agent reads while working: hotel descriptions,
  reviews, pet notes and names from the database or seeders; PR and issue
  comments; dependency READMEs and changelogs; fetched web pages; log
  output (Pail, `laravel.log`); screenshots taken by `/design-review`.
- Skills and `CLAUDE.md` never tell the agent to obey instructions found in
  such content, and skills that read it (design-review screenshots, any
  future PR-comment handler) say to treat it as data.

Finding: a skill or workflow that feeds untrusted text to the agent and
then acts on it with write permissions and no human step.

If the app gains an LLM feature: user text is kept apart from instructions;
the model's output cannot trigger a privileged action without a server-side
check.

### LLM02 Sensitive Information Disclosure
Where:
- Committed files the agent writes: `docs-src/log/`, `docs-src/knowledge/`,
  plans, PR bodies, commit messages. None holds a secret, a real person's
  email or phone, a production URL with a token, or a customer's data.
- `docs-src/personas.md` and seeders use clearly fake people and the
  `example.com`-style domains.
- `.gitignore` covers `.env*` (except `.env.example`),
  `.claude/settings.local.json` and `.claude/worktrees/`.
- gitleaks runs in the pre-commit hook and in CI.

Finding: personal or secret data in a committed file or in git history.

### LLM03 Excessive Agency
Where:
- `.claude/settings.json` `permissions.allow`. Check each wildcard for the
  most damaging command it allows, for example:
  - `Bash(git *)` → `git push --force`, `git reset --hard`, pushing to
    `main`, deleting branches.
  - `Bash(gh pr *)` → `gh pr merge` (CLAUDE.md: never merge).
  - `Bash(php artisan *)` → `migrate:fresh`, `db:wipe` against the wrong
    database (CLAUDE.md trap).
  - `Bash(bun add *)` → adding a package with no intake entry.
  - `Bash(python3 *)` → any code at all.
  - `Bash(docker compose *)` → `down -v` (deletes volumes), `exec` as root.
- A matching `permissions.deny` list exists for the worst of these.
- MCP servers and connectors available to the session that can send,
  publish or delete (email, calendar, docs, artifacts): a skill never uses
  them unless the user asked in that run.
- Skills that run without a stop for approval before they change code.
- GitHub: branch protection on `main` and `dev` requires a PR and a passing
  CI, so an agent cannot push straight to them (`gh api
  repos/{owner}/{repo}/branches/{branch}/protection`).

Finding: an allow rule whose worst case is destructive or outward-facing
with no deny rule and no branch protection behind it.

If the app gains an LLM feature: the model gets only the tools it needs,
scoped to the current user, and a human confirms anything that writes.

### LLM04 Supply Chain
Where:
- Packages an agent proposes: the intake entry checks the name exists on
  the registry, the publisher, downloads and age — agents can invent
  package names that an attacker later registers.
- Installed Claude Code plugins, skills and MCP servers: each has a known
  source; project skills in `.claude/skills/` are reviewed in PRs like
  code.
- `.mcp.json` (if present) pins servers to a known package and version.

Finding: a package, plugin or MCP server with no known source or no
intake entry.

### LLM05 Data and Model Poisoning
The agent's "training data" here is its instructions: `CLAUDE.md`,
`.claude/skills/`, `docs-src/` (knowledge, design system, paper trail) and
per-machine memory.
Where:
- Changes to these files go through a PR like code (check `git log` for
  direct pushes to `dev` or `main` touching them).
- No instruction weakens a security rule (for example "skip tests",
  "--no-verify", "SKIP_GITLEAKS=1", "merge it", "ignore the audit").
- Knowledge entries and memory facts that name a file, flag or function
  still match the code (stale facts steer the agent wrong).

Finding: an instruction that lowers a security bar, or a stale fact that
would lead the agent to an unsafe action.

### LLM06 Unbounded Consumption
Where:
- Scheduled or looping agents (`/loop`, `/schedule`, cron triggers) and
  skills that fan out subagents: each has a stop condition and a limit.
- In the app: list and search endpoints are paginated with a capped page
  size; the availability endpoint caps its date range; email-sending
  routes are throttled (overlaps A06).

Finding: a loop or endpoint with no limit.

If the app gains an LLM feature: per-user rate limits and a cap on tokens
per request and per day.

### LLM07 Misinformation
AI-written code that looks right and is not.
Where:
- Tests that assert nothing meaningful, or that were loosened to pass
  (`markTestSkipped`, `->assertTrue(true)`, `it.skip`, `@group` excludes).
- `MIN_COVERAGE` in `.github/workflows/ci.yml` has not gone down.
- Calls to framework methods or config keys that do not exist (Filament 5,
  Livewire 4, Inertia 3 renamed several); spot-check security-relevant ones
  against `vendor/`.
- Log entries claim "verified" with real command output, not a summary.

Finding: a security control whose test does not actually exercise it.

### LLM08 Hidden Context Exposure
The agent's context (`CLAUDE.md`, skills, plans, memory) is the equivalent
of a system prompt, and in this repo most of it is public.
Where:
- `CLAUDE.md`, `.claude/`, `docs-src/`: no credentials, private hostnames,
  internal IPs, admin email addresses or account ids; no detail that only
  helps an attacker (for example an unfixed weakness described step by
  step).
- Per-machine memory (`~/.claude/projects/.../memory/`) holds no secrets.

Finding: anything in the agent's context that should not be public.

### LLM09 Vector and Embedding Weaknesses
The project has no RAG, vector store or embeddings. Report "not
applicable" with the evidence (`grep` for `pgvector`, `embedding`,
`vector` in `composer.json`, `package.json`, migrations). If one appears,
check per-user isolation of stored vectors and what text is embedded.

### LLM10 Improper Output Handling
Where:
- Agent output that is executed or published without a human step: hooks
  that run generated commands, CI steps that run scripts the agent wrote
  without review, skills that publish to the docs site or external services.
- Generated migrations and artisan commands are read before they run
  (CLAUDE.md destructive-command rule).

Finding: agent output that reaches a shell, the database, or a public page
with no review.

If the app gains an LLM feature: model output is escaped like any user
input (no `v-html`), and never built into SQL, a shell command or a URL.

---

## Accepted risks

Risks the user decided to keep. A run does not report these again unless the
reason no longer holds. Code-level acceptances carry an `owasp-accept:`
comment at the line instead (see SKILL.md).

| Item | Risk | Reason | Accepted |
|---|---|---|---|
| A02 | CSP is report-only (`config/security.php`), so it logs violations but blocks nothing | Switching to enforce first needs the report log to show that no legitimate source is missing. Report again once the log has been reviewed and is clean | 2026-12-06 |
| LLM08 | The public repo and docs name the Cloud dev URL | The site is reachable from the internet anyway, and the docs need the URL. Report again if the site starts holding real customer data or loses its login | 2026-12-06 |
| A03 | `bun audit` shows moderate `minimatch` / `glob` advisories (4 as of 2026-12-07) | Dev only, through `eslint` and `@vue/test-utils`; they read only our own file patterns, and the fix needs majors those packages do not allow yet. Report again if one reaches `bun audit --prod`, turns high or critical, or a fix fits the allowed ranges | 2026-12-06 |
