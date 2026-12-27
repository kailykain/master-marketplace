# AGENTS.md

Symfony 8.1 modular monolith (ExpertPro). PHP 8.5, PostgreSQL 18, Twig + Stimulus/Turbo
via AssetMapper + Tailwind 4 (symfonycasts/tailwind-bundle). No Node/Webpack.
Modules: `src/Admin`, `src/Identity`, `src/Site`.

## Search
- Always start codebase exploration with the semantic codebase search tool (LanceDB index).
- Fall back to exact regex/text or file-name search only for specific symbol names or not indexed files.
- Read full files only after locating exact paths through search.


## Execution (critical)

- **Never run host PHP.** All PHP runs in Docker, non-interactive:
  `docker exec mmp_php php <cmd>` · `docker exec mmp_php composer <cmd>` ·
  `docker exec mmp_php php bin/console <cmd>` (fallback wrapper: `./localphp/php.sh <cmd>`).
- Dev site: **https://mastermp.loc/** (host nginx → 127.0.0.1:8001 → container). Don't start
  your own server. Self-signed cert: `curl -k --resolve mastermp.loc:443:127.0.0.1 ...`;
  headless browser: `--host-resolver-rules=MAP mastermp.loc 127.0.0.1`.
- DB: Docker service `postgre18`; password via Docker secret (`DB_PASSWORD_FILE`), never in code.
  `.env` holds defaults only — real secrets go to `.env.local` (git-ignored) or `bin/console secrets:set`.

## Commands

```bash
docker compose up -d                                    # infra
docker exec mmp_php php bin/console cache:clear         # after config/route changes
docker exec mmp_php php bin/console tailwind:build      # after assets/styles/app.css
docker exec mmp_php php bin/phpunit -c phpunit.dist.xml # tests (-c is required)
docker exec mmp_php php-cs-fixer fix --diff             # @Symfony ruleset
docker exec mmp_php phpstan analyse --memory-limit=1G --no-progress  # or: composer phpstan
docker exec mmp_php php bin/console lint:twig templates/
```

Debug before changing code: `bin/console about`, `debug:router`, `debug:container`,
`debug:autowiring`, `var/log/dev.log`, `/_profiler`.

## Conventions

- Symfony best practices: PHP attributes everywhere (`#[Route]`, `#[MapRequestPayload]`,
  `#[Assert\...]`, `#[AsCommand]`...), no YAML/XML routing. Autowire via constructor type-hints;
  `#[Autowire]`/`#[Target]` when needed. Constructor promotion + `readonly` for DTOs.
- Thin controllers: request → one service call → response. No `flush()` in controllers.
- New capabilities via `composer require` + Flex recipes; never hand-edit `config/bundles.php`.
  Before hand-rolling infra (locks, queues, cache, mail), check for a Symfony component.
- Schema changes only via migrations (`make:migration` → `doctrine:migrations:migrate`),
  never `schema:update`. Note: partial unique index on `users` (soft-delete) — use
  `doctrine:schema:validate --skip-sync`.
- Prefer `bin/console make:*` with all args up front + `--no-interaction` (prompts hang shells).
- Frontend: Tailwind 4 through AssetMapper (`@import "tailwindcss"` in `app.css`, config via
  `@theme`, no `tailwind.config.js`). Colors only from `@theme` tokens — no raw hex or
  arbitrary color values. Mobile-first, semantic HTML, one `<h1>` per page, `mx-auto max-w-*`
  container, spacing/typography only from the Tailwind scale. Reusable markup in partials:
  `{% include 'components/card.html.twig' with {...} only %}`. After layout work:
  `lint:twig` + screenshots at 1280×800 and 375×667 (mobile overflow = not done).

## Testing

No tests by default — write them only on explicit request. When requested:
functional → `WebTestCase`, service-level → `KernelTestCase`; test the feature the way its
real consumer calls it. `tests/bootstrap.php` forces `APP_ENV=test`; test DB name gets
`_test` suffix. Maker prompts and interactive commands hang — always non-interactive.