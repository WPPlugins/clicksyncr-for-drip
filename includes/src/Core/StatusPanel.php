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


final class StatusPanel {

	private const SETTINGS_URL = 'https://www.getdrip.com/login';
	private const LEARN_URL    = 'https://clicksyncr.com/integrations/drip';

	public static function heading(): string {
		return __( 'Override for this form', 'clicksyncr-for-drip' );
	}

	public static function status_label(): string {
		return __( 'Subscriber status', 'clicksyncr-for-drip' );
	}

	public static function consent_label(): string {
		return __( 'Consent field', 'clicksyncr-for-drip' );
	}

	public static function consent_placeholder(): string {
		return __( 'Not used', 'clicksyncr-for-drip' );
	}

	public static function kept_state(): string {
		return '';
	}

	public static function consent_description(): string {
		return __( 'Ticked subscribes them. Unticked sends nothing to Drip.', 'clicksyncr-for-drip' );
	}

	public static function banner( string $api_key, string $group_id = '' ): string {
		return self::banner_for( Catalog::double_optin( $api_key, $group_id ) );
	}

	public static function intro( string $api_key, string $group_id = '' ): string {
		return self::banner( $api_key, $group_id ) . self::hinge_html();
	}

	public static function hinge_html(): string {
		return '<p style="margin:14px 0 2px;font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#787c82">'
			. esc_html( self::heading() ) . '</p>';
	}

	/**
	 * @return array<string,string>
	 */
	public static function status_options( string $api_key, string $group_id = '' ): array {
		return self::status_options_for( Catalog::double_optin( $api_key, $group_id ) );
	}

	public static function banner_for( ?bool $double_optin ): string {
		if ( true === $double_optin ) {
			$state   = __( 'On', 'clicksyncr-for-drip' );
			$outcome = __( 'This campaign asks new subscribers to confirm by email before Drip starts sending. Choose "Added right away" below to skip that confirmation for this form.', 'clicksyncr-for-drip' );
			$badge   = 'background:#fcf0e3;border-color:#dba617;color:#8a5700';
		} elseif ( false === $double_optin ) {
			$state   = __( 'Off', 'clicksyncr-for-drip' );
			$outcome = __( 'This campaign starts sending as soon as a subscriber joins, with no confirmation email.', 'clicksyncr-for-drip' );
			$badge   = 'background:#edfaef;border-color:#00a32a;color:#00450c';
		} else {
			$state   = __( 'Unknown', 'clicksyncr-for-drip' );
			$outcome = __( 'Choose a campaign to see whether Drip asks new subscribers to confirm by email first.', 'clicksyncr-for-drip' );
			$badge   = 'background:#fff;border-color:#c3c4c7;color:#50575e';
		}

		return '<div style="border:1px solid #c5d9ed;background:#f0f6fc;border-radius:6px;padding:12px 14px;margin:12px 0">'
			. '<div style="font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#135e96">'
			. esc_html__( 'This campaign\'s Drip setting', 'clicksyncr-for-drip' )
			. '</div>'
			. '<p style="margin:8px 0 0;font-size:14px"><strong>'
			. esc_html__( 'Double opt-in', 'clicksyncr-for-drip' )
			. '</strong> <span style="' . esc_attr( $badge ) . ';border-width:1px;border-style:solid;border-radius:999px;padding:1px 9px;font-size:11px;font-weight:700">'
			. esc_html( $state )
			. '</span></p>'
			. '<p style="margin:6px 0 0;color:#50575e">' . esc_html( $outcome ) . '</p>'
			. '<p style="margin:9px 0 0">'
			. '<a href="' . esc_url( self::SETTINGS_URL ) . '" target="_blank" rel="noopener">'
			. esc_html__( 'Change in Drip', 'clicksyncr-for-drip' ) . ' &#8599;</a>'
			. '<span style="display:inline-block;width:16px"></span>'
			. '<a href="' . esc_url( self::LEARN_URL ) . '" target="_blank" rel="noopener">'
			. esc_html__( 'Learn more', 'clicksyncr-for-drip' ) . ' &#8599;</a>'
			. '</p></div>';
	}

	/**
	 * @return array<string,string>
	 */
	public static function status_options_for( ?bool $double_optin ): array {
		$account = true === $double_optin
			? __( 'Use campaign setting (Drip asks them to confirm)', 'clicksyncr-for-drip' )
			: __( 'Use campaign setting (Drip decides)', 'clicksyncr-for-drip' );

		return array(
			StatusPreference::Account     => $account,
			StatusPreference::Active      => __( 'Added right away (skips Drip\'s confirmation email)', 'clicksyncr-for-drip' ),
			StatusPreference::Unconfirmed => __( 'Not synced - nothing is sent to Drip', 'clicksyncr-for-drip' ),
		);
	}

	public static function confirmation_setting(): string {
		return 'campaign';
	}

	public static function confirmation_managed(): string {
		return __( 'Double opt-in is a setting of each Drip email campaign.', 'clicksyncr-for-drip' );
	}

	public static function confirmation_note(): string {
		return __( 'Drip subscribers are Active, Unsubscribed or Undeliverable. When a campaign requires confirmation, new subscribers get Drip\'s confirmation email first. The API can skip that email per subscription.', 'clicksyncr-for-drip' );
	}

	public static function status_explanation(): string {
		return __( 'Use campaign setting follows the campaign\'s double opt-in. Added right away turns double opt-in off for that subscription, so the confirmation email is skipped. Not synced sends nothing to Drip. When a consent field is chosen, it decides instead: see Consent field.', 'clicksyncr-for-drip' );
	}
}
