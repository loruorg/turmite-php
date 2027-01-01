#!/usr/bin/env bash
# examples/test.sh plain|laravel|symfony [PORT]: puts the example in a new app in a temporary folder and pays an order.
# PORT is for the app, and the next one is for the stand-in for Turmite. Needs PHP, Composer and cURL.
set -euo pipefail

kind=${1:?plain, laravel or symfony} port=${2:-18390}
sdk=$(cd "$(dirname "$0")/.." && pwd)
dir=$(mktemp -d)
app=$dir/app
database=$dir/shop.sqlite
trap 'kill $(jobs -p) 2>/dev/null || true; rm -rf "$dir"' EXIT

export TURMITE_URL=http://127.0.0.1:$((port + 1)) TURMITE_API_KEY=tm_example TURMITE_IPN_SECRET=ipn-secret-for-tests
composer=(composer --no-interaction --quiet)

require_sdk() {
  "${composer[@]}" --working-dir="$app" config repositories.sdk "{\"type\":\"path\",\"url\":\"$sdk\",\"options\":{\"symlink\":false}}"
  "${composer[@]}" --working-dir="$app" require turmite/sdk:@dev "$@"
}

create_orders() {
  php -r '$db = new PDO("sqlite:" . $argv[1]);
    $db->exec("CREATE TABLE orders (id INTEGER PRIMARY KEY, total TEXT, currency TEXT, turmite_invoice_id TEXT, turmite_payment_id TEXT, paid_at TEXT, created_at TEXT, updated_at TEXT)");
    $db->exec("INSERT INTO orders (id, total, currency) VALUES (1042, \"49.90\", \"usd\")");' "$database"
}

case $kind in
plain)
  mkdir "$app"
  echo '{}' >"$app/composer.json"
  require_sdk
  cp "$sdk"/examples/plain/*.php "$app/"
  public=$app pay=/pay.php ipn=/ipn.php database=
  ;;
laravel)
  "${composer[@]}" create-project --no-scripts laravel/laravel "$app"
  require_sdk --no-scripts
  cp -R "$sdk"/examples/laravel/* "$app/"
  echo "require __DIR__.'/turmite.php';" >>"$app/routes/web.php"
  sed -i.bak "s/^];/    'turmite' => ['url' => env('TURMITE_URL'), 'key' => env('TURMITE_API_KEY'), 'ipn_secret' => env('TURMITE_IPN_SECRET')],\n];/" "$app/config/services.php"
  # Laravel turns the CSRF check off only in its own tests, so the pay route is exempt here and the IPN route is not.
  sed -i.bak "s/->withMiddleware(function (Middleware \$middleware)\(: void\)\{0,1\} {/&\n        \$middleware->validateCsrfTokens(except: ['orders\/*']);/" "$app/bootstrap/app.php"
  grep -q validateCsrfTokens "$app/bootstrap/app.php"
  printf '<?php\nnamespace App\\Models;\nclass Order extends \\Illuminate\\Database\\Eloquent\\Model { protected $guarded = []; }\n' >"$app/app/Models/Order.php"
  create_orders
  export APP_KEY=base64:$(php -r 'echo base64_encode(random_bytes(32));') APP_DEBUG=true DB_CONNECTION=sqlite DB_DATABASE=$database
  export SESSION_DRIVER=file CACHE_STORE=file LOG_CHANNEL=stderr
  public=$app/public pay=/orders/1042/pay ipn=/turmite/ipn
  ;;
symfony)
  create_orders
  export DATABASE_URL="sqlite:///$database" APP_ENV=dev APP_SECRET=example
  "${composer[@]}" create-project symfony/skeleton "$app"
  "${composer[@]}" --working-dir="$app" config extra.symfony.allow-contrib false
  require_sdk symfony/monolog-bundle symfony/orm-pack
  mkdir -p "$app/src/Controller"
  cp "$sdk/examples/symfony/src/Controller/TurmiteController.php" "$app/src/Controller/"
  mkdir -p "$app/config/services"
  cp "$sdk/examples/symfony/config/turmite.yaml" "$app/config/services/turmite.yaml"
  sed -i.bak '1i\
imports: [{ resource: services/turmite.yaml }]
' "$app/config/services.yaml"
  public=$app/public pay=/orders/1042/pay ipn=/turmite/ipn
  ;;
*) sed -n '2,3p' "$0" >&2; exit 2 ;;
esac

php -S "127.0.0.1:$((port + 1))" "$sdk/examples/server.php" 2>"$dir/server.log" &
router=$public/index.php
[ -f "$router" ] || router=
# The php.ini of many systems leaves environment variables out of $_ENV, and Symfony reads them there.
php -d variables_order=EGPCS -S "127.0.0.1:$port" -t "$public" $router 2>"$dir/app.log" &
for _ in $(seq 50); do curl -s -o /dev/null "http://127.0.0.1:$port/" && break; sleep 0.1; done

if ! php "$sdk/examples/check.php" "http://127.0.0.1:$port" "$pay" "$ipn" $database; then
  tail -n 30 "$dir/app.log" "$dir/server.log" >&2
  exit 1
fi
