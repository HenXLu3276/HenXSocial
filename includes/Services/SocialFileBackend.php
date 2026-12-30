<?php

namespace HenXSocial\Services;

use MediaWiki\Config\Config;
use MediaWiki\MediaWikiServices;
use MediaWiki\Status\Status;
use MediaWiki\WikiMap\WikiMap;
use Wikimedia\FileBackend\FileBackend;
use Wikimedia\FileBackend\FSFileBackend;
use Wikimedia\LockManager\NullLockManager;

/**
 * MediaWiki FileBackend storage wrapper for HenXSocial media assets
 * (avatars & custom profile cover banners).
 *
 * Out of the box (when $wgHenXSocialFileBackend is empty), delegates directly to
 * MediaWiki's LocalRepo 'public' zone ($localRepo->getBackend() + getZonePath('public')
 * + getZoneUrl('public')), so single-server FS wikis, private img_auth.php wikis,
 * Extension:AWS (Amazon S3 / Cloudflare R2 / MinIO / COS / OSS), and multi-tenant
 * Swift/S3 wiki farms (such as Miraheze) work with zero extra container or bucket ACL setup.
 * Also supports an explicit $wgHenXSocialFileBackend or custom $wgHenXSocialAvatarDir override.
 */
class SocialFileBackend {

	private string $container;
	private Config $config;
	private ?FileBackend $backend = null;
	private string $baseStorageDir = '';
	private string $basePublicUrl = '';
	private bool $dedicatedContainer = false;
	private bool $dirPrepared = false;

	/**
	 * @param string $container Logical sub-folder/container ('avatars' or 'covers')
	 * @param Config|null $config
	 */
	public function __construct( string $container, ?Config $config = null ) {
		$this->container = preg_replace( '/[^a-z0-9\-_]/', '', strtolower( $container ) ) ?: 'avatars';
		$this->config = $config ?? MediaWikiServices::getInstance()->getMainConfig();
	}

	/**
	 * Full standalone container name when using an explicit named FileBackend.
	 */
	public function getContainerName(): string {
		return 'henxsocial-' . $this->container;
	}

	/**
	 * Whether this instance writes into a standalone dedicated container
	 * (henxsocial-avatars / henxsocial-covers) instead of LocalRepo's public zone.
	 */
	public function usesDedicatedContainer(): bool {
		$this->getFileBackend();
		return $this->dedicatedContainer;
	}

