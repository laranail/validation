# Changelog

All notable changes to `laranail/validation` are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and this project
adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

Entries below `Unreleased` are written by CI from the GitHub release body — see
[docs/release.md](docs/release.md). Do not hand-edit released sections.

> **One published release: `v0.1.0`.** The org floors every package at `v0.1.0` while pre-stable, so
> that tag is the only one consumers resolve and it moves as the package moves. Sections under
> *Internal history* below were cut as tags during development and later withdrawn; their content is
> part of `v0.1.0`. They are kept for provenance, not because those versions are installable.

## [Unreleased]

## [0.2.1] - 2027-01-05

### Changed

- The package's author address is now the community inbox, `opensource@simtabi.com`.

### Fixed

- The two tests that need a real DNS lookup (`activeUrl` on the string rule and on the fluent shortcut) skip when the
  machine has no resolver, instead of failing for a reason that is not the code. On CI (`CI` is set) they never skip, so
  a resolver outage there still fails them.

## [0.2.0] - 2026-12-15

### Changed -- `laravel/framework` floor raised to 13.46

- `laravel/framework` now requires `^13.46`. Releases from 13.0.0 to 13.45.x are named by security
  advisories published on 2026-11-17, 2026-11-24, 2026-12-02 and 2026-12-09, and Composer's security
  blocking refuses them, so no installation could resolve to them anyway; the constraint now says so.

### Changed

- The `password()` node's two optional companions are now one package. `laranail/password-tools`
  and `laranail/password-history` were merged into `laranail/password`, which carries both
  macros, so `suggest` names that instead of the two retired packages and the documentation links
  point at the repository that exists. `notReused()` also takes `newAccount: true` now, for a
  registration form that has no account to check against.

### Fixed

- The README sent vulnerability reports to `opensource@simtabi.com`, the community inbox. It now names
  `security@simtabi.com`, the dedicated disclosure address.
- **A failing scheduled run now says which test failed.** `laravel-13-dev.yml` reported only
  `Test outcome: failure`, so issue #43 collected **nineteen** comments between 2026-11-11 and
  2026-11-30 that named no test. The one that mattered — Laravel moving a database rule's `wheres`
  comparison, so `withoutTrashed()` stopped excluding soft-deleted rows — was indistinguishable
  from the eighteen before it, read as upstream churn, and was left until the change reached
  `prefer-stable` and reddened pull requests. The notice now carries the failing tests and the
  assertion messages, in the issue body and in the run's job summary. `mutation.yml` had **no**
  notifier at all despite being the *earliest* detector of that regression — red on 2026-11-23,
  four days before the 13.x-dev canary — and now upserts one issue per run, not one per matrix leg.
  Its legs also explain themselves: `pest --mutate` runs the suite before mutating anything, so a
  single failing test ends a leg with no score line, which is why all eight failed together and no
  log said why. `tests/ScheduledFailureNoticeTest.php` fails if a scheduled workflow is silent, if a
  notice carries the outcome without the failure, or if a silence exemption stops pointing at a real
  scheduled workflow; proven red in each direction.

- **`composer lint` is a gate again.** `composer rector` was `vendor/bin/rector process` with no
  `--dry-run`, and `lint` is `['@pint','@phpstan','@rector']`, so running the lint target **rewrote
  source files** and could still exit 0 — the package believed it was linted and was not. That is
  the failure the org convention already names: *"`lint` is a gate and must not mutate."* `rector`
  now dry-runs and the mutating form moves to `rector-fix`, which is the shape every sibling package
  uses (`pint` / `pint-fix`). CI is unaffected: `rector.yml` calls `vendor/bin/rector process
  --no-diffs` directly and auto-commits, which is deliberate there. Checked by planting an if/else
  assignment the code-quality set wants to collapse: `composer rector` exits 1 and leaves the file
  byte-identical, where before it would have rewritten it.

