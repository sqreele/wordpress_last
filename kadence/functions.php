<?php
/**
 * Kadence functions and definitions
 *
 * This file must be parseable by PHP 5.2.
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package kadence
 */

define( 'KADENCE_VERSION', '1.4.5' );
define( 'KADENCE_MINIMUM_WP_VERSION', '6.0' );
define( 'KADENCE_MINIMUM_PHP_VERSION', '7.4' );

// Bail if requirements are not met.
if ( version_compare( $GLOBALS['wp_version'], KADENCE_MINIMUM_WP_VERSION, '<' ) || version_compare( phpversion(), KADENCE_MINIMUM_PHP_VERSION, '<' ) ) {
	require get_template_directory() . '/inc/back-compat.php';
	return;
}
// Include WordPress shims.
require get_template_directory() . '/inc/wordpress-shims.php';

// Load the `kadence()` entry point function.
require get_template_directory() . '/inc/class-theme.php';

// Load the `kadence()` entry point function.
require get_template_directory() . '/inc/functions.php';

// Initialize the theme.
call_user_func( 'Kadence\\kadence' );

if ( ! function_exists( 'add_google_fonts_display_strategy' ) ) {
	/**
	 * Ensure Google Fonts requests include a font-display strategy.
	 *
	 * @param string $src    Enqueued stylesheet URL.
	 * @param string $handle Enqueued stylesheet handle.
	 * @return string
	 */
	function add_google_fonts_display_strategy( $src, $handle ) {
		if ( false === strpos( $src, 'fonts.googleapis.com' ) ) {
			return $src;
		}

		$parts = wp_parse_url( $src );
		if ( isset( $parts['query'] ) ) {
			parse_str( $parts['query'], $query_args );
			if ( isset( $query_args['display'] ) ) {
				return $src;
			}
		}

		return add_query_arg( 'display', 'swap', $src );
	}
}
add_filter( 'style_loader_src', 'add_google_fonts_display_strategy', 10, 2 );


if ( ! function_exists( 'kadence_optimize_third_party_ad_scripts' ) ) {
	/**
	 * Add loading strategies to heavy third-party ad scripts.
	 *
	 * @param string $tag    The script tag.
	 * @param string $handle The script handle.
	 * @param string $src    Script source URL.
	 * @return string
	 */
	function kadence_optimize_third_party_ad_scripts( $tag, $handle, $src ) {
		if ( false === strpos( $src, 'googlesyndication.com' ) && false === strpos( $src, 'doubleclick.net' ) && false === strpos( $src, '/fujyg.js' ) ) {
			return $tag;
		}

		if ( false !== strpos( $tag, ' defer' ) || false !== strpos( $tag, ' async' ) ) {
			return $tag;
		}

		return str_replace( ' src=', ' defer src=', $tag );
	}
}
add_filter( 'script_loader_tag', 'kadence_optimize_third_party_ad_scripts', 10, 3 );


if ( ! function_exists( 'kadence_defer_non_critical_styles' ) ) {
	/**
	 * Load non-critical styles asynchronously to reduce render blocking.
	 *
	 * @param string $html   The link tag for the enqueued style.
	 * @param string $handle Style handle.
	 * @param string $href   Style source URL.
	 * @param string $media  Media attribute.
	 * @return string
	 */
	function kadence_defer_non_critical_styles( $html, $handle, $href, $media ) {
		$async_patterns = array(
			'style-blocks-',
			'ytprefs.min.css',
			'tribe-events.min.css',
			'rankmath.min.css',
			'pdpa-consent.css',
			'wc-blocks.css',
			'all-products.css',
		);

		$matched = false;
		foreach ( $async_patterns as $pattern ) {
			if ( false !== strpos( $href, $pattern ) ) {
				$matched = true;
				break;
			}
		}

		if ( ! $matched || false !== strpos( $html, "media='print'" ) || false !== strpos( $html, 'media="print"' ) ) {
			return $html;
		}

		return str_replace( "media='all'", 'media=\'print\' onload="this.media=\'all\'"', $html );
	}
}
add_filter( 'style_loader_tag', 'kadence_defer_non_critical_styles', 10, 4 );


if ( ! function_exists( 'kadence_dequeue_woo_css_on_non_woo_pages' ) ) {
	/**
	 * Skip loading Kadence's WooCommerce stylesheet on pages that have no WooCommerce
	 * content, eliminating ~21 KiB of unused CSS on every non-shop page.
	 */
	function kadence_dequeue_woo_css_on_non_woo_pages() {
		if ( ! function_exists( 'is_woocommerce' ) ) {
			return;
		}
		if ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) {
			return;
		}
		wp_dequeue_style( 'kadence-woocommerce' );
		wp_dequeue_style( 'kadence-account-woocommerce' );
	}
}
add_action( 'wp_enqueue_scripts', 'kadence_dequeue_woo_css_on_non_woo_pages', 100 );


if ( ! function_exists( 'kadence_dequeue_block_library_on_non_block_pages' ) ) {
	/**
	 * Remove the wp-block-library stylesheet on singular pages whose content
	 * contains no blocks, saving ~15 KiB on classic-content pages.
	 */
	function kadence_dequeue_block_library_on_non_block_pages() {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_post();
		if ( $post && ! has_blocks( $post->post_content ) ) {
			wp_dequeue_style( 'wp-block-library' );
			wp_dequeue_style( 'wp-block-library-theme' );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'kadence_dequeue_block_library_on_non_block_pages', 100 );

