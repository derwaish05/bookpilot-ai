<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * BookPilot AI — Staff Renderer
 *
 * Page-builder-agnostic rendering for the Staff listing. Holds all markup,
 * the query config sanitiser, results/pagination renderers, and the shared
 * booking modal. Used by the Elementor widget, the [bpai_staff] shortcode
 * (Gutenberg / WPBakery / Divi / Beaver Builder / Classic) and AJAX.
 *
 * This class has no Elementor dependency on purpose.
 */
class BPAI_Staff_Renderer {

    /**
     * Layout style presets.
     *
     * @return array
     */
    public static function layout_styles() {
        return array(
            'card'    => __( 'Card Grid', 'bookpilot-ai' ),
            'overlay' => __( 'Grid Overlay (title on image)', 'bookpilot-ai' ),
            'minimal' => __( 'Minimal (borderless)', 'bookpilot-ai' ),
            'classic' => __( 'Classic (square photo)', 'bookpilot-ai' ),
            'compact' => __( 'Compact (small avatar)', 'bookpilot-ai' ),
        );
    }

    /**
     * Categories usable for staff (type 'staff' or 'both').
     *
     * @return array
     */
    public static function get_staff_categories() {
        if ( ! class_exists( 'BPAI_Database' ) ) {
            return array();
        }
        $db = new BPAI_Database();
        return $db->get_categories( 'staff' );
    }

    /**
     * Normalise + sanitise a loose config array into the canonical $cfg used by
     * every renderer. Accepts input from Elementor settings, shortcode atts or
     * an AJAX payload.
     *
     * @param array $in
     * @return array
     */
    public static function normalize_config( $in ) {
        $allowed = array_values( array_filter( array_map( 'absint', (array) ( $in['allowed_cats'] ?? array() ) ) ) );

        return array(
            'layout'          => sanitize_key( $in['layout'] ?? 'card' ),
            'view'            => sanitize_key( $in['view'] ?? 'grid' ),
            'photo_shape'     => sanitize_key( $in['photo_shape'] ?? 'circle' ),
            'cols'            => max( 0, min( 6, absint( $in['cols'] ?? 0 ) ) ),
            'per_page'        => max( 0, absint( $in['per_page'] ?? 6 ) ),
            'orderby'         => sanitize_key( $in['orderby'] ?? 'name' ),
            'order'           => ( strtoupper( (string) ( $in['order'] ?? 'ASC' ) ) === 'DESC' ) ? 'DESC' : 'ASC',
            'allowed_cats'    => $allowed,
            'show_pagination' => ! empty( $in['show_pagination'] ),
            'show_photo'      => ! empty( $in['show_photo'] ),
            'show_bio'        => ! empty( $in['show_bio'] ),
            'show_services'   => ! empty( $in['show_services'] ),
            'show_btn'        => ! empty( $in['show_btn'] ),
            'btn_text'        => sanitize_text_field( $in['btn_text'] ?? __( 'Book Now', 'bookpilot-ai' ) ),
            'btn_url_tpl'     => esc_url_raw( $in['btn_url_tpl'] ?? '' ),
            'book_action'     => sanitize_key( $in['book_action'] ?? 'modal' ),
        );
    }

