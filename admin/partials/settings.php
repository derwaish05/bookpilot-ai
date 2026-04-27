<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template/partial file, variables are local scope only.

$timezones = DateTimeZone::listIdentifiers();
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- tab param is read-only UI state; no state changes occur from this value.
$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general';

function bpai_settings_field( $key, $type = 'text', $default = '' ) {
    return get_option( 'bpai_' . $key, $default );
}
?>
<div class="wrap bpai-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Settings', 'bookpilot-ai' ); ?></h1>
    <hr class="wp-header-end">

    <div id="bpai-settings-feedback" class="bpai-feedback notice" style="display:none;"></div>

    <div class="bpai-settings-container">
        <nav class="bpai-settings-tabs">
            <a href="#general"       class="bpai-tab-link <?php echo esc_attr( $active_tab === 'general'       ? 'active' : '' ); ?>" data-tab="general">
                <span class="dashicons dashicons-admin-settings"></span> <?php esc_html_e( 'General', 'bookpilot-ai' ); ?>
            </a>
            <a href="#payments"      class="bpai-tab-link <?php echo esc_attr( $active_tab === 'payments'      ? 'active' : '' ); ?>" data-tab="payments">
                <span class="dashicons dashicons-money-alt"></span> <?php esc_html_e( 'Payments', 'bookpilot-ai' ); ?>
            </a>
            <a href="#notifications" class="bpai-tab-link <?php echo esc_attr( $active_tab === 'notifications' ? 'active' : '' ); ?>" data-tab="notifications">
                <span class="dashicons dashicons-email-alt"></span> <?php esc_html_e( 'Notifications', 'bookpilot-ai' ); ?>
            </a>
            <a href="#advanced"      class="bpai-tab-link <?php echo esc_attr( $active_tab === 'advanced'      ? 'active' : '' ); ?>" data-tab="advanced">
                <span class="dashicons dashicons-admin-tools"></span> <?php esc_html_e( 'Advanced', 'bookpilot-ai' ); ?>
            </a>
        </nav>

        <div class="bpai-settings-content">
            <!-- GENERAL TAB -->
            <div class="bpai-tab-panel <?php echo esc_attr( $active_tab === 'general' ? 'active' : '' ); ?>" data-panel="general">
                <h2><?php esc_html_e( 'General Settings', 'bookpilot-ai' ); ?></h2>

                <table class="form-table bpai-settings-table">
                    <tr>
                        <th><label for="bpai-company-name"><?php esc_html_e( 'Company Name', 'bookpilot-ai' ); ?></label></th>
                        <td><input type="text" id="bpai-company-name" name="company_name" class="regular-text" value="<?php echo esc_attr( bpai_settings_field( 'company_name', 'text', get_bloginfo('name')  ) ); ?>"></td>
                    </tr>
                    <tr>
                        <th><label for="bpai-timezone"><?php esc_html_e( 'Timezone', 'bookpilot-ai' ); ?></label></th>
                        <td>
                            <select id="bpai-timezone" name="timezone" class="regular-text">
                                <?php foreach ( $timezones as $tz ) : ?>
                                    <option value="<?php echo esc_attr( $tz ); ?>" <?php selected( get_option( 'bpai_timezone', 'UTC' ), $tz ); ?>>
                                        <?php echo esc_html( $tz ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="bpai-date-format"><?php esc_html_e( 'Date Format', 'bookpilot-ai' ); ?></label></th>
                        <td>
                            <select id="bpai-date-format" name="date_format" class="regular-text">
                                <option value="Y-m-d" <?php selected( get_option( 'bpai_date_format' ), 'Y-m-d' ); ?>>2025-01-31 (Y-m-d)</option>
                                <option value="d/m/Y" <?php selected( get_option( 'bpai_date_format' ), 'd/m/Y' ); ?>>31/01/2025 (d/m/Y)</option>
                                <option value="m/d/Y" <?php selected( get_option( 'bpai_date_format' ), 'm/d/Y' ); ?>>01/31/2025 (m/d/Y)</option>
                                <option value="d M Y" <?php selected( get_option( 'bpai_date_format' ), 'd M Y' ); ?>>31 Jan 2025 (d M Y)</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="bpai-time-format"><?php esc_html_e( 'Time Format', 'bookpilot-ai' ); ?></label></th>
                        <td>
                            <select id="bpai-time-format" name="time_format" class="regular-text">
                                <option value="H:i" <?php selected( get_option( 'bpai_time_format' ), 'H:i' ); ?>>14:30 (24h)</option>
                                <option value="h:i A" <?php selected( get_option( 'bpai_time_format' ), 'h:i A' ); ?>>02:30 PM (12h)</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="bpai-lead-time"><?php esc_html_e( 'Booking Lead Time (minutes)', 'bookpilot-ai' ); ?></label></th>
                        <td>
                            <input type="number" id="bpai-lead-time" name="booking_lead_time" value="<?php echo esc_attr( bpai_settings_field( 'booking_lead_time', 'number', 60  ) ); ?>" min="0" class="small-text">
                            <p class="description"><?php esc_html_e( 'Minimum minutes before a slot can be booked.', 'bookpilot-ai' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="bpai-max-advance"><?php esc_html_e( 'Maximum Advance Days', 'bookpilot-ai' ); ?></label></th>
                        <td>
                            <input type="number" id="bpai-max-advance" name="max_advance_days" value="<?php echo esc_attr( bpai_settings_field( 'max_advance_days', 'number', 60  ) ); ?>" min="1" class="small-text">
                            <p class="description"><?php esc_html_e( 'How many days in advance customers can book.', 'bookpilot-ai' ); ?></p>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- PAYMENTS TAB -->
            <div class="bpai-tab-panel <?php echo esc_attr( $active_tab === 'payments' ? 'active' : '' ); ?>" data-panel="payments">
                <h2><?php esc_html_e( 'Payment Settings', 'bookpilot-ai' ); ?></h2>
                <table class="form-table bpai-settings-table">
                    <tr>
                        <th><?php esc_html_e( 'Currency', 'bookpilot-ai' ); ?></th>
                        <td>
                            <input type="text" name="currency" value="<?php echo esc_attr( bpai_settings_field( 'currency', 'text', 'USD'  ) ); ?>" class="small-text" maxlength="3">
                            <input type="text" name="currency_symbol" value="<?php echo esc_attr( bpai_settings_field( 'currency_symbol', 'text', '$'  ) ); ?>" class="small-text" maxlength="5" placeholder="$">
                            <p class="description"><?php esc_html_e( 'Currency code (e.g. USD) and symbol (e.g. $).', 'bookpilot-ai' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Cash / Offline', 'bookpilot-ai' ); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="enable_cash" value="1" <?php checked( get_option( 'bpai_enable_cash', 1 ), 1 ); ?>>
                                <?php esc_html_e( 'Enable Cash / Pay on Arrival', 'bookpilot-ai' ); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'PayPal', 'bookpilot-ai' ); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="enable_paypal" value="1" class="bpai-toggle-paypal" <?php checked( get_option( 'bpai_enable_paypal', 0 ), 1 ); ?>>
                                <?php esc_html_e( 'Enable PayPal', 'bookpilot-ai' ); ?>
                            </label>
                            <div class="bpai-conditional-fields bpai-paypal-fields" style="margin-top:10px; <?php echo get_option( 'bpai_enable_paypal' ) ? '' : 'display:none;'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static safe strings ?>">
                                <p>
                                    <label><?php esc_html_e( 'PayPal Email', 'bookpilot-ai' ); ?></label><br>
                                    <input type="email" name="paypal_email" value="<?php echo esc_attr( bpai_settings_field( 'paypal_email'  ) ); ?>" class="regular-text">
                                </p>
                                <p>
                                    <label>
                                        <input type="checkbox" name="paypal_sandbox" value="1" <?php checked( get_option( 'bpai_paypal_sandbox', 1 ), 1 ); ?>>
                                        <?php esc_html_e( 'Enable Sandbox (test) mode', 'bookpilot-ai' ); ?>
                                    </label>
                                </p>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Stripe', 'bookpilot-ai' ); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="enable_stripe" value="1" class="bpai-toggle-stripe" <?php checked( get_option( 'bpai_enable_stripe', 0 ), 1 ); ?>>
                                <?php esc_html_e( 'Enable Stripe', 'bookpilot-ai' ); ?>
                            </label>
                            <div class="bpai-conditional-fields bpai-stripe-fields" style="margin-top:10px; <?php echo get_option( 'bpai_enable_stripe' ) ? '' : 'display:none;'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static safe strings ?>">
                                <p>
                                    <label><?php esc_html_e( 'Publishable Key', 'bookpilot-ai' ); ?></label><br>
                                    <input type="text" name="stripe_publishable_key" value="<?php echo esc_attr( bpai_settings_field( 'stripe_publishable_key'  ) ); ?>" class="regular-text" placeholder="pk_live_... or pk_test_...">
                                </p>
                                <p>
                                    <label><?php esc_html_e( 'Secret Key', 'bookpilot-ai' ); ?></label><br>
                                    <input type="password" name="stripe_secret_key" value="<?php echo esc_attr( bpai_settings_field( 'stripe_secret_key'  ) ); ?>" class="regular-text" placeholder="sk_live_... or sk_test_...">
                                </p>
                                <p>
                                    <label><?php esc_html_e( 'Webhook Secret', 'bookpilot-ai' ); ?></label><br>
                                    <input type="password" name="stripe_webhook_secret" value="<?php echo esc_attr( bpai_settings_field( 'stripe_webhook_secret'  ) ); ?>" class="regular-text" placeholder="whsec_...">
                                    <br><span class="description"><?php esc_html_e( 'Webhook endpoint URL:', 'bookpilot-ai' ); ?> <code><?php echo esc_html( home_url( '/?bpai_stripe_wh=1' ) ); ?></code></span>
                                </p>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'WooCommerce Checkout', 'bookpilot-ai' ); ?></th>
                        <td>
                            <?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
                                <p class="description" style="color:#c00;">
                                    <?php esc_html_e( 'WooCommerce is not active. Install and activate WooCommerce to use this option.', 'bookpilot-ai' ); ?>
                                </p>
                            <?php else : ?>
                                <label>
                                    <input type="checkbox" name="enable_woocommerce" value="1" <?php checked( get_option( 'bpai_enable_woocommerce', 0 ), 1 ); ?>>
                                    <?php esc_html_e( 'Use WooCommerce for checkout &amp; order management', 'bookpilot-ai' ); ?>
                                </label>
                                <p class="description">
                                    <?php esc_html_e( 'When enabled, bookings skip the built-in payment step and go through WooCommerce checkout. Orders, payments, and receipts are managed in WooCommerce. Booking status syncs automatically with the WooCommerce order status.', 'bookpilot-ai' ); ?>
                                </p>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- NOTIFICATIONS TAB -->
            <div class="bpai-tab-panel <?php echo esc_attr( $active_tab === 'notifications' ? 'active' : '' ); ?>" data-panel="notifications">
                <h2><?php esc_html_e( 'Notification Settings', 'bookpilot-ai' ); ?></h2>

                <div style="margin-bottom:15px;">
                    <button type="button" id="bpai-send-test-email-btn" class="button">
                        <?php esc_html_e( 'Send Test Email', 'bookpilot-ai' ); ?>
                    </button>
                    <span id="bpai-test-email-result" style="margin-left:10px;font-size:13px;"></span>
                </div>

                <p class="description" style="margin-bottom:15px;">
                    <?php esc_html_e( 'Available tokens:', 'bookpilot-ai' ); ?>
                    <code>{customer_name}</code> <code>{service_name}</code> <code>{staff_name}</code>
                    <code>{date}</code> <code>{time}</code> <code>{price}</code> <code>{booking_id}</code>
                    <code>{company_name}</code> <code>{notes}</code>
                </p>

                <table class="form-table bpai-settings-table">
                    <tr>
                        <th><?php esc_html_e( 'Enable Notifications', 'bookpilot-ai' ); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="enable_email_notifications" value="1" <?php checked( get_option( 'bpai_enable_email_notifications', 1 ), 1 ); ?>>
                                <?php esc_html_e( 'Send email notifications to customers and admin', 'bookpilot-ai' ); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Admin Email', 'bookpilot-ai' ); ?></th>
                        <td><input type="email" name="admin_email" value="<?php echo esc_attr( bpai_settings_field( 'admin_email', 'email', get_option('admin_email')  ) ); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Confirmation Subject', 'bookpilot-ai' ); ?></th>
                        <td><input type="text" name="confirmation_subject" value="<?php echo esc_attr( bpai_settings_field( 'confirmation_subject'  ) ); ?>" class="large-text"></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Confirmation Template', 'bookpilot-ai' ); ?></th>
                        <td><textarea name="confirmation_template" rows="6" class="large-text"><?php echo esc_textarea( get_option( 'bpai_confirmation_template' ) ); ?></textarea></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Reminder Subject', 'bookpilot-ai' ); ?></th>
                        <td><input type="text" name="reminder_subject" value="<?php echo esc_attr( bpai_settings_field( 'reminder_subject'  ) ); ?>" class="large-text"></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Reminder Template', 'bookpilot-ai' ); ?></th>
                        <td><textarea name="reminder_template" rows="5" class="large-text"><?php echo esc_textarea( get_option( 'bpai_reminder_template' ) ); ?></textarea></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Cancellation Subject', 'bookpilot-ai' ); ?></th>
                        <td><input type="text" name="cancellation_subject" value="<?php echo esc_attr( bpai_settings_field( 'cancellation_subject'  ) ); ?>" class="large-text"></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Cancellation Template', 'bookpilot-ai' ); ?></th>
                        <td><textarea name="cancellation_template" rows="5" class="large-text"><?php echo esc_textarea( get_option( 'bpai_cancellation_template' ) ); ?></textarea></td>
                    </tr>
                </table>
            </div>

            <!-- ADVANCED TAB -->
            <div class="bpai-tab-panel <?php echo esc_attr( $active_tab === 'advanced' ? 'active' : '' ); ?>" data-panel="advanced">
                <h2><?php esc_html_e( 'Advanced Settings', 'bookpilot-ai' ); ?></h2>
                <table class="form-table bpai-settings-table">
                    <tr>
                        <th><?php esc_html_e( 'Coupons', 'bookpilot-ai' ); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="enable_coupons" value="1" <?php checked( get_option( 'bpai_enable_coupons', 1 ), 1 ); ?>>
                                <?php esc_html_e( 'Enable coupon/discount codes', 'bookpilot-ai' ); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'User Accounts', 'bookpilot-ai' ); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="enable_user_accounts" value="1" <?php checked( get_option( 'bpai_enable_user_accounts', 0 ), 1 ); ?>>
                                <?php esc_html_e( 'Require user login to book', 'bookpilot-ai' ); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Google Calendar API Key', 'bookpilot-ai' ); ?></th>
                        <td>
                            <input type="text" name="google_calendar_api_key" value="<?php echo esc_attr( bpai_settings_field( 'google_calendar_api_key'  ) ); ?>" class="regular-text">
                            <p class="description"><?php esc_html_e( 'Used for Google Calendar integration (optional).', 'bookpilot-ai' ); ?></p>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="bpai-settings-footer">
                <button type="button" id="bpai-save-settings-btn" class="button button-primary button-large">
                    <?php esc_html_e( 'Save Settings', 'bookpilot-ai' ); ?>
                </button>
            </div>
        </div>
    </div>
</div>
