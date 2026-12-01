<?php
/**
 * Plugin Name:       OLIVE Site
 * Plugin URI:        https://github.com/masthan85/olivemineralwater
 * Description:       Layout fixes and redirects for the OLIVE Pure Mineral Water website.
 * Version:           1.2.10
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            OLIVE Pure Mineral Water
 * License:           GPL-2.0-or-later
 * Text Domain:       olive-site
 *
 * @package OliveSite
 */

defined( 'ABSPATH' ) || exit;

const OLIVE_SITE_VERSION = '1.2.10';

/**
 * Media item used for link previews when a page has no photo of its own: the
 * 750ml and 330ml Emerald Green bottles (olive-emerald-green-750ml-330ml-hd2.jpg).
 * Change it here if that photo is replaced in the media library.
 */
const OLIVE_SITE_PREVIEW_IMAGE_ID = 195;
require_once __DIR__ . '/includes/order-requests.php';
require_once __DIR__ . '/includes/form-emails.php';

/**
 * Stylesheets.
 *
 * site-fixes.css loads on every page and about.css on the About page. shop.css
 * styles the WooCommerce pages, so it loads only while WooCommerce is active.
 */
function olive_site_enqueue_styles(): void {
	$base = plugin_dir_url( __FILE__ ) . 'assets/css/';

	wp_enqueue_style( 'olive-site-fixes', $base . 'site-fixes.css', array(), OLIVE_SITE_VERSION );

	if ( is_page( 'about' ) ) {
		wp_enqueue_style( 'olive-about', $base . 'about.css', array( 'olive-site-fixes' ), OLIVE_SITE_VERSION );
	}

	if ( class_exists( 'WooCommerce' ) ) {
		wp_enqueue_style( 'olive-shop', $base . 'shop.css', array( 'olive-site-fixes' ), OLIVE_SITE_VERSION );
	}

	$is_account = function_exists( 'is_account_page' ) && is_account_page();
	if ( $is_account || is_page( 'login' ) ) {
		wp_enqueue_style( 'olive-account', $base . 'account.css', array( 'olive-site-fixes' ), OLIVE_SITE_VERSION );
	}
}
add_action( 'wp_enqueue_scripts', 'olive_site_enqueue_styles', 20 );

/**
 * Customer accounts.
 *
 * Shows "Create an account" beside "Sign in" on My Account, whatever the
 * WooCommerce setting says. WooCommerce makes the username and emails a link
 * to set the password, so customers only type their email address.
 */
add_filter( 'pre_option_woocommerce_enable_myaccount_registration', fn() => 'yes' );
add_filter( 'pre_option_woocommerce_registration_generate_username', fn() => 'yes' );
add_filter( 'pre_option_woocommerce_registration_generate_password', fn() => 'yes' );

/**
 * Plainer wording on the My Account sign-in and register forms.
 *
 * Matches WooCommerce's source strings (what the templates pass to __()), not
 * the words shown on screen, so a translation or a capitalised heading in the
 * theme does not stop it matching. Hooked to gettext_woocommerce, which runs
 * only for WooCommerce's own strings rather than for every string on the page.
 */
function olive_site_account_wording( string $translation, string $text ): string {
	if ( ! function_exists( 'is_account_page' ) || ! is_account_page() || is_user_logged_in() ) {
		return $translation;
	}

	$words = array(
		'Login'                     => 'Sign in',
		'Log in'                    => 'Sign in',
		'Register'                  => 'Create an account',
		'Username or email address' => 'Email address',
	);

	return $words[ $text ] ?? $translation;
}
add_filter( 'gettext_woocommerce', 'olive_site_account_wording', 20, 2 );

/**
 * Signed-in account menu: no Downloads tab, as nothing on sale is a download.
 *
 * @param array<string, string> $items Menu items, keyed by endpoint.
 * @return array<string, string>
 */
function olive_site_account_menu( array $items ): array {
	unset( $items['downloads'] );
	return $items;
}
add_filter( 'woocommerce_account_menu_items', 'olive_site_account_menu', 20 );

