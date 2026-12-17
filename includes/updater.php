<?php
/**
 * Updates from the public GitHub repository, with signed release packages. No setup needed.
 *
 * How it works:
 * - The plugin header has "Update URI: https://github.com/bombadilloo/gg-admin-brand", so
 *   WordPress asks this file (filter update_plugins_github.com) whether there's a new version.
 * - The latest GitHub release must have two assets: gg-admin-brand.zip and gg-admin-brand.zip.sig
 *   (made by bin/release.sh). The tag is the version, e.g. v3.2.0.
 * - Before installing, the zip's Ed25519 signature is checked against the public key below.
 *   A package that isn't signed with Good Going's release key is refused, so nobody else can
 *   push an update to the sites, even though the repository is public.
 * - Optional: define( 'GG_ADMIN_BRAND_GITHUB_TOKEN', '...' ) in wp-config.php raises GitHub's
 *   rate limit (60 unauthenticated requests per hour per server IP). Rarely needed: each site
 *   asks at most every 6 hours.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GG_ADMIN_BRAND_REPO', 'bombadilloo/gg-admin-brand' );
define( 'GG_ADMIN_BRAND_RELEASE_PUBLIC_KEY', '5bvg9Zp1dqYDXFFGWcGvvgs7Q3Cqi2WYGea3LCWxx0k=' );
define( 'GG_ADMIN_BRAND_ZIP_ASSET', 'gg-admin-brand.zip' );
define( 'GG_ADMIN_BRAND_RELEASE_CACHE', 'gg_admin_brand_latest_release' );

/** Optional GitHub token from wp-config.php (only raises the rate limit), or ''. */
function gg_ab_github_token() {
	return defined( 'GG_ADMIN_BRAND_GITHUB_TOKEN' ) ? trim( (string) GG_ADMIN_BRAND_GITHUB_TOKEN ) : '';
}

/** Headers for GitHub API requests. */
function gg_ab_github_headers() {
	$headers = array(
		'Accept'               => 'application/vnd.github+json',
		'X-GitHub-Api-Version' => '2022-11-28',
		'User-Agent'           => 'good-plugin-updater',
	);
	if ( '' !== gg_ab_github_token() ) {
		$headers['Authorization'] = 'Bearer ' . gg_ab_github_token();
	}
	return $headers;
}

/**
 * Latest release from GitHub, cached for 6 hours (1 hour after a failure).
 *
 * @return array|null { version, notes, url, published, zip, sig } or null when unavailable.
 */
function gg_ab_latest_release( $force = false ) {
	if ( ! $force ) {
		$cached = get_site_transient( GG_ADMIN_BRAND_RELEASE_CACHE );
		if ( false !== $cached ) {
			return $cached ? $cached : null;
		}
	}

	$response = wp_remote_get(
		'https://api.github.com/repos/' . GG_ADMIN_BRAND_REPO . '/releases/latest',
		array( 'timeout' => 10, 'headers' => gg_ab_github_headers() )
	);

	$release = null;
	if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
		$data   = json_decode( wp_remote_retrieve_body( $response ), true );
		$assets = array();
		foreach ( (array) ( $data['assets'] ?? array() ) as $asset ) {
			$assets[ $asset['name'] ] = $asset['browser_download_url']; // Public download link.
		}
		$zip = $assets[ GG_ADMIN_BRAND_ZIP_ASSET ] ?? '';
		$sig = $assets[ GG_ADMIN_BRAND_ZIP_ASSET . '.sig' ] ?? '';

		if ( $zip && $sig && ! empty( $data['tag_name'] ) ) {
			$release = array(
				'version'   => ltrim( $data['tag_name'], 'vV' ),
				'notes'     => (string) ( $data['body'] ?? '' ),
				'url'       => (string) ( $data['html_url'] ?? '' ),
				'published' => (string) ( $data['published_at'] ?? '' ),
				'zip'       => $zip,
				'sig'       => $sig,
			);
		}
	}

	set_site_transient( GG_ADMIN_BRAND_RELEASE_CACHE, $release ? $release : '', $release ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
	return $release;
}

