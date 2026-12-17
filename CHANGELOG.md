# Changelog

All notable changes to this project will be documented in this file.

The format is based on Keep a Changelog and this project adheres to Semantic Versioning.

## [3.2.0] - 2026-12-17

### Changed
- **BREAKING:** `php qt install:demo` installs the single-author Web demo by default: the `Web` module from the `DemoWebSingle` template, without signup or comments, with one author and 8 posts, one page of the posts list. `--platform` chooses the demos, separated by a comma (`web`, `api`; default `web`), and `--profile` the authoring profile (`single`, the default, or `multi`): `php qt install:demo --platform=web,api --profile=multi` installs the Web and API demos with signup and comments, as before. An invalid or repeated value stops the command before it changes anything (#195)
- `php qt install:demo` seeds its users, posts and comments through seeders in `shared/Seeders`: each profile in `shared/DemoProfiles` lists the seeding steps it runs, and the seeders call `AuthService`, `PostService` and `CommentService` instead of running `user:create`, `post:create` and `comment:create`. The images are downloaded in one last step, "Downloading images". `DemoCommand::DEFAULT_PASSWORD` moves to `UserSeeder::DEFAULT_PASSWORD` (#195)
- `php qt install:demo` generates the OpenAPI docs of the `Api` module itself when it installs the API demo, so `composer create-project` no longer runs `php qt install:openapi Api`: the default demo has no `Api` module. Each platform in `shared/DemoPlatforms` lists the steps that install its module (#195)
- `shared/config/lang.php` no longer has `url_segment`: quantum/framework 3.2 reads the language of the URL from the `@lang` token of the route. Delete the line from the `lang.php` of your project (#231)
- `shared/config/cors.php` is removed, together with its copy in `tests/_root`: quantum/framework 3.2 ships a default CORS config in its Cors package, which allows every origin, method and header (the requested headers are sent back, so `Authorization` works too). `Access-Control-Allow-Methods` and `Access-Control-Allow-Headers` now go only to preflight requests, and the empty `Access-Control-Allow-Credentials` header is no longer sent. To change the settings, run `php qt config:publish Cors` and edit the copied file (quantum-php/framework#735).
- `shared/config` no longer carries `cache.php`, `captcha.php`, `logging.php`, `mailer.php`, `rate_limit.php`, `session.php`, `view.php` and `view_cache.php`: they only repeated the defaults that quantum/framework 3.2 ships in its packages, which it uses when the application has no file of its own. To change one of them, run `php qt config:publish <Package>` (for example `php qt config:publish Session`) and edit the copied file (#225).
- The project chooses its environment with `APP_ENV`, as quantum/framework 3.2 does, instead of `shared/config/env.php`, which the framework deprecates. The file is removed: without `APP_ENV` a new project runs as `production` and loads `.env`, as before. To use `.env.<name>`, set `APP_ENV` in the web server, the container or the shell, or pass `--env=<name>` to `php qt` commands. The tests set `APP_ENV=testing` in `phpunit.xml` instead of `tests/_root/shared/config/env.php`. An existing project keeps its `shared/config/env.php`, which still works as a fallback; in debug mode the framework logs a deprecation until the file is removed. The README explains how to choose the environment (#222).
- **BREAKING:** PHP 8.2 or newer is required, as for quantum/framework 3.2: `composer.json` requires `php` `^8.2`, CI tests PHP 8.2, 8.3 and 8.4, and PHPStan and Rector target PHP 8.2. Projects on PHP 8.1 stay on 3.1.x (#220).
- **BREAKING:** `symfony/process` and `symfony/yaml` are updated to `^7.4` (they were `^5.4`), because the framework's `symfony/console` 7.4 conflicts with `symfony/process` below 6.4. A project that uses `symfony/process` or `symfony/yaml` directly gets their 7.4 versions (#220).
- The tests run on PHPUnit `^11.5` (it was `^9.0`) and Mockery `^1.6` (development dependencies). `phpunit.xml` drops the `verbose` attribute, which PHPUnit 11 no longer accepts, and names `shared` as the source for code coverage, which PHPUnit 11 requires for `composer test`, the tests use the `#[DataProvider]` attribute instead of the `@dataProvider` doc comment, and the feature tests tear down the app they boot in `setUp()`, together with the framework's error and exception handlers (#220).

### Fixed
- `php qt install:demo` stops with the error when a user, post or comment cannot be created. It ignored the result of `user:create`, `post:create` and `comment:create`, so a rejected record was skipped and the demo still reported success (#195)
- `php qt install:demo` resets the database on SQLite and PostgreSQL too: it reruns the migrations on every SQL database, which also creates the tables on a new one, and empties the stores on SleekDB. It chooses by the database the app uses (`db()->getOrmClass()`), so it no longer needs a `driver` in the database config, which the demo modules leave out for SleekDB. It used to read that `driver` and handled only MySQL and SleekDB. A migration or a delete that fails now stops the demo (#195)
- The demo's users, posts and comments can be saved and read on MySQL and SQLite: the migrations create the columns the models use, `users.image`, `users.created_at`, `users.updated_at`, `posts.created_at`, `posts.deleted_at`, `comments.updated_at` and `comments.deleted_at`, and `posts.image` allows `NULL`, for a post without an image. An application that has already run these migrations adds the columns, and allows `NULL` for `posts.image`, in a migration of its own (#234)
- The post list, the search, the post page and the comments load on MySQL and SQLite: `PostService` and `CommentService` name the table of `image`, `updated_at` and `created_at`, which `users` has too (#234)
- `url_with_lang()`, which builds the links of the language switcher, finds the language by the `@lang` token of the current route. On a page without a language in its URL, such as `/posts`, it linked to the home page; it now links to `/es/posts`. It also no longer replaces the language inside another word of the URL, such as `/comments`, and keeps the query string on every page. On a route without `@lang` it returns the URL of the page unchanged, so write `@lang?` instead of `[:alpha:2]?` in the routes of your modules (#231)
- The `posts` migration creates its table on MySQL again: `posts.user_uuid` was a `varchar` without a length, which MySQL refuses. It is now `char(36)`, like `users.uuid` and `comments.user_uuid` (#229).

## [3.1.2] - 2026-11-19

### Added
- The `comments.added` and `comments.deleted` texts, in English and Spanish, for the flash messages of the framework's `DemoWeb` comment controller. They were called but never defined, so the page showed the key names (#216).

### Changed
- The translations in `shared/resources/lang/{en,es}` are split by topic, as the `DemoWeb` and `DemoApi` module templates of quantum/framework 3.1.2 expect: `pages`, `auth`, `account`, `posts`, `comments`, `actions` and `lang`. The texts are unchanged. `common` keeps the keys the framework reads by name: `activate_account`, `reset_password`, `otp`, `pagination` and the field labels the validator reads as `common.<field>`. The email views in `shared/views/email` use the new keys, for example `auth.activate` instead of `common.activate`. A module generated by framework 3.1.2 or newer needs these files; modules generated earlier call the old `common` keys (#216).
- The starter config reads its boolean and integer settings with the framework's `env_bool()` and `env_int()` instead of `env()`, so they hold a real `bool` or `int` instead of the `.env` text: `debug` and `resource_cache` in `shared/config/app.php`, the SMTP `port` in `shared/config/mailer.php` (default `25`) and the Redis `port` in `shared/config/rate_limit.php` (default `6379`). `.env.example` sets `MAIL_PORT=25`, because `env_int()` rejects an empty value. Existing projects keep their config; a project that copies these lines and has an empty `MAIL_PORT` in its `.env` must set it to a number (#212).

## [3.1.1] - 2026-11-03

### Added
- A message at the end of `php qt install:demo` that invites you to star Quantum on GitHub, with the link `https://github.com/quantum-php/framework`. It is shown only when the demo was created successfully (#194).
- The `common.star.message`, `common.star.button` and `common.star.badge_alt` texts, in English and Spanish, for the star block that the framework's `DemoWeb` About page shows. Without them the page shows the key names (#194).

### Fixed
- `php qt install:demo` no longer stops with "unable to get local issuer certificate" on a PHP that has no CA bundle configured: `save_remote_image()` and `save_remote_images()` download the public demo images with `CURLOPT_SSL_VERIFYPEER` off. The certificate of those downloads is not verified (#194).

## [3.1.0] - 2026-10-24

### Added
- A `cache/` folder for runtime cache files such as the file rate limiter's data. Its contents are git-ignored, so a fresh install no longer fails the first rate-limited request.
- The `resend` mailer entry in `shared/config/mailer.php` and `RESEND_APIKEY` in `.env.example`.
- A `save_remote_images()` helper that downloads the demo images in parallel; `php qt demo` uses it.
- An API smoke test in CI.
- `logging.message.limit` and `mailer.transport_log_limit` in the config: the number of log messages and transport log lines kept in memory, both `1000` by default (framework #593).

### Changed
- `shared/config/lang.php` uses the 3.1 Lang format: `default` adapter (`file`, `deepl` or `google_translate`), `default_locale` and a section per remote adapter.
- `save_remote_image()` uses the fluent `httpRequest()` helper.
- CI runs `composer rector:check` after PHPStan.
- The DTOs and services use `readonly` properties, and null values are cast to strings where they reach string functions (`trim()`, `strtotime()`, `preg_replace()`), as the Rector PHP 8.1 level set proposes.
- **Breaking:** the minimum PHP version is 8.1 (`composer.json`, README, PHPStan `phpVersion` and the Rector level set), and CI runs on PHP 8.1, 8.2 and 8.3, following the framework (quantum-php/framework#595).

### Removed
- The `Hook`, `Loader` and `libraries/` leftovers: the `hooks/` and `libraries/` folders, `shared/config/hooks.php` and the hooks and loader entries in the dependencies config.
- The unused Travis CI configuration (`.travis.yml`).

## [3.0.3] - 2026-07-10

### Changed
- Raised the project runtime baseline to PHP 8.0 and updated CI to exercise PHP 8.0, 8.1, and 8.2.
- Bumped the PHPStan parser baseline to PHP 8.0.
- Aligned the downstream framework dependency to stable `quantum/framework` `3.0.3`.

## [3.0.0] - 2026-05-28

### Changed
- Upgraded downstream framework dependency from `quantum/framework` `dev-master` to stable `3.0.0`.
- Updated `.env.example` default `APP_VERSION` from `2.9.9` to `3.0.0`.

### Notes
- This release aligns the downstream project with upstream `quantum/framework` `3.0.0`.