/**
 * Quick links under the greeting on the My Account dashboard. Styled in account.css.
 */
function olive_site_account_dashboard_links(): void {
	$links = array(
		array( 'orders', wc_get_account_endpoint_url( 'orders' ), 'Your orders', 'See what you have ordered and where it is.' ),
		array( 'addresses', wc_get_account_endpoint_url( 'edit-address' ), 'Delivery address', 'Keep your delivery and billing details up to date.' ),
		array( 'details', wc_get_account_endpoint_url( 'edit-account' ), 'Account details', 'Change your name, email address or password.' ),
		array( 'order', home_url( '/shop/' ), 'Shop and order', 'Choose your bottles and how many, then check out.' ),
	);

	echo '<ul class="olive-account-links">';
	foreach ( $links as list( $key, $url, $title, $text ) ) {
		printf(
			'<li class="olive-account-links__%1$s"><a href="%2$s"><strong>%3$s</strong><span>%4$s</span></a></li>',
			esc_attr( $key ),
			esc_url( $url ),
			esc_html( $title ),
			esc_html( $text )
		);
	}
	echo '</ul>';
}
add_action( 'woocommerce_account_dashboard', 'olive_site_account_dashboard_links' );

/**
 * Sharp product photos. WooCommerce's shop grid uses a 300 x 300 copy of each
 * photo, which the shop and Products pages stretch to about 430px wide, so the
 * labels looked soft. Use a 900 x 900 copy (still cropped square), sharp at
 * that width on high-density screens, and a 1200px-wide copy on product pages.
 * Jetpack makes these copies on demand, so nothing needs regenerating.
 *
 * @param array $size Width, height and crop.
 */
function olive_site_shop_thumbnail_size( array $size ): array {
	return array( 'width' => 900, 'height' => 900, 'crop' => 1 );
}
add_filter( 'woocommerce_get_image_size_thumbnail', 'olive_site_shop_thumbnail_size' );

/**
 * @param array $size Width, height and crop.
 */
function olive_site_product_image_size( array $size ): array {
	return array( 'width' => 1200, 'height' => 0, 'crop' => 0 );
}
add_filter( 'woocommerce_get_image_size_single', 'olive_site_product_image_size' );

/**
 * Quantity on the shop: each product's "Add to basket" button becomes a small
 * form with a quantity box (with - and + buttons), so customers choose how many
 * before adding them, without opening the product page.
 *
 * The form posts to WooCommerce's own add-to-cart handler, so it works without
 * JavaScript. Products that cannot be bought yet (no price, out of stock, or
 * with options to choose) keep WooCommerce's usual button.
 *
 * @param string    $content Block HTML.
 * @param array     $block   Parsed block.
 * @param \WP_Block $instance Block instance, with the product ID in its context.
 */
function olive_site_shop_quantity( string $content, array $block, $instance = null ): string {
	if ( is_admin() || ! function_exists( 'wc_get_product' ) ) {
		return $content;
	}

	$product_id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : (int) get_the_ID();
	$product    = $product_id ? wc_get_product( $product_id ) : null;
	if ( ! $product || ! $product->is_type( 'simple' ) || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return $content;
	}

	$max   = $product->get_max_purchase_quantity();
	$field = 'olive-qty-' . $product_id;
	$name  = wp_strip_all_tags( $product->get_name() );

	ob_start();
	?>
	<?php // No action: the form posts back to the page it is on, so customers stay on the shop. ?>
	<form class="olive-add-to-basket" method="post" enctype="multipart/form-data">
		<label class="screen-reader-text" for="<?php echo esc_attr( $field ); ?>"><?php echo esc_html( 'Quantity of ' . $name ); ?></label>
		<div class="olive-qty">
			<button type="button" class="olive-qty__step" data-step="-1" aria-label="<?php echo esc_attr( 'One fewer ' . $name ); ?>" tabindex="-1">&minus;</button>
			<input type="number" id="<?php echo esc_attr( $field ); ?>" name="quantity" value="1" min="1" step="1" inputmode="numeric"<?php echo $max > 0 ? ' max="' . esc_attr( (string) $max ) . '"' : ''; ?>>
			<button type="button" class="olive-qty__step" data-step="1" aria-label="<?php echo esc_attr( 'One more ' . $name ); ?>" tabindex="-1">+</button>
		</div>
		<button type="submit" name="add-to-cart" value="<?php echo esc_attr( (string) $product_id ); ?>" class="button wp-element-button olive-add-to-basket__button">Add to basket</button>
	</form>
	<?php
	return '<div class="wp-block-button wc-block-components-product-button olive-product-button">' . ob_get_clean() . '</div>';
}
add_filter( 'render_block_woocommerce/product-button', 'olive_site_shop_quantity', 10, 3 );