// "Check again" on Dashboard > Updates also refreshes our release cache.
add_action( 'load-update-core.php', function () {
	if ( isset( $_GET['force-check'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		delete_site_transient( GG_ADMIN_BRAND_RELEASE_CACHE );
	}
} );

// Tell WordPress about the latest version (WordPress compares it with the installed one).
add_filter( 'update_plugins_github.com', function ( $update, $plugin_data, $plugin_file ) {
	if ( GG_ADMIN_BRAND_BASENAME !== $plugin_file ) {
		return $update;
	}
	$release = gg_ab_latest_release();
	if ( ! $release ) {
		return $update;
	}
	return array(
		'slug'         => 'gg-admin-brand',
		'version'      => $release['version'],
		'url'          => $release['url'],
		'package'      => $release['zip'],
		'requires_php' => '7.4',
		'icons'        => array( 'default' => GG_ADMIN_BRAND_URL . '/assets/logo-planet-payoff.png' ),
	);
}, 10, 3 );

// "View details" popup on the Plugins / Updates screens.
add_filter( 'plugins_api', function ( $result, $action, $args ) {
	if ( 'plugin_information' !== $action || 'gg-admin-brand' !== ( $args->slug ?? '' ) ) {
		return $result;
	}
	$release = gg_ab_latest_release();
	$data    = get_plugin_data( GG_ADMIN_BRAND_FILE, false, false );
	return (object) array(
		'name'          => $data['Name'],
		'slug'          => 'gg-admin-brand',
		'version'       => $release ? $release['version'] : $data['Version'],
		'author'        => '<a href="https://goodgoing.dk">Good Going</a>',
		'homepage'      => 'https://goodgoing.dk',
		'requires_php'  => '7.4',
		'last_updated'  => $release ? $release['published'] : '',
		'sections'      => array(
			'description' => esc_html( $data['Description'] ),
			'changelog'   => $release && $release['notes'] ? wpautop( esc_html( $release['notes'] ) ) : 'Ingen noter til denne version.',
		),
	);
}, 10, 3 );

/**
 * Download a public release asset to a temp file (follows GitHub's redirect to its file storage).
 *
 * @return string|WP_Error Temp file path.
 */
function gg_ab_download_asset( $url ) {
	$tmp = wp_tempnam( 'good-plugin' );
	$res = wp_safe_remote_get(
		$url,
		array( 'timeout' => 60, 'redirection' => 5, 'stream' => true, 'filename' => $tmp, 'headers' => array( 'User-Agent' => 'good-plugin-updater' ) )
	);
	if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
		wp_delete_file( $tmp );
		return new WP_Error( 'gg_download_failed', 'Good Plugin: opdateringen kunne ikke hentes fra GitHub.' );
	}
	return $tmp;
}

/** True when $signature_file holds a valid Ed25519 signature of $zip_file by the release key. */
function gg_ab_verify_signature( $zip_file, $signature_file ) {
	if ( ! function_exists( 'sodium_crypto_sign_verify_detached' ) ) {
		return false;
	}
	$signature  = base64_decode( trim( (string) file_get_contents( $signature_file ) ), true ); // phpcs:ignore
	$public_key = base64_decode( GG_ADMIN_BRAND_RELEASE_PUBLIC_KEY, true );
	if ( false === $signature || SODIUM_CRYPTO_SIGN_BYTES !== strlen( $signature ) ) {
		return false;
	}
	return sodium_crypto_sign_verify_detached( $signature, (string) file_get_contents( $zip_file ), $public_key ); // phpcs:ignore
}

// Download our package ourselves and refuse it unless the signature checks out.
add_filter( 'upgrader_pre_download', function ( $reply, $package ) {
	$release = gg_ab_latest_release();
	if ( ! $release || $package !== $release['zip'] ) {
		return $reply;
	}

	$zip = gg_ab_download_asset( $release['zip'] );
	if ( is_wp_error( $zip ) ) {
		return $zip;
	}
	$sig = gg_ab_download_asset( $release['sig'] );
	if ( is_wp_error( $sig ) ) {
		wp_delete_file( $zip );
		return $sig;
	}

	$valid = gg_ab_verify_signature( $zip, $sig );
	wp_delete_file( $sig );
	if ( ! $valid ) {
		wp_delete_file( $zip );
		return new WP_Error( 'gg_bad_signature', 'Good Plugin: opdateringen er ikke signeret af Good Going og blev afvist.' );
	}
	return $zip;
}, 10, 2 );
