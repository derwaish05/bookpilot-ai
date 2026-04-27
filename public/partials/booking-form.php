<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template/partial file, variables are local scope only.
/**
 * Variables available: $services, $service_id, $staff_id, $payment_methods, $currency_symbol, $enable_coupons
 */
?>
<div class="bpai-booking-form-wrap" id="bpai-booking-form">

    <!-- Step Indicator -->
    <div class="bpai-step-indicator">
        <div class="bpai-step active" data-step="1">
            <div class="bpai-step-circle">1</div>
            <span><?php esc_html_e( 'Service', 'bookpilot-ai' ); ?></span>
        </div>
        <div class="bpai-step-line"></div>
        <div class="bpai-step" data-step="2">
            <div class="bpai-step-circle">2</div>
            <span><?php esc_html_e( 'Date & Time', 'bookpilot-ai' ); ?></span>
        </div>
        <div class="bpai-step-line"></div>
        <div class="bpai-step" data-step="3">
            <div class="bpai-step-circle">3</div>
            <span><?php esc_html_e( 'Details', 'bookpilot-ai' ); ?></span>
        </div>
        <div class="bpai-step-line"></div>
        <div class="bpai-step" data-step="4">
            <div class="bpai-step-circle">4</div>
            <span><?php esc_html_e( 'Payment', 'bookpilot-ai' ); ?></span>
        </div>
        <div class="bpai-step-line"></div>
        <div class="bpai-step" data-step="5">
            <div class="bpai-step-circle">5</div>
            <span><?php esc_html_e( 'Confirm', 'bookpilot-ai' ); ?></span>
        </div>
    </div>

    <!-- Error/Notice Area -->
    <div class="bpai-notice" id="bpai-notice" style="display:none;"></div>

    <!-- STEP 1: Service Selection -->
    <div class="bpai-form-step active" data-step="1">
        <h3 class="bpai-step-title"><?php esc_html_e( 'Select a Service', 'bookpilot-ai' ); ?></h3>

        <div class="bpai-service-search">
            <input type="text" id="bpai-service-search" placeholder="<?php esc_attr_e( 'Search services...', 'bookpilot-ai' ); ?>" class="bpai-input">
        </div>

        <div class="bpai-services-grid" id="bpai-services-grid">
            <?php if ( empty( $services ) ) : ?>
                <p class="bpai-no-services"><?php esc_html_e( 'No services available.', 'bookpilot-ai' ); ?></p>
            <?php else : ?>
                <?php foreach ( $services as $svc ) : ?>
                    <div class="bpai-service-card <?php echo ( $service_id === (int) $svc->id ) ? 'selected' : ''; ?>"
                         data-service-id="<?php echo esc_attr( $svc->id ); ?>"
                         data-service-name="<?php echo esc_attr( $svc->name ); ?>"
                         data-service-duration="<?php echo esc_attr( $svc->duration ); ?>"
                         data-service-price="<?php echo esc_attr( $svc->price ); ?>">
                        <?php if ( ! empty( $svc->feature_image ) ) : ?>
                            <div class="bpai-service-image" style="background-image:url('<?php echo esc_url( $svc->feature_image ); ?>');"></div>
                        <?php else : ?>
                            <div class="bpai-service-color" style="background:<?php echo esc_attr( $svc->color ); ?>;"></div>
                        <?php endif; ?>
                        <div class="bpai-service-info">
                            <h4><?php echo esc_html( $svc->name ); ?></h4>
                            <?php if ( $svc->description ) : ?>
                                <p><?php echo esc_html( wp_trim_words( $svc->description, 15 ) ); ?></p>
                            <?php endif; ?>
                            <div class="bpai-service-meta">
                                <span class="bpai-service-duration">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                                    <?php echo esc_html( $svc->duration ); ?> <?php esc_html_e( 'min', 'bookpilot-ai' ); ?>
                                </span>
                                <span class="bpai-service-price">
                                    <?php echo esc_html( $currency_symbol . number_format( $svc->price, 2 ) ); ?>
                                </span>
                            </div>
                        </div>
                        <button type="button" class="bpai-btn bpai-btn-select bpai-select-service">
                            <?php esc_html_e( 'Select', 'bookpilot-ai' ); ?>
                        </button>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- STEP 2: Staff & Date/Time -->
    <div class="bpai-form-step" data-step="2">
        <h3 class="bpai-step-title"><?php esc_html_e( 'Choose Staff & Date', 'bookpilot-ai' ); ?></h3>

        <div class="bpai-field-group">
            <label class="bpai-label"><?php esc_html_e( 'Staff Member', 'bookpilot-ai' ); ?></label>
            <div class="bpai-staff-grid" id="bpai-staff-grid">
                <div class="bpai-staff-card selected" data-staff-id="0">
                    <div class="bpai-staff-avatar">
                        <svg width="32" height="32" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </div>
                    <span><?php esc_html_e( 'Any Staff', 'bookpilot-ai' ); ?></span>
                </div>
                <!-- Staff cards loaded dynamically via JS -->
            </div>
        </div>

        <div class="bpai-field-group">
            <label class="bpai-label"><?php esc_html_e( 'Select Date', 'bookpilot-ai' ); ?></label>
            <input type="text" id="bpai-date-picker" class="bpai-input" placeholder="<?php esc_attr_e( 'Click to select date', 'bookpilot-ai' ); ?>" readonly>
        </div>

        <div class="bpai-field-group" id="bpai-slots-container" style="display:none;">
            <label class="bpai-label"><?php esc_html_e( 'Available Time Slots', 'bookpilot-ai' ); ?></label>
            <div class="bpai-slots-grid" id="bpai-slots-grid">
                <!-- Populated by JS -->
            </div>
        </div>

        <div class="bpai-step-nav">
            <button type="button" class="bpai-btn bpai-btn-back" data-target="1">&larr; <?php esc_html_e( 'Back', 'bookpilot-ai' ); ?></button>
            <button type="button" class="bpai-btn bpai-btn-next" data-target="3"><?php esc_html_e( 'Continue', 'bookpilot-ai' ); ?> &rarr;</button>
        </div>
    </div>

    <!-- STEP 3: Customer Details -->
    <div class="bpai-form-step" data-step="3">
        <h3 class="bpai-step-title"><?php esc_html_e( 'Your Details', 'bookpilot-ai' ); ?></h3>

        <div class="bpai-form-row-2">
            <div class="bpai-field-group">
                <label class="bpai-label" for="bpai-customer-name"><?php esc_html_e( 'Full Name *', 'bookpilot-ai' ); ?></label>
                <input type="text" id="bpai-customer-name" class="bpai-input" placeholder="<?php esc_attr_e( 'Your full name', 'bookpilot-ai' ); ?>" autocomplete="name">
            </div>
            <div class="bpai-field-group">
                <label class="bpai-label" for="bpai-customer-email"><?php esc_html_e( 'Email Address *', 'bookpilot-ai' ); ?></label>
                <input type="email" id="bpai-customer-email" class="bpai-input" placeholder="you@example.com" autocomplete="email">
            </div>
        </div>

        <div class="bpai-field-group">
            <label class="bpai-label" for="bpai-customer-phone"><?php esc_html_e( 'Phone Number', 'bookpilot-ai' ); ?></label>
            <input type="tel" id="bpai-customer-phone" class="bpai-input" placeholder="<?php esc_attr_e( 'Optional', 'bookpilot-ai' ); ?>" autocomplete="tel">
        </div>

        <div class="bpai-field-group">
            <label class="bpai-label" for="bpai-notes"><?php esc_html_e( 'Notes', 'bookpilot-ai' ); ?></label>
            <textarea id="bpai-notes" class="bpai-input" rows="3" placeholder="<?php esc_attr_e( 'Any special requests or notes...', 'bookpilot-ai' ); ?>"></textarea>
        </div>

        <?php if ( $enable_coupons ) : ?>
            <div class="bpai-field-group bpai-coupon-row">
                <label class="bpai-label"><?php esc_html_e( 'Coupon Code', 'bookpilot-ai' ); ?></label>
                <div class="bpai-coupon-input-group">
                    <input type="text" id="bpai-coupon-code" class="bpai-input" placeholder="<?php esc_attr_e( 'Enter coupon code', 'bookpilot-ai' ); ?>" style="text-transform:uppercase;">
                    <button type="button" id="bpai-apply-coupon" class="bpai-btn bpai-btn-outline">
                        <?php esc_html_e( 'Apply', 'bookpilot-ai' ); ?>
                    </button>
                </div>
                <div id="bpai-coupon-msg" style="display:none;"></div>
            </div>
        <?php endif; ?>

        <div class="bpai-price-summary" id="bpai-price-summary">
            <div class="bpai-price-row">
                <span><?php esc_html_e( 'Service Price', 'bookpilot-ai' ); ?></span>
                <span id="bpai-summary-base">—</span>
            </div>
            <div class="bpai-price-row bpai-price-discount" id="bpai-discount-row" style="display:none;">
                <span><?php esc_html_e( 'Discount', 'bookpilot-ai' ); ?></span>
                <span id="bpai-summary-discount" style="color:#27ae60;"></span>
            </div>
            <div class="bpai-price-row bpai-price-total">
                <span><?php esc_html_e( 'Total', 'bookpilot-ai' ); ?></span>
                <strong id="bpai-summary-total">—</strong>
            </div>
        </div>

        <div class="bpai-step-nav">
            <button type="button" class="bpai-btn bpai-btn-back" data-target="2">&larr; <?php esc_html_e( 'Back', 'bookpilot-ai' ); ?></button>
            <button type="button" class="bpai-btn bpai-btn-next" data-target="4"><?php esc_html_e( 'Continue', 'bookpilot-ai' ); ?> &rarr;</button>
        </div>
    </div>

    <!-- STEP 4: Payment -->
    <div class="bpai-form-step" data-step="4">
        <h3 class="bpai-step-title"><?php esc_html_e( 'Payment', 'bookpilot-ai' ); ?></h3>

        <div class="bpai-booking-summary-box" id="bpai-booking-summary-box">
            <!-- Populated by JS -->
        </div>

        <?php if ( ! empty( $payment_methods ) ) : ?>
            <div class="bpai-field-group">
                <label class="bpai-label"><?php esc_html_e( 'Payment Method', 'bookpilot-ai' ); ?></label>
                <div class="bpai-payment-methods">
                    <?php foreach ( $payment_methods as $method_key => $method_label ) : ?>
                        <label class="bpai-payment-option">
                            <input type="radio" name="bpai_payment_method" value="<?php echo esc_attr( $method_key ); ?>"
                                <?php checked( $method_key, 'cash' ); ?>>
                            <span class="bpai-payment-label">
                                <?php if ( $method_key === 'paypal' ) : ?>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="#003087"><path d="M7.076 21.337H2.47a.641.641 0 0 1-.633-.74L4.944.901C5.026.382 5.474 0 5.998 0h7.46c2.57 0 4.578.543 5.69 1.81 1.01 1.15 1.304 2.42 1.012 4.287-.023.143-.047.288-.077.437-.983 5.05-4.349 6.797-8.647 6.797h-2.19c-.524 0-.968.382-1.05.9l-1.12 7.106zm14.146-14.42a3.35 3.35 0 0 0-.607-.541c1.379 4.715-1.52 7.027-4.9 7.027h-2.19l-.948 6.003h2.1c.458 0 .846-.333.918-.785l.038-.197.728-4.613.047-.254a.93.93 0 0 1 .918-.786h.578c3.742 0 6.672-1.52 7.529-5.918.36-1.845.173-3.383-.81-4.636-.276-.341-.59-.638-.948-.889l.001-.411z"/></svg>
                                <?php elseif ( $method_key === 'stripe' ) : ?>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="#6772e5"><path d="M13.976 9.15c-2.172-.806-3.356-1.426-3.356-2.409 0-.831.683-1.305 1.901-1.305 2.227 0 4.515.858 6.09 1.631l.89-5.494C18.252.975 15.697 0 12.165 0 9.667 0 7.589.654 6.104 1.872 4.56 3.147 3.757 4.992 3.757 7.218c0 4.039 2.467 5.76 6.476 7.219 2.585.92 3.445 1.574 3.445 2.583 0 .98-.84 1.545-2.354 1.545-1.875 0-4.965-.921-6.99-2.109l-.9 5.555C5.175 22.99 8.385 24 11.714 24c2.641 0 4.843-.624 6.328-1.813 1.664-1.305 2.525-3.236 2.525-5.732 0-4.128-2.524-5.851-6.594-7.305z"/></svg>
                                <?php endif; ?>
                                <?php echo esc_html( $method_label ); ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Stripe card element (shown only when stripe is selected) -->
        <div id="bpai-stripe-card-wrap" style="display:none;">
            <div class="bpai-field-group">
                <label class="bpai-label"><?php esc_html_e( 'Card Details', 'bookpilot-ai' ); ?></label>
                <div id="bpai-stripe-card-element" class="bpai-stripe-card-element"></div>
                <div id="bpai-stripe-card-errors" class="bpai-stripe-error" role="alert"></div>
            </div>
        </div>

        <div class="bpai-field-group bpai-offline-instructions" id="bpai-offline-instructions">
            <div class="bpai-info-box">
                <strong><?php esc_html_e( 'Pay on Arrival', 'bookpilot-ai' ); ?></strong>
                <p><?php esc_html_e( 'Your booking will be confirmed immediately. Please bring the exact amount on the day of your appointment.', 'bookpilot-ai' ); ?></p>
            </div>
        </div>

        <div class="bpai-field-group">
            <label class="bpai-checkbox-label">
                <input type="checkbox" id="bpai-terms-accept">
                <?php esc_html_e( 'I agree to the terms and conditions and the cancellation policy.', 'bookpilot-ai' ); ?>
            </label>
        </div>

        <div class="bpai-step-nav">
            <button type="button" class="bpai-btn bpai-btn-back" data-target="3">&larr; <?php esc_html_e( 'Back', 'bookpilot-ai' ); ?></button>
            <button type="button" id="bpai-submit-booking" class="bpai-btn bpai-btn-primary">
                <span class="bpai-btn-spinner" style="display:none;"></span>
                <?php esc_html_e( 'Confirm Booking', 'bookpilot-ai' ); ?>
            </button>
        </div>
    </div>

    <!-- STEP 5: Confirmation -->
    <div class="bpai-form-step" data-step="5">
        <div class="bpai-confirmation-wrap">
            <div class="bpai-confirmation-icon">
                <svg width="64" height="64" fill="none" stroke="#27ae60" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
                </svg>
            </div>
            <h3 class="bpai-confirmation-title"><?php esc_html_e( 'Booking Confirmed!', 'bookpilot-ai' ); ?></h3>
            <p id="bpai-confirmation-ref" class="bpai-confirmation-ref"></p>
            <div id="bpai-confirmation-details" class="bpai-confirmation-details"></div>
            <div class="bpai-confirmation-actions">
                <a id="bpai-ics-download" href="#" class="bpai-btn bpai-btn-outline">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2z"/></svg>
                    <?php esc_html_e( 'Add to Calendar', 'bookpilot-ai' ); ?>
                </a>
                <button type="button" id="bpai-book-another" class="bpai-btn bpai-btn-primary">
                    <?php esc_html_e( 'Book Another Appointment', 'bookpilot-ai' ); ?>
                </button>
            </div>
        </div>
    </div>

</div><!-- /.bpai-booking-form-wrap -->
