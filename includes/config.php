<?php
/**
 * Good Going white-label settings: the one place to change what clients see.
 * Replaces the White Label CMS plugin's settings page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(

	/*
	 * Who gets the full, unrestricted admin ("agency" users).
	 * Administrators whose email ends in one of these domains. Everyone else is a client.
	 */
	'agency_email_domains' => array( 'goodgoing.dk' ),

	/* Dashboard heading (the page title on wp-admin/index.php). */
	'dashboard_title'      => 'Startside',

	/* "Nyt fra Good Going" dashboard widget. */
	'news'                 => array(
		'title'        => 'Nyt fra Good Going',
		'intro'        => 'Nyttige artikler til hjemmesideejere:',
		'feed'         => 'https://goodgoing.dk/feed',
		'items'        => 4,
		'excerpt_words'=> 45,
	),

	/*
	 * Dashboard widgets that are kept for everyone. Every other widget
	 * (WordPress, Elementor, Rank Math, WP Mail SMTP...) is removed.
	 */
	'dashboard_keep'       => array( 'good_wp_welcome', 'good_wp_news' ),

	/* Sidebar menus hidden from clients (top-level menu slugs). */
	'client_hidden_menus'  => array(
		'edit-comments.php',
		'hello-elementor',
		'users.php',
		'tools.php',
		'ai1wm_export',
		'advanced_db_cleaner',
		'edit.php?post_type=acf-field-group',
		'wp-mail-smtp',
	),

	/* Submenus hidden from clients: parent slug => array of submenu slugs. */
	'client_hidden_submenus' => array(
		'options-general.php' => array( 'mainwp_child_tab' ),
	),

	/* Admin bar items hidden from clients (node ids; their children go with them). */
	'client_hidden_admin_bar' => array(
		'comments',
		'rank-math',
		'wp-mail-smtp-menu',
	),

	/*
	 * Plugins clients can't see, deactivate or delete (plugin files, folder/file.php).
	 * Good WP always protects itself. These stay normal plugins, so they keep getting updates.
	 */
	'client_hidden_plugins' => array(
		'mainwp-child/mainwp-child.php',
		'safe-svg/safe-svg.php',
	),
);