- **A batched `exists`/`unique` rule applies its extra `where` clauses again.** Laravel moved the
  comparison in an `Exists`/`Unique` rule's `wheres` entries out of `value` and into a new
  `operator` key, leaving `value` as `null` for `whereNull()` and `whereNotNull()`. The batch path
  read the old shape, so on Laravel 13.44 a `whereNull` entry failed its `isset($where['value'])`
  test and was **dropped**, while a `whereNot` entry kept its value and lost its `!` prefix and so
  was **inverted** — the condition matched exactly the rows it was written to exclude. In practice
  `->exists('users', 'email', fn ($rule) => $rule->withoutTrashed())` accepted soft-deleted rows,
  and `whereNot` accepted only the excluded ones. Nothing in the package changed: the family tracks
  no lock file, so CI picked the new framework release up on its next resolve and two existing tests
  went red with no commit. Encoding now lives on `Internal\BatchPresenceQuery`, beside the
  `applyWhere()` that decodes it, and reads both shapes. `tests/BatchDatabaseValidationTest.php`
  gains a case for `whereNot` and one for `whereNotNull`, the two operators whose shape changed and
  which nothing exercised; all four cases were watched failing against the old encoder and passing
  against the new one.

- **A re-pushed tag no longer leaves its GitHub release unpublished.** Deleting a tag reverts its
  release to a *draft* — it keeps its body and assets and stops being visible — and `gh release edit`
  leaves that flag exactly as it finds it. So an edit after a tag is deleted and re-pushed goes
  **green** having republished nothing: correct tag, invisible release. Nothing else reports that
  state either, because the tag resolves, `composer` installs and `composer tag-currency` passes
  without any of them reading the release. Both editing workflows now pass `--draft=false` —
  `release.yml` on its update path and `release-benchmark.yml` when it injects the benchmark table,
  which also runs by `workflow_dispatch` and so can reach a draft. `tests/ReleaseWorkflowTest.php`
  fails if any workflow's `gh release edit` drops it. Measured as a live failure in
  `laranail/validation-js` on 2026-11-08; this repository shows the residue of the same mechanism in
  its `v1.0.0` and `v1.0.1` releases, still drafts since those tags were withdrawn.

## v0.1.1 - 2026-11-02

### Changed

- The weekly tag-currency workflow now calls `laranail/.github`'s shared hygiene workflow, which
  uses `laranail/package-tools`' canonical script. Release tags are immutable, so a tag behind `main`
  is a warning that a release is due rather than a red run.

- **Test credentials are generated at run time.** Passwords and secrets the suite only needed as
  arbitrary values are now `TestCredentials::password()` / `TestCredentials::secret()`, so no
  literal a secret scanner would report reaches the repository, and
  `tests/Architecture/NoLiteralCredentialsTest.php` fails on any literal added later. Inputs whose
  exact value is what a rule test proves (too short, missing one character class) keep their literal
  and are marked exempt with a reason. The `laranail/package-tools` floor is now `^0.1.10`, and a
  second check keeps every purpose passed to `TestCredentials` a single plain word, since a secret
  scanner reads a compound purpose as the password itself.
- `scripts/verify-tag-currency.sh` passes a tag that is behind `main` only by `.github/`-only commits (a Dependabot bump ships nothing), and tells a package on real releases to cut a patch rather than move a published tag.
- `PostIncDecToPreIncDecRector` is skipped. Rector rewrote `$i++` to `++$i` in 21 files and Pint's
  `increment_style` rewrote every one of them back, so the two gates could never both pass.
  Formatting belongs to Pint.
- `require` now declares `illuminate/routing`, which `Testing\FluentRulesTester` imports
  (`Redirector`). It arrived only transitively before.
- Dropped the `vcs` repositories for `laranail/atlas` and `laranail/enumerator`: nothing in this package's `require` or
  `require-dev` closure installs them (checked with `composer why` after a fresh `composer update`).
- `require` now declares every Illuminate component `src/` uses: `illuminate/auth`,
  `illuminate/cache`, `illuminate/config`, `illuminate/container`, `illuminate/database`,
  `illuminate/encryption`, `illuminate/events`, `illuminate/filesystem` and
  `illuminate/translation`, plus `laravel/framework ^13.0`. `FluentFormRequest` extends
  `Illuminate\Foundation\Http\FormRequest`, which has no split package, and the global helpers
  `src/` calls (`config()`, `app()`, `trans()`, `event()`, `config_path()`, ...) are defined only in
  `Illuminate/Foundation/helpers.php`. All of them arrived only transitively before.
  `tests/DeclaredRequirementsTest.php` scans `src/` and fails on any use the manifest does not
  declare.
