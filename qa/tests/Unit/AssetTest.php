<?php

use Hybrid\Assets\Tests\Fixtures\FakeResolver;

beforeEach( function () {
    $this->themeRoot = assets_fixture_path( 'theme' );
    $this->resolver  = new FakeResolver( $this->themeRoot, 'https://example.test' );
} );

it( 'exposes the file it was resolved with', function () {
    $asset = $this->resolver->asset( 'js/app.js' );

    expect( $asset->file() )->toBe( '/public/js/app.js' );
} );

it( 'delegates url() to the resolver', function () {
    $asset = $this->resolver->asset( 'js/app.js' );

    expect( $asset->url() )->toBe( 'https://example.test/public/js/app.js' );
} );

it( 'delegates path() to the resolver', function () {
    $asset = $this->resolver->asset( 'js/app.js' );

    expect( $asset->path() )->toBe( $this->themeRoot . '/public/js/app.js' );
} );

it( 'reads dependencies from an .asset.php meta file', function () {
    $asset = $this->resolver->asset( 'js/app.js' );

    expect( $asset->dependencies() )->toBe( [ 'wp-element', 'wp-i18n' ] );
} );

it( 'merges and dedupes additional dependencies', function () {
    $asset = $this->resolver->asset( 'js/app.js' );

    expect( $asset->dependencies( [ 'wp-i18n', 'jquery' ] ) )
        ->toBe( [ 'wp-element', 'wp-i18n', 'jquery' ] );
} );

it( 'reads the version from an .asset.php meta file', function () {
    $asset = $this->resolver->asset( 'js/app.js' );

    expect( $asset->version() )->toBe( 'asset-php-version-123' );
} );

it( 'falls back to a content hash when no meta data source has an entry', function () {
    $asset = $this->resolver->asset( 'js/no-meta.js' );

    $expected = substr( md5_file( $this->themeRoot . '/public/js/no-meta.js' ), 0, 20 );

    expect( $asset->version() )->toBe( $expected )
        ->and( $asset->version() )->toHaveLength( 20 );
} );

it( 'returns a null version when the file does not exist and there is no meta data', function () {
    $asset = $this->resolver->asset( 'js/missing.js' );

    expect( $asset->version() )->toBeNull();
} );

it( 'ignores a mix-manifest.json entry and versions by content hash', function () {
    $asset = $this->resolver->asset( 'js/mixed.js' );

    expect( $asset->version() )->toBe( substr( md5_file( $this->themeRoot . '/public/js/mixed.js' ), 0, 20 ) );
} );

it( 'treats an .asset.php file that does not return an array as no meta data', function () {
    $asset = $this->resolver->asset( 'js/bad-meta.js' );

    expect( $asset->dependencies() )->toBe( [] )
        ->and( $asset->version() )->toBe( substr( md5_file( $this->themeRoot . '/public/js/bad-meta.js' ), 0, 20 ) );
} );
