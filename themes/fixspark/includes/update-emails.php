<?php
/**
 * Disable the "plugins updated" notification emails.
 *
 * WordPress emails the admin address every time the background updater
 * installs plugin (or theme) updates. On this site that mail is noise:
 * updates are reviewed manually, so the "X plugins were updated" letter
 * and its debug/report siblings are silenced here.
 *
 * Filters used (all core, no third-party dependency):
 * - `auto_plugin_update_send_email`       — plugin auto-update result email;
 * - `auto_theme_update_send_email`        — theme auto-update result email;
 * - `auto_plugin_theme_update_email`      — combined plugin + theme result email;
 * - `automatic_updates_send_debug_email`  — background updater debug report;
 * - `auto_core_update_send_email`         — core auto-update result email;
 * - `send_core_update_notification_email` — "WordPress update available" email.
 *
 * Updates themselves keep working; only the notifications are off.
 *
 * @package FixSpark
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Plugin / theme background update result emails
 * ---------------------------------------------------------------------- */

add_filter( 'auto_plugin_update_send_email', '__return_false' );
add_filter( 'auto_theme_update_send_email', '__return_false' );

/**
 * Drop the combined plugin + theme update email before wp_mail() runs.
 *
 * The filter receives the wp_mail() argument array. Clearing the recipient
 * makes core's wp_mail() call a no-op instead of returning an error.
 *
 * @param array $email wp_mail() arguments: to, subject, message, headers.
 * @return array
 */
add_filter(
	'auto_plugin_theme_update_email',
	static function ( $email ) {
		if ( is_array( $email ) ) {
			$email['to'] = '';
		}

		return $email;
	}
);

/* -------------------------------------------------------------------------
 * Core update notifications and the updater debug report
 * ---------------------------------------------------------------------- */

add_filter( 'automatic_updates_send_debug_email', '__return_false' );
add_filter( 'auto_core_update_send_email', '__return_false' );
add_filter( 'send_core_update_notification_email', '__return_false' );
