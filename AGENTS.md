# turmite/sdk

PHP client for the merchant API of a Turmite server (https://github.com/turmitehq/turmite), and webhook verification.
It is the Composer package `turmite/sdk`. The Magento and Shopware plugins of Turmite use it.

- `src/TurmiteClient.php`: one method for each endpoint. The scope is that of the TypeScript SDK (`sdk/typescript` in the
  server repo). The contract is `openapi.yaml` in the server repo.
- `src/Webhook.php`: both signatures. `tests/fixtures/signatures.json` is a copy of the vectors in the server repo.
- `src/Internal/` is not public API. Json::decode() makes each number a string, so amounts keep all digits.
- `examples/` has the code of the README. `ReadmeTest` fails when they differ.

No runtime dependency except `ext-curl` and `ext-json`. PHP 8.1 must work.

## Test

- `composer lint && composer analyse && composer test`
- `examples/test.sh plain|laravel|symfony` runs a README example in a new app.
- Against a real server in demo mode: set `TURMITE_URL` and `TURMITE_API_KEY`, then `vendor/bin/phpunit --testsuite server`.

## Release

1. Set `TurmiteClient::VERSION`. Commit and push to `main`, and wait for CI.
2. `git tag v1.2.3 && git push origin v1.2.3`. Packagist reads the tag through its GitHub hook.
