<?php
/**
 * Good Going white label (replaces the White Label CMS plugin).
 *
 * - Agency vs client users (agency = administrator with a Good Going email domain).
 * - WordPress logo removed from the admin bar, WordPress version removed from the footer.
 * - Dashboard: own heading, only Good Going widgets, "Nyt fra Good Going" news widget.
 * - Clients: selected sidebar menus, submenus and admin bar items hidden.
 *
 * Settings live in includes/config.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * White-label settings (loaded once): defaults from config.php, overridden per site by
 * wp-content/good-wp-config.php (returns an array with only the keys to change).
 * That file lives outside the plugin folder, so plugin updates never overwrite it.
 */
function good_wp_config( $key = null ) {
	static $config = null;
	if ( null === $config ) {
		$config = require __DIR__ . '/config.php';
		$site   = WP_CONTENT_DIR . '/good-wp-config.php';
		if ( is_readable( $site ) ) {
			$overrides = include $site;
			if ( is_array( $overrides ) ) {
				$config = array_replace( $config, $overrides );
			}
		}
		$config = (array) apply_filters( 'good_wp_config', $config );
	}
	return null === $key ? $config : ( $config[ $key ] ?? null );
}

/**
 * Is the current user a Good Going (agency) user with the full admin?
 * Filter: good_wp_is_agency_user( bool $is_agency, WP_User $user ).
 */
function good_wp_is_agency_user() {
	static $is_agency = null;
	if ( null !== $is_agency ) {
		return $is_agency;
	}

	$user = wp_get_current_user();
	if ( ! $user || ! $user->exists() ) {
		return false; // Not cached: the user may not be set up yet this early.
	}

	$domain    = strtolower( (string) substr( strrchr( $user->user_email, '@' ), 1 ) );
	$is_agency = in_array( 'administrator', (array) $user->roles, true )
		&& in_array( $domain, array_map( 'strtolower', (array) good_wp_config( 'agency_email_domains' ) ), true );
	$is_agency = (bool) apply_filters( 'good_wp_is_agency_user', $is_agency, $user );

	return $is_agency;
}

/* -------------------------------------------------------------------------
 * Everyone
 * ---------------------------------------------------------------------- */

// Body class, so CSS can tell the two apart if ever needed.
add_filter( 'admin_body_class', function ( $classes ) {
	return $classes . ( good_wp_is_agency_user() ? ' gwp-agency ' : ' gwp-client ' );
} );

/** Remove admin bar nodes and everything nested under them. */
function good_wp_remove_admin_bar_nodes( $wp_admin_bar, array $ids ) {
	$nodes  = (array) $wp_admin_bar->get_nodes();
	$remove = array_flip( $ids );
	// Collect descendants: repeat until no new children are found.
	do {
		$added = false;
		foreach ( $nodes as $node ) {
			if ( $node->parent && isset( $remove[ $node->parent ] ) && ! isset( $remove[ $node->id ] ) ) {
				$remove[ $node->id ] = true;
				$added               = true;
			}
		}
	} while ( $added );
	foreach ( array_keys( $remove ) as $id ) {
		$wp_admin_bar->remove_node( $id );
	}
}

// Admin bar clean-up runs right before rendering, after every plugin has added its items.
add_action( 'wp_before_admin_bar_render', function () {
	global $wp_admin_bar;
	if ( ! $wp_admin_bar ) {
		return;
	}
	// Everyone: no WordPress logo (and its About/Learn/Support links).
	$ids = array( 'wp-logo' );
	// Clients: selected items hidden too.
	if ( ! good_wp_is_agency_user() ) {
		$ids = array_merge( $ids, (array) good_wp_config( 'client_hidden_admin_bar' ) );
	}
	good_wp_remove_admin_bar_nodes( $wp_admin_bar, $ids );
}, PHP_INT_MAX );

// No WordPress version in the admin footer.
add_filter( 'update_footer', '__return_empty_string', 11 );

/* -------------------------------------------------------------------------
 * Dashboard
 * ---------------------------------------------------------------------- */

