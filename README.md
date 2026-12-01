# MSPChallenge-Config-Tools

The config tools of MSP Challenge: they split session configs into a generic config and small region configs, merge
them back, normalize, verify, validate and list them. There is one implementation of the config rules, and everything
else uses it:

- the **MSP Challenge server** uses this package (Composer) for the config commands (`app:config:*`), the upload, the
  loader and the validator;
- the **moderators** and the CI of config repositories use `config-tools.phar` or the executables (see Releases);
- the **config editor** will use the commands (and later an HTTP API).

## Use

```bash
composer install
php bin/config-tools list
php bin/config-tools app:config:list --dir=path/to/configs --format=json
```

The commands, options and the JSON output: [docs/config-tools-cli.md](docs/config-tools-cli.md).
How configs work (parents, merging, what becomes generic): [docs/config-simplification-impl-design](docs/config-simplification-impl-design/).

## In the MSP Challenge server

```json
"repositories": [
    {"type": "vcs", "url": "https://github.com/BredaUniversityResearch/MSPChallenge-Config-Tools"}
],
"require": {
    "msp-challenge/config-tools": "dev-main"
}
```

The code is in the namespace `MspChallenge\ConfigTools` (the commands in `MspChallenge\ConfigTools\Cli`). Composer
cannot read the tags of the phar releases (`config-tools-v6.0.5-pre`), so use `dev-main` (the lock file keeps the exact
commit) until there is a tag such as `v6.1.0`.

## Develop

```bash
composer install
vendor/bin/phpunit                    # see tests/tests.md
php bin/build-config-tools --check    # is the code self-contained? (needed for the phar)
```

Building and releasing the phar and the executables: [docs/building-config-tools.md](docs/building-config-tools.md)
(`php bin/release-config-tools`).

## Layout

| Folder | Content |
|---|---|
| `src/` | The config code (`ConfigDirectory`, `ConfigLoader`, `SessionConfigValidator`, uploads, ...), `Merge/`, `Split/` |
| `src/Cli/` | The `app:config:*` commands and `ConfigToolsApplication` |
| `resources/` | `SessionConfigJSONSchema.json` |
| `bin/` | `config-tools`, `build-config-tools`, `release-config-tools` |
| `tests/` | PHPUnit tests |
| `docs/` | Reference and design documents |
