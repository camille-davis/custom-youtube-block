<?php
/**
 * Block Renderer Class
 *
 * Handles rendering of custom YouTube embed blocks.
 *
 * @package Custom_YouTube_Block
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Custom_YouTube_Block_Renderer
 */
class Custom_YouTube_Block_Renderer {

	/**
	 * Flag to track if custom YouTube embed was found during rendering.
	 *
	 * @var bool
	 */
	private static $found_custom_youtube = false;

	/**
	 * Initialize the class
	 */
	public function __construct() {
		add_filter( 'render_block_core/embed', array( $this, 'render_embed_block' ), 10, 2 );
	}

	/**
	 * Filter embed block output to add custom classes and data attributes
	 *
	 * Also sets flag for late-stage script enqueuing if needed.
	 *
	 * @param string $block_content The block content.
	 * @param array  $block         The block data.
	 * @return string Modified block content.
	 */
	public function render_embed_block( $block_content, $block ) {
		if ( ! isset( $block['attrs'] ) || ! Custom_YouTube_Block_Helper::is_youtube_embed( $block['attrs'] ) ) {
			return $block_content;
		}

		$attrs       = $block['attrs'];
		$feature_map = Custom_YouTube_Block_Feature_Registry::get_feature_map();

		$classes    = array();
		$attributes = array();
		foreach ( $feature_map as $key => $slug ) {
			if ( empty( $attrs[ $key ] ) ) {
				continue;
			}

			$classes[]                     = 'has-' . $slug . '-youtube';
			$attributes[ 'data-' . $slug ] = 'true';
		}

		if ( empty( $classes ) ) {
			return $block_content;
		}

		self::$found_custom_youtube = true;

		$processor = new WP_HTML_Tag_Processor( $block_content );
		$found     = $processor->next_tag(
			array(
				'tag_name'   => 'FIGURE',
				'class_name' => 'wp-block-embed',
			)
		);

		if ( ! $found ) {
			return $block_content;
		}

		$classes[] = 'has-custom-youtube';
		foreach ( $classes as $class ) {
			$processor->add_class( $class );
		}

		foreach ( $attributes as $name => $value ) {
			$processor->set_attribute( $name, $value );
		}

		return $processor->get_updated_html();
	}

	/**
	 * Get the found flag
	 *
	 * @return bool
	 */
	public static function get_found_flag() {
		return self::$found_custom_youtube;
	}
}
