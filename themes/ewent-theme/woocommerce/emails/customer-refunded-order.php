<?php
/**
 * Mail im ewent.-Look, Inhalt in includes/mails.php.
 *
 * @version 10.4.0
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
echo ewent_woo_mail( 'erstattet', $order, $email_heading ); // phpcs:ignore WordPress.Security.EscapeOutput
