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
 * Meta description text. Every page gets one:
 * 1. the page excerpt, so editors can change it without code;
 * 2. on the Get Started template, a description written for that page;
 * 3. on other pages and posts, the start of the content;
 * 4. elsewhere (blog, archives, a blank page), the site tagline, or a short business description.
 */
function bloom_meta_description_text(): string {
	$business = bloom_business();

	if ( is_singular() ) {
		$post = get_queried_object();

		if ( has_excerpt( $post ) ) {
			return get_the_excerpt( $post );
		}
		if ( is_page_template( 'page-get-started.php' ) ) {
			return sprintf(
				/* translators: %s: phone number */
				__( 'Get started with Bloom Home Services: book a free 20-minute intro call or ask us to call you back. Services usually start within 1–2 weeks. Call %s.', 'bloom' ),
				$business['phone']
			);
		}
		$text = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 28, '…' );
		if ( '' !== trim( $text ) ) {
			return $text;
		}
	}

	$tagline = get_bloginfo( 'description' );
	if ( '' !== $tagline && 'Just another WordPress site' !== $tagline ) {
		return $tagline;
	}

	return sprintf(
		/* translators: 1: business name, 2: phone number */
		__( '%1$s: home care that helps older people live safely and independently at home. Call %2$s.', 'bloom' ),
		$business['name'],
		$business['phone']
	);
}

function bloom_meta_description(): void {
	$description = trim( wp_strip_all_tags( bloom_meta_description_text() ) );
	if ( '' !== $description ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
	}
}
add_action( 'wp_head', 'bloom_meta_description', 1 );

/**
 * The <title>: the "seo_title" custom field if set. Otherwise the Get Started template gets
 * a descriptive title, even when it is the homepage (where WordPress would only use the site name).
 */
function bloom_document_title( string $title ): string {
	if ( is_singular() ) {
		$custom = get_post_meta( get_queried_object_id(), 'seo_title', true );
		if ( $custom ) {
			return $custom;
		}
		if ( is_page_template( 'page-get-started.php' ) ) {
			return sprintf(
				/* translators: %s: page title */
				__( '%s | Home care in Bloomfield', 'bloom' ),
				get_the_title( get_queried_object_id() )
			);
		}
	}
	return $title;
}
add_filter( 'pre_get_document_title', 'bloom_document_title' );
