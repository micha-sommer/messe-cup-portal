# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

Registration portal for the annual judo tournaments "Messe-Cup" (older age class) and "EGA-Pokal" (younger age class) run by Erfurter Judo-Club e.V. Clubs register an account, enter their contestants per cup and gender, and receive an invoice (PDF via TCPDF, also sent by email). Symfony 7.4 LTS, PHP >= 8.4, Doctrine ORM 3 with MySQL, Twig with Bootstrap 5. The UI is bilingual (de/en).

## Commands

```bash
docker compose up -d                               # start MySQL
composer install                                   # install deps (vendor/ is gitignored)
symfony server:start                               # or: php -S localhost:8000 -t public
php bin/console doctrine:migrations:migrate        # apply migrations
php bin/console make:migration                     # generate migration after entity changes
php bin/console cache:clear
php bin/console debug:router
php bin/phpunit                                    # tests/ contains only bootstrap.php, no tests exist yet
```

The database is MySQL (migrations in `migrations/` contain MySQL-specific SQL). Start it with `docker compose up -d`, which runs the `database` service from `compose.yaml` on port 3306. `DATABASE_URL` in `.env` matches that container. The Symfony CLI also detects the service and injects `DATABASE_URL` on its own when you run `symfony server:start` / `symfony console`. Put machine-specific overrides in `.env.local` (gitignored). Mail goes through `MAILER_DSN`.

`composer.json` sets `config.platform.php` to 8.4.0, so `composer update` only resolves versions that also run on the production minimum (PHP 8.4). Keep it that way unless the server's PHP version is raised. Stay on the latest Symfony LTS (currently 7.4), not the latest Symfony release. Mappings and routes use PHP attributes only (`doctrine/annotations` was removed), so import `Symfony\Component\Routing\Attribute\Route`, not `Annotation\Route`.

## Architecture

- **User = Registration.** `App\Entity\Registration` is the security user (login by email), and it represents one club. Admins have `ROLE_ADMIN` in `roles`. Admins can impersonate users through `switch_user`.
- **Four contestant entities instead of one.** `EgaFemaleContestant`, `EgaMaleContestant`, `MesseFemaleContestant` and `MesseMaleContestant` are separate entities/tables, each with its own repository, item form type (`*ContestantType`) and collection form type (`*ContestantsListType`). Each is a `OneToMany` from `Registration` with cascade and orphanRemoval. Any change to contestant fields or logic usually has to be made in all four places, plus `ContestantController::copyData`/`getRepo`/`createEntity`, which handle moving a contestant between categories.
- **Weight categories** are hard-coded in two places that must stay in sync: the `*ContestantType` form choices and the per-category lists in `WelcomeController::activeAnonymousWelcome` (public statistics).
- **Birth year choices** are derived from `app.year`: Messe = year-15..year-13, EGA = year-12..year-10 (in the form types).
- **Participant limits**: `LimitService` subtracts the current contestant counts from `app.limit.messe`/`app.limit.ega`. It is exposed to Twig as the `limit_service` global, and `base.html.twig` uses it to show "almost full / full" alerts.
- **Deadlines live in Twig, not in PHP.** `deadline` (end of regular registration) and `endDate` (registration closed) are Twig globals. `base.html.twig` compares them to "now" to show alerts and hide editing. The invoice templates use `deadline` to split contestants into regular and late fees, based on `createdAt`.
- **Fees are hard-coded** in both `templates/invoice/pdf.html.twig` and `templates/invoice/email.html.twig`. These two must stay identical.
- **Access control** is defined explicitly per route regex in `config/packages/security.yaml`, and the catch-all `^/` requires `ROLE_NOBODY`. **Any new route needs a matching `access_control` entry**, or it is unreachable.
- All routes except `/` and `/logout` are prefixed with `/{_locale}`, where `app.supported_locales` = `de|en`. Translations are in `translations/messages+intl-icu.{de,en}.yaml` (ICU format). Keep both languages in sync.
- `app.is_active: false` switches the welcome page to a "waiting" page between editions.

## Yearly edition update

Every new edition requires the same edits (see commits like "adjust dates to 2026 edition"):
- `config/services.yaml`: `app.year`, `app.limit.messe`, `app.limit.ega`, and `app.is_active`
- `config/packages/twig.yaml` globals: `year`, `messe_count`/`ega_count` (edition numbers), `deadline`, `endDate`
- Fees in `templates/invoice/pdf.html.twig` and `templates/invoice/email.html.twig`
