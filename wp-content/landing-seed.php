<?php
/**
 * Seed the "Harmonic Equatorial Mount" landing page:
 * imports images from wp-content/landing-media/ and creates an al_landing post.
 * Run: docker compose run --rm wpcli eval-file wp-content/landing-seed.php
 * Idempotent.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! post_type_exists( 'al_landing' ) ) { WP_CLI::error( 'al_landing CPT not registered (activate theme first).' ); }

require_once ABSPATH . 'wp-admin/includes/image.php';

/* 1. Import images (idempotent via _al_source meta). */
$dir   = WP_CONTENT_DIR . '/landing-media';
$files = glob( $dir . '/*.jpg' );
sort( $files );
$by_name = array(); // basename => attachment URL

foreach ( $files as $file ) {
	$base = basename( $file );

	// Already imported?
	$existing = get_posts( array(
		'post_type' => 'attachment', 'posts_per_page' => 1, 'fields' => 'ids',
		'meta_key' => '_al_source', 'meta_value' => $base,
	) );
	if ( $existing ) {
		$by_name[ $base ] = wp_get_attachment_url( $existing[0] );
		continue;
	}

	$upload = wp_upload_bits( $base, null, file_get_contents( $file ) );
	if ( ! empty( $upload['error'] ) ) { continue; }
	$ft  = wp_check_filetype( $upload['file'], null );
	$aid = wp_insert_attachment( array(
		'post_mime_type' => $ft['type'],
		'post_title'     => ucwords( str_replace( array( 'astroluxi-', '-', '.jpg' ), array( '', ' ', '' ), $base ) ),
		'post_status'    => 'inherit',
	), $upload['file'] );
	wp_update_attachment_metadata( $aid, wp_generate_attachment_metadata( $aid, $upload['file'] ) );
	update_post_meta( $aid, '_al_source', $base );
	$by_name[ $base ] = wp_get_attachment_url( $aid );
}
WP_CLI::log( 'Images ready: ' . count( $by_name ) );

/* Helper to fetch an imported image URL / attachment id by partial name. */
function al_img( $needle, $by_name ) {
	foreach ( $by_name as $name => $url ) {
		if ( false !== strpos( $name, $needle ) ) { return $url; }
	}
	return '';
}
function al_img_id_by_url( $url ) {
	return $url ? attachment_url_to_postid( $url ) : 0;
}

/* 2. Gallery order + hero. */
$order = array(
	'side-view', 'telescope-setup', 'hand-controller', 'polar-alignment',
	'tc40-carbon-fiber-tripod-head', 'tripod-folded', 'tracking-mount', 'complete-setup',
);
$gallery_urls = array();
foreach ( $order as $needle ) {
	$u = al_img( $needle, $by_name );
	if ( $u ) { $gallery_urls[] = $u; }
}
if ( empty( $gallery_urls ) ) { $gallery_urls = array_values( $by_name ); }
$hero_url = al_img( 'complete-setup', $by_name );
$hero_id  = al_img_id_by_url( $hero_url );

/* 3. Create / update the landing post. */
$slug = 'harmonic-equatorial-mount';
$post = get_posts( array( 'post_type' => 'al_landing', 'name' => $slug, 'post_status' => 'any', 'posts_per_page' => 1 ) );

$content = "<p>The <strong>AstroLuxi AM5</strong> is a harmonic (strain-wave) equatorial mount built for astrophotographers who refuse to lug counterweights. Paired with the <strong>TC40 carbon-fiber tripod</strong>, the whole rig weighs less than a traditional mount head alone — yet carries up to 13&nbsp;kg of telescope, camera and accessories.</p>\n<p>Set up in minutes, align over Wi-Fi, and let precision harmonic gearing track the night sky for pin-sharp, hours-long exposures. From your backyard to the darkest remote sites, this is grab-and-go deep-sky imaging without compromise.</p>";

$postarr = array(
	'post_type'    => 'al_landing',
	'post_name'    => $slug,
	'post_title'   => 'Harmonic Equatorial Mount + Carbon Tripod',
	'post_status'  => 'publish',
	'post_content' => $content,
	'post_excerpt' => 'Grab-and-go harmonic equatorial mount with a carbon-fiber tripod — no counterweights, 13 kg payload, Wi-Fi control.',
);
if ( $post ) { $postarr['ID'] = $post[0]->ID; }
$pid = wp_insert_post( $postarr );

if ( $hero_id ) { set_post_thumbnail( $pid, $hero_id ); }

/* 4. Meta. */
$features = implode( "\n", array(
	'No Counterweight Needed | Harmonic strain-wave gears hold up to 13 kg of gear with zero counterweight — true grab-and-go astrophotography.',
	'Featherweight & Portable | The mount head is just 5 kg; the TC40 carbon tripod folds down for travel to any dark-sky site.',
	'Precision Tracking | Sub-10-arcsecond periodic error and smooth sidereal tracking for pin-sharp long-exposure deep-sky images.',
	'Wireless Control | Built-in Wi-Fi pairs with ASIAIR and mobile apps — plate-solve, align and shoot straight from your phone.',
	'Carbon-Fiber Stability | 40 mm carbon legs damp vibration fast and stay rigid in wind and cold without adding weight.',
	'All-Night Power | Low-draw USB-C power runs the mount all night from a compact power bank.',
) );

$specs = implode( "\n", array(
	'Drive System | Harmonic strain-wave gear',
	'Payload Capacity | 13 kg / 30 lb (no counterweight)',
	'Mount Head Weight | 5.0 kg',
	'Tripod | TC40 carbon fiber, 40 mm legs',
	'Latitude Range | 0deg - 90deg',
	'Tracking Modes | Sidereal, Lunar, Solar',
	'Connectivity | Wi-Fi, USB-C, ST4 guide port',
	'Periodic Error | < +/- 10 arcsec',
	'Power | DC 12V / USB-C',
	'Folded Height | 62 cm',
) );

$meta = array(
	'_al_tagline'   => 'No counterweights. 13 kg payload. A full imaging rig you can carry in one hand.',
	'_al_price'     => '$1,999',
	'_al_cta_label' => 'Pre-order Now',
	'_al_cta_url'   => wc_get_page_permalink( 'shop' ),
	'_al_youtube'   => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ', // placeholder — replace with product video
	'_al_features'  => $features,
	'_al_specs'     => $specs,
	'_al_gallery'   => implode( "\n", $gallery_urls ),
);
foreach ( $meta as $k => $v ) { update_post_meta( $pid, $k, $v ); }

WP_CLI::success( 'Landing page ready (ID ' . $pid . '): ' . get_permalink( $pid ) );
