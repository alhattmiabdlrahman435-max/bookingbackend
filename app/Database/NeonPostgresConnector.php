<?php

declare(strict_types=1);

namespace App\Database;

use Illuminate\Database\Connectors\PostgresConnector;

/**
 * Adds Neon endpoint routing to PostgreSQL DSNs when running with libpq < 14 (no TLS SNI).
 */
class NeonPostgresConnector extends PostgresConnector
{
    public function getOptions(array $config): array
    {
        if (isset($config['options']) && ! is_array($config['options'])) {
            unset($config['options']);
        }

        return parent::getOptions($config);
    }

    protected function getDsn(array $config): string
    {
        $dsn = parent::getDsn($config);
        $endpoint = $this->resolveNeonEndpoint($config);

        if ($endpoint !== null && ! str_contains($dsn, 'options=')) {
            $dsn .= ";options=endpoint={$endpoint}";
        }

        return $dsn;
    }

    private function resolveNeonEndpoint(array $config): ?string
    {
        if (isset($config['options']) && is_string($config['options']) && str_starts_with($config['options'], 'endpoint=')) {
            $candidate = substr($config['options'], strlen('endpoint='));
            if (preg_match('/^[a-zA-Z0-9-]+$/', $candidate)) {
                return $candidate;
            }
        }

        $host = (string) ($config['host'] ?? '');
        if ($host !== '' && str_contains($host, '.neon.tech')) {
            $firstLabel = explode('.', $host)[0] ?? '';
            $firstLabel = preg_replace('/-pooler$/', '', $firstLabel) ?? $firstLabel;
            if (str_starts_with($firstLabel, 'ep-') && preg_match('/^[a-zA-Z0-9-]+$/', $firstLabel)) {
                return $firstLabel;
            }
        }

        return null;
    }
}
