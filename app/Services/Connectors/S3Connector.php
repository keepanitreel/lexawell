<?php

namespace App\Services\Connectors;

use App\Models\DataSource;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class S3Connector implements DataSourceConnector
{
    /**
     * Test if the connection to the S3 data source is valid.
     *
     * Creates a dynamic S3 disk and attempts to list files at the
     * configured prefix to verify that credentials and bucket access work.
     */
    public function testConnection(DataSource $dataSource): bool
    {
        try {
            $disk = $this->createDisk($dataSource);
            $config = $dataSource->configuration;
            $prefix = $config['prefix'] ?? '';

            $disk->files($prefix);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Get metadata for all files at the configured S3 prefix.
     *
     * @return array{files: list<array{path: string, size: int, last_modified: string}>}
     */
    public function getMetadata(DataSource $dataSource): array
    {
        $disk = $this->createDisk($dataSource);
        $config = $dataSource->configuration;
        $prefix = $config['prefix'] ?? '';

        $files = $disk->files($prefix);

        $metadata = [];

        foreach ($files as $file) {
            $metadata[] = [
                'path' => $file,
                'size' => $disk->size($file),
                'last_modified' => date('Y-m-d H:i:s', $disk->lastModified($file)),
            ];
        }

        return ['files' => $metadata];
    }

    /**
     * Fetch the content of a specific file from S3 by its path identifier.
     *
     * @throws RuntimeException If the file does not exist on the disk.
     */
    public function fetchContent(DataSource $dataSource, string $identifier): string
    {
        $disk = $this->createDisk($dataSource);

        if (! $disk->exists($identifier)) {
            throw new RuntimeException("File not found on S3: {$identifier}");
        }

        return $disk->get($identifier);
    }

    /**
     * Create a dynamic S3 filesystem disk from the data source configuration.
     *
     * @param  DataSource  $dataSource  The data source containing S3 credentials and bucket info.
     */
    private function createDisk(DataSource $dataSource): FilesystemAdapter
    {
        $config = $dataSource->configuration;

        $diskConfig = [
            'driver' => 's3',
            'key' => $config['access_key'],
            'secret' => $config['secret_key'],
            'region' => $config['region'],
            'bucket' => $config['bucket'],
        ];

        if (! empty($config['endpoint'])) {
            $diskConfig['endpoint'] = $config['endpoint'];
            $diskConfig['use_path_style_endpoint'] = true;
        }

        if (! empty($config['url'])) {
            $diskConfig['url'] = $config['url'];
        }

        return Storage::build($diskConfig);
    }
}
