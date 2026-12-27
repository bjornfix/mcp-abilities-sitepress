<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
	define('ABSPATH', __DIR__ . '/');
}

if (!function_exists('add_filter')) {
	function add_filter(...$args): bool {
		return true;
	}
}

if (!function_exists('add_action')) {
	function add_action(...$args): bool {
		return true;
	}
}

if (!function_exists('wp_strip_all_tags')) {
	function wp_strip_all_tags($text): string {
		return trim(strip_tags((string) $text));
	}
}

require_once dirname(__DIR__) . '/mcp-abilities-sitepress.php';
require_once dirname(__DIR__) . '/includes/translation-integrity-abilities.php';

$parts = array();
mcp_wpml_collect_elementor_text_values(
	array(
		'id' => 'abc123',
		'__globals__' => array(
			'title_color' => 'globals/colors?id=example-live-teal',
			'typography_typography' => 'globals/typography?id=example-home-reference-heading',
		),
		'settings' => array(
			'title' => 'Professional expertise gives peace of mind',
			'typography_typography' => 'globals/typography?id=example-product-body',
			'editor' => '<p>Glass canopy text remains visible.</p>',
		),
	),
	$parts
);

$text = implode("\n", $parts);
if (str_contains($text, 'globals/')) {
	fwrite(STDERR, "Elementor global token leaked into detection text\n");
	exit(1);
}
if (!str_contains($text, 'Professional expertise gives peace of mind') || !str_contains($text, 'Glass canopy text remains visible.')) {
	fwrite(STDERR, "Human Elementor text was not collected\n");
	exit(1);
}

echo "Elementor text filter test passed\n";

$shared_terms = mcp_wpml_shared_term_hits(
	'Glass doors center center center center center',
	'Glass doors center center center center center with glass panels',
	mcp_wpml_default_ignore_terms(),
	5,
	2,
	2,
	20
);

if (!empty($shared_terms)) {
	fwrite(STDERR, "Neutral layout/domain terms leaked into shared-term detection\n");
	exit(1);
}

echo "Shared neutral term filter test passed\n";

$product_terms = mcp_wpml_shared_term_hits(
	'Intelligent glass PRIVA-LITE PRIVA-LITE PRIVA-LITE plexiglass lexan plexiglass lexan aluminium design',
	'Intelligent glass PRIVA-LITE PRIVA-LITE PRIVA-LITE plexiglass lexan plexiglass lexan aluminium design in office walls',
	mcp_wpml_default_ignore_terms(),
	5,
	2,
	2,
	20
);

if (!empty($product_terms)) {
	fwrite(STDERR, "Shared product/technology terms leaked into shared-term detection\n");
	exit(1);
}

echo "Shared product term filter test passed\n";

$integrity_file = file_get_contents(dirname(__DIR__) . '/includes/translation-integrity-abilities.php');
if (false === $integrity_file) {
	fwrite(STDERR, "Could not read translation integrity ability file\n");
	exit(1);
}
if (str_contains($integrity_file, "'source_lang' => array('type' => 'string', 'default'") ) {
	fwrite(STDERR, "Translation integrity must derive the source language from WPML instead of shipping a site-specific default\n");
	exit(1);
}

echo "Frontend marker defaults test passed\n";

if (!mcp_wpml_text_has_source_language_markers('A source phrase remains in the target caption.', array('source phrase'))) {
	fwrite(STDERR, "Caller-supplied source-language marker was not detected\n");
	exit(1);
}
if (mcp_wpml_text_has_source_language_markers('A clean target caption.', array())) {
	fwrite(STDERR, "An empty marker list must not invent language-specific findings\n");
	exit(1);
}

echo "Caller-supplied source-language marker test passed\n";

$gallery_candidates = array();
$image_widget = array(
	array(
		'id' => 'img1',
		'widgetType' => 'image',
		'settings' => array(
			'image' => array('id' => 123),
		),
	),
);
mcp_wpml_collect_gallery_widgets($image_widget, $gallery_candidates, array('post_id' => 1));
if (!empty($gallery_candidates)) {
	fwrite(STDERR, "Image widgets must not be treated as galleries by default\n");
	exit(1);
}

mcp_wpml_collect_gallery_widgets($image_widget, $gallery_candidates, array('post_id' => 1), true);
if (1 !== count($gallery_candidates) || empty($gallery_candidates[0]['single_image_equivalent']) || array(123) !== $gallery_candidates[0]['attachment_ids']) {
	fwrite(STDERR, "Single-image gallery equivalent was not collected correctly\n");
	exit(1);
}

$matched_gallery_ids = array();
$matched_gallery = mcp_wpml_find_matching_gallery_widget(
	array(
		'element_id' => 'carousel1',
		'attachment_ids' => array(123),
		'count' => 1,
	),
	array(),
	$gallery_candidates,
	$matched_gallery_ids
);
if (null === $matched_gallery || 'img1' !== $matched_gallery['element_id']) {
	fwrite(STDERR, "Single-image gallery equivalent did not match a one-item source gallery\n");
	exit(1);
}

echo "Single-image gallery equivalent test passed\n";

$background_gallery_candidates = array();
$background_container = array(
	array(
		'id' => 'bg1',
		'elType' => 'container',
		'settings' => array(
			'background_background' => 'classic',
			'background_image' => array('id' => 456),
		),
	),
);
mcp_wpml_collect_gallery_widgets($background_container, $background_gallery_candidates, array('post_id' => 1));
if (!empty($background_gallery_candidates)) {
	fwrite(STDERR, "Background images must not be treated as galleries by default\n");
	exit(1);
}

mcp_wpml_collect_gallery_widgets($background_container, $background_gallery_candidates, array('post_id' => 1), true);
if (1 !== count($background_gallery_candidates) || empty($background_gallery_candidates[0]['background_image_equivalent']) || array(456) !== $background_gallery_candidates[0]['attachment_ids']) {
	fwrite(STDERR, "Background-image gallery equivalent was not collected correctly\n");
	exit(1);
}

$matched_background_gallery_ids = array();
$matched_background_gallery = mcp_wpml_find_matching_gallery_widget(
	array(
		'element_id' => 'carousel2',
		'attachment_ids' => array(456),
		'count' => 1,
	),
	array(),
	$background_gallery_candidates,
	$matched_background_gallery_ids
);
if (null === $matched_background_gallery || 'bg1' !== $matched_background_gallery['element_id']) {
	fwrite(STDERR, "Background-image gallery equivalent did not match a one-item source gallery\n");
	exit(1);
}

echo "Background-image gallery equivalent test passed\n";
