<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * BookPilot AI — Elementor Widget
 *
 * Provides Grid, List, and Calendar views with full Elementor style controls.
 * Booking flow (staff → date/time → details → payment → confirm) runs in a modal overlay.
 */
class BPAI_Elementor_Widget extends \Elementor\Widget_Base {

    public function get_name()       { return 'bpai_booking'; }
    public function get_title()      { return esc_html__( 'BookPilot AI', 'bookpilot-ai' ); }
    public function get_icon()       { return 'eicon-calendar'; }
    public function get_categories() { return [ 'general' ]; }
    public function get_keywords()   { return [ 'booking', 'appointment', 'calendar', 'reservation', 'schedule' ]; }

    public function get_script_depends() { return [ 'bpai-elementor-widget', 'flatpickr' ]; }
    public function get_style_depends()  { return [ 'bpai-elementor-widget', 'flatpickr' ]; }

    // =========================================================================
    // CONTROLS
    // =========================================================================

    protected function register_controls() {

        /* ── Content / Layout ─────────────────────────────────────────────── */
        $this->start_controls_section( 'sec_layout', [
            'label' => esc_html__( 'Layout', 'bookpilot-ai' ),
            'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
        ] );

        $this->add_control( 'default_view', [
            'label'   => esc_html__( 'Default View', 'bookpilot-ai' ),
            'type'    => \Elementor\Controls_Manager::CHOOSE,
            'options' => [
                'grid'     => [ 'title' => esc_html__( 'Grid',     'bookpilot-ai' ), 'icon' => 'eicon-gallery-grid' ],
                'list'     => [ 'title' => esc_html__( 'List',     'bookpilot-ai' ), 'icon' => 'eicon-post-list' ],
                'calendar' => [ 'title' => esc_html__( 'Calendar', 'bookpilot-ai' ), 'icon' => 'eicon-calendar' ],
            ],
            'default' => 'grid',
            'toggle'  => false,
        ] );

        $this->add_control( 'show_view_switcher', [
            'label'        => esc_html__( 'Show View Switcher', 'bookpilot-ai' ),
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'label_on'     => esc_html__( 'Show', 'bookpilot-ai' ),
            'label_off'    => esc_html__( 'Hide', 'bookpilot-ai' ),
            'return_value' => 'yes',
            'default'      => 'yes',
        ] );

        $this->add_responsive_control( 'grid_columns', [
            'label'     => esc_html__( 'Grid Columns', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::SELECT,
            'default'   => '3',
            'tablet_default' => '2',
            'mobile_default' => '1',
            'options'   => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4' ],
            'selectors' => [
                '{{WRAPPER}} .bpai-el-grid' => 'grid-template-columns: repeat({{VALUE}}, 1fr);',
            ],
        ] );

        $this->add_control( 'show_search', [
            'label'        => esc_html__( 'Show Search Bar', 'bookpilot-ai' ),
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'label_on'     => esc_html__( 'Show', 'bookpilot-ai' ),
            'label_off'    => esc_html__( 'Hide', 'bookpilot-ai' ),
            'return_value' => 'yes',
            'default'      => 'yes',
        ] );

        $this->add_control( 'show_price', [
            'label'        => esc_html__( 'Show Price', 'bookpilot-ai' ),
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default'      => 'yes',
        ] );

        $this->add_control( 'show_description', [
            'label'        => esc_html__( 'Show Description', 'bookpilot-ai' ),
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default'      => 'yes',
        ] );

        $this->add_control( 'book_btn_text', [
            'label'   => esc_html__( 'Book Button Text', 'bookpilot-ai' ),
            'type'    => \Elementor\Controls_Manager::TEXT,
            'default' => esc_html__( 'Book Now', 'bookpilot-ai' ),
        ] );

        $this->end_controls_section();

        /* ── Style / Colors ───────────────────────────────────────────────── */
        $this->start_controls_section( 'sec_colors', [
            'label' => esc_html__( 'Colors', 'bookpilot-ai' ),
            'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        ] );

        $this->add_control( 'primary_color', [
            'label'     => esc_html__( 'Primary Color', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#3498db',
            'selectors' => [ '{{WRAPPER}} .bpai-el-wrap' => '--bpai-el-primary: {{VALUE}};' ],
        ] );

        $this->add_control( 'primary_hover_color', [
            'label'     => esc_html__( 'Primary Hover', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#2980b9',
            'selectors' => [ '{{WRAPPER}} .bpai-el-wrap' => '--bpai-el-primary-hover: {{VALUE}};' ],
        ] );

        $this->add_control( 'accent_color', [
            'label'     => esc_html__( 'Accent / Success', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#2ecc71',
            'selectors' => [ '{{WRAPPER}} .bpai-el-wrap' => '--bpai-el-accent: {{VALUE}};' ],
        ] );

        $this->add_control( 'text_color', [
            'label'     => esc_html__( 'Text Color', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#2c3e50',
            'selectors' => [ '{{WRAPPER}} .bpai-el-wrap' => '--bpai-el-text: {{VALUE}};' ],
        ] );

        $this->add_control( 'muted_color', [
            'label'     => esc_html__( 'Muted Text', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#7f8c8d',
            'selectors' => [ '{{WRAPPER}} .bpai-el-wrap' => '--bpai-el-muted: {{VALUE}};' ],
        ] );

        $this->add_control( 'bg_color', [
            'label'     => esc_html__( 'Widget Background', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#f8f9fa',
            'selectors' => [ '{{WRAPPER}} .bpai-el-wrap' => '--bpai-el-bg: {{VALUE}};' ],
        ] );

        $this->add_control( 'card_bg_color', [
            'label'     => esc_html__( 'Card Background', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#ffffff',
            'selectors' => [ '{{WRAPPER}} .bpai-el-wrap' => '--bpai-el-card-bg: {{VALUE}};' ],
        ] );

        $this->add_control( 'border_color', [
            'label'     => esc_html__( 'Border Color', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#e0e0e0',
            'selectors' => [ '{{WRAPPER}} .bpai-el-wrap' => '--bpai-el-border: {{VALUE}};' ],
        ] );

        $this->end_controls_section();

        /* ── Style / Cards ────────────────────────────────────────────────── */
        $this->start_controls_section( 'sec_cards', [
            'label' => esc_html__( 'Service Cards', 'bookpilot-ai' ),
            'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        ] );

        $this->add_control( 'card_radius', [
            'label'      => esc_html__( 'Border Radius', 'bookpilot-ai' ),
            'type'       => \Elementor\Controls_Manager::SLIDER,
            'size_units' => [ 'px' ],
            'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
            'default'    => [ 'unit' => 'px', 'size' => 12 ],
            'selectors'  => [ '{{WRAPPER}} .bpai-el-wrap' => '--bpai-el-radius: {{SIZE}}{{UNIT}};' ],
        ] );

        $this->add_group_control( \Elementor\Group_Control_Box_Shadow::get_type(), [
            'name'     => 'card_shadow',
            'selector' => '{{WRAPPER}} .bpai-el-service-card, {{WRAPPER}} .bpai-el-service-row',
        ] );

        $this->add_control( 'image_height', [
            'label'      => esc_html__( 'Card Image Height', 'bookpilot-ai' ),
            'type'       => \Elementor\Controls_Manager::SLIDER,
            'size_units' => [ 'px' ],
            'range'      => [ 'px' => [ 'min' => 60, 'max' => 320 ] ],
            'default'    => [ 'unit' => 'px', 'size' => 150 ],
            'selectors'  => [ '{{WRAPPER}} .bpai-el-svc-thumb' => 'height: {{SIZE}}{{UNIT}};' ],
        ] );

        $this->add_responsive_control( 'card_gap', [
            'label'      => esc_html__( 'Gap Between Cards', 'bookpilot-ai' ),
            'type'       => \Elementor\Controls_Manager::SLIDER,
            'size_units' => [ 'px' ],
            'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
            'default'    => [ 'unit' => 'px', 'size' => 24 ],
            'selectors'  => [
                '{{WRAPPER}} .bpai-el-grid' => 'gap: {{SIZE}}{{UNIT}};',
                '{{WRAPPER}} .bpai-el-list' => 'gap: {{SIZE}}{{UNIT}};',
            ],
        ] );

        $this->end_controls_section();

        /* ── Style / Typography ───────────────────────────────────────────── */
        $this->start_controls_section( 'sec_typo', [
            'label' => esc_html__( 'Typography', 'bookpilot-ai' ),
            'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        ] );

        $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), [
            'name'     => 'name_typo',
            'label'    => esc_html__( 'Service Name', 'bookpilot-ai' ),
            'selector' => '{{WRAPPER}} .bpai-el-svc-name',
        ] );

        $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), [
            'name'     => 'desc_typo',
            'label'    => esc_html__( 'Description', 'bookpilot-ai' ),
            'selector' => '{{WRAPPER}} .bpai-el-svc-desc',
        ] );

        $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), [
            'name'     => 'price_typo',
            'label'    => esc_html__( 'Price', 'bookpilot-ai' ),
            'selector' => '{{WRAPPER}} .bpai-el-svc-price',
        ] );

        $this->end_controls_section();

        /* ── Style / Book Button ──────────────────────────────────────────── */
        $this->start_controls_section( 'sec_btn', [
            'label' => esc_html__( 'Book Button', 'bookpilot-ai' ),
            'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        ] );

        $this->start_controls_tabs( 'btn_tabs' );

        $this->start_controls_tab( 'btn_normal', [ 'label' => esc_html__( 'Normal', 'bookpilot-ai' ) ] );
        $this->add_control( 'btn_bg', [
            'label'     => esc_html__( 'Background', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'selectors' => [ '{{WRAPPER}} .bpai-el-book-btn' => 'background: {{VALUE}};' ],
        ] );
        $this->add_control( 'btn_color', [
            'label'     => esc_html__( 'Text Color', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#ffffff',
            'selectors' => [ '{{WRAPPER}} .bpai-el-book-btn' => 'color: {{VALUE}};' ],
        ] );
        $this->end_controls_tab();

        $this->start_controls_tab( 'btn_hover', [ 'label' => esc_html__( 'Hover', 'bookpilot-ai' ) ] );
        $this->add_control( 'btn_bg_hover', [
            'label'     => esc_html__( 'Background', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'selectors' => [ '{{WRAPPER}} .bpai-el-book-btn:hover' => 'background: {{VALUE}};' ],
        ] );
        $this->add_control( 'btn_color_hover', [
            'label'     => esc_html__( 'Text Color', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'selectors' => [ '{{WRAPPER}} .bpai-el-book-btn:hover' => 'color: {{VALUE}};' ],
        ] );
        $this->end_controls_tab();
        $this->end_controls_tabs();

        $this->add_control( 'btn_radius', [
            'label'      => esc_html__( 'Border Radius', 'bookpilot-ai' ),
            'type'       => \Elementor\Controls_Manager::SLIDER,
            'size_units' => [ 'px' ],
            'range'      => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
            'default'    => [ 'unit' => 'px', 'size' => 6 ],
            'selectors'  => [ '{{WRAPPER}} .bpai-el-book-btn' => 'border-radius: {{SIZE}}{{UNIT}};' ],
        ] );

        $this->add_responsive_control( 'btn_padding', [
            'label'      => esc_html__( 'Padding', 'bookpilot-ai' ),
            'type'       => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => [ 'px', 'em' ],
            'default'    => [ 'top' => '10', 'right' => '22', 'bottom' => '10', 'left' => '22', 'unit' => 'px' ],
            'selectors'  => [
                '{{WRAPPER}} .bpai-el-book-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ] );

        $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), [
            'name'     => 'btn_typo',
            'selector' => '{{WRAPPER}} .bpai-el-book-btn',
        ] );

        $this->end_controls_section();

        /* ── Style / Steps ────────────────────────────────────────────────── */
        $this->start_controls_section( 'sec_steps', [
            'label' => esc_html__( 'Booking Steps', 'bookpilot-ai' ),
            'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        ] );

        $this->add_control( 'step_active_color', [
            'label'     => esc_html__( 'Active / Done Step', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .bpai-el-step.is-active .bpai-el-step-dot' => 'background: {{VALUE}}; border-color: {{VALUE}};',
                '{{WRAPPER}} .bpai-el-step.is-done .bpai-el-step-dot'   => 'background: {{VALUE}}; border-color: {{VALUE}};',
                '{{WRAPPER}} .bpai-el-step-bar-fill'                     => 'background: {{VALUE}};',
            ],
        ] );

        $this->add_control( 'step_inactive_color', [
            'label'     => esc_html__( 'Inactive Step', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#dde1e7',
            'selectors' => [
                '{{WRAPPER}} .bpai-el-step .bpai-el-step-dot' => 'border-color: {{VALUE}};',
                '{{WRAPPER}} .bpai-el-step-bar'               => 'background: {{VALUE}};',
            ],
        ] );

        $this->end_controls_section();

        /* ── Style / Calendar ─────────────────────────────────────────────── */
        $this->start_controls_section( 'sec_cal', [
            'label' => esc_html__( 'Calendar View', 'bookpilot-ai' ),
            'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        ] );

        $this->add_control( 'cal_header_bg', [
            'label'     => esc_html__( 'Header Background', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'selectors' => [ '{{WRAPPER}} .bpai-el-cal-nav' => 'background: {{VALUE}};' ],
        ] );

        $this->add_control( 'cal_available_color', [
            'label'     => esc_html__( 'Available Day BG', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#e3f2fd',
            'selectors' => [ '{{WRAPPER}} .bpai-el-cal-day.is-available' => 'background: {{VALUE}};' ],
        ] );

        $this->add_control( 'cal_selected_color', [
            'label'     => esc_html__( 'Selected Day Color', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .bpai-el-cal-day.is-selected' => 'background: {{VALUE}}; color: #fff; border-color: {{VALUE}};',
            ],
        ] );

        $this->end_controls_section();
    }

    // =========================================================================
    // RENDER
    // =========================================================================

    protected function render() {
        $settings = $this->get_settings_for_display();
        $db       = new BPAI_Database();
        $services = $db->get_services();
        $currency = get_option( 'bpai_currency_symbol', '$' );

        $view        = sanitize_key( $settings['default_view'] ?? 'grid' );
        $switcher    = ( $settings['show_view_switcher'] ?? '' ) === 'yes';
        $show_search = ( $settings['show_search'] ?? '' ) === 'yes';
        $show_price  = ( $settings['show_price'] ?? '' ) === 'yes';
        $show_desc   = ( $settings['show_description'] ?? '' ) === 'yes';
        $btn_text    = sanitize_text_field( $settings['book_btn_text'] ?? __( 'Book Now', 'bookpilot-ai' ) );

        // Active services only
        $services = array_filter( $services, fn( $s ) => $s->status === 'active' );
        ?>
        <div class="bpai-el-wrap"
             data-default-view="<?php echo esc_attr( $view ); ?>"
             data-show-price="<?php echo esc_attr( $show_price ? '1' : '0' ); ?>"
             data-nonce="<?php echo esc_attr( wp_create_nonce( 'bpai_public_nonce' ) ); ?>">

            <?php if ( $switcher ) : ?>
            <div class="bpai-el-switcher">
                <button class="bpai-el-sw-btn <?php echo esc_attr( $view === 'grid' ? 'is-active' : '' ); ?>" data-switch="grid">
                    <svg width="14" height="14" viewBox="0 0 14 14" fill="currentColor"><rect x="0" y="0" width="6" height="6" rx="1"/><rect x="8" y="0" width="6" height="6" rx="1"/><rect x="0" y="8" width="6" height="6" rx="1"/><rect x="8" y="8" width="6" height="6" rx="1"/></svg>
                    <?php esc_html_e( 'Grid', 'bookpilot-ai' ); ?>
                </button>
                <button class="bpai-el-sw-btn <?php echo esc_attr( $view === 'list' ? 'is-active' : '' ); ?>" data-switch="list">
                    <svg width="14" height="14" viewBox="0 0 14 14" fill="currentColor"><rect x="0" y="0" width="14" height="3" rx="1"/><rect x="0" y="5.5" width="14" height="3" rx="1"/><rect x="0" y="11" width="14" height="3" rx="1"/></svg>
                    <?php esc_html_e( 'List', 'bookpilot-ai' ); ?>
                </button>
                <button class="bpai-el-sw-btn <?php echo esc_attr( $view === 'calendar' ? 'is-active' : '' ); ?>" data-switch="calendar">
                    <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="1" y="2" width="12" height="11" rx="1"/><line x1="1" y1="6" x2="13" y2="6"/><line x1="4" y1="0" x2="4" y2="4"/><line x1="10" y1="0" x2="10" y2="4"/></svg>
                    <?php esc_html_e( 'Calendar', 'bookpilot-ai' ); ?>
                </button>
            </div>
            <?php endif; ?>

            <!-- ══════════ GRID VIEW ══════════ -->
            <div class="bpai-el-view bpai-el-view--grid <?php echo esc_attr( $view === 'grid' ? 'is-active' : '' ); ?>">
                <?php if ( $show_search ) : ?>
                <div class="bpai-el-search-bar">
                    <span class="bpai-el-search-icon">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2"><circle cx="6.5" cy="6.5" r="5"/><line x1="10.5" y1="10.5" x2="15" y2="15"/></svg>
                    </span>
                    <input type="search" class="bpai-el-search" placeholder="<?php esc_attr_e( 'Search services...', 'bookpilot-ai' ); ?>">
                </div>
                <?php endif; ?>
                <div class="bpai-el-grid">
                    <?php foreach ( $services as $svc ) :
                        $has_img = ! empty( $svc->feature_image );
                    ?>
                    <div class="bpai-el-service-card"
                         data-service-id="<?php echo esc_attr( $svc->id ); ?>"
                         data-name="<?php echo esc_attr( $svc->name ); ?>">
                        <div class="bpai-el-svc-thumb"
                             style="<?php echo esc_attr( $has_img
                                 ? 'background-image:url(' . esc_url( $svc->feature_image ) . ');background-size:cover;background-position:center;'
                                 : 'background:' . esc_attr( $svc->color ) . ';' ); ?>">
                            <?php if ( ! $has_img ) : ?>
                            <svg class="bpai-el-thumb-icon" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.75)" stroke-width="1.5"><rect x="3" y="4" width="18" height="17" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="16" y1="2" x2="16" y2="6"/></svg>
                            <?php endif; ?>
                            <div class="bpai-el-svc-color-bar" style="background:<?php echo esc_attr( $svc->color ); ?>;"></div>
                        </div>
                        <div class="bpai-el-card-body">
                            <h3 class="bpai-el-svc-name"><?php echo esc_html( $svc->name ); ?></h3>
                            <?php if ( $show_desc && ! empty( $svc->description ) ) : ?>
                            <p class="bpai-el-svc-desc"><?php echo esc_html( wp_trim_words( $svc->description, 12 ) ); ?></p>
                            <?php endif; ?>
                            <div class="bpai-el-card-footer">
                                <?php if ( $show_price ) : ?>
                                <span class="bpai-el-svc-price"><?php echo esc_html( $currency . number_format( $svc->price, 2 ) ); ?></span>
                                <?php endif; ?>
                                <button class="bpai-el-book-btn bpai-el-open-modal"
                                        data-service-id="<?php echo esc_attr( $svc->id ); ?>"
                                        data-service-name="<?php echo esc_attr( $svc->name ); ?>"
                                        data-service-price="<?php echo esc_attr( $svc->price ); ?>">
                                    <?php echo esc_html( $btn_text ); ?>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="bpai-el-no-results" style="display:none;">
                    <?php esc_html_e( 'No services match your search.', 'bookpilot-ai' ); ?>
                </div>
            </div>

            <!-- ══════════ LIST VIEW ══════════ -->
            <div class="bpai-el-view bpai-el-view--list <?php echo esc_attr( $view === 'list' ? 'is-active' : '' ); ?>">
                <?php if ( $show_search ) : ?>
                <div class="bpai-el-search-bar">
                    <span class="bpai-el-search-icon">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2"><circle cx="6.5" cy="6.5" r="5"/><line x1="10.5" y1="10.5" x2="15" y2="15"/></svg>
                    </span>
                    <input type="search" class="bpai-el-search" placeholder="<?php esc_attr_e( 'Search services...', 'bookpilot-ai' ); ?>">
                </div>
                <?php endif; ?>
                <div class="bpai-el-list">
                    <?php foreach ( $services as $svc ) :
                        $has_img = ! empty( $svc->feature_image );
                    ?>
                    <div class="bpai-el-service-row"
                         data-service-id="<?php echo esc_attr( $svc->id ); ?>"
                         data-name="<?php echo esc_attr( $svc->name ); ?>">
                        <div class="bpai-el-row-thumb"
                             style="<?php echo esc_attr( $has_img
                                 ? 'background-image:url(' . esc_url( $svc->feature_image ) . ');background-size:cover;background-position:center;'
                                 : 'background:' . esc_attr( $svc->color ) . ';' ); ?>">
                        </div>
                        <div class="bpai-el-row-body">
                            <h3 class="bpai-el-svc-name"><?php echo esc_html( $svc->name ); ?></h3>
                            <?php if ( $show_desc && ! empty( $svc->description ) ) : ?>
                            <p class="bpai-el-svc-desc"><?php echo esc_html( wp_trim_words( $svc->description, 18 ) ); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="bpai-el-row-meta">
                            <?php if ( $show_price ) : ?>
                            <span class="bpai-el-svc-price"><?php echo esc_html( $currency . number_format( $svc->price, 2 ) ); ?></span>
                            <?php endif; ?>
                            <button class="bpai-el-book-btn bpai-el-open-modal"
                                    data-service-id="<?php echo esc_attr( $svc->id ); ?>"
                                    data-service-name="<?php echo esc_attr( $svc->name ); ?>"
                                    data-service-price="<?php echo esc_attr( $svc->price ); ?>">
                                <?php echo esc_html( $btn_text ); ?>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="bpai-el-no-results" style="display:none;">
                    <?php esc_html_e( 'No services match your search.', 'bookpilot-ai' ); ?>
                </div>
            </div>

            <!-- ══════════ CALENDAR VIEW ══════════ -->
            <div class="bpai-el-view bpai-el-view--calendar <?php echo esc_attr( $view === 'calendar' ? 'is-active' : '' ); ?>">
                <div class="bpai-el-cal-header">
                    <div class="bpai-el-cal-svc-select">
                        <label><?php esc_html_e( 'Service:', 'bookpilot-ai' ); ?></label>
                        <select class="bpai-el-cal-svc-dd">
                            <option value=""><?php esc_html_e( '— All services —', 'bookpilot-ai' ); ?></option>
                            <?php foreach ( $services as $svc ) : ?>
                            <option value="<?php echo esc_attr( $svc->id ); ?>"
                                    data-price="<?php echo esc_attr( $svc->price ); ?>"
                                    data-name="<?php echo esc_attr( $svc->name ); ?>">
                                <?php echo esc_html( $svc->name ); ?>
                                <?php if ( $show_price ) echo esc_html( ' — ' . $currency . number_format( $svc->price, 2 ) ); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="bpai-el-calendar">
                    <div class="bpai-el-cal-nav">
                        <button class="bpai-el-cal-prev" aria-label="<?php esc_attr_e( 'Previous month', 'bookpilot-ai' ); ?>">
                            <svg width="8" height="14" viewBox="0 0 8 14" fill="none" stroke="currentColor" stroke-width="2"><polyline points="7 1 1 7 7 13"/></svg>
                        </button>
                        <span class="bpai-el-cal-title"></span>
                        <button class="bpai-el-cal-next" aria-label="<?php esc_attr_e( 'Next month', 'bookpilot-ai' ); ?>">
                            <svg width="8" height="14" viewBox="0 0 8 14" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 1 7 7 1 13"/></svg>
                        </button>
                    </div>
                    <div class="bpai-el-cal-weekdays">
                        <?php
                        $start_of_week = (int) get_option( 'start_of_week', 0 );
                        $day_abbrs     = [ 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' ];
                        for ( $i = 0; $i < 7; $i++ ) {
                            $idx = ( $start_of_week + $i ) % 7;
                            echo '<span>' . esc_html( $day_abbrs[ $idx ] ) . '</span>';
                        }
                        ?>
                    </div>
                    <div class="bpai-el-cal-days"></div>
                    <div class="bpai-el-cal-loading" style="display:none;"><?php esc_html_e( 'Loading...', 'bookpilot-ai' ); ?></div>
                </div>

                <div class="bpai-el-cal-slots-panel" style="display:none;">
                    <div class="bpai-el-cal-slots-header">
                        <strong class="bpai-el-cal-slots-date"></strong>
                        <button class="bpai-el-cal-slots-close" aria-label="<?php esc_attr_e( 'Close slots', 'bookpilot-ai' ); ?>">&times;</button>
                    </div>
                    <div class="bpai-el-cal-slots-list"></div>
                </div>
            </div>

            <!-- ══════════ BOOKING MODAL ══════════ -->
            <div class="bpai-el-modal" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Book Appointment', 'bookpilot-ai' ); ?>" style="display:none;">
                <div class="bpai-el-modal-backdrop"></div>
                <div class="bpai-el-modal-box">
                    <button class="bpai-el-modal-close" aria-label="<?php esc_attr_e( 'Close', 'bookpilot-ai' ); ?>">&times;</button>
                    <div class="bpai-el-modal-header">
                        <h2 class="bpai-el-modal-title"><?php esc_html_e( 'Book Appointment', 'bookpilot-ai' ); ?></h2>
                        <p class="bpai-el-modal-service-name"></p>
                    </div>

                    <!-- Step Indicator -->
                    <div class="bpai-el-steps" role="navigation">
                        <?php
                        $step_labels = [
                            1 => __( 'Staff',     'bookpilot-ai' ),
                            2 => __( 'Date & Time','bookpilot-ai' ),
                            3 => __( 'Details',   'bookpilot-ai' ),
                            4 => __( 'Payment',   'bookpilot-ai' ),
                            5 => __( 'Confirm',   'bookpilot-ai' ),
                        ];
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
                            <!-- Booking Summary -->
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

                            <!-- Stripe card mount point -->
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

        </div><!-- .bpai-el-wrap -->
        <?php
    }
}
