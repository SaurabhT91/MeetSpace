# MeetSpace

Meeting-room booking app: Laravel 11 + Passport API (`meetspace/`) and React + Vite + RTK Query client (`MeetSpaceClient/`). Roles: admin, owner, consumer. Public, pinned repo, branch `master`.

## Run and test
- PHP and Node aren't installed locally; use Docker (wrap in `sg docker -c "..."`):
  - Tests: `docker run --rm -u $(id -u):$(id -g) -e APP_KEY=base64:$(head -c32 /dev/urandom | base64) -v $PWD/meetspace:/app -w /app php:8.3-cli php artisan test`
  - MySQL needs `docker-php-ext-install pdo_mysql` inside the php image.
  - Client: `node:20` image, `npm ci && npm run build`.
- `composer.lock` needs PHP ≤ 8.3. Passport keys: `php artisan passport:keys` once (gitignored).
- Tests default to in-memory SQLite (`phpunit.xml`); DB_* env vars override that.
- CI: migrate + seed and the full suite on MySQL 8, plus the client build. Lint isn't enforced (45 existing errors).

## Conventions
- The acting user always comes from the access token, never from the request body.
- Role checks use the `user_type:<role>` middleware (`app/Http/Middleware/EnsureUserType.php`).
- Registration is invite-only; the role comes from the invite; tokens are stored as SHA-256 hashes.
- Seeder accounts: admin@/owner@/consumer@example.com, password `password`. Never put real emails or passwords in seeders.
- Commits: no Claude co-author lines.

## Status (2026-12-12)
35 tests passing on SQLite and MySQL. Fixed: booking 500s, clash detection with a row lock, public user list, self-registration as admin or owner.

## Next
- [ ] Implement removeCampus / removeRoom (endpoints are empty)
- [ ] Manage Campus page uses an undefined hook (`useAvailabilityAndTimeManagerMutation`) and crashes
- [ ] `showOwnerCampusAndRoomsAPI.js` hardcodes localhost:8000; use `VITE_API_URL`
- [ ] Fix the 45 client lint errors, then enforce lint in CI
- [ ] Docker Compose (API + MySQL + client); screenshots in README
- [ ] RESTful routes instead of POST for everything
