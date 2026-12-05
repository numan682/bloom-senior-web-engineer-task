<?php
/**
 * Bloom theme setup.
 */

defined( 'ABSPATH' ) || exit;

// Business details used in the footer, the header and the structured data.
// The address is a placeholder: the brief's knowledge base doesn't give one.
function bloom_business(): array {
	return array(
		'name'      => 'Bloom Home Services',
		'phone'     => '1800 160 401',
		'phone_tel'  => '1800160401', // 1800 numbers only work from inside Australia, so no +61.
		'street'    => '10 Example Street',
		'locality'  => 'Bloomfield',
		'region'    => 'NSW',
		'postcode'  => '2000',
		'areas'     => array( 'Bloomfield North', 'Bloomfield South', 'Riverside' ),
	);
}

function bloom_setup(): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'html5', array( 'style', 'script', 'navigation-widgets' ) );
	add_post_type_support( 'page', 'excerpt' ); // The excerpt is used as the meta description.
}
add_action( 'after_setup_theme', 'bloom_setup' );

/**
 * The whole stylesheet is small (about 4 KB), so it is printed inline: one less request before the hero can show.
 */
function bloom_inline_css(): void {
	$css = file_get_contents( get_theme_file_path( 'style.css' ) );
	echo '<style id="bloom-css">' . wp_strip_all_tags( $css ) . '</style>' . "\n";
}
add_action( 'wp_head', 'bloom_inline_css', 5 );

function bloom_assets(): void {
	// This theme doesn't use block styles on the front end.
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'classic-theme-styles' );
	wp_dequeue_style( 'global-styles' );

	// The form is part of the Get Started template, so load its CSS in the <head> (no layout jump).
	if ( is_page_template( 'page-get-started.php' ) ) {
		wp_enqueue_style( 'bloom-intake' );
	}
}
add_action( 'wp_enqueue_scripts', 'bloom_assets', 20 );

// Emoji detection script and styles: not needed, and they run on every page.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

/**
 * Meta description: the page excerpt, so editors can change it without code.
 */
function bloom_meta_description(): void {
	if ( ! is_singular() ) {
		return;
	}
	$description = has_excerpt() ? get_the_excerpt() : '';
	if ( '' !== $description ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( wp_strip_all_tags( $description ) ) );
	}
}
add_action( 'wp_head', 'bloom_meta_description', 1 );

/**
 * A custom <title> for a page, from the "seo_title" custom field.
 */
function bloom_document_title( string $title ): string {
	if ( is_singular() ) {
		$custom = get_post_meta( get_queried_object_id(), 'seo_title', true );
		if ( $custom ) {
			return $custom;
		}
	}
	return $title;
}
add_filter( 'pre_get_document_title', 'bloom_document_title' );
