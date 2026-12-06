<?php
/**
 * Contains the Upgrade_Notice class.
 *
 * @package skautis-integration
 */

declare( strict_types=1 );

namespace Skautis_Integration\Admin;

use PHPMD\Attribute\SuppressWarnings;
use PHPMD\Rule\Design\ExitExpression;
use Skautis_Integration\Utils\Helpers;

/**
 * Tells the site managers that version 2.0 of the plugin will require WordPress 7.0 and PHP 8.3.
 *
 * The notice is shown in the whole administration until the manager hides it. It is a warning when the site does not meet the requirements yet.
 *
 * @phan-constructor-used-for-side-effects
 */
final class Upgrade_Notice {

	/**
	 * The user meta that marks the notice as hidden by the user.
	 */
	const DISMISSED_META = SKAUTIS_INTEGRATION_NAME . '_upgrade_2_notice_dismissed';

	/**
	 * The admin-post action that hides the notice.
	 */
	const DISMISS_ACTION = SKAUTIS_INTEGRATION_NAME . '_dismiss_upgrade_2_notice';

	/**
	 * The WordPress version required by version 2.0.
	 */
	const REQUIRED_WP_VERSION = '7.0';

	/**
	 * The PHP version required by version 2.0.
	 */
	const REQUIRED_PHP_VERSION = '8.3';

	/**
	 * Intializes all hooks used by the object.
	 */
	public function __construct() {
		add_action( 'admin_notices', array( self::class, 'print_notice' ) );
		add_action( 'admin_post_' . self::DISMISS_ACTION, array( self::class, 'dismiss' ) );
	}

	/**
	 * Returns whether the site meets the requirements of version 2.0.
	 */
	public static function meets_requirements(): bool {
		return version_compare( get_bloginfo( 'version' ), self::REQUIRED_WP_VERSION, '>=' ) && version_compare( PHP_VERSION, self::REQUIRED_PHP_VERSION, '>=' );
	}

	/**
	 * Prints the notice for the site managers who did not hide it.
	 *
	 * @return void
	 */
	public static function print_notice() {
		if ( ! Helpers::user_is_skautis_manager() || '' !== strval( get_user_meta( get_current_user_id(), self::DISMISSED_META, true ) ) ) {
			return;
		}

		$ready = self::meets_requirements();
		/* translators: 1: The required WordPress version 2: The required PHP version */
		$message = sprintf( __( 'Připravujeme verzi 2.0 pluginu skautIS integrace. Bude vyžadovat WordPress %1$s nebo novější a PHP %2$s nebo novější.', 'skautis-integration' ), self::REQUIRED_WP_VERSION, self::REQUIRED_PHP_VERSION );
		if ( $ready ) {
			$message .= ' ' . __( 'Váš web tyto požadavky splňuje.', 'skautis-integration' );
		} else {
			/* translators: 1: The WordPress version of the site 2: The PHP version of the site */
			$message .= ' ' . sprintf( __( 'Váš web má WordPress %1$s a PHP %2$s. Dokud je neaktualizujete, verzi 2.0 nepůjde nainstalovat; o aktualizaci PHP požádejte svůj hosting.', 'skautis-integration' ), get_bloginfo( 'version' ), PHP_VERSION );
		}

		$dismiss_url = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::DISMISS_ACTION ), self::DISMISS_ACTION );
		echo '<div class="notice ' . ( $ready ? 'notice-info' : 'notice-warning' ) . '"><p>' . esc_html( $message ) . '</p><p><a href="' . esc_url( $dismiss_url ) . '">' . esc_html__( 'Rozumím, už nezobrazovat', 'skautis-integration' ) . '</a></p></div>';
	}

	/**
	 * Hides the notice for the current user and returns back.
	 *
	 * @return void
	 */
	#[SuppressWarnings( ExitExpression::class )]
	public static function dismiss() {
		check_admin_referer( self::DISMISS_ACTION );
		update_user_meta( get_current_user_id(), self::DISMISSED_META, '1' );
		$referer = wp_get_referer();
		wp_safe_redirect( false !== $referer ? $referer : admin_url() );
		exit();
	}
}
