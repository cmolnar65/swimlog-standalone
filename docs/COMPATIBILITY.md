# Plugin compatibility baseline

## Synthetic CI target

Standalone CI checks integration against the WordPress plugin at:

- Repository: `cmolnar65/swim-log-evaluation`
- Immutable commit: `e525e042f0855b665dfd50479147a5c17ea5ced6`
- Plugin version: `1.6-dev`
- Plugin database schema: `2.2`

The workflow pins this exact commit in `.github/workflows/auth.yml`. This commit
is one synthetic-fixture correction beyond the previously reviewed `96cd68d`
baseline; it changes no plugin runtime code. The verified standalone capability
comparison is recorded in [the parity inventory](PARITY.md). Update the
checkpoint only after reviewing the plugin services and contracts used by the
standalone, updating or adding synthetic integration coverage, and passing the
standalone compatibility checks. Do not pin a moving branch name.

## Runtime boundary

This is a synthetic integration-test baseline, not a statement about the plugin
version installed on `swimlog.cmolnar.com` or any other live site. Live compatibility
must be checked separately before providing deployment instructions.

WordPress and the plugin remain the only identity, authorization, persistence,
calculation, validation and migration authorities. The standalone loads the existing
WordPress environment and calls plugin services. It does not add application tables,
copy production data, or run plugin migrations. If a required service, capability or
schema prerequisite is missing, the affected operation must fail closed with a
controlled message.

The separate `plugin-legacy-helpers` checkout in CI supports the existing compatibility
regression for older admin helper APIs; it is not the current integration target.
