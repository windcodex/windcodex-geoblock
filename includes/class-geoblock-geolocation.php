<?php
/**
 * Geolocation - detects the visitor's country using WooCommerce's
 * built-in geolocation engine, with a session/transient cache layer
 * to avoid repeated IP lookups on every page load.
 *
 * @package GeoBlock_Country_Restrictions
 */

defined( 'ABSPATH' ) || exit;

class GeoBlock_Geolocation {

	/** Session/transient key */
	const CACHE_KEY = 'geoblock_country';

	/** How long to cache the detected country (seconds) */
	const CACHE_TTL = 3600; // 1 hour

	/** Cloudflare's published ranges: https://www.cloudflare.com/ips/ */
	const CLOUDFLARE_RANGES = array(
		'173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22',
		'141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
		'197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
		'104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
		'2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32',
		'2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
	);

	// -- Public API -----------------------------------------------------

	/**
	 * Returns the detected 2-letter ISO country code for the current visitor.
	 * Falls back to the WooCommerce base country if detection fails.
	 *
	 * @return string e.g. 'US', 'IN', 'DE'
	 */
	public function get_country(): string {

		// 0. Admin "Test as country" override - never cached, managers only.
		$test_country = $this->get_test_country();
		if ( $test_country ) {
			return $test_country;
		}

		$force_geo = $this->is_force_geolocation_enabled();

		// 1. Logged-in customer with a saved shipping address - most accurate.
		// Skipped if Force Geolocation is enabled in settings.
		if ( ! $force_geo ) {
			$country = $this->get_from_shipping_address();
			if ( $country ) {
				return $country;
			}
		}

		// 2. Logged-in customer with a saved billing address.
		// Skipped if Force Geolocation is enabled in settings.
		if ( ! $force_geo ) {
			$country = $this->get_from_billing_address();
			if ( $country ) {
				return $country;
			}
		}

		// 3. Check WC session cache (set in a previous request this session).
		// Also skipped when Force Geolocation is ON - the cached value may have
		// been set from a shipping/billing address in a previous request, so we must
		// bypass it and always go straight to IP detection.
		if ( ! $force_geo ) {
			$country = $this->get_from_session();
			if ( $country ) {
				return $country;
			}
		}

		// 4. Check transient cache (keyed by IP, TTL 1 hour).
		$country = $this->get_from_transient();
		if ( $country ) {
			return $country;
		}

		// 5. Detect via WC Geolocation (IP -> MaxMind DB lookup).
		$country = $this->detect_via_wc_geolocation();

		// 6. Cache the IP-detected result.
		if ( $country ) {
			$this->store_in_transient( $country );
			$this->store_in_session( $country );
		}

		return $country ?: $this->get_base_country();
	}

	/**
	 * Allow the country to be manually overridden (e.g. from a frontend widget).
	 *
	 * @param string $country_code 2-letter ISO code.
	 */
	public function set_country( string $country_code ): void {
		$country_code = strtoupper( sanitize_text_field( $country_code ) );
		if ( $this->is_valid_country_code( $country_code ) ) {
			$this->store_in_session( $country_code );
			$this->store_in_transient( $country_code );
		}
	}

	/**
	 * Returns the current visitor's IP address.
	 *
	 * Forwarding headers can be typed by anyone, so they are only read when the
	 * request comes from Cloudflare, from a proxy on a private address, or from
	 * a proxy listed with the geoblock_trusted_proxies filter.
	 *
	 * @return string
	 */
	public function get_ip(): string {
		return $this->resolve_visitor()['ip'];
	}

	/**
	 * Country passed by the web server or by Cloudflare, if it can be trusted.
	 *
	 * @return string|null
	 */
	public function get_header_country(): ?string {
		// Set by the web server's own GeoIP module; visitors cannot send it.
		$country = strtoupper( $this->server_value( 'GEOIP_COUNTRY_CODE' ) );

		if ( ! $this->is_known_country( $country ) ) {
			/**
			 * Filter whether Cloudflare's headers can be trusted on this request.
			 * Return true if your server already restores the visitor IP
			 * (mod_remoteip, nginx real_ip) and only Cloudflare can reach it.
			 *
			 * @param bool $trusted
			 */
			$trusted = (bool) apply_filters( 'geoblock_trust_cloudflare_headers', $this->resolve_visitor()['cloudflare'] );
			$country = $trusted ? strtoupper( $this->server_value( 'HTTP_CF_IPCOUNTRY' ) ) : '';
		}

		return $this->is_known_country( $country ) ? $country : null;
	}

