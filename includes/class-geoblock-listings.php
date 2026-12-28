<?php
/**
 * Keeps restricted products out of product lists.
 *
 * @package windcodex-geoblock
 */

defined( 'ABSPATH' ) || exit;

/**
 * Block themes, product blocks and the Store API do not ask
 * woocommerce_product_is_visible, so restricted products are left out of the
 * database query itself.
 */
class GeoBlock_Listings {

	const VERSION_OPTION = 'geoblock_list_version';

	/** @var GeoBlock_Restrictions */
	private $restrictions;

	/** @var array<string,int[]> */
	private $memo = array();

	/** @var bool */
	private $busy = false;

	public function __construct( GeoBlock_Restrictions $restrictions ) {
		$this->restrictions = $restrictions;
	}

	public function init(): void {
		add_filter( 'posts_where', array( $this, 'filter_where' ), 20, 2 );
		add_action( 'pre_get_posts', array( $this, 'mark_query' ) );
		add_filter( 'woocommerce_shortcode_products_query', array( $this, 'mark_shortcode' ) );
		add_filter( 'woocommerce_blocks_product_grid_is_cacheable', array( $this, 'grid_cacheable' ) );
		add_filter( 'rest_request_after_callbacks', array( $this, 'hide_store_product' ), 10, 3 );

		// Anything that can change who sees what starts a new list.
		foreach ( array( 'save_post_product', 'deleted_post', 'set_object_terms', 'edited_term', 'created_term', 'delete_term' ) as $hook ) {
			add_action( $hook, array( $this, 'flush' ) );
		}
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
			add_action( $hook, array( $this, 'flush_for_meta' ), 10, 3 );
		}
		add_action( 'added_option', array( $this, 'flush_for_option' ) );
		add_action( 'updated_option', array( $this, 'flush_for_option' ) );
	}

	public function flush(): void {
		$this->memo = array();
		update_option( self::VERSION_OPTION, (string) microtime( true ) );
	}

	public function flush_for_meta( $meta_id, $post_id, $meta_key ): void {
		if ( 0 === strpos( (string) $meta_key, '_geoblock' ) ) {
			$this->flush();
		}
	}

	public function flush_for_option( $option ): void {
		if ( 'geoblock_settings' === $option ) {
			$this->flush();
		}
	}

	/** Whether this request's product lists should leave restricted products out. */
	private function applies(): bool {
		if ( $this->busy || ! did_action( 'wp_loaded' ) || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return false;
		}
		if ( ! in_array( $this->restrictions->get_restriction_mode(), array( 'hide', 'catalog_only' ), true ) ) {
			return false;
		}
		$rest = defined( 'REST_REQUEST' ) && REST_REQUEST;
		if ( is_admin() && ! wp_doing_ajax() ) {
			return false;
		}
		// The product editor, order screen and store integrations need the whole catalog.
		if ( ( $rest || wp_doing_ajax() ) && current_user_can( 'edit_products' ) && ! $this->restrictions->get_geolocation()->has_test_country() ) {
			return false;
		}
		return ! $this->restrictions->is_exempt_visitor();
	}

	/** @return int[] Products restricted for this visitor. */
	private function hidden_ids(): array {
		if ( ! $this->applies() ) {
			return array();
		}
		$this->busy = true;
		$key        = md5( (string) wp_json_encode( array( get_option( self::VERSION_OPTION, '' ), $this->restrictions->get_geolocation()->get_country() ) ) );
		if ( ! isset( $this->memo[ $key ] ) ) {
			$ids = get_transient( 'geoblock_hidden_' . $key );
			if ( ! is_array( $ids ) ) {
				$ids = $this->find_hidden_ids();
				set_transient( 'geoblock_hidden_' . $key, $ids, HOUR_IN_SECONDS );
			}
			$this->memo[ $key ] = array_map( 'intval', $ids );
		}
		$this->busy = false;
		return $this->memo[ $key ];
	}

	private function find_hidden_ids(): array {
		// Translated products share rules, so every product is checked when a plugin maps them.
		$all = has_filter( 'geoblock_resolve_product_id' );
		$query = array(
			'post_type'   => 'product',
			'post_status' => 'any',
			'numberposts' => -1,
			'fields'      => 'ids',
		);
		if ( ! $all ) {
			$query['meta_key'] = '_geoblock_rules'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- cached for an hour.
		}

		$hidden = array();
		foreach ( array_chunk( get_posts( $query ), 500 ) as $chunk ) {
			_prime_post_caches( $chunk );
			foreach ( $chunk as $id ) {
				if ( $this->restrictions->is_restricted( $id ) ) {
					$hidden[] = (int) $id;
				}
			}
		}
		return $hidden;
	}

	public function filter_where( $where, $query ) {
		// The product's own page is handled by the 404 or redirect.
		if ( $query->is_singular ) {
			return $where;
		}
		$ids = $this->hidden_ids();
		if ( $ids ) {
			global $wpdb;
			$where .= " AND {$wpdb->posts}.ID NOT IN (" . implode( ',', $ids ) . ')';
		}
		return $where;
	}

	/** Gives cached queries a separate copy for each set of hidden products. */
	public function mark_query( $query ): void {
		if ( ! $query->is_singular && in_array( 'product', (array) $query->get( 'post_type' ), true ) ) {
			$ids = $this->hidden_ids();
			if ( $ids ) {
				$query->set( 'geoblock_hidden', md5( implode( ',', $ids ) ) );
			}
		}
	}

	public function mark_shortcode( $args ) {
		$ids = $this->hidden_ids();
		if ( $ids ) {
			$args['geoblock_hidden'] = md5( implode( ',', $ids ) );
		}
		return $args;
	}

	public function grid_cacheable( $cacheable ) {
		return in_array( $this->restrictions->get_restriction_mode(), array( 'hide', 'catalog_only' ), true ) ? false : $cacheable;
	}

	/** The Store API reads a single product without a query. */
	public function hide_store_product( $response, $handler, $request ) {
		if ( 'hide' !== $this->restrictions->get_restriction_mode()
			|| ! preg_match( '#^/wc/store(/v1)?/products/(?!collection-data|categories|attributes|tags|brands|reviews)[^/]+$#', $request->get_route() )
			|| ! $response instanceof WP_REST_Response ) {
			return $response;
		}
		$data = $response->get_data();
		if ( ! empty( $data['id'] ) && $this->applies() && $this->restrictions->is_restricted( (int) $data['id'] ) ) {
			return new WP_Error( 'woocommerce_rest_product_invalid_id', __( 'Invalid product ID.', 'woocommerce' ), array( 'status' => 404 ) ); // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- WooCommerce's own message.
		}
		return $response;
	}
}