	/**
	 * Return the active MediaWiki FileBackend instance without performing remote I/O on read paths.
	 */
	public function getFileBackend(): FileBackend {
		if ( $this->backend !== null ) {
			return $this->backend;
		}

		$services = MediaWikiServices::getInstance();
		$backendName = trim( (string)$this->config->get( 'HenXSocialFileBackend' ) );
		$customAvatarDir = $this->container === 'avatars'
			? trim( (string)$this->config->get( 'HenXSocialAvatarDir' ) )
			: '';

		if ( $backendName !== '' ) {
			$localRepo = $services->getRepoGroup()->getLocalRepo();
			$localBackend = $localRepo->getBackend();
			$zonePath = (string)$localRepo->getZonePath( 'public' );
			$zoneUrl = (string)$localRepo->getZoneUrl( 'public' );

			if ( $localBackend->getName() === $backendName && $zonePath !== '' && $zoneUrl !== '' ) {
				// Safeguard for Extension:AWS / S3: if $wgHenXSocialFileBackend matches LocalRepo's
				// own backend name, reuse LocalRepo's mapped 'public' zone instead of trying to
				// access an unmapped standalone S3 container/bucket.
				$backend = $localBackend;
				$this->baseStorageDir = rtrim( $zonePath, '/' ) . '/henxsocial/' . $this->container;
				$this->basePublicUrl = rtrim( $zoneUrl, '/' ) . '/henxsocial/' . $this->container;
				$this->dedicatedContainer = false;
			} else {
				$backend = $services->getFileBackendGroup()->get( $backendName );
				$this->baseStorageDir = $backend->getContainerStoragePath( $this->getContainerName() );

				$uploadBase = rtrim( (string)$this->config->get( 'UploadBaseUrl' ), '/' );
				$uploadPath = rtrim( (string)$this->config->get( 'UploadPath' ), '/' );
				$prefix = $uploadBase !== '' ? $uploadBase . $uploadPath : $uploadPath;
				$this->basePublicUrl = $prefix . '/' . $this->getContainerName();
				$this->dedicatedContainer = true;
			}
		} elseif ( $customAvatarDir !== '' ) {
			$localDir = rtrim( $customAvatarDir, '/\\' );
			$backend = new FSFileBackend( [
				'name' => $this->getContainerName() . '-custom',
				'wikiId' => WikiMap::getCurrentWikiId(),
				'lockManager' => new NullLockManager( [] ),
				'containerPaths' => [
					$this->getContainerName() => $localDir,
				],
				'fileMode' => 0664,
				'directoryMode' => 0775,
				'obResetFunc' => 'wfResetOutputBuffers',
				'streamMimeFunc' => [ \StreamFile::class, 'contentTypeFromPath' ],
				'statusWrapper' => [ Status::class, 'wrap' ],
			] );
			$this->baseStorageDir = $backend->getContainerStoragePath( $this->getContainerName() );

			$uploadBase = rtrim( (string)$this->config->get( 'UploadBaseUrl' ), '/' );
			$uploadPath = rtrim( (string)$this->config->get( 'UploadPath' ), '/' );
			$prefix = $uploadBase !== '' ? $uploadBase . $uploadPath : $uploadPath;
			$this->basePublicUrl = $prefix . '/henxsocial/' . $this->container;
			$this->dedicatedContainer = false;
		} else {
			$localRepo = $services->getRepoGroup()->getLocalRepo();
			$zonePath = (string)$localRepo->getZonePath( 'public' );
			$zoneUrl = (string)$localRepo->getZoneUrl( 'public' );

			if ( $zonePath !== '' && $zoneUrl !== '' ) {
				$backend = $localRepo->getBackend();
				$this->baseStorageDir = rtrim( $zonePath, '/' ) . '/henxsocial/' . $this->container;
				$this->basePublicUrl = rtrim( $zoneUrl, '/' ) . '/henxsocial/' . $this->container;
			} else {
				$uploadDir = rtrim( (string)$this->config->get( 'UploadDirectory' ), '/\\' );
				$backend = new FSFileBackend( [
					'name' => $this->getContainerName() . '-local',
					'wikiId' => WikiMap::getCurrentWikiId(),
					'lockManager' => new NullLockManager( [] ),
					'containerPaths' => [
						$this->getContainerName() => $uploadDir . '/henxsocial/' . $this->container,
					],
					'fileMode' => 0664,
					'directoryMode' => 0775,
					'obResetFunc' => 'wfResetOutputBuffers',
					'streamMimeFunc' => [ \StreamFile::class, 'contentTypeFromPath' ],
					'statusWrapper' => [ Status::class, 'wrap' ],
				] );
				$this->baseStorageDir = $backend->getContainerStoragePath( $this->getContainerName() );
				$uploadBase = rtrim( (string)$this->config->get( 'UploadBaseUrl' ), '/' );
				$uploadPath = rtrim( (string)$this->config->get( 'UploadPath' ), '/' );
				$prefix = $uploadBase !== '' ? $uploadBase . $uploadPath : $uploadPath;
				$this->basePublicUrl = $prefix . '/henxsocial/' . $this->container;
			}
			$this->dedicatedContainer = false;
		}

		$this->backend = $backend;
		return $backend;
	}

	/**
	 * Prepare storage container/directory lazily right before write operations.
	 * Avoids remote HeadBucket/directoryExists round-trips on read-only page views.
	 */
	private function ensurePrepared(): void {
		if ( $this->dirPrepared ) {
			return;
		}
		$backend = $this->getFileBackend();
		$backend->prepare( [ 'dir' => $this->baseStorageDir ] );
		$this->dirPrepared = true;
	}

	/**
	 * Determine explicit Content-Type header for object storage backends (S3/R2/COS/OSS/Swift).
	 */
	private static function contentTypeForFilename( string $filename ): string {
		$ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
		switch ( $ext ) {
			case 'webp':
				return 'image/webp';
			case 'png':
				return 'image/png';
			case 'jpg':
			case 'jpeg':
				return 'image/jpeg';
			case 'gif':
				return 'image/gif';
			case 'svg':
				return 'image/svg+xml';
			default:
				return 'application/octet-stream';
		}
	}