/**
 * The - and + buttons beside the shop's quantity boxes. Typing still works
 * without this.
 */
function olive_site_shop_quantity_script(): void {
	if ( is_admin() ) {
		return;
	}
	?>
	<script>
	document.addEventListener('click', function (event) {
		var button = event.target.closest('.olive-qty__step');
		if (!button) { return; }
		var input = button.parentNode.querySelector('input[type="number"]');
		var next = (parseInt(input.value, 10) || 1) + parseInt(button.getAttribute('data-step'), 10);
		var max = parseInt(input.getAttribute('max'), 10);
		if (next < 1) { next = 1; }
		if (max > 0 && next > max) { next = max; }
		input.value = next;
	});
	</script>
	<?php
}
add_action( 'wp_footer', 'olive_site_shop_quantity_script', 99 );

/**
 * Where an old or duplicate address should send the visitor, or null to leave it alone.
 *
 * Covers the .html addresses of the previous site and the duplicate pages the
 * site import created from links with query strings (order-query-1 and so on).
 *
 * @param string $path Request path, such as "/products.html".
 * @return string|null Site-relative target such as "/products/", or null.
 */
function olive_site_redirect_target( string $path ): ?string {
	$path = strtolower( trim( $path, '/' ) );

	if ( '' === $path ) {
		return null;
	}

	// With WooCommerce, customer accounts live on its My Account page.
	$account = class_exists( 'WooCommerce' ) ? '/my-account/' : '/account/';

	if ( preg_match( '/^order-query-\d+$/', $path ) ) {
		return '/order/';
	}

	if ( preg_match( '/^account-query-\d+$/', $path ) || 'account.html' === $path ) {
		return $account;
	}

	if ( 'account' === $path && '/my-account/' === $account ) {
		return $account;
	}

	$old_pages = array(
		'index.html'         => '/',
		'products.html'      => '/products/',
		'order.html'         => '/order/',
		'trade-enquiry.html' => '/trade-enquiry/',
		'about.html'         => '/about/',
		'delivery.html'      => '/delivery/',
		'track.html'         => '/track/',
		'login.html'         => '/login/',
		'operations.html'    => '/login/',
	);

	if ( isset( $old_pages[ $path ] ) ) {
		return $old_pages[ $path ];
	}

	// The previous site's staff operations pages (ops-orders.html and so on).
	// Nothing on the WordPress site uses this prefix.
	if ( preg_match( '/^ops-[a-z-]+\.html$/', $path ) ) {
		return '/login/';
	}

	return null;
}

/**
 * Sends old and duplicate addresses to the right page with a permanent redirect.
 *
 * Runs before WordPress's own canonical redirect so the mapping above always wins.
 */
function olive_site_redirect_old_addresses(): void {
	if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}

	$path = wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );

	if ( ! is_string( $path ) ) {
		return;
	}

	$target = olive_site_redirect_target( $path );

	if ( null !== $target ) {
		wp_safe_redirect( home_url( $target ), 301, 'OLIVE Site' );
		exit;
	}
}
add_action( 'template_redirect', 'olive_site_redirect_old_addresses', 1 );

