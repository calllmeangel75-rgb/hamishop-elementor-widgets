<?php
/**
 * Minimum order amount.
 *
 * A store that sells wholesale-ish baskets wants a floor: below X تومان the
 * checkout button must refuse. This is that floor, with two switches that
 * decide what the number is compared against (shipping, coupon discount).
 *
 * Everything lives in ONE autoloaded option (`hsw_min_order`). The bootstrap
 * reads that option before loading this file, so a shop that keeps the switch
 * off loads nothing, registers no hook and runs no code.
 *
 * The rule is registered on `woocommerce_check_cart_items`, the same call the
 * checkout, the Store API cart validation and HSW's own
 * `POST /hsw/v1/checkout/complete` (validate + pay_awaiting_order) already make
 * — no second validation layer, no extra query.
 *
 * @package HamiShop_Elementor_Widgets
 */

defined( 'ABSPATH' ) || exit;

final class HSW_Min_Order {

	/** One option, one array, one autoloaded row for the whole feature. */
	const OPTION = 'hsw_min_order';

	/** Per-customer override. Empty = global amount, 0 = no limit. */
	const META = 'hsw_min_order_amount';

	/** @var array|null Settings of this request. */
	private static $settings = null;

	/** @var float|null Minimum of this request (customer override resolved once). */
	private static $minimum = null;

