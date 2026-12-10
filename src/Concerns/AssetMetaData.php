<?php

/**
 * Resolves asset meta data (dependencies + version) from the wp-scripts
 * `.asset.php` file next to the asset.
 *
 * Consuming classes must provide:
 *  - `file(): string` — the resolved, relative asset path.
 *  - `$assetResolver` — the `AssetsResolver` the asset was resolved against.
 */

namespace Hybrid\Assets\Concerns;

use Hybrid\Assets\Exceptions\PathOutsideBaseException;
use Hybrid\Assets\Exceptions\UnresolvableBaseDirectoryException;

trait AssetMetaData {
    /**
     * Cached meta data (dependencies + version), loaded on first access.
     *
     * @var array{dependencies: array<int, string>, version: string|null}|null
     */
    private ?array $metaData = null;

    /**
     * Resolve and memoize this asset's meta data.
     *
     * @return array{dependencies: array<int, string>, version: string|null}
     */
    private function getMetaData(): array {
        return $this->metaData ??= $this->resolveAssetData() ?? [
            'dependencies' => [],
            'version'      => null,
        ];
    }

    /**
     * Resolve meta data for an asset file.
     *
     * Reads the wp-scripts `.asset.php` file next to the asset.
     *
     * @return array{dependencies: array<int, string>, version: string|null}|null
     *                                                                            Null when no meta data source has an entry for the file.
     */
    public function resolveAssetData(): ?array {
        return $this->readAssetPhpFile();
    }

    /**
     * Read a `.asset.php` meta data file for the given asset, if one exists.
     *
     * @return array{dependencies: array<int, string>, version: string|null}|null
     */
    protected function readAssetPhpFile(): ?array {
        $assetPhpPath = $this->assetPhpPath();

        if ( is_null( $assetPhpPath ) ) {
            return null;
        }

        // Only ever include a `.asset.php` meta file — never the asset itself,
        // and never anything else that happens to sit at the resolved path.
        if ( ! str_ends_with( $assetPhpPath, '.asset.php' ) || ! is_file( $assetPhpPath ) ) {
            return null;
        }

        $data = include $assetPhpPath;

        if ( ! is_array( $data ) ) {
            return null;
        }

        $dependencies = $data['dependencies'] ?? [];
        $version      = $data['version'] ?? null;

        return [
            'dependencies' => is_array( $dependencies ) ? array_values( $dependencies ) : [],
            'version'      => is_scalar( $version ) ? (string) $version : null,
        ];
    }

    /**
     * Resolve the absolute filesystem path to an asset's `.asset.php` file
     * (same file name, extension replaced with `.asset.php`).
     */
    protected function assetPhpPath(): ?string {
        $file      = $this->file();
        $extension = pathinfo( $file, PATHINFO_EXTENSION );

        if ( '' !== $extension ) {
            $file = substr( $file, 0, -( strlen( $extension ) + 1 ) );
        }

        $assetFilePath = realpath( $this->assetResolver->path( $file . '.asset.php' ) );

        // Missing, unreadable, or a directory — no meta data, but not an error.
        if ( false === $assetFilePath || ! is_file( $assetFilePath ) ) {
            return null;
        }

        $basePath          = $this->assetResolver->path();
        $realBaseDirectory = realpath( $basePath );

        // `realpath()` returns `false` when the base directory can't be
        // resolved (missing, unreadable, etc.). Treating that as "no
        // restriction" would let `str_starts_with()` coerce it to an empty
        // string and pass every path — silently defeating the containment
        // check below. Fail closed instead.
        if ( false === $realBaseDirectory ) {
            throw UnresolvableBaseDirectoryException::forPath( $basePath );
        }

        // The trailing separator anchors the match to a directory boundary, so
        // a sibling like `/site-evil` can't pass as being inside `/site`.
        if ( ! str_starts_with( $assetFilePath, $realBaseDirectory . \DIRECTORY_SEPARATOR ) ) {
            throw PathOutsideBaseException::forPath( $assetFilePath, $realBaseDirectory );
        }

        return $assetFilePath;
    }
}
