<?php
/**
 * Contact form settings for the ILUHIN TOOLS module "Заявки и формы", which receives the forms.
 *
 * @package   Iluhin
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/** Requests are mailed to the address from Contacts settings. */
add_filter(
	'iluhin_tools_lead_to',
	function ( $to ) {
		$own = iluhin_get( 'contact', 'form_to' );
		return is_email( $own ) ? $own : $to;
	}
);