	public function __construct() {
		add_action( 'woocommerce_check_cart_items', array( $this, 'check_cart' ) );

		/*
		 * Same two hooks, same reason as the wallet field: only an administrator
		 * editing ANOTHER account. WordPress maps «edit yourself» to no
		 * capability at all, so show_user_profile would let every customer lift
		 * their own floor.
		 */
		add_action( 'edit_user_profile', array( $this, 'user_field' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_user_field' ) );
	}

	/* ---------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------ */

	/**
	 * Defaults of the option array.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'        => 'no',
			'amount'         => 0,
			'with_shipping'  => 'no',
			'after_discount' => 'yes',
		);
	}

	/**
	 * Settings, read once per request.
	 *
	 * @return array
	 */
	public static function settings() {
		if ( null === self::$settings ) {
			$saved          = get_option( self::OPTION, array() );
			self::$settings = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}

		return self::$settings;
	}

	/**
	 * Whether the feature may block anything at all.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		$settings = self::settings();

		return 'yes' === $settings['enabled'];
	}

	/**
	 * Global amount. 0 = no floor.
	 *
	 * @return float
	 */
	public static function amount() {
		$settings = self::settings();

		return max( 0, (float) $settings['amount'] );
	}

	/**
	 * Minimum that applies to the current visitor.
	 *
	 * One `get_user_meta()` per request, only for a logged-in user, and only
	 * while the feature is on (the file itself is not even loaded otherwise).
	 * Empty meta keeps the global amount; `0` means «no limit for this
	 * customer»; anything else replaces the global amount.
	 *
	 * @return float
	 */
	public static function minimum() {
		if ( null !== self::$minimum ) {
			return self::$minimum;
		}

		$min = self::amount();
		$uid = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;

		if ( $uid > 0 ) {
			$own = get_user_meta( $uid, self::META, true );
			if ( '' !== $own && null !== $own && false !== $own ) {
				$min = max( 0, (float) $own );
			}
		}

		self::$minimum = $min;

		return self::$minimum;
	}

	/* ---------------------------------------------------------------------
	 * The rule
	 * ------------------------------------------------------------------ */

	/**
	 * Amount the floor is compared against, or null while shipping is unknown.
	 *
	 * `get_cart_contents_total()` is post-coupon, `get_subtotal()` is
	 * pre-discount. Shipping is added only when the owner asked for it, and
	 * only once the cart has settled on a rate — see shipping_amount().
	 *
	 * @param WC_Cart $cart Cart.
	 * @return float|null Null = shipping is not final in this request.
	 */
	protected static function cart_total( $cart ) {
		$settings = self::settings();
		$total    = ( 'yes' === $settings['after_discount'] )
			? (float) $cart->get_cart_contents_total()
			: (float) $cart->get_subtotal();

		if ( 'yes' === $settings['with_shipping'] ) {
			$shipping = self::shipping_amount();
			if ( null === $shipping ) {
				return null;
			}
			$total += $shipping;
		}

		return $total;
	}

	/**
	 * Shipping cost to add, or null when the cart has not settled on one.
	 *
	 * `HSW_Shipping_State::for_cart()` is the plugin's single answer to «what
	 * is the shipping row?», and it exists precisely because a zero total has
	 * five meanings. A zero in PENDING or UNAVAILABLE is «nobody knows yet» —
	 * on the cart page that is the normal state until a method is picked — and
	 * reading it as free shipping blocked the customer over a delivery price
	 * that had never been calculated. Those two states now step aside and let
	 * the checkout decide, where the rate is chosen and final; the known
	 * states keep the old behaviour and add the real cost.
	 *
	 * @return float|null Null = not final yet.
	 */
	protected static function shipping_amount() {
		if ( ! class_exists( 'HSW_Shipping_State' ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return null;
		}

		$state = HSW_Shipping_State::for_cart();

		if ( HSW_Shipping_State::NONE === $state[0] ) {
			return 0.0;
		}

		if ( HSW_Shipping_State::AMOUNT === $state[0] ) {
			return (float) $state[1];
		}

		if ( HSW_Shipping_State::FREE === $state[0] ) {
			/*
			 * The cart total is 0 and a rate is chosen. Take the rate's own cost:
			 * on the REST complete route the fallback rate is chosen after the
			 * totals were calculated, so the total can still be the old 0 while
			 * the rate itself costs money.
			 */
			return self::chosen_rate_cost();
		}

		return null;
	}

	/**
	 * Sum of the chosen rate costs, straight from the calculated packages.
	 *
	 * No query and no recalculation: `WC()->shipping()->get_packages()` is the
	 * same list the checkout and the plugin's REST controller already read.
	 *
	 * @return float
	 */
	protected static function chosen_rate_cost() {
		if ( ! function_exists( 'WC' ) || ! WC()->shipping() ) {
			return 0.0;
		}

		$packages = (array) WC()->shipping()->get_packages();
		$chosen   = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods' ) : array();
		$cost     = 0.0;

		foreach ( $packages as $key => $package ) {
			if ( empty( $package['rates'] ) || ! is_array( $package['rates'] ) || empty( $chosen[ $key ] ) ) {
				continue;
			}
			if ( ! isset( $package['rates'][ $chosen[ $key ] ] ) ) {
				continue;
			}
			$rate = $package['rates'][ $chosen[ $key ] ];
			if ( is_object( $rate ) && method_exists( $rate, 'get_cost' ) ) {
				$cost += (float) $rate->get_cost();
			}
		}

		return $cost;
	}

	/**
	 * The blocking message for the current cart, or '' when it may proceed.
	 *
	 * Empty carts are never touched: a wallet top-up or a resumed payment
	 * («سفارش‌های من») runs with an empty cart and must keep working.
	 *
	 * @return string
	 */
	public static function current_error() {
		/*
		 * The bootstrap already refuses to load this file while the switch is
		 * off; repeating the test here costs one cached array read and makes
		 * «off means nothing runs» true even if something else loaded us.
		 */
		if ( ! self::is_enabled() ) {
			return '';
		}

		if ( ! function_exists( 'WC' ) || ! WC()->cart instanceof WC_Cart ) {
			return '';
		}

		$cart = WC()->cart;
		if ( $cart->is_empty() ) {
			return '';
		}

		$total = self::cart_total( $cart );
		if ( null === $total ) {
			/*
			 * Shipping is part of the floor and it is not final in this request
			 * (cart page, no rate chosen/calculated). Judging the customer on a
			 * number that does not include it produced the false block; the
			 * checkout, where the rate is final, applies the same rule.
			 */
			return '';
		}

		$min = self::minimum();
		if ( $min <= 0 ) {
			return '';
		}

		/* Equal to the minimum is allowed; the 0.001 absorbs float noise. */
		if ( $total + 0.001 >= $min ) {
			return '';
		}

		return self::message( $min - $total, $min );
	}

	/**
	 * `woocommerce_check_cart_items`: the single place the rule is enforced.
	 *
	 * Fires from the cart page, the checkout, `WC_Checkout::create_order()`,
	 * the Store API and HSW's REST complete route, so every entry point is
	 * covered without a second validation layer.
	 */
	public function check_cart() {
		$message = self::current_error();
		if ( '' === $message ) {
			return;
		}

		/*
		 * `check_cart_items()` runs on every totals recalculation; without this
		 * guard the customer could collect the same error three times per page.
		 */
		if ( function_exists( 'wc_has_notice' ) && wc_has_notice( $message, 'error' ) ) {
			return;
		}

		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( $message, 'error' );
		}
	}

	/* ---------------------------------------------------------------------
	 * Text
	 * ------------------------------------------------------------------ */

	/**
	 * The customer-facing sentence.
	 *
	 * @param float $remaining Amount still missing.
	 * @param float $minimum   Minimum that applies.
	 * @return string
	 */
	public static function message( $remaining, $minimum ) {
		return sprintf(
			/* translators: 1: minimum order amount, 2: amount still missing. */
			__( 'حداقل مبلغ سفارش %1$s تومان است. لطفاً %2$s تومان دیگر به سبد اضافه کنید.', 'hamishop-elementor-widgets' ),
			self::money( $minimum ),
			self::money( $remaining )
		);
	}

	/**
	 * Amount text exactly like the cart/checkout widgets: the shop's own
	 * separators plus Persian digits. No HTML, so nothing can show an entity.
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	public static function money( $amount ) {
		$decimals  = function_exists( 'wc_get_price_decimals' ) ? absint( wc_get_price_decimals() ) : 0;
		$dec_sep   = function_exists( 'wc_get_price_decimal_separator' ) ? wc_get_price_decimal_separator() : '.';
		$thou_sep  = function_exists( 'wc_get_price_thousand_separator' ) ? wc_get_price_thousand_separator() : ',';
		$formatted = number_format( (float) $amount, $decimals, $dec_sep, $thou_sep );

		return class_exists( 'HSW_Helpers' ) ? HSW_Helpers::fa_num( $formatted ) : $formatted;
	}

	/* ---------------------------------------------------------------------
	 * Per-customer override (wp-admin → user profile)
	 * ------------------------------------------------------------------ */

	/**
	 * The field on the edit-user screen.
	 *
	 * @param WP_User $user User being edited.
	 */
	public function user_field( $user ) {
		if ( ! $user instanceof WP_User || ! current_user_can( 'edit_user', $user->ID ) ) {
			return;
		}

		$value  = get_user_meta( $user->ID, self::META, true );
		$global = self::amount();
		$hint   = $global > 0
			/* translators: %s: global minimum amount. */
			? sprintf( __( 'خالی = مبلغ سراسری (%s تومان)؛ ۰ = بدون محدودیت برای این مشتری.', 'hamishop-elementor-widgets' ), self::money( $global ) )
			: __( 'مبلغ سراسری خاموش است؛ تا وقتی روشن نشود این عدد اثری ندارد. ۰ = بدون محدودیت برای این مشتری.', 'hamishop-elementor-widgets' );

		wp_nonce_field( 'hsw_min_order_user_' . $user->ID, 'hsw_min_order_user_nonce' );
		?>
		<h2><?php esc_html_e( 'حداقل مبلغ سفارش', 'hamishop-elementor-widgets' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><label for="hsw-min-order-user"><?php esc_html_e( 'حداقل مبلغ سفارش اختصاصی (تومان)', 'hamishop-elementor-widgets' ); ?></label></th>
				<td>
					<input type="number" min="0" step="1000" class="regular-text" id="hsw-min-order-user" name="hsw_min_order_amount" value="<?php echo esc_attr( '' === $value ? '' : (string) (int) $value ); ?>" dir="ltr" />
					<p class="description"><?php echo esc_html( $hint ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save the field: capability, nonce, sanitize. Empty clears the override.
	 *
	 * @param int $user_id User id.
	 */
	public function save_user_field( $user_id ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 || ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}

		if ( ! isset( $_POST['hsw_min_order_user_nonce'], $_POST['hsw_min_order_amount'] ) ) {
			return;
		}

		if ( ! is_scalar( $_POST['hsw_min_order_user_nonce'] ) || ! is_scalar( $_POST['hsw_min_order_amount'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['hsw_min_order_user_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'hsw_min_order_user_' . $user_id ) ) {
			return;
		}

		$raw = (string) wp_unslash( $_POST['hsw_min_order_amount'] );
		$raw = class_exists( 'HSW_Helpers' ) ? HSW_Helpers::en_num( $raw ) : preg_replace( '/\D/', '', $raw );

		if ( '' === $raw ) {
			delete_user_meta( $user_id, self::META );

			return;
		}

		update_user_meta( $user_id, self::META, (string) max( 0, (int) $raw ) );
	}
}