	/**
	 * True when a forwarding header names a visitor IP that GeoBlock did not use.
	 * Shown on the Status tab so a store behind an unlisted proxy can tell.
	 *
	 * @return bool
	 */
	public function has_ignored_forwarding_header(): bool {
		$forwarded = $this->forwarded_for();
		$claimed   = array_filter( array(
			$this->clean_ip( $this->server_value( 'HTTP_CF_CONNECTING_IP' ) ),
			$this->clean_ip( $this->server_value( 'HTTP_X_REAL_IP' ) ),
			$forwarded ? end( $forwarded ) : '',
		) );

		return $claimed && ! in_array( $this->get_ip(), $claimed, true );
	}

	/**
	 * Works out the visitor IP and whether the request came through Cloudflare.
	 *
	 * @return array{ip:string,cloudflare:bool}
	 */
	private function resolve_visitor(): array {
		$remote     = $this->clean_ip( $this->server_value( 'REMOTE_ADDR' ) );
		$hop        = $remote;
		$cloudflare = $this->is_cloudflare_ip( $remote );

		// Behind our own proxy: take the address it received the request from.
		if ( ! $cloudflare && $remote && $this->is_trusted_proxy( $remote ) ) {
			$received = '';
			// Read right to left: entries on the left were sent by the client.
			foreach ( array_reverse( $this->forwarded_for() ) as $entry ) {
				if ( ! $this->is_trusted_proxy( $entry ) ) {
					$received = $entry;
					break;
				}
			}
			if ( ! $received ) {
				$received = $this->clean_ip( $this->server_value( 'HTTP_X_REAL_IP' ) );
			}
			if ( $received ) {
				$hop        = $received;
				$cloudflare = $this->is_cloudflare_ip( $received );
			}
		}

		if ( $cloudflare ) {
			$client = $this->clean_ip( $this->server_value( 'HTTP_CF_CONNECTING_IP' ) );
			$hop    = $client ?: $hop;
		}

		return array(
			'ip'         => $hop ?: '127.0.0.1',
			'cloudflare' => $cloudflare,
		);
	}

	/** @return string[] Valid addresses in X-Forwarded-For, in header order. */
	private function forwarded_for(): array {
		$entries = explode( ',', $this->server_value( 'HTTP_X_FORWARDED_FOR' ) );
		return array_values( array_filter( array_map( array( $this, 'clean_ip' ), $entries ) ) );
	}

