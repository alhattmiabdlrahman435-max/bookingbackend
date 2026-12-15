<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;

class ImportSupabaseData extends Command
{
    protected $signature = 'nazeel:import-supabase
        {--source-url= : Source PostgreSQL URI (postgresql://user:pass@host:port/db) or reads SUPABASE_DB_URL env}
        {--rewrite-storage-from= : Optional old Supabase storage base URL prefix to rewrite}
        {--rewrite-storage-to= : Optional new storage base URL prefix}
        {--dry-run : Inspect row counts without writing to the destination database}';

    protected $description = 'Migrate live tables and arrays (TEXT[] -> JSON) from Supabase PostgreSQL to standalone PostgreSQL.';

    /** @var array<int, array{table: string, pk: array<int, string>, array_cols?: array<int, string>, url_cols?: array<int, string>, defaults?: array<string, mixed>}> */
    private array $tables = [
        ['table' => 'app_settings', 'pk' => ['id']],
        ['table' => 'categories', 'pk' => ['id'], 'defaults' => ['is_active' => true, 'properties_count' => 0]],
        ['table' => 'cities', 'pk' => ['id'], 'url_cols' => ['image_url'], 'defaults' => ['country' => 'SA', 'is_popular_destination' => false]],
        ['table' => 'amenities', 'pk' => ['id']],
        ['table' => 'users', 'pk' => ['id'], 'url_cols' => ['avatar_url'], 'defaults' => ['role' => 'guest', 'status' => 'active', 'loyalty_tier' => 'bronze', 'loyalty_points' => 0, 'total_bookings_count' => 0, 'preferred_language' => 'ar', 'preferred_currency' => 'SAR', 'is_profile_completed' => false]],
        ['table' => 'properties', 'pk' => ['id'], 'array_cols' => ['image_urls', 'amenities'], 'url_cols' => ['image_urls'], 'defaults' => ['base_price' => 0, 'currency' => 'SAR', 'rating' => 5.0, 'reviews_count' => 0, 'is_halal' => false, 'is_sustainable' => false, 'has_free_cancellation' => false, 'has_breakfast' => false, 'has_virtual_tour' => false, 'discount_percentage' => 0, 'is_active' => true]],
        ['table' => 'property_amenities', 'pk' => ['property_id', 'amenity_id']],
        ['table' => 'rooms', 'pk' => ['id'], 'array_cols' => ['image_urls', 'amenities'], 'url_cols' => ['image_urls'], 'defaults' => ['price_per_night' => 0, 'max_guests' => 2, 'max_children' => 0, 'is_available' => true, 'remaining_rooms' => 1, 'total_rooms' => 1, 'booked_rooms' => 0, 'is_high_demand' => false, 'has_free_cancellation' => false]],
        ['table' => 'coupons', 'pk' => ['code'], 'defaults' => ['min_booking_amount' => 0, 'times_used' => 0, 'is_active' => true]],
        ['table' => 'banners', 'pk' => ['id'], 'url_cols' => ['image_url'], 'defaults' => ['target_type' => 'search', 'position' => 0, 'is_active' => true, 'clicks_count' => 0, 'views_count' => 0]],
        ['table' => 'bookings', 'pk' => ['id'], 'defaults' => ['number_of_nights' => 1, 'guests_count' => 1, 'children_count' => 0, 'total_price' => 0, 'tax_amount' => 0, 'discount_amount' => 0, 'payment_method' => 'pay_on_arrival', 'payment_status' => 'pending', 'status' => 'pending']],
        ['table' => 'reviews', 'pk' => ['id'], 'url_cols' => ['user_avatar_url']],
        ['table' => 'favorites', 'pk' => ['user_id', 'property_id']],
        ['table' => 'support_tickets', 'pk' => ['id'], 'defaults' => ['type' => 'general', 'status' => 'open']],
        ['table' => 'notifications', 'pk' => ['id'], 'url_cols' => ['image_url'], 'defaults' => ['target_type' => 'all', 'target_route' => '/notifications', 'icon' => 'Bell', 'recipients_count' => 0, 'successful_count' => 0, 'failed_count' => 0, 'status' => 'sent']],
        ['table' => 'user_notifications', 'pk' => ['id'], 'url_cols' => ['image_url'], 'defaults' => ['target_route' => '/notifications', 'icon' => 'Bell', 'is_read' => false]],
    ];

    public function handle(): int
    {
        $sourceUrl = (string) ($this->option('source-url') ?: env('SUPABASE_DB_URL', ''));
        if ($sourceUrl === '') {
            $this->error('Please pass --source-url="postgresql://..." or set SUPABASE_DB_URL.');
            return self::FAILURE;
        }

        $pdo = $this->connectPdo($sourceUrl);
        $dryRun = (bool) $this->option('dry-run');
        $fromPrefix = (string) ($this->option('rewrite-storage-from') ?? '');
        $toPrefix = (string) ($this->option('rewrite-storage-to') ?? '');

        $this->info($dryRun ? 'Running dry-run inspection...' : 'Importing data from Supabase PostgreSQL...');

        $runner = function () use ($pdo, $dryRun, $fromPrefix, $toPrefix): void {
            foreach ($this->tables as $spec) {
                $table = $spec['table'];
                if (!$this->sourceTableExists($pdo, $table)) {
                    $this->line("  [skip] {$table} (not present in source)");
                    continue;
                }

                $rows = $pdo->query("SELECT * FROM public.\"{$table}\"")->fetchAll(PDO::FETCH_ASSOC);
                $count = count($rows);

                if ($dryRun || $count === 0) {
                    $this->line("  [inspect] {$table}: {$count} rows");
                    continue;
                }

                $destColumns = array_flip(DB::getSchemaBuilder()->getColumnListing($table));
                $arrayCols = $spec['array_cols'] ?? [];
                $urlCols = $spec['url_cols'] ?? [];
                $defaults = $spec['defaults'] ?? [];

                $prepared = [];
                foreach ($rows as $row) {
                    $filtered = [];
                    foreach ($row as $col => $val) {
                        if (!isset($destColumns[$col])) {
                            continue;
                        }
                        if ($val === null && array_key_exists($col, $defaults)) {
                            $val = $defaults[$col];
                        }
                        if (in_array($col, $arrayCols, true)) {
                            $val = $this->normalizePgArrayToJson($val);
                        }
                        if ($fromPrefix !== '' && $toPrefix !== '' && in_array($col, $urlCols, true)) {
                            $val = $this->rewriteUrls($val, $fromPrefix, $toPrefix);
                        }
                        $filtered[$col] = $val;
                    }
                    $prepared[] = $filtered;
                }

                foreach (array_chunk($prepared, 200) as $chunk) {
                    DB::table($table)->upsert($chunk, $spec['pk']);
                }

                $this->info("  [imported] {$table}: {$count} rows");
            }
        };

        if ($dryRun) {
            $runner();
        } else {
            DB::transaction($runner);
        }

        $this->info('Migration check/import completed.');
        return self::SUCCESS;
    }

    private function connectPdo(string $uri): PDO
    {
        $parts = parse_url($uri);
        if (!$parts || empty($parts['host']) || empty($parts['path'])) {
            throw new \InvalidArgumentException('Invalid PostgreSQL connection URI.');
        }

        $host = $parts['host'];
        $port = $parts['port'] ?? 5432;
        $db = ltrim($parts['path'], '/');
        $user = isset($parts['user']) ? urldecode($parts['user']) : '';
        $pass = isset($parts['pass']) ? urldecode($parts['pass']) : '';

        parse_str($parts['query'] ?? '', $query);
        $sslmode = $query['sslmode'] ?? 'require';

        $dsn = "pgsql:host={$host};port={$port};dbname={$db};sslmode={$sslmode}";

        return new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
    }

    private function sourceTableExists(PDO $pdo, string $table): bool
    {
        $stmt = $pdo->prepare(
            "SELECT 1 FROM information_schema.tables WHERE table_schema = 'public' AND table_name = ?"
        );
        $stmt->execute([$table]);
        return (bool) $stmt->fetchColumn();
    }

    private function normalizePgArrayToJson(mixed $value): string
    {
        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

        if ($value === null) {
            return json_encode([], $flags);
        }
        if (is_array($value)) {
            return json_encode(array_values($value), $flags);
        }

        $str = trim((string) $value);
        if ($str === '' || $str === '{}') {
            return json_encode([], $flags);
        }
        if (str_starts_with($str, '[')) {
            $decoded = json_decode($str, true);
            return is_array($decoded) ? json_encode(array_values($decoded), $flags) : $str;
        }
        if (str_starts_with($str, '{') && str_ends_with($str, '}')) {
            $inner = substr($str, 1, -1);
            $items = str_getcsv($inner, ',', '"', '\\');
            $clean = array_values(array_filter(array_map('strval', $items), fn ($v) => $v !== ''));
            return json_encode($clean, $flags);
        }

        return json_encode([$str], $flags);
    }

    private function rewriteUrls(mixed $value, string $fromPrefix, string $toPrefix): mixed
    {
        if (is_string($value)) {
            return str_replace($fromPrefix, $toPrefix, $value);
        }
        return $value;
    }
}
