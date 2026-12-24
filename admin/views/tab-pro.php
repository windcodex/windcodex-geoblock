<?php
/**
 * "Upgrade to Pro" tab. Information only: no Free feature is locked or limited.
 *
 * @package GeoBlock_Country_Restrictions
 */

defined( 'ABSPATH' ) || exit;

$gg_pro_url = 'https://windcodex.com/product/woocommerce-country-restriction-plugin/?utm_source=plugin&utm_medium=pro-tab&utm_campaign=geoblock';
$gg_pro_cta = __( 'Get GeoBlock PRO', 'windcodex-geoblock' );

// Situation, what happens with Free, what Pro does.
$gg_pro_cases = array(
	array( __( 'A whole category cannot ship to a country', 'windcodex-geoblock' ), __( 'Edit each product', 'windcodex-geoblock' ), __( 'One category rule, new products included', 'windcodex-geoblock' ) ),
	array( __( 'One US state bans a product', 'windcodex-geoblock' ), __( 'Rules work by country only', 'windcodex-geoblock' ), __( 'Block by state or postcode', 'windcodex-geoblock' ) ),
	array( __( 'Cash on delivery causes failed orders abroad', 'windcodex-geoblock' ), __( 'Shown to everyone', 'windcodex-geoblock' ), __( 'Hidden in the countries you choose', 'windcodex-geoblock' ) ),
	array( __( 'Only one size is restricted', 'windcodex-geoblock' ), __( 'The whole product follows one rule', 'windcodex-geoblock' ), __( 'A rule for that variation', 'windcodex-geoblock' ) ),
);

// Group => feature => whether Free has it too. Pro has all of them.
$gg_pro_compare = array(
	__( 'Products', 'windcodex-geoblock' ) => array(
		__( 'Product country rules, 3 restriction modes, custom message', 'windcodex-geoblock' ) => true,
		__( 'Country content shortcodes', 'windcodex-geoblock' ) => true,
		__( 'Bulk rules by category, tag or attribute, and bulk edit', 'windcodex-geoblock' ) => false,
		__( 'State, postcode and variation rules', 'windcodex-geoblock' ) => false,
	),
	__( 'Checkout', 'windcodex-geoblock' ) => array(
		__( 'Cart and checkout protection', 'windcodex-geoblock' ) => true,
		__( 'Payment method restrictions by country', 'windcodex-geoblock' ) => false,
	),
	__( 'Tools', 'windcodex-geoblock' ) => array(
		__( 'Preview your store with "Test as country"', 'windcodex-geoblock' ) => true,
		__( 'Analytics dashboard', 'windcodex-geoblock' ) => false,
		__( 'Rule testing tools', 'windcodex-geoblock' ) => false,
	),
);

$gg_pro_faq = array(
	__( 'Do I lose my current rules?', 'windcodex-geoblock' ) => __( 'No. PRO uses the same settings and product rules. Activate PRO first, while the free plugin is still installed.', 'windcodex-geoblock' ),
	__( 'Do I need a paid location service?', 'windcodex-geoblock' ) => __( 'No. It uses WooCommerce geolocation, the same as the free plugin.', 'windcodex-geoblock' ),
	__( 'Does the free plugin keep working?', 'windcodex-geoblock' ) => __( 'Yes. Nothing in the free plugin is limited or time-bound.', 'windcodex-geoblock' ),
	__( 'Does it work with block checkout?', 'windcodex-geoblock' ) => __( 'Yes. State and postcode rules apply to both classic and block checkout.', 'windcodex-geoblock' ),
	__( 'Does it work with WPML and Subscriptions?', 'windcodex-geoblock' ) => __( 'Yes, along with Product Bundles, WP Rocket, SiteGround Speed Optimizer and Price Based on Country.', 'windcodex-geoblock' ),
);