    /**
     * Render the full widget wrapper (switcher, chips, results, booking popup).
     *
     * @param array $cfg  Config from normalize_config().
     * @param array $args { @type bool $show_switcher @type bool $show_chips }
     * @return string
     */
    public static function render_wrap( $cfg, $args = array() ) {
        $show_switcher = ! empty( $args['show_switcher'] );
        $show_chips    = ! empty( $args['show_chips'] ) && ! empty( $cfg['allowed_cats'] );

        $db = new BPAI_Database();

        $chips = array();
        if ( $show_chips ) {
            foreach ( $cfg['allowed_cats'] as $cid ) {
                $cat = $db->get_category( $cid );
                if ( $cat ) {
                    $chips[] = $cat;
                }
            }
        }

        $config_json = wp_json_encode( $cfg );

        ob_start();
        ?>
        <div class="bpai-sw-wrap bpai-sw-layout--<?php echo esc_attr( $cfg['layout'] ); ?>"
             data-view="<?php echo esc_attr( $cfg['view'] ); ?>"
             data-config="<?php echo esc_attr( $config_json ); ?>"
             data-nonce="<?php echo esc_attr( wp_create_nonce( 'bpai_staff_filter' ) ); ?>">

            <?php if ( $show_switcher ) : ?>
            <div class="bpai-sw-switcher">
                <button class="bpai-sw-sw-btn <?php echo $cfg['view'] === 'grid' ? 'is-active' : ''; ?>" data-switch="grid">
                    <svg width="14" height="14" viewBox="0 0 14 14" fill="currentColor"><rect x="0" y="0" width="6" height="6" rx="1"/><rect x="8" y="0" width="6" height="6" rx="1"/><rect x="0" y="8" width="6" height="6" rx="1"/><rect x="8" y="8" width="6" height="6" rx="1"/></svg>
                    <?php esc_html_e( 'Grid', 'bookpilot-ai' ); ?>
                </button>
                <button class="bpai-sw-sw-btn <?php echo $cfg['view'] === 'list' ? 'is-active' : ''; ?>" data-switch="list">
                    <svg width="14" height="14" viewBox="0 0 14 14" fill="currentColor"><rect x="0" y="0" width="14" height="3" rx="1"/><rect x="0" y="5.5" width="14" height="3" rx="1"/><rect x="0" y="11" width="14" height="3" rx="1"/></svg>
                    <?php esc_html_e( 'List', 'bookpilot-ai' ); ?>
                </button>
            </div>
            <?php endif; ?>

            <?php if ( $show_chips ) : ?>
            <div class="bpai-sw-chips">
                <button class="bpai-sw-chip is-active" data-cat="0"><?php esc_html_e( 'All', 'bookpilot-ai' ); ?></button>
                <?php foreach ( $chips as $cat ) : ?>
                <button class="bpai-sw-chip" data-cat="<?php echo esc_attr( $cat->id ); ?>"><?php echo esc_html( $cat->name ); ?></button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="bpai-sw-results">
                <?php echo self::render_results( $cfg, 0, 1 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>

            <?php if ( $cfg['show_btn'] && $cfg['book_action'] === 'modal' ) : ?>
            <div class="bpai-el-wrap bpai-sw-booking" data-nonce="<?php echo esc_attr( wp_create_nonce( 'bpai_public_nonce' ) ); ?>">

                <!-- Service picker (staff's services) -->
                <div class="bpai-sw-svc-picker" role="dialog" aria-modal="true" style="display:none;">
                    <div class="bpai-sw-svc-backdrop"></div>
                    <div class="bpai-sw-svc-box">
                        <button class="bpai-sw-svc-close" aria-label="<?php esc_attr_e( 'Close', 'bookpilot-ai' ); ?>">&times;</button>
                        <h3 class="bpai-sw-svc-title"><?php esc_html_e( 'Choose a service', 'bookpilot-ai' ); ?></h3>
                        <p class="bpai-sw-svc-staff-name"></p>
                        <div class="bpai-sw-svc-list"></div>
                        <p class="bpai-sw-svc-empty" style="display:none;"><?php esc_html_e( 'This staff member has no bookable services yet.', 'bookpilot-ai' ); ?></p>
                    </div>
                </div>

                <?php self::render_booking_modal(); ?>
            </div>
            <?php endif; ?>

        </div><!-- .bpai-sw-wrap -->
        <?php
        return ob_get_clean();
    }

    /**
     * Render the results region (grid + list views + pagination).
     *
     * @param array $cfg
     * @param int   $active_cat
     * @param int   $page
     * @return string
     */
    public static function render_results( $cfg, $active_cat = 0, $page = 1 ) {
        $db = new BPAI_Database();

        $query_cats = array();
        if ( $active_cat > 0 && ( empty( $cfg['allowed_cats'] ) || in_array( $active_cat, $cfg['allowed_cats'], true ) ) ) {
            $query_cats = array( $active_cat );
        } elseif ( ! empty( $cfg['allowed_cats'] ) ) {
            $query_cats = $cfg['allowed_cats'];
        }

        $per_page = $cfg['per_page'];
        $page     = max( 1, (int) $page );
        $offset   = $per_page > 0 ? ( $page - 1 ) * $per_page : 0;

        $total = $db->count_staff( array( 'status' => 'active', 'category_ids' => $query_cats ) );

        $staff_list = $db->query_staff( array(
            'status'       => 'active',
            'category_ids' => $query_cats,
            'orderby'      => $cfg['orderby'],
            'order'        => $cfg['order'],
            'limit'        => $per_page,
            'offset'       => $offset,
        ) );

        ob_start();

        if ( empty( $staff_list ) ) {
            echo '<p class="bpai-sw-empty">' . esc_html__( 'No staff members found.', 'bookpilot-ai' ) . '</p>';
            return ob_get_clean();
        }

        $staff_services = array();
        if ( $cfg['show_services'] ) {
            foreach ( $staff_list as $member ) {
                $names = array();
                foreach ( $db->get_staff_service_ids( $member->id ) as $sid ) {
                    $svc = $db->get_service( $sid );
                    if ( $svc ) {
                        $names[] = $svc->name;
                    }
                }
                $staff_services[ $member->id ] = $names;
            }
        }

        $grid_class = 'bpai-sw-grid bpai-sw-grid--' . esc_attr( $cfg['layout'] );
        $grid_style = ! empty( $cfg['cols'] ) ? ' style="grid-template-columns:repeat(' . (int) $cfg['cols'] . ',1fr);"' : '';
        ?>
        <!-- GRID VIEW -->
        <div class="bpai-sw-view bpai-sw-view--grid <?php echo $cfg['view'] === 'grid' ? 'is-active' : ''; ?>">
            <div class="<?php echo $grid_class; ?>"<?php echo $grid_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                <?php foreach ( $staff_list as $member ) :
                    $btn_url = $cfg['btn_url_tpl'] ? str_replace( '{staff_id}', (string) $member->id, $cfg['btn_url_tpl'] ) : '';
                ?>
                <div class="bpai-sw-card">
                    <?php if ( $cfg['show_photo'] ) : ?>
                    <div class="bpai-sw-photo-wrap">
                        <?php if ( ! empty( $member->photo ) ) : ?>
                            <img class="bpai-sw-photo bpai-sw-photo--<?php echo esc_attr( $cfg['photo_shape'] ); ?>" src="<?php echo esc_url( $member->photo ); ?>" alt="<?php echo esc_attr( $member->name ); ?>">
                        <?php else : ?>
                            <div class="bpai-sw-photo bpai-sw-photo--<?php echo esc_attr( $cfg['photo_shape'] ); ?> bpai-sw-photo-placeholder">
                                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <div class="bpai-sw-card-body">
                        <h3 class="bpai-sw-name"><?php echo esc_html( $member->name ); ?></h3>
                        <?php if ( $cfg['show_bio'] && ! empty( $member->bio ) ) : ?>
                        <p class="bpai-sw-bio"><?php echo esc_html( wp_trim_words( $member->bio, 15 ) ); ?></p>
                        <?php endif; ?>
                        <?php if ( $cfg['show_services'] && ! empty( $staff_services[ $member->id ] ) ) : ?>
                        <div class="bpai-sw-services">
                            <?php foreach ( $staff_services[ $member->id ] as $svc_name ) : ?>
                            <span class="bpai-sw-service-tag"><?php echo esc_html( $svc_name ); ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        <?php if ( $cfg['show_btn'] ) : ?>
                        <div class="bpai-sw-card-footer">
                            <?php if ( $cfg['book_action'] === 'url' && $btn_url ) : ?>
                            <a class="bpai-sw-btn" href="<?php echo esc_url( $btn_url ); ?>"><?php echo esc_html( $cfg['btn_text'] ); ?></a>
                            <?php else : ?>
                            <button class="bpai-sw-btn bpai-sw-book" data-staff-id="<?php echo esc_attr( $member->id ); ?>" data-staff-name="<?php echo esc_attr( $member->name ); ?>"><?php echo esc_html( $cfg['btn_text'] ); ?></button>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- LIST VIEW -->
        <div class="bpai-sw-view bpai-sw-view--list <?php echo $cfg['view'] === 'list' ? 'is-active' : ''; ?>">
            <div class="bpai-sw-list">
                <?php foreach ( $staff_list as $member ) :
                    $btn_url = $cfg['btn_url_tpl'] ? str_replace( '{staff_id}', (string) $member->id, $cfg['btn_url_tpl'] ) : '';
                ?>
                <div class="bpai-sw-row">
                    <?php if ( $cfg['show_photo'] ) : ?>
                    <div class="bpai-sw-row-photo">
                        <?php if ( ! empty( $member->photo ) ) : ?>
                            <img class="bpai-sw-photo bpai-sw-photo-circle" src="<?php echo esc_url( $member->photo ); ?>" alt="<?php echo esc_attr( $member->name ); ?>">
                        <?php else : ?>
                            <div class="bpai-sw-photo bpai-sw-photo-circle bpai-sw-photo-placeholder">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <div class="bpai-sw-row-body">
                        <h3 class="bpai-sw-name"><?php echo esc_html( $member->name ); ?></h3>
                        <?php if ( $cfg['show_bio'] && ! empty( $member->bio ) ) : ?>
                        <p class="bpai-sw-bio"><?php echo esc_html( wp_trim_words( $member->bio, 20 ) ); ?></p>
                        <?php endif; ?>
                        <?php if ( $cfg['show_services'] && ! empty( $staff_services[ $member->id ] ) ) : ?>
                        <div class="bpai-sw-services">
                            <?php foreach ( $staff_services[ $member->id ] as $svc_name ) : ?>
                            <span class="bpai-sw-service-tag"><?php echo esc_html( $svc_name ); ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php if ( $cfg['show_btn'] ) : ?>
                    <div class="bpai-sw-row-action">
                        <?php if ( $cfg['book_action'] === 'url' && $btn_url ) : ?>
                        <a class="bpai-sw-btn" href="<?php echo esc_url( $btn_url ); ?>"><?php echo esc_html( $cfg['btn_text'] ); ?></a>
                        <?php else : ?>
                        <button class="bpai-sw-btn bpai-sw-book" data-staff-id="<?php echo esc_attr( $member->id ); ?>" data-staff-name="<?php echo esc_attr( $member->name ); ?>"><?php echo esc_html( $cfg['btn_text'] ); ?></button>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php
        if ( $cfg['show_pagination'] && $per_page > 0 ) {
            $total_pages = (int) ceil( $total / $per_page );
            if ( $total_pages > 1 ) {
                echo self::render_pagination( $page, $total_pages ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }
        }

        return ob_get_clean();
    }

    /**
     * Render pagination controls.
     *
     * @param int $current
     * @param int $total_pages
     * @return string
     */
    public static function render_pagination( $current, $total_pages ) {
        $current = max( 1, (int) $current );
        ob_start();
        ?>
        <nav class="bpai-sw-pagination" aria-label="<?php esc_attr_e( 'Staff pagination', 'bookpilot-ai' ); ?>">
            <button class="bpai-sw-page-btn bpai-sw-page-prev" data-page="<?php echo esc_attr( $current - 1 ); ?>" <?php disabled( $current <= 1 ); ?>>&laquo;</button>
            <?php for ( $i = 1; $i <= $total_pages; $i++ ) : ?>
            <button class="bpai-sw-page-btn <?php echo $i === $current ? 'is-active' : ''; ?>" data-page="<?php echo esc_attr( $i ); ?>"><?php echo esc_html( $i ); ?></button>
            <?php endfor; ?>
            <button class="bpai-sw-page-btn bpai-sw-page-next" data-page="<?php echo esc_attr( $current + 1 ); ?>" <?php disabled( $current >= $total_pages ); ?>>&raquo;</button>
        </nav>
        <?php
        return ob_get_clean();
    }

    /**
     * Output the multi-step booking modal markup. Must live inside a
     * `.bpai-el-wrap` carrying a `data-nonce` of `bpai_public_nonce`.
     */
    public static function render_booking_modal() {
        ?>
        <div class="bpai-el-modal" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Book Appointment', 'bookpilot-ai' ); ?>" style="display:none;">
            <div class="bpai-el-modal-backdrop"></div>
            <div class="bpai-el-modal-box">
                <button class="bpai-el-modal-close" aria-label="<?php esc_attr_e( 'Close', 'bookpilot-ai' ); ?>">&times;</button>
                <div class="bpai-el-modal-header">
                    <h2 class="bpai-el-modal-title"><?php esc_html_e( 'Book Appointment', 'bookpilot-ai' ); ?></h2>
                    <p class="bpai-el-modal-service-name"></p>
                </div>

                <div class="bpai-el-steps" role="navigation">
                    <?php
                    $step_labels = array(
                        1 => __( 'Staff',      'bookpilot-ai' ),
                        2 => __( 'Date & Time', 'bookpilot-ai' ),
                        3 => __( 'Details',    'bookpilot-ai' ),
                        4 => __( 'Payment',    'bookpilot-ai' ),
                        5 => __( 'Confirm',    'bookpilot-ai' ),
                    );
                    foreach ( $step_labels as $num => $label ) :
                    ?>
                    <div class="bpai-el-step <?php echo esc_attr( $num === 1 ? 'is-active' : '' ); ?>" data-step="<?php echo esc_attr( $num ); ?>">
                        <div class="bpai-el-step-dot">
                            <span class="bpai-el-step-num"><?php echo esc_html( $num ); ?></span>
                            <span class="bpai-el-step-check">
                                <svg width="10" height="8" viewBox="0 0 10 8" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 3.5 7 9 1"/></svg>
                            </span>
                        </div>
                        <span class="bpai-el-step-label"><?php echo esc_html( $label ); ?></span>
                    </div>
                    <?php if ( $num < 5 ) : ?>
                    <div class="bpai-el-step-bar"><div class="bpai-el-step-bar-fill"></div></div>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <div class="bpai-el-modal-body">

                    <!-- Panel 1: Staff -->
                    <div class="bpai-el-panel is-active" data-panel="1">
                        <div class="bpai-el-staff-loading bpai-el-spinner-wrap">
                            <div class="bpai-el-spinner"></div>
                        </div>
                        <div class="bpai-el-staff-grid"></div>
                        <div class="bpai-el-panel-nav">
                            <div></div>
                            <button class="bpai-el-book-btn bpai-el-next-step" disabled><?php esc_html_e( 'Continue', 'bookpilot-ai' ); ?> &rarr;</button>
                        </div>
                    </div>

                    <!-- Panel 2: Date & Time -->
                    <div class="bpai-el-panel" data-panel="2">
                        <div class="bpai-el-field-group">
                            <label class="bpai-el-label"><?php esc_html_e( 'Select Date', 'bookpilot-ai' ); ?></label>
                            <input type="text" class="bpai-el-input bpai-el-date-input" placeholder="<?php esc_attr_e( 'Click to pick a date', 'bookpilot-ai' ); ?>" readonly>
                        </div>
                        <div class="bpai-el-slots-wrap" style="display:none;">
                            <label class="bpai-el-label"><?php esc_html_e( 'Available Time Slots', 'bookpilot-ai' ); ?></label>
                            <div class="bpai-el-slots-loading bpai-el-spinner-wrap" style="display:none;"><div class="bpai-el-spinner"></div></div>
                            <div class="bpai-el-slots-grid"></div>
                        </div>
                        <div class="bpai-el-panel-nav">
                            <button class="bpai-el-btn-outline bpai-el-prev-step">&larr; <?php esc_html_e( 'Back', 'bookpilot-ai' ); ?></button>
                            <button class="bpai-el-book-btn bpai-el-next-step" disabled><?php esc_html_e( 'Continue', 'bookpilot-ai' ); ?> &rarr;</button>
                        </div>
                    </div>

                    <!-- Panel 3: Customer Details -->
                    <div class="bpai-el-panel" data-panel="3">
                        <div class="bpai-el-fields-grid">
                            <div class="bpai-el-field-group">
                                <label class="bpai-el-label"><?php esc_html_e( 'Full Name *', 'bookpilot-ai' ); ?></label>
                                <input type="text" class="bpai-el-input bpai-el-customer-name" placeholder="<?php esc_attr_e( 'Your full name', 'bookpilot-ai' ); ?>">
                            </div>
                            <div class="bpai-el-field-group">
                                <label class="bpai-el-label"><?php esc_html_e( 'Email *', 'bookpilot-ai' ); ?></label>
                                <input type="email" class="bpai-el-input bpai-el-customer-email" placeholder="<?php esc_attr_e( 'your@email.com', 'bookpilot-ai' ); ?>">
                            </div>
                            <div class="bpai-el-field-group">
                                <label class="bpai-el-label"><?php esc_html_e( 'Phone', 'bookpilot-ai' ); ?></label>
                                <input type="tel" class="bpai-el-input bpai-el-customer-phone" placeholder="<?php esc_attr_e( '+1 (234) 567-8900', 'bookpilot-ai' ); ?>">
                            </div>
                            <div class="bpai-el-field-group bpai-el-field-full">
                                <label class="bpai-el-label"><?php esc_html_e( 'Notes', 'bookpilot-ai' ); ?></label>
                                <textarea class="bpai-el-input bpai-el-customer-notes" rows="3" placeholder="<?php esc_attr_e( 'Any special requests...', 'bookpilot-ai' ); ?>"></textarea>
                            </div>
                        </div>
                        <div class="bpai-el-panel-nav">
                            <button class="bpai-el-btn-outline bpai-el-prev-step">&larr; <?php esc_html_e( 'Back', 'bookpilot-ai' ); ?></button>
                            <button class="bpai-el-book-btn bpai-el-next-step"><?php esc_html_e( 'Continue', 'bookpilot-ai' ); ?> &rarr;</button>
                        </div>
                    </div>

                    <!-- Panel 4: Payment -->
                    <div class="bpai-el-panel" data-panel="4">
                        <div class="bpai-el-summary">
                            <h4><?php esc_html_e( 'Booking Summary', 'bookpilot-ai' ); ?></h4>
                            <div class="bpai-el-summary-row">
                                <span><?php esc_html_e( 'Service', 'bookpilot-ai' ); ?></span>
                                <strong class="bpai-el-sum-service"></strong>
                            </div>
                            <div class="bpai-el-summary-row">
                                <span><?php esc_html_e( 'Staff', 'bookpilot-ai' ); ?></span>
                                <strong class="bpai-el-sum-staff"></strong>
                            </div>
                            <div class="bpai-el-summary-row">
                                <span><?php esc_html_e( 'Date & Time', 'bookpilot-ai' ); ?></span>
                                <strong class="bpai-el-sum-datetime"></strong>
                            </div>
                            <div class="bpai-el-summary-row bpai-el-sum-discount-row" style="display:none;">
                                <span><?php esc_html_e( 'Discount', 'bookpilot-ai' ); ?></span>
                                <strong class="bpai-el-sum-discount" style="color:var(--bpai-el-accent);"></strong>
                            </div>
                            <div class="bpai-el-summary-row bpai-el-sum-total-row">
                                <span><?php esc_html_e( 'Total', 'bookpilot-ai' ); ?></span>
                                <strong class="bpai-el-sum-price"></strong>
                            </div>
                        </div>

                        <?php if ( get_option( 'bpai_enable_coupons', 1 ) ) : ?>
                        <div class="bpai-el-field-group bpai-el-coupon-row">
                            <label class="bpai-el-label"><?php esc_html_e( 'Coupon Code', 'bookpilot-ai' ); ?></label>
                            <div class="bpai-el-coupon-wrap">
                                <input type="text" class="bpai-el-input bpai-el-coupon-input" placeholder="<?php esc_attr_e( 'Enter coupon code', 'bookpilot-ai' ); ?>">
                                <button class="bpai-el-btn-outline bpai-el-apply-coupon"><?php esc_html_e( 'Apply', 'bookpilot-ai' ); ?></button>
                            </div>
                            <span class="bpai-el-coupon-msg"></span>
                        </div>
                        <?php endif; ?>

                        <div class="bpai-el-field-group">
                            <label class="bpai-el-label"><?php esc_html_e( 'Payment Method', 'bookpilot-ai' ); ?></label>
                            <div class="bpai-el-pm-list"></div>
                        </div>

                        <div class="bpai-el-stripe-card-wrap" style="display:none;">
                            <div class="bpai-el-field-group">
                                <label class="bpai-el-label"><?php esc_html_e( 'Card Details', 'bookpilot-ai' ); ?></label>
                                <div class="bpai-el-stripe-card-el"></div>
                                <div class="bpai-el-stripe-card-error"></div>
                            </div>
                        </div>

                        <div class="bpai-el-panel-nav">
                            <button class="bpai-el-btn-outline bpai-el-prev-step">&larr; <?php esc_html_e( 'Back', 'bookpilot-ai' ); ?></button>
                            <button class="bpai-el-book-btn bpai-el-submit-booking"><?php esc_html_e( 'Confirm Booking', 'bookpilot-ai' ); ?></button>
                        </div>
                        <div class="bpai-el-notice" style="display:none;"></div>
                    </div>

                    <!-- Panel 5: Confirmation -->
                    <div class="bpai-el-panel" data-panel="5">
                        <div class="bpai-el-confirm">
                            <div class="bpai-el-confirm-icon">
                                <svg width="40" height="40" viewBox="0 0 40 40" fill="none"><circle cx="20" cy="20" r="19" stroke="var(--bpai-el-accent)" stroke-width="2" fill="rgba(46,204,113,0.08)"/><polyline points="11 20 17 27 29 13" stroke="var(--bpai-el-accent)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </div>
                            <h3><?php esc_html_e( 'Booking Confirmed!', 'bookpilot-ai' ); ?></h3>
                            <p class="bpai-el-confirm-ref"></p>
                            <div class="bpai-el-confirm-table"></div>
                            <div class="bpai-el-confirm-actions">
                                <a class="bpai-el-book-btn bpai-el-ics-link" href="#">
                                    <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-right:5px;"><rect x="1" y="2" width="12" height="11" rx="1"/><line x1="1" y1="5" x2="13" y2="5"/><line x1="4" y1="0" x2="4" y2="3"/><line x1="10" y1="0" x2="10" y2="3"/></svg>
                                    <?php esc_html_e( 'Add to Calendar', 'bookpilot-ai' ); ?>
                                </a>
                                <button class="bpai-el-btn-outline bpai-el-book-another"><?php esc_html_e( '+ Book Another', 'bookpilot-ai' ); ?></button>
                            </div>
                        </div>
                    </div>

                </div><!-- .bpai-el-modal-body -->
            </div><!-- .bpai-el-modal-box -->
        </div><!-- .bpai-el-modal -->
        <?php
    }
}