- `require-dev` raises `tomasvotruba/cognitive-complexity` to `^1.3`, and the PHPStan baseline
  records the values 1.3.0 measures. 1.3.0 (2026-09-29) scores the same source differently from
  1.2.0, mostly higher (`RuleSet` 141 -> 157, `RuleConfigBuilder::buildValueClosure()` 52 -> 76,
  ...), so every complexity entry stopped matching and the required `phpstan` check went red with no
  code change. Each entry is re-measured, none is removed, and four newly reported ones
  (`BatchDatabaseChecker` and `DoctorCommand::handle()`) are added at their measured values. The
  floor keeps a prefer-lowest resolve on the same scale; no limit was raised.

### Deprecated

- `scripts/verify-tag-currency.sh`. It prints a notice and delegates to the canonical script when
  an installed `laranail/package-tools` already follows the immutable-tag model, and otherwise keeps
  working, now advising the next patch instead of a moved tag. Earliest removal: the next minor
  release.

### Fixed

- **`composer rector` failed with `Class "Rector\Transform\ValueObject\ArrayDimFetchToMethodCall" not found`.**
  rector/rector 2.8.0 removed that class, and driftingly/rector-laravel 2.7.0, which `^2.3` still allowed beside
  it, uses it in its array-access set. The floor is now `^2.7.1`, the first release without it, so the required
  `rector` check cannot resolve the broken pair.
- **The code-style CI job was formatting against Pint's defaults, not the shared laranail config.**
  `fix-php-code-style-issues.yml` ran `aglipanci/laravel-pint-action` with `configPath: pint.json` -
  a file this package does not ship. Pint handed a config path that does not exist falls back to its
  own defaults and exits 0, so the job rewrote every touched file to the wrong style and committed
  the result, while `composer pint` graded against
  `vendor/laranail/package-tools/pint.json`. The job now installs dependencies and runs
  `composer pint-fix`, which is the same command the `lint` gate checks. 259 files are reformatted
  by this change; no behaviour is affected (6276 tests, 10486 assertions, identical before and after).
- **`RuleMessagesResolveTest` asserted that the dashed translation namespace does not resolve.**
  `laranail/package-tools` 0.1.3 made `hasTranslations()` register `laranail-validation` as an alias
  of `laranail/validation` over the same files, so against fresh dependencies the test went red on
  `main` with no change here. It now asserts the alias resolves to exactly the canonical message,
  and `require` raises `laranail/package-tools` to `^0.1.3` so a `prefer-lowest` resolve gets a
  version that registers it.
- **PHPStan 2.3.0 failed the `phpstan` job with 50 errors in `tests/`, with no change here.** It
  now binds `$this` inside `Closure::call()`, so `(fn () => $this->createDefaultValidator(...))->call($request)`
  is typed as `FormRequest`'s declared return, the Validator contract, which has no `passes()`;
  44 `expect($validator->passes())` calls could not resolve `TValue`, and two
  `@phpstan-ignore argument.type` comments stopped matching. The 68 call sites now go through a
  typed `defaultValidatorFor()` helper in `tests/Pest.php`, which asserts the concrete
  `Illuminate\Validation\Validator` that `HasFluentRules` returns, and the stale ignores are gone.
  Its bleeding-edge unused-variable rule found three test values that were never checked: the
  null-values batch test now asserts validation passed, the custom-rule message test asserts the
  rule object survives `RuleSet::compile()`, and the `BadMethodCallException` test asserts the
  caught exception is `UnknownFluentRuleMethod`. Clean under both 2.2.17 and 2.3.0.

### Added

- The `PHPStan` workflow also runs `composer pint` (`laranail-pint --test`). The auto-fix
  workflow rewrites and commits but is path-filtered and pushes with `GITHUB_TOKEN`, which starts
  no new run, so it could never fail a pull request. This step can, and has no path filter.

## v0.1.0 - 2026-08-27

