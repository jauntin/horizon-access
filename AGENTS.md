# Horizon Access

Laravel package gate Laravel Horizon dashboard to members of one GitHub team, login via GitHub OAuth (`laravel/socialite`). Consumer apps (`gbli-events/backend`, `basicare-plus/backend`, `platform`, `accident-and-health-microservice`) install from GitHub VCS. README is public integration doc for consumers.

## Request flow

1. Consumer set Horizon `middleware` to `horizon-access` group (config `horizon-access.middleware`). Group = `StartSession` + `RedirectToSocialIfNotAuthenticated`.
2. No GitHub user in session → redirect to `/horizon/auth/redirect` → `GithubController::redirect` (scope `read:org`).
3. `/horizon/auth/callback` store Socialite user in session key `jauntin-github-user`, redirect to `/horizon`.
4. Gate `viewHorizon` (`GateProvider`) fetch team members from GitHub API with user token, cache 1 hour per token, allow when user login in list. Any exception → deny.

Package is off (middleware pass through) until both `HORIZON_ACCESS_GITHUB_CLIENT_ID` and `HORIZON_ACCESS_GITHUB_CLIENT_SECRET` set.

Middleware group name must differ from `horizon`: old default `horizon` conflicted with Horizon > v5.45.0.

## Commands

Run inside app container at `/workspace/horizon-access`:

- `composer test`
- `composer analyze` (Pint check, then PHPStan level 8 via Larastan on `src`)

`composer.lock` and `vendor/` gitignored. "Composer detected issues in your platform" error = `vendor/` built on different PHP. Run `composer update` in container.

## Tests and CI

Tests never hit GitHub. Mock `SocialiteManager`/`GithubProvider`, fake GitHub API with `Http::fake`.

CI (`.github/workflows/main.yml`, GitHub-hosted runners + `shivammathur/setup-php`) run PHPUnit on every PHP × Laravel pair with both `--prefer-lowest` and `--prefer-stable`. Code must work on lowest versions `composer.json` allow. CI run Pint check only, no auto-fix: run `vendor/bin/pint` before push.

Pint (`pint.json`) is formatter. `phpcs.xml` and `.styleci.yml` are legacy, no script or CI use them.
