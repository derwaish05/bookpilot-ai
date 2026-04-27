<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template/partial file, variables are local scope only.

$db      = new BPAI_Database();
$coupons = $db->get_coupons();
$currency_symbol = get_option( 'bpai_currency_symbol', '$' );
?>
<div class="wrap bpai-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Coupons', 'bookpilot-ai' ); ?></h1>
    <hr class="wp-header-end">

    <div class="bpai-two-col">
        <div class="bpai-col-main">
            <div class="bpai-card">
                <div class="bpai-card-header">
                    <h2><?php esc_html_e( 'All Coupons', 'bookpilot-ai' ); ?></h2>
                </div>
                <table class="widefat bpai-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Code', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Discount', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Min Amount', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Usage', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Expiry', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Actions', 'bookpilot-ai' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $coupons ) ) : ?>
                            <tr><td colspan="7" style="text-align:center; padding:30px;">
                                <?php esc_html_e( 'No coupons yet.', 'bookpilot-ai' ); ?>
                            </td></tr>
                        <?php else : ?>
                            <?php foreach ( $coupons as $coupon ) : ?>
                                <tr id="coupon-row-<?php echo esc_attr( $coupon->id ); ?>">
                                    <td><code><?php echo esc_html( $coupon->code ); ?></code></td>
                                    <td>
                                        <?php if ( $coupon->discount_type === 'percent' ) : ?>
                                            <?php echo esc_html( $coupon->discount_value ); ?>%
                                        <?php else : ?>
                                            <?php echo esc_html( $currency_symbol . number_format( $coupon->discount_value, 2 ) ); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $coupon->min_amount > 0 ? esc_html( $currency_symbol . number_format( $coupon->min_amount, 2 ) ) : esc_html( '—' ); ?></td>
                                    <td>
                                        <?php echo esc_html( $coupon->used_count ); ?>
                                        <?php if ( $coupon->max_uses > 0 ) : ?>
                                            / <?php echo esc_html( $coupon->max_uses ); ?>
                                        <?php else : ?>
                                            / &infin;
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $coupon->expiry_date ? esc_html( gmdate( get_option( 'bpai_date_format', 'Y-m-d' ), strtotime( $coupon->expiry_date ) ) ) : esc_html( '—' ); ?></td>
                                    <td>
                                        <span class="bpai-badge bpai-badge-<?php echo esc_attr( $coupon->status ); ?>">
                                            <?php echo esc_html( ucfirst( $coupon->status ) ); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button type="button" class="button button-small bpai-delete-coupon"
                                                data-coupon-id="<?php echo esc_attr( $coupon->id ); ?>">
                                            <?php esc_html_e( 'Delete', 'bookpilot-ai' ); ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bpai-col-sidebar">
            <div class="bpai-card">
                <div class="bpai-card-header">
                    <h2><?php esc_html_e( 'Create Coupon', 'bookpilot-ai' ); ?></h2>
                </div>
                <div style="padding:15px;">
                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Coupon Code *', 'bookpilot-ai' ); ?></label>
                        <input type="text" id="bpai-coupon-code" class="widefat" placeholder="e.g. SAVE20" style="text-transform:uppercase;">
                    </div>
                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Discount Type', 'bookpilot-ai' ); ?></label>
                        <select id="bpai-coupon-type" class="widefat">
                            <option value="percent"><?php esc_html_e( 'Percentage (%)', 'bookpilot-ai' ); ?></option>
                            <option value="fixed"><?php esc_html_e( 'Fixed Amount', 'bookpilot-ai' ); ?></option>
                        </select>
                    </div>
                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Discount Value *', 'bookpilot-ai' ); ?></label>
                        <input type="number" id="bpai-coupon-value" class="widefat" min="0" step="0.01" value="0">
                    </div>
                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Minimum Order Amount', 'bookpilot-ai' ); ?></label>
                        <input type="number" id="bpai-coupon-min" class="widefat" min="0" step="0.01" value="0">
                    </div>
                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Max Uses (0 = unlimited)', 'bookpilot-ai' ); ?></label>
                        <input type="number" id="bpai-coupon-max-uses" class="widefat" min="0" value="0">
                    </div>
                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Expiry Date', 'bookpilot-ai' ); ?></label>
                        <input type="date" id="bpai-coupon-expiry" class="widefat">
                    </div>
                    <div class="bpai-form-actions">
                        <button type="button" id="bpai-save-coupon-btn" class="button button-primary">
                            <?php esc_html_e( 'Create Coupon', 'bookpilot-ai' ); ?>
                        </button>
                    </div>
                    <div id="bpai-coupon-feedback" class="bpai-feedback" style="display:none;"></div>
                </div>
            </div>
        </div>
    </div>
</div>