	/**
	 * Normalized storage path for a single-segment filename in this container.
	 */
	public function getStoragePath( string $filename ): string {
		$safe = basename( $filename );
		$this->getFileBackend();
		return $this->baseStorageDir . '/' . $safe;
	}

	/**
	 * Check whether a file exists in this backend container.
	 */
	public function fileExists( string $filename ): bool {
		$backend = $this->getFileBackend();
		return (bool)$backend->fileExists( [ 'src' => $this->getStoragePath( $filename ) ] );
	}

	/**
	 * Store (or overwrite) a local temp file into the backend container with explicit Content-Type.
	 */
	public function storeTempFile( string $tempSrcPath, string $destFilename ): Status {
		$this->ensurePrepared();
		$backend = $this->getFileBackend();
		$status = $backend->quickStore( [
			'src' => $tempSrcPath,
			'dst' => $this->getStoragePath( $destFilename ),
			'overwrite' => true,
			'headers' => [
				'content-type' => self::contentTypeForFilename( $destFilename ),
			],
		] );
		return Status::wrap( $status );
	}

	/**
	 * Store (or overwrite) raw string contents directly into the backend container with explicit Content-Type.
	 */
	public function storeContent( string $content, string $destFilename ): Status {
		$this->ensurePrepared();
		$backend = $this->getFileBackend();
		$status = $backend->quickCreate( [
			'content' => $content,
			'dst' => $this->getStoragePath( $destFilename ),
			'overwrite' => true,
			'overwriteSame' => true,
			'headers' => [
				'content-type' => self::contentTypeForFilename( $destFilename ),
			],
		] );
		return Status::wrap( $status );
	}

	/**
	 * Delete a single file from the backend container without an extra HeadObject/stat round-trip.
	 */
	public function deleteIfExists( string $filename ): void {
		$safe = basename( $filename );
		if ( $safe === '' ) {
			return;
		}
		$backend = $this->getFileBackend();
		$backend->quickDelete( [
			'src' => $this->getStoragePath( $safe ),
			'ignoreMissingSource' => true,
		] );
	}

	/**
	 * Batch-delete multiple filenames in a single FileBackend operation batch.
	 *
	 * @param string[] $filenames
	 */
	public function deleteFiles( array $filenames ): void {
		$ops = [];
		foreach ( array_unique( $filenames ) as $filename ) {
			$safe = basename( (string)$filename );
			if ( $safe === '' ) {
				continue;
			}
			$ops[] = [
				'op' => 'delete',
				'src' => $this->getStoragePath( $safe ),
				'ignoreMissingSource' => true,
			];
		}
		if ( $ops !== [] ) {
			$this->getFileBackend()->doQuickOperations( $ops );
		}
	}

	/**
	 * Delete all files in this container matching a regex pattern (e.g. /^c12_\d+\./).
	 * Prefer deleteIfExists()/deleteFiles() with known filenames on object storage (S3/Swift)
	 * to avoid ListObjects scans.
	 */
	public function deleteMatching( string $pattern ): void {
		$backend = $this->getFileBackend();
		$dir = $this->baseStorageDir;
		$iter = $backend->getFileList( [ 'dir' => $dir ] );
		if ( !$iter ) {
			return;
		}
		$toDelete = [];
		foreach ( $iter as $relFile ) {
			$name = basename( (string)$relFile );
			if ( preg_match( $pattern, $name ) ) {
				$toDelete[] = $name;
			}
		}
		$this->deleteFiles( $toDelete );
	}

	/**
	 * Resolve public HTTP URL for a stored file in this container.
	 */
	public function getPublicUrl( string $filename ): string {
		$safe = rawurlencode( basename( $filename ) );

		if ( $this->container === 'avatars' ) {
			$customUrl = trim( (string)$this->config->get( 'HenXSocialAvatarUrlPath' ) );
			if ( $customUrl !== '' ) {
				return rtrim( $customUrl, '/' ) . '/' . $safe;
			}
		}

		$this->getFileBackend();
		return $this->basePublicUrl . '/' . $safe;
	}
}