/**
 * [olive_social_login]: the "Continue with Google" buttons on the My Account page.
 *
 * Shows Nextend Social Login's buttons to signed-out visitors once at least one
 * provider is set up in Nextend, and nothing before then, so the page never shows
 * a raw shortcode.
 */
function olive_site_social_login_shortcode(): string {
	if ( is_user_logged_in() || ! shortcode_exists( 'nextend_social_login' ) ) {
		return '';
	}

	return do_shortcode( '[nextend_social_login]' );
}
add_shortcode( 'olive_social_login', 'olive_site_social_login_shortcode' );

/**
 * App support: lets phones install the site as the OLIVE app, and lets the
 * Google Play version open the site full screen.
 *
 * - /?olive_sw=1 serves the service worker from the site root, so it can control every page.
 * - /?olive_offline=1 serves the page shown when there is no connection.
 * - /.well-known/assetlinks.json proves to Android that the Google Play app belongs to
 *   this site. assets/pwa/assetlinks.json holds the app's signing fingerprint.
 */
function olive_site_serve_app_files(): void {
	if ( is_admin() ) {
		return;
	}

	$dir = plugin_dir_path( __FILE__ ) . 'assets/pwa/';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only public files.
	$query = $_GET;
	$path  = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';

	$files = array();
	if ( isset( $query['olive_sw'] ) ) {
		$files = array( 'sw.js', 'application/javascript; charset=utf-8', array( 'Service-Worker-Allowed: /' ) );
	} elseif ( isset( $query['olive_offline'] ) ) {
		$files = array( 'offline.html', 'text/html; charset=utf-8', array() );
	} elseif ( '/.well-known/assetlinks.json' === $path ) {
		$files = array( 'assetlinks.json', 'application/json', array( 'Access-Control-Allow-Origin: *' ) );
	}

	if ( ! $files ) {
		return;
	}

	list( $file, $type, $extra ) = $files;
	if ( ! is_readable( $dir . $file ) ) {
		return; // Let WordPress answer (a 404) rather than send an empty 200.
	}

	status_header( 200 );
	header( 'Content-Type: ' . $type );
	header( 'Cache-Control: no-cache' );
	header( 'X-Content-Type-Options: nosniff' );
	foreach ( $extra as $line ) {
		header( $line );
	}
	readfile( $dir . $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
	exit;
}
add_action( 'init', 'olive_site_serve_app_files', 1 );

/**
 * Tells browsers about the app: manifest, colours and home-screen icons.
 */
function olive_site_app_head(): void {
	$base = plugin_dir_url( __FILE__ ) . 'assets/pwa/';
	printf( '<link rel="manifest" href="%s">' . "\n", esc_url( $base . 'manifest.json?ver=' . OLIVE_SITE_VERSION ) );
	echo '<meta name="theme-color" content="#184232">' . "\n";
	echo '<meta name="mobile-web-app-capable" content="yes">' . "\n";
	echo '<meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
	echo '<meta name="apple-mobile-web-app-title" content="OLIVE">' . "\n";
	echo '<meta name="apple-mobile-web-app-status-bar-style" content="default">' . "\n";
	printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( $base . 'apple-touch-icon.png' ) );
}
add_action( 'wp_head', 'olive_site_app_head', 2 );

/**
 * Registers the service worker once the page has loaded.
 */
function olive_site_register_service_worker(): void {
	if ( is_admin() ) {
		return;
	}
	?>
	<script>
	if ('serviceWorker' in navigator) {
		window.addEventListener('load', function () {
			navigator.serviceWorker.register('/?olive_sw=1', { scope: '/' }).catch(function () {});
		});
	}
	</script>
	<?php
}
add_action( 'wp_footer', 'olive_site_register_service_worker', 99 );

/**
 * Link previews.
 *
 * Adds Open Graph and Twitter card tags so a link shared on WhatsApp,
 * Facebook, LinkedIn or X shows the page title and the bottle photo.
 * Skipped when Jetpack already prints its own Open Graph tags.
 */
