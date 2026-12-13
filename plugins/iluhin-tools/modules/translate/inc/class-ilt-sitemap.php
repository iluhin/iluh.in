<?php
/**
 * Sitemap of one language: the home page and every translated post.
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

class ILT_Sitemap extends WP_Sitemaps_Provider {

	const PER_PAGE = 2000;

	private $lang;

	public function __construct( $lang ) {
		$this->lang        = $lang;
		$this->name        = 'lang' . preg_replace( '/[^a-z]/', '', $lang );
		$this->object_type = 'ilt';
	}

	private function query( $page ) {
		return new WP_Query(
			array(
				'post_type'              => ilt_post_types(),
				'post_status'            => 'publish',
				'posts_per_page'         => self::PER_PAGE,
				'paged'                  => max( 1, (int) $page ),
				'meta_key'               => ILT_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'no_found_rows'          => false,
				'update_post_term_cache' => false,
			)
		);
	}

	public function get_url_list( $page_num, $object_subtype = '' ) {
		$urls = array();
		if ( 1 === (int) $page_num ) {
			$urls[] = array( 'loc' => ilt_localize_url( home_url( '/' ), $this->lang ) );
		}
		foreach ( $this->query( $page_num )->posts as $post ) {
			if ( ilt_has_tr( $post->ID, $this->lang ) ) {
				$urls[] = array( 'loc' => ilt_localize_url( get_permalink( $post ), $this->lang ) );
			}
		}
		return $urls;
	}

	public function get_max_num_pages( $object_subtype = '' ) {
		return max( 1, (int) $this->query( 1 )->max_num_pages );
	}
}
