# Research: Tempest + HTMX4 + DaisyUI/Tailwind scaffold conventions

**Ticket:** GitHub issue #6 — "Research Tempest + HTMX4 + DaisyUI/Tailwind conventions" (part of #1)
**Branch:** `research/tempest-htmx-scaffold`
**Date:** 2026-07-31
**Framework version researched:** Tempest v3 (v3.18.0 current upstream); installed via `composer create-project tempest/app`

All claims are cited against the bundled framework docs at `vendor/tempest/framework/docs/` (the framework's own source of truth), the official docs at `tempestphp.com`, and the framework/htmx sources. The repo is a fresh `tempest/app` scaffold — PHP 8.5+, Composer, `tempest` binary, pnpm/Node tooling already installed.

---

## 1. Models & migrations

### Models

- Models are **plain PHP objects with public typed properties**. No interface or base class is required. Relations, validation, etc. are inferred from property types and attributes. (`vendor/tempest/framework/docs/1-essentials/03-database.md` — "Models" section)
- The database component is **experimental / not BC-promised**. (`03-database.md` — warning banner)
- Relations are inferred from types: a typed object property = `BelongsTo`, an `/** @var \App\X[] */` array docblock = `HasMany`. Docblock relation types **must be fully qualified** (reflection restriction). (`03-database.md` — "Model relations")
- Explicit relation attributes exist when conventions don't line up: `#[HasMany]`, `#[HasOne]`, `#[BelongsTo]`, `#[HasOneThrough]`, `#[HasManyThrough]`, `#[BelongsToMany]`. (`03-database.md` — "Relation attributes" … "Belongs to many")
- Table names: default = pluralized snake_case of the class basename (`Book` → `books`). Override per-model with `#[Table('name')]`, or globally via a `NamingStrategy` on the database config (`PluralizedSnakeCaseStrategy` is default). (`03-database.md` — "Table names")
- Primary keys: auto-increment int by default; UUIDs via `#[Uuid] public PrimaryKey $uuid` (auto-generates UUID v7). `#[Uuid]` cannot be combined with the `IsDatabaseModel` trait. (`03-database.md` — "Using UUIDs as primary keys")
- Two data access styles:
  1. **Plain models + query builder**: `query(Book::class)->select()->with('chapters','author')->where('id', $id)->first()`; insert via `query(Book::class)->insert($book)->execute()`. (`03-database.md` — "Models and query builders")
  2. **Active record** via the `IsDatabaseModel` trait: `Book::create(...)`, `Book::select()->all()`, `$book->delete()`, relation-scoped `$author->query('books')`. (`03-database.md` — "The `IsDatabaseModel` trait")
- Useful per-property attributes: `#[HasLength]` (validation), `#[Hashed]` (needs `SIGNING_KEY`), `#[Encrypted]` (needs `SIGNING_KEY`), `#[Virtual]` (not persisted), `#[Hidden]` (excluded from SELECT/serialization), `#[SerializeAs]` for DTO-in-JSON-column. (`03-database.md`)

### Migrations

- Migrations are discovered automatically; classes implement `MigratesUp` (`MigratesDown` for rollback — opt-in) or plain `.sql` files. Classes carry a `public string $name` used for ordering. (`03-database.md` — "Migrations")
- `make:migration` prefixes generated file names with a sortable identifier — default `DatePrefixStrategy` (`Y-m-d`), or `Uuidv7PrefixStrategy`; both swappable via config. (`03-database.md` — "Migration prefixes")
- Schema is built with query statements, e.g. `new CreateTableStatement('books')->primary()->text('title')->belongsTo('books.author_id', 'authors.id')`. SQL dialect is handled by Tempest for class-based migrations. (`03-database.md` — "Writing migrations")
- Commands: `./tempest migrate:up`, `migrate:fresh` (drops + reruns), `migrate:down`, `migrate:validate` (integrity check against a hash), `migrate:rehash`. (`03-database.md` — "Applying migrations" / "Validating migrations")
- **Seeders**: implement `Tempest\Database\DatabaseSeeder`; run via `./tempest database:seed` or `migrate:fresh --seed` (with `--all` / `--seeder=...` for multi-seeder). (`03-database.md` — "Database seeders")

### Database config

- Default connection is **local SQLite** at `.tempest/database.sqlite` — zero config to start. (`03-database.md` — "Connecting to a database")
- Override with a `*.config.php` file returning `SQLiteConfig` / `MysqlConfig` / `PostgresConfig` (env-driven). Multiple DBs supported via `tag`. (`03-database.md`)

### The `php tempest make:` commands (verified live on this repo)

| Command | Purpose | Source |
|---|---|---|
| `make:model` | New model class | `vendor/tempest/framework/packages/database/src/Commands/MakeModelCommand.php` |
| `make:migration` | New migration (types: object/up/raw; `-t` table, `-a` alter, `-y` non-interactive) | `.../MakeMigrationCommand.php` |
| `make:controller` | New controller with a route | `vendor/tempest/framework/packages/router/src/Commands/MakeControllerCommand.php` |
| `make:view` | New `.view.php` file | `vendor/tempest/framework/packages/view/src/Commands/MakeViewCommand.php` |
| `make:request` / `make:response` | Request / Response classes | `vendor/tempest/framework/packages/http/src/Commands/` |
| `make:command` / `make:generator-command` | Console commands | `vendor/tempest/framework/packages/console/src/Commands/` |
| `make:middleware` / `make:config` / `make:initializer` / `make:discovery` | Framework plumbing | `vendor/tempest/framework/packages/{console,container,discovery}/src/Commands/` |

Full command list is visible via `./tempest` (or `./tempest make:model --help`). AGENTS.md note: "Use `php tempest make:` commands to create framework-specific classes." All `make:*` commands have aliases (`model:make`, `create:model`, `migration:make`, `controller:make`, etc.) and are interactive unless `-y` is passed.

---

## 2. Controllers & views

### Controllers / routing

- Routes are **attributes on controller methods**, discovered automatically — no route file, no registration. One attribute per HTTP verb: `#[Get]`, `#[Post]`, `#[Query]` (GET body), `#[Delete]`, `#[Put]`, `#[Patch]`, etc. (`vendor/tempest/framework/docs/1-essentials/01-routing.md` — "Overview")
- Route params: `{id}` segments map to method args; optional via `{?id}`; regex constraints `{id:\d+}`. (`01-routing.md` — "Route parameters")
- **Route binding**: type-hint a model and Tempest resolves it — `show(Book $book)`. Models use the `Bindable` interface (`resolve(string $input): ?static`) for custom binding, e.g. slug/name lookups. Backed enums bind too. (`01-routing.md` — "Route binding" / "Backed enum binding")
- Generate URIs with the `uri(Controller::class, ...)` / `uri([Controller::class, 'method'], ...)` function; match current route with `is_current_uri(...)`. (`01-routing.md` — "Generating URIs")
- Requests: idiomatic **request classes** (implement `Tempest\Http\Request`, use `IsRequest` trait) with public typed properties + validation attributes; auto-validated. (`01-routing.md` — "Accessing request data")
- Responses: return a `View`, `Tempest\Http\Response`, built-ins (`Ok`, `Created`, `Redirect`, `Back`, `NotFound`, …), or custom response classes. (`01-routing.md` — "Responses")
- CSRF: built-in `PreventCrossSiteRequestsMiddleware` uses `Sec-Fetch-Site`/`Sec-Fetch-Mode` headers instead of tokens (all modern browsers). `x-csrf-token` and `x-form` components exist for form posting. (`01-routing.md` — "Cross-site request forgery protection"; `02-views.md` — built-in components)
- Class-level decorators: `#[Prefix('/api')]`, `#[Stateless]`, `#[WithMiddleware]`, `#[WithoutMiddleware]`. (`01-routing.md` — "Route decorators")

### Views / templating

- Tempest ships its own engine, **Tempest View**: an HTML superset. Escaping with `{{ $var }}`, raw with `{!! $var !!}`, control flow via `:if` / `:elseif` / `:else` / `:foreach` / `:forelse` / `:isset` expression attributes, boolean attributes follow HTML spec. (`vendor/tempest/framework/docs/1-essentials/02-views.md` — "Templating syntax")
- **View components** = files starting with `x-` (`x-base.view.php`), auto-discovered. Components use `<x-slot />` outlets, named slots (`<x-slot name="styles" />`), default slot content, dynamic slots (`$slots`), and `:apply="$attributes->..."` for attribute spread. No class inheritance between views — composition via components. (`02-views.md` — "View components")
- Components: always use `kebab-case` attribute names (idiomatic) — they map to `$camelCase` variables. (`02-views.md` — "Attributes in components")
- Fallthrough attributes: `class`/`style`/`id` passed to a component auto-apply to its root node. (`02-views.md` — "Fallthrough attributes")
- Render a view from a controller: `return view('path/to/file.view.php', ...data)` or a dedicated **view object** class implementing `Tempest\View\View` + `IsView` (better static analysis). (`02-views.md` — "Rendering views")
- View paths may be relative (`./home.view.php`) or absolute; view files must live in a PSR-4-discoverable directory (e.g. `app/` via `App\`). A separate `views/` dir can be added with a PSR-4 namespace in composer.json. (`02-views.md` — "View paths" / "Separate view directories")
- **Built-in view components** available out of the box: `x-base`, `x-form`, `x-input`, `x-submit`, `x-csrf-token`, `x-icon` (Iconify), `x-markdown`, `x-vite-tags`. Publish/customize them with `./tempest install view-components`; local `x-*` files override vendor ones. (`02-views.md` — "Built-in components")
- View processors (`Tempest\View\ViewProcessor`) inject shared data into views. (`02-views.md` — "Pre-processing views")

### IMPORTANT gotcha — the default `x-base` uses the Tailwind CDN

The bundled `x-base` component ships with `<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4">` for quick prototyping — **not** the Vite bundle. (`vendor/tempest/framework/packages/view/src/Components/x-base.view.php:17`) The current scaffold's `app/home.view.php` renders `<x-base>` and therefore loads Tailwind from the CDN today. A scaffold that wants the Vite-compiled Tailwind+DaisyUI pipeline must **publish its own `app/x-base.view.php`** (via `./tempest install view-components`, or by hand) that includes `<x-vite-tags />` instead.

---

## 3. Tailwind CSS + DaisyUI wiring

### The repo is ALREADY configured for Tailwind + DaisyUI

- `package.json` devDeps: `tailwindcss ^4.3.3`, `@tailwindcss/vite ^4.3.3`, `daisyui ^5.7.4`, `vite ^8.1.5`, `vite-plugin-tempest ^2.13.0`; scripts `dev` = `vite`, `build` = `vite build`. (`/home/andryg/Projects/Orbit/package.json`)
- `vite.config.ts` already registers `tailwindcss()` and `tempest()` (the `vite-plugin-tempest`). (`/home/andryg/Projects/Orbit/vite.config.ts`)
- `app/main.entrypoint.css` already contains `@import "tailwindcss"; @plugin "daisyui";` — this is the **Tailwind v4 + DaisyUI 5** wiring (DaisyUI 5 is a Tailwind plugin, not a config import). (`/home/andryg/Projects/Orbit/app/main.entrypoint.css`)
- `node_modules/` and `pnpm-lock.yaml` exist; the install was made with pnpm. `.gitignore` already covers `node_modules/`, `public/build/`, `vite-tempest`, `.env`. (`/home/andryg/Projects/Orbit/.gitignore`)
- This matches the documented scaffold: `php tempest install vite --tailwind` creates `main.entrypoint.ts` + `main.entrypoint.css`, discovered automatically. (`vendor/tempest/framework/docs/0-getting-started/02-installation.md` — "Scaffolding front-end assets")

### How assets are served

- **Entrypoints**: any `*.entrypoint.{ts,css,js}` file is auto-discovered — no config needed. (`vendor/tempest/framework/docs/2-features/02-asset-bundling.md` — "Entrypoints")
- Include them with `<x-vite-tags />` (default, injects all discovered entrypoints) or `<x-vite-tags entrypoint="src/main.ts" />` (single). (`02-views.md` — "x-vite-tags"; `02-asset-bundling.md` — "Quick start")
- Dev: `npm run dev` (i.e. `pnpm dev`) starts Vite; Tempest proxies tag resolution to the dev server on-the-fly. (`02-asset-bundling.md` — "Running the development server")
- Prod: `npm run build` bundles to `public/build` + `manifest.json`; `public/` is the webroot (entry `public/index.php`), and static files there are served directly. (`02-asset-bundling.md` — "Building for production"; `/home/andryg/Projects/Orbit/public/.htaccess`)
- `.gitignore` already ignores `public/build/`. (`/home/andryg/Projects/Orbit/.gitignore`)
- Optional SRI via `vite-plugin-manifest-sri`. (`02-asset-bundling.md` — "Subresource integrity")

### DaisyUI specifics

- DaisyUI 5 + Tailwind v4: registered as a CSS plugin via `@plugin "daisyui"` in the entrypoint CSS — already done in this repo. No tailwind.config.js needed (v4 is CSS-first config via `@theme`). DaisyUI themes can be set with `@plugin "daisyui" { themes: ... }` and toggled via `data-theme` on `<html>`.

---

## 4. HTMX4 (and Alpine.js)

- **Tempest has NO built-in HTMX integration** — grep of the entire installed framework (`vendor/tempest`) for `htmx` returns zero matches. There is no `tempest/htmx` package, no `hx-*` view components, no server-side helper. HTMX is plain front-end: install the JS asset and decorate views with `hx-*` attributes (which Tempest View passes through untouched, since it's an HTML superset).
- **Serving approach — two established options:**
  1. **Bundle via Vite entrypoint**: add `htmx.org` to `package.json`, `import 'htmx.org'` in `app/main.entrypoint.ts`. It flows through the existing `<x-vite-tags />` pipeline, versioned + fingerprinted in `public/build` in production. This matches how the scaffold already handles Tailwind and fits the repo's pnpm setup.
  2. **CDN script tag** in the base view (what the built-in `x-base` already does for Tailwind). Simplest, but bypasses the existing build pipeline and adds an external dependency at runtime.
- **HTMX4 status** (as of July 2026): htmx 4.0 is in beta — `v4.0.0-beta5` released 2026-06-26, GA targeted mid-summer 2026; htmx 2.x remains `latest` until then and is supported "in perpetuity". The 4.0 rewrite ("The fetch()ening") swaps XHR for `fetch()`, makes attribute inheritance explicit, adds streaming/SSE + morphing in core. (https://github.com/bigskysoftware/htmx/releases; https://htmx.org/essays/the-fetchening/) Plan for a `4.0.0-beta` pin or the upcoming stable `4.0.0`, with the `htmx-2-compat.js` shim available for migration. Do **not** assume htmx 2.x APIs are the same once on 4.x (events model changed).
- **Alpine.js pairing is the de-facto community convention** for htmx apps ("Rule of thumb: if it needs data from the server, use htmx; if it's purely visual/interactive, use Alpine.js"). Alpine is a first-class recommendation from the htmx team itself for client-side behavior (htmx explicitly does not aim to be a scripting framework). htmx 4 works with Alpine out of the box; the `alpine-compat` extension (`ext/hx-alpine-compat.js`) addresses Alpine initialization timing during htmx swaps (Alpine must load AFTER the compat script). (https://htmx.org/essays/the-fetchening/; https://four.htmx.org/extensions/hx-alpine-compat; community tutorials)
- **DaisyUI interplay**: DaisyUI's interactive pieces (dropdowns, modals, drawer, collapse, tabs, tooltips) are CSS-attribute driven. Some work purely via CSS/focus (good for htmx-less markup), but JS-driven ones are commonly wired with Alpine (see Alpine's own DaisyUI-aligned patterns). Worth resolving as its own decision once the UI is sketched; no framework-level constraint.

---

## 5. Project structure conventions

- **Tempest imposes no structure** — it scans ("discovery") all code under PSR-4 namespaces. Both `src/` module-per-context and `Controllers/Models/Views` layouts are documented as equally valid. (`vendor/tempest/framework/docs/0-getting-started/02-installation.md` — "Project structure")
- This repo's scaffold uses the flat `app/` layout: `App\` → `app/` in composer.json autoload. (`/home/andryg/Projects/Orbit/composer.json`) Current scaffold contents: `app/HelloCommand.php`, `app/HomeController.php`, `app/home.view.php`, `app/main.entrypoint.ts`, `app/main.entrypoint.css`. (`/home/andryg/Projects/Orbit/app`)
- Discovery auto-registers: controllers (route attributes), console commands (`#[ConsoleCommand]`), view components (`x-*`), configs (`*.config.php`), migrations, middleware, event handlers, schedules. (`02-installation.md` — "About discovery"; `05-discovery.md`)
- Config files: any `*.config.php` returning an object = singleton config (e.g. `app/database.config.php`). (`vendor/tempest/framework/docs/1-essentials/06-configuration.md`)
- **Repo-level context**: AGENTS.md declares this effort as a mobile-first Tempest app with HTMX4 + DaisyUI/Tailwind under Docker; the repo already has `docs/` (agents + ADR conventions, `docs/adr/`), so `docs/research/` here follows the established "research → ADR" pattern (see `docs/agents/domain.md`).

---

## 6. Docker / dev-environment conventions

- **Tempest itself documents NO Docker conventions.** No `Dockerfile`, `docker-compose`, or container guidance exists in the bundled docs (grep of `vendor/tempest/framework/docs` for "docker" returns nothing) nor on the official docs site. This repo also has no Docker config yet (only `public/.htaccess` + built-in PHP server flow). The docs recommend local dev tools (Herd/ServBay/Valet) or PHP's built-in server (`php tempest serve`), but note the deployment page's production requirements as the shape of a container:
  - Requires **PHP 8.4+** (framework requires **8.5+** per install docs) and Composer; Node or Bun for asset bundling. (`vendor/tempest/framework/docs/5-extra-topics/03-deployments.md` — "Prerequisites"; `02-installation.md` — "Prerequisites")
  - `.tempest/` must be **writable by the web server** (it is Tempest's internal cache dir). (`03-deployments.md` — "Initial installation")
  - Production env vars: `SIGNING_KEY`, `ENVIRONMENT=production`, `BASE_URI`, `INTERNAL_CACHES=true`, `DISCOVERY_CACHE=true`, optional `PHP_EXECUTABLE_PATH`. (`03-deployments.md` — "Initial installation")
  - Deploy steps that map to container `entrypoint`/CI: `composer install --no-dev`, `tempest cache:clear --force --internal --all`, `tempest discovery:generate`, `tempest migrate:up --force`, `npm/pnpm run build`. (`03-deployments.md` — "Deployment scripts")
- Implication for the Orbit Docker setup: nothing canonical exists, so the build gets to define it. A sensible two-service setup follows Tempest's PHP 8.5 requirement + the pnpm/Vite asset pipeline (dev: `tempest serve` or a web server + `pnpm dev`; prod: `pnpm build` output in `public/build`). `.env` in the container needs `SIGNING_KEY`, `ENVIRONMENT`, `BASE_URI`.

---

## 7. Setup checklist (for the future scaffolding session)

Starting state: fresh `tempest/app` scaffold on branch `research/tempest-htmx-scaffold`; `composer` + `tempest` binary + `pnpm`/`node_modules` + `package.json`/`vite.config.ts` already present.

1. **Switch to the working branch** (e.g. `git checkout main && git checkout -b build/app-scaffold` or similar per the wayfinding map).
2. **Publish a local base view** so Tailwind/DaisyUI come from the Vite pipeline, not the CDN:
   - `./tempest install view-components` and pick `x-base` (or hand-write `app/x-base.view.php`), replacing the CDN script with `<x-vite-tags />` in `<head>`.
   - Give it the mobile-first shell: viewport meta (already in vendor `x-base`), DaisyUI `data-theme`, slots for `<head>`/scripts.
3. **Confirm Tailwind/DaisyUI toolchain** (already wired — just verify):
   - `package.json` has `tailwindcss`, `@tailwindcss/vite`, `daisyui`, `vite`, `vite-plugin-tempest`; `vite.config.ts` registers `tailwindcss()` + `tempest()`; `app/main.entrypoint.css` has `@import "tailwindcss"; @plugin "daisyui";`.
   - Run `pnpm dev` (Vite) + `php tempest serve` to smoke-test.
4. **Add HTMX4**:
   - `pnpm add htmx.org` (pin the 4.0 stable/beta that is current at scaffold time) and `import 'htmx.org'` in `app/main.entrypoint.ts` so it flows through `<x-vite-tags />`.
   - Add **Alpine.js** (`pnpm add alpinejs`, import it after htmx) for client-side interactions; consider the `alpine-compat` extension if swap-timing issues appear. Resolve the DaisyUI-interaction wiring (dropdowns/modals) as part of the base shell.
5. **Models & DB**:
   - `php tempest make:model Person` (or per module) — SQLite default needs zero config to start; add `app/database.config.php` when moving to Postgres in Docker.
   - `php tempest make:migration create_people_table` (accept the object migration stub; `-y` for non-interactive).
   - `./tempest migrate:up` to apply; `./tempest make:request`, `make:controller`, `make:view` per resource.
6. **Routes/controllers**: write `#[Get('/')]`-style attribute routes; return `view('...view.php', ...)` or dedicated View objects; use `uri(Controller::class, ...)` in templates (works fine with htmx `hx-get`/`hx-post` since Tempest View passes `hx-*` attributes through unchanged).
7. **Docker (define it — no canonical Tempest convention)**:
   - Web/PHP service: PHP **8.5** image, composer deps, `.tempest` writable, `tempest discovery:generate` + `tempest migrate:up` on start.
   - Node build step (or dev service): `pnpm install` + `pnpm build` → `public/build` (gitignored), or `pnpm dev` in dev.
   - DB service if not SQLite (Postgres) with `app/database.config.php` + `.env` (`SIGNING_KEY`, `ENVIRONMENT`, `BASE_URI`).
8. **QA**: run `composer qa` (fmt, lint, analyse, test) per AGENTS.md before merging.

---

## Sources

- Bundled framework docs: `vendor/tempest/framework/docs/` (installation, routing, views, database, console commands, configuration, asset bundling, deployments)
- `make:` command implementations: `vendor/tempest/framework/packages/*/src/Commands/Make*Command.php`
- Built-in components: `vendor/tempest/framework/packages/view/src/Components/x-base.view.php`, `.../packages/vite/src/x-vite-tags.view.php`
- Repo config: `package.json`, `vite.config.ts`, `app/main.entrypoint.css`, `app/main.entrypoint.ts`, `composer.json`, `.gitignore`, `public/.htaccess`, `public/index.php`
- Official docs: https://tempestphp.com/docs (v3.x, current v3.18.0)
- htmx 4.0 status: https://github.com/bigskysoftware/htmx/releases (v4.0.0-beta5, 2026-06-26); https://htmx.org/essays/the-fetchening/; https://four.htmx.org/extensions/hx-alpine-compat