function olive_site_link_preview_tags(): void {
	if ( has_action( 'wp_head', 'jetpack_og_tags' ) ) {
		return;
	}

	$image = '';
	if ( is_singular() && has_post_thumbnail() ) {
		$image = (string) get_the_post_thumbnail_url( null, 'large' );
	}
	if ( '' === $image ) {
		$image = olive_site_preview_image()['url'];
	}

	$url  = is_singular() ? (string) get_permalink() : home_url( '/' );
	$tags = array(
		'og:type'      => is_front_page() ? 'website' : 'article',
		'og:site_name' => get_bloginfo( 'name' ),
		'og:title'     => wp_get_document_title(),
		'og:url'       => $url,
		'og:image'     => $image,
		'og:locale'    => 'en_GB',
	);

	foreach ( $tags as $property => $content ) {
		printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $property ), esc_attr( $content ) );
	}
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
}
add_action( 'wp_head', 'olive_site_link_preview_tags', 5 );

/**
 * The bottle photo for link previews, from the media library.
 *
 * Falls back to the photo's known address if the media item is missing, so a
 * preview never goes out without an image.
 *
 * @return array{url: string, width: int, height: int}
 */
function olive_site_preview_image(): array {
	$src = wp_get_attachment_image_src( OLIVE_SITE_PREVIEW_IMAGE_ID, 'large' );
	if ( is_array( $src ) && ! empty( $src[0] ) ) {
		return array(
			'url'    => (string) $src[0],
			'width'  => (int) $src[1],
			'height' => (int) $src[2],
		);
	}

	return array(
		'url'    => home_url( '/wp-content/uploads/2026/11/olive-emerald-green-750ml-330ml-hd2.jpg' ),
		'width'  => 1024,
		'height' => 948,
	);
}

/**
 * Link previews when Jetpack prints the Open Graph tags (as it does on the live site).
 *
 * Jetpack titles a page with its own name only ("My Account"), so a shared link
 * did not say whose site it was. The site name is added when it is missing.
 *
 * Jetpack uses a page's featured image, or else the first image it finds. On the
 * Home page that is the logo in the header, and on pages without a photo it is
 * the site icon, so a shared link showed the logo rather than a bottle. Those
 * fallbacks are swapped for the bottle photo; a real photo is left alone.
 *
 * @param array<string, mixed> $tags Open Graph and Twitter tags from Jetpack.
 * @return array<string, mixed>
 */
function olive_site_jetpack_preview_image( array $tags ): array {
	$site = (string) get_bloginfo( 'name' );
	if ( isset( $tags['og:title'] ) && '' !== $site && false === stripos( (string) $tags['og:title'], 'OLIVE' ) ) {
		$tags['og:title'] = $tags['og:title'] . ' | ' . $site;
	}

	$current  = isset( $tags['og:image'] ) ? (string) ( is_array( $tags['og:image'] ) ? reset( $tags['og:image'] ) : $tags['og:image'] ) : '';
	$fallback = '' === $current
		|| str_contains( $current, '/olive-logo' )
		|| str_contains( $current, '/olive-site-icon' )
		|| str_contains( $current, '/cropped-olive-logo' )
		|| str_contains( $current, 'blank.jpg' );

	if ( ! $fallback ) {
		return $tags;
	}

	$image                    = olive_site_preview_image();
	$tags['og:image']          = $image['url'];
	$tags['og:image:width']    = $image['width'];
	$tags['og:image:height']   = $image['height'];
	$tags['og:image:alt']      = 'OLIVE 750ml and 330ml glass bottles beside a mountain lake';
	$tags['twitter:image']     = $image['url'];
	$tags['twitter:image:alt'] = $tags['og:image:alt'];

	return $tags;
}
add_filter( 'jetpack_open_graph_tags', 'olive_site_jetpack_preview_image', 20 );
