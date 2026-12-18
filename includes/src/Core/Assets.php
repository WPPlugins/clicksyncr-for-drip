<?php
/**
 * @package   clicksyncr-for-drip
 * @author    clicksyncr
 * @copyright 2026 ClickSyncr
 * @license   GPL-2.0-or-later
 */

declare(strict_types=1);

namespace ClickSyncr\Drip\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


final class Assets {

	/**
	 * @var array<string,string>
	 */
	private static array $seen = array();

	public static function panel( string $builder ): void {
		$nonce = wp_create_nonce( 'wp_rest' );
		wp_enqueue_style( 'clicksyncr-dr-admin', SYNCR_DR_ASSETS . 'css/admin.css', array(), self::version( SYNCR_DR_DIR . 'assets/css/admin.css' ) );
		wp_enqueue_script( 'clicksyncr-dr-builder-panel', SYNCR_DR_ASSETS . 'js/builder-panel.js', array(), self::version( SYNCR_DR_DIR . 'assets/js/builder-panel.js' ), true );
		wp_enqueue_script( 'clicksyncr-dr-panel', SYNCR_DR_ASSETS . 'js/panel.js', array( 'clicksyncr-dr-builder-panel' ), self::version( SYNCR_DR_DIR . 'assets/js/panel.js' ), true );
		wp_localize_script(
			'clicksyncr-dr-panel',
			'syncrPanel_dr',
			array(
				'restUrl'   => esc_url_raw( rest_url( 'clicksyncr-dr/v1' ) ),
				'nonce'     => $nonce,
				'restNonce' => $nonce,
				'i18n'      => \ClickSyncr\Drip\Builders\CF7::i18n(),
			)
		);
		Provider::announce( $builder );
	}

	public static function version( string $path, ?bool $debug = null ): string {
		$debug = $debug ?? ( defined( 'WP_DEBUG' ) && WP_DEBUG );
		if ( ! $debug && isset( self::$seen[ $path ] ) ) {
			return self::$seen[ $path ];
		}
		$parts = array( SYNCR_DR_VER );
		if ( is_readable( $path ) ) {
			$parts[] = (string) filemtime( $path );
			$parts[] = substr( (string) hash_file( 'sha256', $path ), 0, 8 );
		}
		if ( $debug ) {
			$parts[] = (string) time();
		}
		$version = implode( '-', $parts );
		if ( ! $debug ) {
			self::$seen[ $path ] = $version;
		}

		return $version;
	}
}
