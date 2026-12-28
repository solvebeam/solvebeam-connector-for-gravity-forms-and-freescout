# SolveBeam Connector for Gravity Forms and FreeScout

Send Gravity Forms entries to FreeScout as conversations, with links back and forth between the entry and the conversation.

## Screenshots

| | |
|---|---|
| ![The entry links to the FreeScout conversation, and can be sent again](.wordpress-org/screenshot-1.png) | ![Choose the mailbox, type, status, assignee and tags per feed](.wordpress-org/screenshot-2.png) |
| ![Map form fields to the FreeScout customer and write the message](.wordpress-org/screenshot-3.png) | ![Show the FreeScout conversation in the entry list](.wordpress-org/screenshot-4.png) |

## How it works

1. A form is submitted and a FreeScout feed of the form matches.
2. The add-on creates a conversation in the chosen FreeScout mailbox (`POST /api/conversations`), with the customer from the mapped fields and the message (`{all_fields}` by default) as the customer thread.
3. The conversation ID and URL are stored as entry meta (`solvebeam_freescout_conversation_id`, `solvebeam_freescout_conversation_url`) and in an entry note.
4. If the feed has tags, the add-on adds them to the conversation (`PUT /api/conversations/{id}/tags`), because the API ignores tags when creating a conversation. This requires the [Tags module](https://freescout.net/module/tags/).
5. If a note user is set, the add-on adds an internal note to the conversation with a link back to the entry (`POST /api/conversations/{id}/threads`).

The entry detail page has a FreeScout meta box with a link to the conversation and a button to send the entry again.

## Setup

1. Install the [API & Webhooks module](https://freescout.net/module/api-webhooks/) in FreeScout and create an API key under Manage » API & Webhooks.
2. Go to Forms » Settings » FreeScout, enter the FreeScout URL and API key, save, and choose the note user.
3. Add a FreeScout feed to a form under Form Settings » FreeScout.

See the [FreeScout API documentation](https://api-docs.freescout.net/).

## Requirements

- PHP 8.3+
- WordPress 6.8+
- Gravity Forms 2.5+
- Composer
- Node.js / npm

## Installation

```sh
composer install
npm install
```

## Development

### Local environment (wp-env)

```sh
npx wp-env start
npx wp-env stop
```

The `.wp-env.json` maps the plugin twice into the WordPress environment:

| Mount path | Source | Purpose |
|---|---|---|
| `wp-content/plugins/solvebeam-connector-for-gravity-forms-and-freescout-dev` | `./` | Live development (including dev files) |
| `wp-content/plugins/solvebeam-connector-for-gravity-forms-and-freescout` | `./build/solvebeam-connector-for-gravity-forms-and-freescout/` | Built WordPress.org version |

This lets you test both the raw source and the production build side-by-side.

### Screenshots

The wordpress.org screenshots in [`.wordpress-org/`](.wordpress-org/) are generated with [Playwright](https://playwright.dev/), see [`scripts/screenshots/`](scripts/screenshots/). They use the build and Gravity Forms from the private `pronamic/gravityforms` repository.

```sh
composer build
npx playwright install chromium
npx wp-env start
npm run screenshots
```

The numbers of the screenshots match the `== Screenshots ==` section in [`readme.txt`](readme.txt), the captions in that section are the titles in the frames.

The screenshots temporarily change the `wp-env` site and restore everything afterwards:

- [`seed.php`](scripts/screenshots/seed.php) adds a support form with a FreeScout feed and fictitious entries, and sets the site name and the plugin settings.
- [`freescout-api.php`](scripts/screenshots/freescout-api.php) answers the requests to `https://freescout.example.com/api/` with fictitious mailboxes, users and conversation IDs. `seed.php` loads it as must-use plugin, so no real FreeScout or API key is needed.
- The other plugins are deactivated, the screenshots are in English.

The raw screenshots are saved in `build/screenshots/`, then framed on a canvas with the plugin icon and the caption into `.wordpress-org/` and optimized. To adjust only the frame, run `npm run screenshots:frame`; no WordPress needed. If `wp-env` runs on another port than 8888, set `WP_BASE_URL`, for example `WP_BASE_URL=http://localhost:8898 npm run screenshots`.

If a run is interrupted, `npm run screenshots:clean` removes the demo data and restores the options. To look at the demo data in the admin, run `npm run screenshots:seed`.

### Build

```sh
composer run build
```

This builds two variants, `composer run build:wordpress-org` and `composer run build:standalone` build only one of them:

| Variant | ZIP | Difference |
|---|---|---|
| WordPress.org | `build/solvebeam-connector-for-gravity-forms-and-freescout.{version}.zip` | Without the `Requires Plugins` and `Domain Path` headers and the `languages/` folder: Gravity Forms is not available on WordPress.org, and translations come from translate.wordpress.org. |
| Standalone | `build/solvebeam-connector-for-gravity-forms-and-freescout-standalone.{version}.zip` | With these headers and the bundled translations. |

The build uses a **two-step rsync** process:

1. Copies the source (respecting `.distignore`) to `build/stage-1/`, then runs `composer install --no-dev` there to get production-only dependencies.
2. Copies `build/stage-1/` (again respecting `.distignore`) to `build/solvebeam-connector-for-gravity-forms-and-freescout/` and `build/solvebeam-connector-for-gravity-forms-and-freescout-standalone/` to strip any remaining dev artifacts, then adjusts the headers (WordPress.org) or generates the `.pot` / `.mo` translation files (standalone) and creates the ZIPs via `wp dist-archive`.

### Translations

Use the existing i18n scripts to keep translation files in sync:

```sh
composer run make-pot
```

After updating the POT/PO files, AI can be useful for filling untranslated strings in a locale file, for example:

```text
Can you translate the untranslated texts in languages/solvebeam-connector-for-gravity-forms-and-freescout-nl_NL.po?
```

### Linting & analysis

```sh
composer run phpcs
composer run phpstan
vendor/bin/rector
```

Optional development tools that may be useful, but are not included by default for now:

#### Psalm

[Psalm](https://github.com/vimeo/psalm/) can be used for static analysis. See the [Psalm documentation](https://psalm.dev/) for setup and usage.

#### Slevomat Coding Standard

[Slevomat Coding Standard](https://github.com/slevomat/coding-standard) can be used for additional PHPCS sniffs.

## Architecture & Conventions

This plugin follows the [SolveBeam Plugin Development Guidelines](https://github.com/solvebeam). Key conventions that may not be immediately obvious:

### Why `psr-4/` instead of `src/`

WordPress plugins typically contain PHP, JavaScript, CSS, and other assets. Using `src/` for only PHP files creates ambiguity about where non-PHP source files belong. The `psr-4/` directory makes the PSR-4 autoload root explicit and prevents accidental mixing of PHP and non-PHP sources.

### Strict typing in every file

Every PHP file must start with `declare(strict_types=1);` — no exceptions.

### Flat namespace architecture

All classes live directly under a single namespace (e.g. `SolveBeam\GravityFormsFreeScout`). No sub-namespaces, no deep folder structure. Everything goes into `psr-4/` directly.

### Minimal visibility surface

- Classes → `final` wherever possible
- Properties → `private readonly` wherever possible
- Methods → `private` wherever possible
- Only expose what *must* be public

### Gravity Forms feed add-on

`psr-4/AddOn.php` extends `GFFeedAddOn` and is registered on `gform_loaded` with `GFAddOn::register()`, so Gravity Forms creates the single instance. `psr-4/Client.php` is a small FreeScout API client on top of the WordPress HTTP API.

### Fully qualified function calls

Always call WordPress and built-in PHP functions with a fully qualified name (FQN), using a leading backslash. In namespaced code, this avoids namespace resolution and makes it clear that the global function is being called.

```php
\add_action( 'init', $this->init( ... ) );
\sprintf( 'Plugin: %s', $name );
```

### First-class callable syntax for hooks

Always use PHP 8.1+ first-class callable syntax for hook callbacks:

```php
// ✅ Correct
\add_action( 'init', $this->init( ... ) );

// ❌ Never use array syntax
\add_action( 'init', [ $this, 'init' ] );
```

### Comments

No redundant or obvious comments. Only add comments where the logic isn't self-evident.

### Distribution cleanliness

The `.distignore` file ensures development-only files (config files, build tooling, node_modules, etc.) are excluded from the production ZIP. A `.gitattributes` with `export-ignore` rules should be used to keep GitHub-generated ZIP archives clean as well.

## Directory Structure

```
solvebeam-connector-for-gravity-forms-and-freescout/
├── solvebeam-connector-for-gravity-forms-and-freescout.php   # Main plugin file (bootstrap)
├── composer.json
├── package.json
├── .wp-env.json
├── .editorconfig
├── .gitattributes
├── .distignore
├── README.md
├── readme.txt
├── CHANGELOG.md
├── phpcs.xml.dist
├── phpstan.neon.dist
├── rector.php
├── psr-4/
│   ├── AddOn.php               # Gravity Forms feed add-on
│   └── Client.php              # FreeScout API client
├── admin/
│   └── meta-box-entry-detail.php
├── images/
│   └── menu-icon.svg
├── scripts/
│   └── screenshots/            # Playwright screenshots for wordpress.org
├── .wordpress-org/             # wordpress.org icon and screenshots
├── languages/
└── vendor/
```

## License

GPL-2.0-or-later