Two breaking changes that landed on `main` during org-wide sweeps and were never written down.
Both are mechanical; the provider rename is codemod-able.

### Changed

- **Breaking. The translation namespace is now the composer package name**, `laranail/validation::`,
  where it was `laranail-validation::`.

  There is no alias. `hasTranslations()` is called without an argument, so the old namespace is not
  registered at all and every key spelled the old way returns *itself* instead of a message — no
  exception, no warning, just the raw key rendered wherever a validation error would have been. An
  application that never names these keys directly is unaffected; one that overrode a message, or
  published the translations, is not.

  Published files follow the namespace, so an override now lives at
  `lang/vendor/laranail/validation/`. That nesting is where Laravel reads it back from —
  `FileLoader::loadNamespaceOverrides()` interpolates the namespace into
  `{$path}/vendor/{$namespace}/{$locale}/{$group}.php`.

- **Breaking. The service provider moved** to
  `Simtabi\Laranail\Validation\Providers\ValidationServiceProvider`.

  Package auto-discovery handles this on its own. Anything that names the class explicitly — a
  Testbench `getPackageProviders()`, a manual entry in `config/app.php`, a `testbench.yaml` — fatals
  with "class not found" until it is updated. `rector-migrate-0.1.php` rewrites it.

  The move brings the package in line with the family convention that every provider sits in a
  `Providers/` directory, which Laravel's own skeleton does with `app/Providers`.

- The final re-audit against the 1.0 plan closed four release-gate gaps: the README
  Stability section and installation guide now speak in shipped-1.0 terms (both still said
  "pre-1.0, pin `^0.1`" after the major); `CREDITS.md` records the Phase-2 datasets (ISO
  code tables and their pinned registry snapshots, the card-brand catalogue, the VAT
  format/checksum sources, the reserved-username lists); and `release.yml` generates and
  attaches a CycloneDX SBOM via `laranail::package-tools.sbom`, the §12.3 item the release
  had shipped without.

- Package paths resolve through `package-tools`' `packagePath()` rather than hand-counted
  `__DIR__ . '/../..'` strings, which cannot drift when a file moves.

## Internal history (not published)

These were tagged during development and the tags have since been withdrawn. Nothing here is
separately installable — it all ships inside `v0.1.0` above.

## v1.0.1 - 2026-08-24

### Added

- The password sister packages are cross-linked: `laranail/password-tools`
  (`password()->strength()`) and `laranail/password-history` (`password()->notReused()`)
  join `suggest`, and the `password()` reference documents both — resolving the two
  "not in this library" rows the 1.0 plan recorded. The coupling is entirely theirs:
  this package carries no `class_exists` checks and no optional imports.

### Changed

- GitHub Actions are pinned to commit SHAs across every workflow (org supply-chain rule);
  `release-benchmark.yml` gains a `workflow_dispatch` so the benchmark table can be injected
  into tag-driven releases, whose workflow-token events fire no release-event workflows.

## v1.0.0 - 2026-08-24

The 1.0 major: the package graduates to real SemVer, the README's stability contract becomes
binding (stable surfaces break only in a major; deprecations live at least one minor), and the
`rector-migrate-1.0.php` set auto-migrates the one mechanical break. See `UPGRADING.md`.

### Added

- Initial laranail release. Type-aware fluent rule builders (`FluentRule` and the twelve
  `Builder\Nodes\*` classes), structured array validation via `each()` and `children()`, labels
  and per-rule messages carried on the rule itself, the `RuleSet` compiler, the optimized
  wildcard validator behind `HasFluentRules`, the Livewire bridge, and the `FluentRulesTester` /
  Pest testing helpers.
- Four Laravel Boost skills shipped under `resources/boost/skills/`, namespaced
  `laranail-validation*`.