$gg_pro_yes = '<span class="dashicons dashicons-yes-alt gg-pro-yes" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Yes', 'windcodex-geoblock' ) . '</span>';
$gg_pro_no  = '<span aria-hidden="true">&ndash;</span><span class="screen-reader-text">' . esc_html__( 'No', 'windcodex-geoblock' ) . '</span>';
?>
<div class="gg-pro">

	<div class="gg-pro-card gg-pro-offer">
		<span class="gg-pro-offer-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/></svg></span>
		<div class="gg-pro-offer-body">
			<span class="gg-pro-eyebrow"><?php esc_html_e( 'New customer offer', 'windcodex-geoblock' ); ?></span>
			<h4><?php esc_html_e( 'Take 20% off your first order', 'windcodex-geoblock' ); ?></h4>
			<p><?php esc_html_e( 'Enter the code at checkout. One use for each customer. Not valid on sale items.', 'windcodex-geoblock' ); ?></p>
		</div>
		<div class="gg-pro-offer-side">
			<div class="gg-pro-offer-code">
				<input type="text" id="gg-offer-code" readonly value="WELCOME20" aria-label="<?php esc_attr_e( 'Coupon code', 'windcodex-geoblock' ); ?>">
				<button type="button" data-gg-offer-copy="#gg-offer-code" data-gg-offer-copied="<?php esc_attr_e( 'Copied', 'windcodex-geoblock' ); ?>"><?php esc_html_e( 'Copy code', 'windcodex-geoblock' ); ?></button>
			</div>
			<a class="gg-pro-btn" href="<?php echo esc_url( $gg_pro_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $gg_pro_cta ); ?></a>
		</div>
	</div>

	<div class="gg-pro-card gg-pro-hero">
		<div class="gg-pro-hero-text">
			<span class="gg-pro-eyebrow"><?php esc_html_e( 'GeoBlock PRO', 'windcodex-geoblock' ); ?></span>
			<h3><?php esc_html_e( 'Control what sells where', 'windcodex-geoblock' ); ?></h3>
			<p class="gg-pro-muted gg-pro-lead"><?php esc_html_e( 'Set one rule for a category, a state or a payment method. GeoBlock PRO applies it across your store.', 'windcodex-geoblock' ); ?></p>
			<p class="gg-pro-actions">
				<a class="gg-pro-btn" href="<?php echo esc_url( $gg_pro_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $gg_pro_cta ); ?></a>
				<a class="gg-pro-btn-light" href="#gg-pro-compare"><?php esc_html_e( 'See what\'s included', 'windcodex-geoblock' ); ?></a>
			</p>
			<ul class="gg-pro-trust">
				<li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3l8 3v6c0 4.5-3.2 7.8-8 9-4.8-1.2-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg><?php esc_html_e( '14-day money-back guarantee', 'windcodex-geoblock' ); ?></li>
				<li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3.5 7l8.5 6 8.5-6"/></svg><?php esc_html_e( 'Priority email support', 'windcodex-geoblock' ); ?></li>
			</ul>
		</div>
		<div class="gg-pro-hero-art" aria-hidden="true">
			<span class="gg-pro-stripe gg-pro-stripe-1"></span>
			<span class="gg-pro-stripe gg-pro-stripe-2"></span>
			<div class="gg-pro-window">
				<div class="gg-pro-window-bar"><i></i><i></i><i></i><strong><?php esc_html_e( 'Store rules', 'windcodex-geoblock' ); ?></strong><span><?php esc_html_e( 'Sample', 'windcodex-geoblock' ); ?></span></div>
				<div class="gg-pro-rule"><span class="gg-pro-sq"><span class="dashicons dashicons-category"></span></span><span class="gg-pro-rule-text"><strong><?php esc_html_e( 'Category: Alcohol', 'windcodex-geoblock' ); ?></strong><span><?php esc_html_e( 'Blocked in India and UAE', 'windcodex-geoblock' ); ?></span></span><span class="gg-pro-tag gg-pro-good"><?php esc_html_e( 'Active', 'windcodex-geoblock' ); ?></span></div>
				<div class="gg-pro-rule"><span class="gg-pro-sq"><span class="dashicons dashicons-location"></span></span><span class="gg-pro-rule-text"><strong><?php esc_html_e( 'State: Utah', 'windcodex-geoblock' ); ?></strong><span><?php esc_html_e( 'Checked at cart and checkout', 'windcodex-geoblock' ); ?></span></span><span class="gg-pro-tag gg-pro-good"><?php esc_html_e( 'Active', 'windcodex-geoblock' ); ?></span></div>
				<div class="gg-pro-rule"><span class="gg-pro-sq"><span class="dashicons dashicons-money-alt"></span></span><span class="gg-pro-rule-text"><strong><?php esc_html_e( 'Cash on delivery', 'windcodex-geoblock' ); ?></strong><span><?php esc_html_e( 'Hidden for US visitors', 'windcodex-geoblock' ); ?></span></span><span class="gg-pro-tag gg-pro-good"><?php esc_html_e( 'Active', 'windcodex-geoblock' ); ?></span></div>
				<div class="gg-pro-chart">
					<span><?php esc_html_e( 'Blocked this week', 'windcodex-geoblock' ); ?></span>
					<div><b></b><b></b><b></b><b></b><b></b><b></b><b></b></div>
				</div>
			</div>
			<span class="gg-pro-float gg-pro-float-top"><span class="dashicons dashicons-admin-site"></span><?php esc_html_e( 'No paid API', 'windcodex-geoblock' ); ?></span>
			<span class="gg-pro-float gg-pro-float-bottom"><span class="dashicons dashicons-yes"></span><span><strong><?php esc_html_e( '1 rule', 'windcodex-geoblock' ); ?></strong><?php esc_html_e( '500 products covered', 'windcodex-geoblock' ); ?></span></span>
		</div>
	</div>

	<div class="gg-pro-grid gg-pro-grid-3">
		<div class="gg-pro-card gg-pro-point"><span class="gg-pro-ico"><span class="dashicons dashicons-category" aria-hidden="true"></span></span><div><strong><?php esc_html_e( 'Rule your catalog at once', 'windcodex-geoblock' ); ?></strong><span><?php esc_html_e( 'By category, tag, attribute or the whole store', 'windcodex-geoblock' ); ?></span></div></div>
		<div class="gg-pro-card gg-pro-point"><span class="gg-pro-ico"><span class="dashicons dashicons-cart" aria-hidden="true"></span></span><div><strong><?php esc_html_e( 'Control checkout too', 'windcodex-geoblock' ); ?></strong><span><?php esc_html_e( 'Hide payment methods by country', 'windcodex-geoblock' ); ?></span></div></div>
		<div class="gg-pro-card gg-pro-point"><span class="gg-pro-ico"><span class="dashicons dashicons-chart-bar" aria-hidden="true"></span></span><div><strong><?php esc_html_e( 'See what is blocked', 'windcodex-geoblock' ); ?></strong><span><?php esc_html_e( 'Top countries and rules in one dashboard', 'windcodex-geoblock' ); ?></span></div></div>
	</div>

	<div class="gg-pro-title">
		<span class="gg-pro-eyebrow"><?php esc_html_e( 'Before and after', 'windcodex-geoblock' ); ?></span>
		<h3><?php esc_html_e( 'Stop editing products one by one', 'windcodex-geoblock' ); ?></h3>
	</div>
	<div class="gg-pro-card gg-pro-cases">
		<table>
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Your situation', 'windcodex-geoblock' ); ?></th>
					<th scope="col"><?php esc_html_e( 'With Free', 'windcodex-geoblock' ); ?></th>
					<th scope="col"><?php esc_html_e( 'With PRO', 'windcodex-geoblock' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $gg_pro_cases as $gg_pro_case ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $gg_pro_case[0] ); ?></th>
						<td data-label="<?php esc_attr_e( 'With Free', 'windcodex-geoblock' ); ?>"><?php echo esc_html( $gg_pro_case[1] ); ?></td>
						<td data-label="<?php esc_attr_e( 'With PRO', 'windcodex-geoblock' ); ?>"><?php echo esc_html( $gg_pro_case[2] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<div class="gg-pro-title">
		<span class="gg-pro-eyebrow"><?php esc_html_e( 'What you unlock', 'windcodex-geoblock' ); ?></span>
		<h3><?php esc_html_e( 'Rules for every market', 'windcodex-geoblock' ); ?></h3>
	</div>
	<div class="gg-pro-grid">
		<div class="gg-pro-card gg-pro-box">
			<div class="gg-pro-head"><span class="gg-pro-sq"><span class="dashicons dashicons-location" aria-hidden="true"></span></span><?php esc_html_e( 'State and postcode rules', 'windcodex-geoblock' ); ?></div>
			<p class="gg-pro-muted"><?php esc_html_e( 'Sell alcohol, CBD or fireworks only where allowed. Use exact, wildcard or range postcodes, checked at cart and checkout.', 'windcodex-geoblock' ); ?></p>
			<span class="gg-pro-tag">Utah</span> <span class="gg-pro-tag">Alabama</span> <span class="gg-pro-tag">900*</span>
		</div>
		<div class="gg-pro-card gg-pro-box">
			<div class="gg-pro-head"><span class="gg-pro-sq"><span class="dashicons dashicons-screenoptions" aria-hidden="true"></span></span><?php esc_html_e( 'Variation rules', 'windcodex-geoblock' ); ?></div>
			<p class="gg-pro-muted"><?php esc_html_e( 'Keep a product on sale while blocking the one size or version a country does not allow.', 'windcodex-geoblock' ); ?></p>
			<div class="gg-pro-line"><span><?php esc_html_e( 'Bottle, 500 ml', 'windcodex-geoblock' ); ?></span><span class="gg-pro-tag gg-pro-good"><?php esc_html_e( 'All countries', 'windcodex-geoblock' ); ?></span></div>
			<div class="gg-pro-line"><span><?php esc_html_e( 'Bottle, 1 litre', 'windcodex-geoblock' ); ?></span><span class="gg-pro-tag gg-pro-bad"><?php esc_html_e( 'Not in UAE', 'windcodex-geoblock' ); ?></span></div>
		</div>
		<div class="gg-pro-card gg-pro-box">
			<div class="gg-pro-head"><span class="gg-pro-sq"><span class="dashicons dashicons-chart-bar" aria-hidden="true"></span></span><?php esc_html_e( 'Analytics', 'windcodex-geoblock' ); ?></div>
			<p class="gg-pro-muted"><?php esc_html_e( 'See how often rules apply, which countries are affected and which rules matter most. Sample data shown.', 'windcodex-geoblock' ); ?></p>
			<div class="gg-pro-bars" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>
		</div>
		<div class="gg-pro-card gg-pro-box">
			<div class="gg-pro-head"><span class="gg-pro-sq"><span class="dashicons dashicons-yes" aria-hidden="true"></span></span><?php esc_html_e( 'Rule testing', 'windcodex-geoblock' ); ?></div>
			<p class="gg-pro-muted"><?php esc_html_e( 'Pick a product or payment method and a country, and see the result before a customer does.', 'windcodex-geoblock' ); ?></p>
			<div class="gg-pro-line"><span><?php esc_html_e( 'Leather Jacket in Canada', 'windcodex-geoblock' ); ?></span><span class="gg-pro-tag gg-pro-bad"><?php esc_html_e( 'Blocked', 'windcodex-geoblock' ); ?></span></div>
			<div class="gg-pro-line"><span><?php esc_html_e( 'Leather Jacket in the UK', 'windcodex-geoblock' ); ?></span><span class="gg-pro-tag gg-pro-good"><?php esc_html_e( 'Allowed', 'windcodex-geoblock' ); ?></span></div>
		</div>
	</div>

	<div class="gg-pro-title" id="gg-pro-compare">
		<span class="gg-pro-eyebrow"><?php esc_html_e( 'Compare', 'windcodex-geoblock' ); ?></span>
		<h3><?php esc_html_e( 'Free vs PRO, side by side', 'windcodex-geoblock' ); ?></h3>
	</div>
	<div class="gg-pro-card gg-pro-compare">
		<table>
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Feature', 'windcodex-geoblock' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Free', 'windcodex-geoblock' ); ?><span class="gg-pro-plan"><?php esc_html_e( 'Your plan', 'windcodex-geoblock' ); ?></span></th>
					<th scope="col"><?php esc_html_e( 'PRO', 'windcodex-geoblock' ); ?><span class="gg-pro-plan"><?php esc_html_e( 'Recommended', 'windcodex-geoblock' ); ?></span></th>
				</tr>
			</thead>
			<?php foreach ( $gg_pro_compare as $gg_pro_group => $gg_pro_features ) : ?>
				<tbody>
					<tr class="gg-pro-group">
						<th scope="rowgroup" colspan="2"><?php echo esc_html( $gg_pro_group ); ?></th>
						<td></td>
					</tr>
					<?php foreach ( $gg_pro_features as $gg_pro_feature => $gg_pro_in_free ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $gg_pro_feature ); ?></th>
							<td><?php echo $gg_pro_in_free ? $gg_pro_yes : $gg_pro_no; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped parts. ?></td>
							<td><?php echo $gg_pro_yes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped parts. ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			<?php endforeach; ?>
		</table>
	</div>

	<div class="gg-pro-title">
		<h3><?php esc_html_e( 'Questions before you buy', 'windcodex-geoblock' ); ?></h3>
	</div>
	<div class="gg-pro-card gg-pro-faq">
		<?php $gg_pro_first = true; ?>
		<?php foreach ( $gg_pro_faq as $gg_pro_question => $gg_pro_answer ) : ?>
			<details<?php echo $gg_pro_first ? ' open' : ''; ?>>
				<summary><?php echo esc_html( $gg_pro_question ); ?></summary>
				<p class="gg-pro-muted"><?php echo esc_html( $gg_pro_answer ); ?></p>
			</details>
			<?php $gg_pro_first = false; ?>
		<?php endforeach; ?>
	</div>

	<div class="gg-pro-final">
		<span class="gg-pro-stripe gg-pro-stripe-1" aria-hidden="true"></span>
		<span class="gg-pro-stripe gg-pro-stripe-2" aria-hidden="true"></span>
		<div class="gg-pro-final-body">
			<h3><?php esc_html_e( 'Selling to more countries? Make the rules do the work.', 'windcodex-geoblock' ); ?></h3>
			<p><?php esc_html_e( 'Your current settings and product rules move to PRO.', 'windcodex-geoblock' ); ?></p>
			<ul class="gg-pro-trust">
				<li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3l8 3v6c0 4.5-3.2 7.8-8 9-4.8-1.2-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg><?php esc_html_e( '14-day money-back guarantee', 'windcodex-geoblock' ); ?></li>
				<li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3.5 7l8.5 6 8.5-6"/></svg><?php esc_html_e( 'Priority email support', 'windcodex-geoblock' ); ?></li>
			</ul>
			<a class="gg-pro-btn-white" href="<?php echo esc_url( $gg_pro_url ); ?>" target="_blank" rel="noopener"><svg class="gg-pro-hand" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M22 14a8 8 0 0 1-8 8"/><path d="M18 11v-1a2 2 0 0 0-4 0"/><path d="M14 10V9a2 2 0 0 0-4 0v1"/><path d="M10 9.5V4a2 2 0 0 0-4 0v10"/><path d="M18 11a2 2 0 0 1 4 0v3a8 8 0 0 1-8 8h-2c-2.8 0-4.5-.9-6-2.3l-3.6-3.6a2 2 0 0 1 2.8-2.8L7 15"/></svg><?php esc_html_e( 'Get started with PRO', 'windcodex-geoblock' ); ?></a>
		</div>
	</div>
</div>