// Heading: "Startside" instead of "Kontrolpanel" (the sidebar label is unchanged).
add_action( 'load-index.php', function () {
	add_filter( 'gettext', function ( $translation, $text, $domain ) {
		if ( 'Dashboard' === $text && 'default' === $domain ) {
			return good_wp_config( 'dashboard_title' );
		}
		return $translation;
	}, 10, 3 );
} );

// "Nyt fra Good Going" widget.
add_action( 'wp_dashboard_setup', function () {
	$news  = good_wp_config( 'news' );
	$title = sprintf(
		'<img class="gwp-news__icon" src="%s" alt="" width="18" height="18" /> %s',
		esc_url( good_wp_url( 'assets/rss-logo.png' ) ),
		esc_html( $news['title'] )
	);
	wp_add_dashboard_widget( 'good_wp_news', $title, 'good_wp_news_widget' );
}, 2001 );

/** Renders the news widget: latest posts from the Good Going feed (cached by WordPress for 12 hours). */
function good_wp_news_widget() {
	$news = good_wp_config( 'news' );

	include_once ABSPATH . WPINC . '/feed.php';
	$feed = fetch_feed( $news['feed'] );

	if ( $news['intro'] ) {
		echo '<p class="gwp-news__intro">' . esc_html( $news['intro'] ) . '</p>';
	}

	if ( is_wp_error( $feed ) ) {
		echo '<p class="gwp-news__empty">Nyhederne kunne ikke hentes lige nu. Prøv igen senere.</p>';
		return;
	}

	$items = $feed->get_items( 0, $feed->get_item_quantity( (int) $news['items'] ) );
	if ( ! $items ) {
		echo '<p class="gwp-news__empty">Der er ingen nyheder lige nu.</p>';
		return;
	}

	echo '<ul class="gwp-news__list">';
	foreach ( $items as $item ) {
		$excerpt = wp_trim_words( wp_strip_all_tags( html_entity_decode( (string) $item->get_description(), ENT_QUOTES, 'UTF-8' ) ), (int) $news['excerpt_words'], ' […]' );
		printf(
			'<li class="gwp-news__item"><a class="gwp-news__title" href="%1$s" target="_blank" rel="noopener">%2$s</a><span class="gwp-news__date">%3$s</span><p class="gwp-news__excerpt">%4$s</p></li>',
			esc_url( $item->get_permalink() ),
			esc_html( html_entity_decode( (string) $item->get_title(), ENT_QUOTES, 'UTF-8' ) ),
			esc_html( date_i18n( 'j. F Y', (int) $item->get_date( 'U' ) ) ),
			esc_html( $excerpt )
		);
	}
	echo '</ul>';
}

// Only Good Going widgets on the dashboard, for everyone. Runs last, after plugins add theirs.
add_action( 'wp_dashboard_setup', function () {
	global $wp_meta_boxes;
	$keep = (array) good_wp_config( 'dashboard_keep' );

	foreach ( (array) ( $wp_meta_boxes['dashboard'] ?? array() ) as $context => $priorities ) {
		foreach ( (array) $priorities as $priority => $widgets ) {
			foreach ( array_keys( (array) $widgets ) as $id ) {
				if ( ! in_array( $id, $keep, true ) ) {
					unset( $wp_meta_boxes['dashboard'][ $context ][ $priority ][ $id ] );
				}
			}
		}
	}
}, PHP_INT_MAX );

/* -------------------------------------------------------------------------
 * Clients only: hide sidebar menus (admin bar items: see wp_before_admin_bar_render above)
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', function () {
	if ( good_wp_is_agency_user() ) {
		return;
	}
	foreach ( (array) good_wp_config( 'client_hidden_menus' ) as $slug ) {
		remove_menu_page( $slug );
	}
	foreach ( (array) good_wp_config( 'client_hidden_submenus' ) as $parent => $subs ) {
		foreach ( (array) $subs as $sub ) {
			remove_submenu_page( $parent, $sub );
		}
	}
}, PHP_INT_MAX );