- An extended rule library under `Rules\`: 84 rules across AntiSpam, Banking, Codes, Colour,
  Crypto, Database, Email, Fiscal, Geo, I18n, Identifiers, Markup, Net, Network, Numbers, Postal,
  Profanity, Structure, Telecom, Text and Vendor. Each is a plain `ValidationRule`
  usable on its own, in a rule array, or through the builder's `rule()` escape hatch. See
  [the reference](docs/tools/rule-library.md).
- `Network\DeliverableEmail`, the first Network-tier rule: a cached MX lookup behind the
  `DnsResolver` contract, skipped entirely during a precognitive request, and passing rather
  than failing when the lookup itself is unreachable. The bundled `Actions\CachedDnsResolver`
  is bound only if nothing else has bound the contract.
- Rule tiers — Pure, Database and Network — enforced by arch tests rather than convention:
  nothing under `Rules\` may write, database reads are confined to `Rules\Database\`, and a
  Network rule must implement `PrecognitionSkippable`.
- `ValidationServiceProvider`, a publishable `config/laranail-validation.php`, and English
  translations under the `laranail-validation::` namespace.
- Opt-in string rule aliases (`laranail_iban`, `laranail_postal_code:US`), off by default and
  vendor-prefixed. Registered through `Validator::extend` so rule parameters actually reach the
  rule — package-tools' `hasValidationRule()` constructs it with none.
- `notDisposable()`, `notRole()`, `domainIs()` and `domainIsNot()` on the email builder node,
  backed by contracts that `laranail/email` supplies maintained implementations for; a bundled
  disposable-domain and role-account snapshot serves as the fallback when it is not installed.
- `Contracts\ClientCheckable`, letting a rule advertise browser-equivalent NATIVE LARAVEL
  RULES for `laranail/validation-js` to export. It returns a LIST, which is what makes a rule
  like `Geo\Latitude` expressible: its browser form is `numeric` AND `between:-90,90`, not a
  regex contorted into a numeric range. Implemented by `Text\Slug`, `Text\WithoutSpaces`,
  `Identifiers\SemVer`, `Net\Subdomain`, `Crypto\EthereumAddress`, `Text\CaseStyle`,
  `Text\Username`, `Text\PersonName`, `Numbers\MonetaryAmount`, `Vendor\VendorIdentifier`,
  `Postal\PostalCode`, `Banking\BsbNumber`, `Identifiers\HashDigest`,
  `Geo\Latitude`, `Geo\Longitude` and `Colour\CssColor` — the rules whose entire check is a pattern, which they return so there is no second
  implementation to drift. `PostalCode` sends only the named countries' patterns and nothing at
  all when the country comes from a sibling field.
  Deliberately NOT implemented by any rule performing a checksum, a query or IO: advertising a
  shape-only pattern for an IBAN would pass a mistyped account number in the browser and fail
  it on the server, which is exactly what client-side validation exists to prevent.
- `UPGRADING.md` and `CREDITS.md`.

### Changed

- **Breaking.** PHP floor is now `^8.4.1 || ^8.5` and Laravel `^13.0` only, adopting the
  laranail foundation line. PHP 8.3 and Laravel 12 are no longer supported.
- **Breaking.** The twelve builder nodes moved from `Rules\*Rule` to `Builder\Nodes\*Rule`, and
  their shared traits from `Rules\Concerns\` to `Builder\Concerns\`, freeing `Rules\` for the
  rule library. `FluentRule`, `FluentSchema`, `RuleSet` and `Contracts\FluentRuleContract` — the
  documented surface — did not move. See `UPGRADING.md` for the mapping.

### Fixed

- `CachedDnsResolver` crashed mid-validation when the cache backend resolved but could not
  answer — a database store with no migrated cache table being the canonical case. The store
  erroring now falls back to a direct lookup, the same contract as having no cache at all: an
  optimization's infrastructure failure costs speed, never a verdict.

Divergences from Laravel's own validator, found by differential testing against it. Each can
change whether input an application previously accepted still passes, so read `UPGRADING.md`
before upgrading.

- `EmailRule` pipe-joined its rules unconditionally, so any rule containing a literal `|` — a
  `regex:` in particular — was split into fragments and threw `BadMethodCallException` at
  validation time, and `exists()`/`unique()` closure constraints were silently dropped, letting
  those rules match rows the closure was written to exclude.
- The fast-check phase accepted `'tomorrow'`, `'now'` and `'2024-02-31'` as `date`; accepted
  `file://` and `mailto:` as `url`; split `in:`/`not_in:` on a bare comma rather than as CSV;
  and truncated a fractional `min:` toward zero.