	private function server_value( string $key ): string {
		return isset( $_SERVER[ $key ] ) ? trim( sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) ) : '';
	}

	/** Strips a port or brackets and returns '' for anything that is not an IP. */
	private function clean_ip( string $value ): string {
		$value = trim( $value );
		if ( preg_match( '/^\[([^\]]+)\](:\d+)?$/', $value, $m ) || preg_match( '/^([\d.]+):\d+$/', $value, $m ) ) {
			$value = $m[1];
		}
		return filter_var( $value, FILTER_VALIDATE_IP ) ? $value : '';
	}

	private function is_trusted_proxy( string $ip ): bool {
		// Private and reserved addresses are on the server's own network.
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return true;
		}

		/**
		 * Public IPs or CIDR ranges of your own proxies or load balancers.
		 *
		 * @param string[] $ranges
		 */
		return $this->ip_in_ranges( $ip, (array) apply_filters( 'geoblock_trusted_proxies', array() ) );
	}

	private function is_cloudflare_ip( string $ip ): bool {
		return $this->ip_in_ranges( $ip, self::CLOUDFLARE_RANGES );
	}

	/**
	 * @param string   $ip     IPv4 or IPv6 address.
	 * @param string[] $ranges Addresses or CIDR ranges.
	 */
	private function ip_in_ranges( string $ip, array $ranges ): bool {
		$address = filter_var( $ip, FILTER_VALIDATE_IP ) ? inet_pton( $ip ) : false;
		if ( false === $address ) {
			return false;
		}

		foreach ( $ranges as $range ) {
			$parts  = explode( '/', (string) $range, 2 );
			$subnet = filter_var( $parts[0], FILTER_VALIDATE_IP ) ? inet_pton( $parts[0] ) : false;
			if ( false === $subnet || strlen( $subnet ) !== strlen( $address ) ) {
				continue;
			}

			$bits  = isset( $parts[1] ) ? (int) $parts[1] : strlen( $subnet ) * 8;
			$bytes = intdiv( $bits, 8 );
			if ( substr( $address, 0, $bytes ) !== substr( $subnet, 0, $bytes ) ) {
				continue;
			}

			$rest = $bits % 8;
			$mask = ( 0xFF << ( 8 - $rest ) ) & 0xFF;
			if ( 0 === $rest || ( ord( $address[ $bytes ] ) & $mask ) === ( ord( $subnet[ $bytes ] ) & $mask ) ) {
				return true;
			}
		}

		return false;
	}

	/** Cloudflare sends XX for unknown and T1 for Tor. */
	private function is_known_country( string $code ): bool {
		return 'XX' !== $code && $this->is_valid_country_code( $code );
	}

	// -- Test as country (admin only) -----------------------------------

	/** Cookie that stores the admin's "test as country" choice. */
	const TEST_COOKIE = 'geoblock_test_country';

	/** Nonce action for switching the test country. */
	const TEST_NONCE_ACTION = 'geoblock_test_country';

	/**
	 * Returns the country an admin is currently testing as, or null.
	 * Only honoured for users who can manage WooCommerce.
	 *
	 * @return string|null
	 */
	public function get_test_country(): ?string {
		if ( empty( $_COOKIE[ self::TEST_COOKIE ] ) || ! did_action( 'init' ) ) {
			return null;
		}
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return null;
		}
		$code = strtoupper( sanitize_text_field( wp_unslash( $_COOKIE[ self::TEST_COOKIE ] ) ) );
		return $this->is_valid_country_code( $code ) ? $code : null;
	}

	/** @return bool */
	public function has_test_country(): bool {
		return null !== $this->get_test_country();
	}

	/**
	 * Handles the "Test as country" form / link: validates the nonce, sets or
	 * clears the cookie and redirects back to the same page without the params.
	 */
	public function handle_test_country_request(): void {
		if ( ! isset( $_GET['geoblock_test_country'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$nonce = isset( $_GET['_geoblock_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_geoblock_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::TEST_NONCE_ACTION ) ) {
			return;
		}

		$code   = strtoupper( sanitize_text_field( wp_unslash( $_GET['geoblock_test_country'] ) ) );
		$secure = is_ssl();

		if ( $this->is_valid_country_code( $code ) && 'OFF' !== $code ) {
			setcookie( self::TEST_COOKIE, $code, 0, COOKIEPATH ?: '/', COOKIE_DOMAIN, $secure, true );
		} else {
			setcookie( self::TEST_COOKIE, '', time() - YEAR_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, $secure, true );
		}

		wp_safe_redirect( remove_query_arg( array( 'geoblock_test_country', '_geoblock_nonce' ) ) );
		exit;
	}

	/**
	 * Admin bar indicator - shown while the debug toolbar is on or a test
	 * country is active, so an admin can never forget they are testing.
	 *
	 * @param WP_Admin_Bar $bar
	 */
	public function register_admin_bar_node( $bar ): void {
		if ( is_admin() || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$test = $this->get_test_country();
		if ( ! $test ) {
			return;
		}
		$bar->add_node( array(
			'id'    => 'geoblock-test-country',
			'title' => esc_html(
				sprintf(
					/* translators: %s: country name and flag */
					__( 'GeoBlock test: %s (click to exit)', 'windcodex-geoblock' ),
					$this->get_flag_emoji( $test ) . ' ' . $this->get_country_name( $test )
				)
			),
			'href'  => esc_url( $this->get_test_country_url( 'off' ) ),
		) );
	}

	/**
	 * URL that switches the test country (or clears it with 'off').
	 *
	 * @param  string $code ISO code or 'off'.
	 * @return string
	 */
	public function get_test_country_url( string $code ): string {
		return add_query_arg(
			array(
				'geoblock_test_country' => $code,
				'_geoblock_nonce'       => wp_create_nonce( self::TEST_NONCE_ACTION ),
			),
			remove_query_arg( array( 'geoblock_test_country', '_geoblock_nonce' ) )
		);
	}

	// -- Debug toolbar --------------------------------------------------

	/**
	 * Renders an admin-only debug toolbar in the footer showing
	 * the detected country and visitor IP.
	 */
	public function maybe_render_debug_toolbar(): void {
		$settings = get_option( 'geoblock_settings', array() );
		if ( empty( $settings['debug_mode'] ) || 'yes' !== $settings['debug_mode'] ) {
			return;
		}
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$country   = $this->get_country();
		$ip        = $this->get_ip();
		$flag      = $this->get_flag_emoji( $country );
		$name      = $this->get_country_name( $country );
		$source    = $this->get_detection_source();
		$testing   = $this->has_test_country();
		$wc        = function_exists( 'WC' ) ? WC() : null;
		$countries = ( $wc && isset( $wc->countries ) && $wc->countries ) ? $wc->countries->get_countries() : array();
		?>
		<style>
			#geoblock-debug-bar{box-sizing:border-box;flex-wrap:wrap;gap:8px 20px !important;line-height:1.4;text-align:left;}
			#geoblock-debug-bar *{box-sizing:border-box;}
			#geoblock-debug-bar form{margin:0;display:flex;gap:8px;align-items:center;}
			#geoblock-debug-bar select,#geoblock-debug-bar button{height:28px !important;min-height:0 !important;margin:0 !important;padding:0 10px !important;font:inherit !important;font-size:12px !important;line-height:26px !important;border-radius:4px !important;box-shadow:none !important;width:auto !important;}
			#geoblock-debug-bar select{max-width:200px;padding-right:24px !important;background-color:#16304f !important;color:#fff !important;border:1px solid #4a78a8 !important;}
			#geoblock-debug-bar button{cursor:pointer;background:#2e75b6 !important;color:#fff !important;border:1px solid #2e75b6 !important;text-transform:none !important;letter-spacing:0 !important;}
			#geoblock-debug-bar button:hover{background:#3a86cb !important;}
		</style>
		<div id="geoblock-debug-bar" style="
			position:fixed;bottom:0;left:0;right:0;z-index:99999;
			background:#1e3a5f;color:#fff;font-family:monospace;font-size:13px;
			padding:6px 16px;display:flex;gap:24px;align-items:center;
			border-top:3px solid #2e75b6;">
			<strong style="color:#a8c8e8;">GeoBlock Debug</strong>
			<span><?php echo esc_html( $flag . ' ' . $name . ( false === stripos( $name, '(' . $country . ')' ) ? ' (' . $country . ')' : '' ) ); ?></span>
			<span style="color:#a8c8e8;">IP: <?php echo esc_html( $ip ); ?></span>
			<span style="color:#ffd580;">Source: <?php echo esc_html( $source ); ?></span>
			<span style="color:#88cc88;">WC Geo: <?php echo esc_html( $this->wc_geolocation_enabled() ? 'Enabled' : 'Disabled' ); ?></span>
			<span style="color:#ffa07a;"><?php echo $this->is_force_geolocation_enabled() ? 'Force Geo: ON' : ''; ?></span>
			<form method="get" action="">
				<input type="hidden" name="_geoblock_nonce" value="<?php echo esc_attr( wp_create_nonce( self::TEST_NONCE_ACTION ) ); ?>">
				<label for="geoblock-test-select" style="color:#a8c8e8;"><?php esc_html_e( 'Test as:', 'windcodex-geoblock' ); ?></label>
				<select id="geoblock-test-select" name="geoblock_test_country">
					<?php if ( $testing ) : ?>
						<option value="off"><?php esc_html_e( 'Exit test mode', 'windcodex-geoblock' ); ?></option>
					<?php else : ?>
						<option value="off"><?php esc_html_e( 'My real location', 'windcodex-geoblock' ); ?></option>
					<?php endif; ?>
					<?php foreach ( $countries as $code => $label ) : ?>
						<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $testing && $code === $country ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="submit"><?php esc_html_e( 'Apply', 'windcodex-geoblock' ); ?></button>
			</form>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=geoblock-settings' ) ); ?>"
			   style="color:#a8c8e8;margin-left:auto;">Settings -&gt;</a>
		</div>
		<?php
	}

	// -- Private helpers ------------------------------------------------

	/**
	 * Use WooCommerce's own geolocation engine.
	 *
	 * @return string|null
	 */
	private function detect_via_wc_geolocation(): ?string {
		// WooCommerce skips these headers when it is given an IP, so read them here.
		$header_country = $this->get_header_country();
		if ( $header_country ) {
			return $header_country;
		}

		if ( ! class_exists( 'WC_Geolocation' ) ) {
			return null;
		}

		$ip       = $this->get_ip();
		$geo_data = WC_Geolocation::geolocate_ip( $ip, true, true );

		if ( ! empty( $geo_data['country'] ) ) {
			return strtoupper( sanitize_text_field( $geo_data['country'] ) );
		}

		return null;
	}

	/**
	 * Returns the billing country of a logged-in customer who has a saved
	 * billing address.
	 *
	 * @return string|null
	 */
	private function get_from_billing_address(): ?string {
		if ( ! is_user_logged_in() ) {
			return null;
		}
		$wc = function_exists( 'WC' ) ? WC() : null;
		$customer = $wc ? $wc->customer : null;
		if ( ! $customer instanceof WC_Customer ) {
			return null;
		}
		if ( ! $this->has_address( 'billing' ) ) {
			return null;
		}
		$country = strtoupper( (string) $customer->get_billing_country() );
		if ( $country && $this->is_valid_country_code( $country ) ) {
			return $country;
		}
		return null;
	}

	/**
	 * Returns the shipping country of a logged-in customer who has a saved
	 * shipping address. This is the most accurate source - overrides IP detection.
	 *
	 * @return string|null
	 */
	private function get_from_shipping_address(): ?string {
		if ( ! is_user_logged_in() ) {
			return null;
		}
		$wc = function_exists( 'WC' ) ? WC() : null;
		$customer = $wc ? $wc->customer : null;
		if ( ! $customer instanceof WC_Customer ) {
			return null;
		}
		if ( ! $this->has_address( 'shipping' ) ) {
			return null;
		}
		$country = strtoupper( (string) $customer->get_shipping_country() );
		if ( $country && $this->is_valid_country_code( $country ) ) {
			return $country;
		}
		return null;
	}

	/**
	 * Whether the signed-in customer really has this address. WooCommerce fills
	 * in a default country for one who never gave an address.
	 *
	 * @param string $type 'shipping' or 'billing'.
	 */
	public function has_address( string $type ): bool {
		if ( '' !== (string) get_user_meta( get_current_user_id(), $type . '_country', true ) ) {
			return true;
		}
		$wc       = function_exists( 'WC' ) ? WC() : null;
		$customer = $wc ? $wc->customer : null;
		if ( ! $customer instanceof WC_Customer ) {
			return false;
		}
		// Typed in during this visit, at checkout or in the shipping calculator.
		foreach ( array( 'postcode', 'city', 'address_1' ) as $field ) {
			if ( '' !== trim( (string) $customer->{"get_{$type}_{$field}"}() ) ) {
				return true;
			}
		}
		return false;
	}

	/** @return string|null */
	private function get_from_session(): ?string {
		$wc = function_exists( 'WC' ) ? WC() : null;
		if ( ! $wc || ! $wc->session ) {
			return null;
		}
		// Kept with the address it was detected from, so a new IP is looked up again.
		list( $country, $ip ) = array_pad( explode( '|', (string) $wc->session->get( self::CACHE_KEY ), 2 ), 2, '' );
		if ( md5( $this->get_ip() ) !== $ip ) {
			return null;
		}
		return ( $country && $this->is_valid_country_code( $country ) ) ? $country : null;
	}

	private function store_in_session( string $country ): void {
		$wc = function_exists( 'WC' ) ? WC() : null;
		if ( $wc && $wc->session ) {
			$wc->session->set( self::CACHE_KEY, $country . '|' . md5( $this->get_ip() ) );
		}
	}

	/** @return string|null */
	private function get_from_transient(): ?string {
		$key     = self::CACHE_KEY . '_' . md5( $this->get_ip() );
		$country = get_transient( $key );
		return ( $country && $this->is_valid_country_code( $country ) ) ? $country : null;
	}

	private function store_in_transient( string $country ): void {
		$key = self::CACHE_KEY . '_' . md5( $this->get_ip() );
		set_transient( $key, $country, self::CACHE_TTL );
	}

	/** @return string WooCommerce store base country */
	private function get_base_country(): string {
		if ( ! function_exists( 'wc_get_base_location' ) ) {
			return 'US';
		}

		$base_location = wc_get_base_location();
		return $base_location['country'] ?? 'US';
	}

	/**
	 * Returns true if Force Geolocation is enabled in GeoBlock settings.
	 * When true, shipping address detection is skipped and IP is always used.
	 *
	 * @return bool
	 */
	private function is_force_geolocation_enabled(): bool {
		$settings = get_option( 'geoblock_settings', array() );
		return isset( $settings['force_geolocation'] ) && 'yes' === $settings['force_geolocation'];
	}

	/** @return bool */
	private function wc_geolocation_enabled(): bool {
		return 'geolocation' === get_option( 'woocommerce_default_customer_address' )
			|| 'geolocation_ajax' === get_option( 'woocommerce_default_customer_address' );
	}

	/**
	 * Validates a 2-letter ISO 3166-1 alpha-2 country code.
	 *
	 * @param  string $code
	 * @return bool
	 */
	private function is_valid_country_code( string $code ): bool {
		return (bool) preg_match( '/^[A-Z]{2}$/', strtoupper( $code ) );
	}

	/**
	 * Returns a human-readable label describing how the country was detected.
	 * Used in the debug toolbar only.
	 *
	 * @return string
	 */
	public function get_detection_source(): string {
		if ( $this->has_test_country() ) {
			return 'Test mode (admin override)';
		}
		$wc = function_exists( 'WC' ) ? WC() : null;
		if ( is_user_logged_in() && $wc && $wc->customer instanceof WC_Customer ) {
			$shipping = strtoupper( (string) $wc->customer->get_shipping_country() );
			if ( $shipping && $this->is_valid_country_code( $shipping ) ) {
				return 'Shipping address';
			}
			$billing = strtoupper( (string) $wc->customer->get_billing_country() );
			if ( $billing && $this->is_valid_country_code( $billing ) ) {
				return 'Billing address';
			}
		}
		$session = $this->get_from_session();
		if ( $session ) {
			return 'Session cache';
		}
		$transient = $this->get_from_transient();
		if ( $transient ) {
			return 'Transient cache';
		}
		return 'IP geolocation';
	}

	/**
	 * Returns a flag emoji for a 2-letter country code.
	 * Works by converting ASCII letters to Regional Indicator Symbols.
	 *
	 * @param  string $code
	 * @return string
	 */
	public function get_flag_emoji( string $code ): string {
		if ( strlen( $code ) !== 2 || ! function_exists( 'mb_chr' ) ) {
			return '??';
		}
		$offset = 127397; // ord('A') = 65; Regional Indicator A = U+1F1E6 = 127462; diff = 127397
		$chars  = array();
		foreach ( str_split( strtoupper( $code ) ) as $char ) {
			$chars[] = mb_chr( ord( $char ) + $offset, 'UTF-8' );
		}
		return implode( '', $chars );
	}

	/**
	 * Returns a human-readable country name for a given code.
	 *
	 * @param  string $code
	 * @return string
	 */
	public function get_country_name( string $code ): string {
		$wc        = function_exists( 'WC' ) ? WC() : null;
		$countries = ( $wc && isset( $wc->countries ) && $wc->countries ) ? $wc->countries->get_countries() : array();
		return $countries[ $code ] ?? $code;
	}
}
