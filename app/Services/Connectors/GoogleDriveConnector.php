<?php

namespace App\Services\Connectors;

use App\Models\DataSource;
use Illuminate\Support\Carbon;

/**
 * Google Drive connector stub.
 *
 * Full implementation requires Google API client and OAuth flow.
 *
 * Config schema: { access_token, refresh_token, token_expires_at }
 */
class GoogleDriveConnector implements DataSourceConnector
{
    // TODO: Implement full Google Drive OAuth flow and file listing using Google API Client

    /**
     * Test if the connection to the data source is valid.
     *
     * Verifies that an access token exists and has not expired.
     */
    public function testConnection(DataSource $dataSource): bool
    {
        $config = $dataSource->configuration;

        if (empty($config['access_token']) || empty($config['token_expires_at'])) {
            return false;
        }

        return Carbon::parse($config['token_expires_at'])->isFuture();
    }

    /**
     * Get metadata such as file lists from Google Drive.
     *
     * @return array<string, mixed>
     */
    public function getMetadata(DataSource $dataSource): array
    {
        return [
            'files' => [],
            'message' => 'Google Drive integration pending. Full implementation requires Google API client.',
        ];
    }

    /**
     * Fetch specific content from Google Drive by identifier.
     */
    public function fetchContent(DataSource $dataSource, string $identifier): string
    {
        return '';
    }
}