- Values were read through `Arr::dot()`, which emits no key for a non-empty array node, so an
  array arrived as `null`, a `nullable` chain reported "satisfied", and the rule was dropped —
  an array silently passed a `string` rule.
- The batched presence check compared the database's own matches against submitted values as
  exact PHP array keys. On a case-insensitive collation — MySQL's default among them — a
  `unique` rule reported "not taken" for a value the database considered taken.
- Batched groups were keyed on table and column alone and assigned rather than merged, so a
  second field checking the same column replaced the first and left it unchecked.
- `exclude_unless` did not convert its `true`/`false` parameters for a dependent declared
  `boolean`, so it failed to match a dependent of `1` and excluded a field Laravel keeps.
- Removing a satisfied attribute for the fast-check phase hid it from Laravel's own
  `shouldConvertToBoolean()`, so `required_if:items.*.notify,true` stopped matching a `notify`
  of `1` and left the field unenforced.
- A per-item validator reused across array items carried its `$excludeAttributes` forward, so
  once one item excluded a field, every later item skipped it too.

## v0.1.1 - 2026-08-24

A security and correctness patch: the optimized pipeline's verdict is now byte-identical to a
vanilla Laravel validator, guarded by a new end-to-end parity harness that runs every cell
through both.

The headline fix is security-graded: a PCRE error — the ReDoS shape, where a catastrophic
pattern aborts mid-match — made the regex fast path treat "not zero" as a match, so a regex
deny-list accepted input Laravel rejects. The fast path now keeps only a definite match and
fails closed on errors, exactly as Laravel does. Alongside it: `required` rejects
whitespace-only strings again, `date_equals` compares full timestamps, `in`/`not_in` never
out-decide the installed Laravel (the framework itself changed loose→strict comparison inside
13.x — the optimizer now defers every boundary case to whichever version is installed), and the
edit-form idiom of `exists` + `unique->ignore()` on one field batches correctly instead of
answering both rules from one shared lookup.

Every anchored pattern in the rule library now carries the `D` modifier, closing the trailing
newline bypass: `"admin\n"` no longer slips past `Username`'s reserved list or a unique index
holding `"admin"`, and the same applies across `Slug`, `Jwt`, the banking and code checksums,
and the postal patterns. A configured URL port allow-list now resolves an omitted port to the
scheme default instead of rejecting effectively every real URL.

Verdict changes are breaking by design — input the optimizer wrongly accepted now fails as it
always did in vanilla Laravel. Every one is documented with before/after guidance in
`UPGRADING.md`. This release also carries the URL/IP/MAC/username builder split and
`PersonNameSchema` from the feature branch; those API changes are in `UPGRADING.md` too.

The hygiene pass rides along: a canary for the package's one reflection into Laravel internals,
dedicated service-provider tests, dead version-gate skips deleted, prose counts pinned to the
source by tests, the whole Telecom family documented in the rule reference, a bindable
`InlineTermList` with a profanity recipe, and an ext-intl assertion in CI.


---

<!-- benchmark-start -->
### Benchmark results

| Scenario | Optimizations | Native Laravel | Optimized | Speedup |
|----------|---------------|---------------:|----------:|--------:|
| Product import — 500 items, simple rules | Wildcard, fast-check | 192.2ms | 3.5ms | **~54x** |
| Nested order lines — 1000 orders × 5 line items | Wildcard, fast-check (nested) | 1312.2ms | 20.0ms | **~66x** |
| Event scheduling — 100 items, field-ref dates | Wildcard, partial fast-check | 33.5ms | 1.4ms | **~25x** |
| Article submission — 50 items, custom Rule objects | Wildcard only | 10.8ms | 3.3ms | **~3x** |
| Conditional import — 100 items, 47 conditional fields | Wildcard, pre-evaluation | 4200.0ms | 55.0ms | **~76x** |
| Login form — 3 fields, no wildcards | Fast-check (flat) | 0.2ms | 0.0ms | **~18x** |
<!-- benchmark-end -->

[Unreleased]: https://github.com/laranail/validation/commits/main
