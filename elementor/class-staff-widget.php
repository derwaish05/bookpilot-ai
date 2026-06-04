<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * BookPilot AI — Staff Widget
 *
 * Displays staff members in selectable layouts with category filtering,
 * ordering and AJAX pagination.
 */
class BPAI_Elementor_Staff_Widget extends \Elementor\Widget_Base {

    public function get_name()       { return 'bpai_staff'; }
    public function get_title()      { return esc_html__( 'BookPilot AI — Staff', 'bookpilot-ai' ); }
    public function get_icon()       { return 'eicon-person'; }
    public function get_categories() { return [ 'bookpilot-ai' ]; }
    public function get_keywords()   { return [ 'staff', 'team', 'booking', 'people', 'employees' ]; }

    public function get_style_depends()  { return [ 'bpai-staff-widget', 'bpai-elementor-widget', 'flatpickr' ]; }
    public function get_script_depends() { return [ 'bpai-staff-widget', 'bpai-elementor-widget', 'flatpickr' ]; }

    /**
     * Layout style presets offered in the Query section.
     *
     * @return array
     */
    public static function layout_styles() {
        return [
            'card'    => esc_html__( 'Card Grid', 'bookpilot-ai' ),
            'overlay' => esc_html__( 'Grid Overlay (title on image)', 'bookpilot-ai' ),
            'minimal' => esc_html__( 'Minimal (borderless)', 'bookpilot-ai' ),
            'classic' => esc_html__( 'Classic (square photo)', 'bookpilot-ai' ),
            'compact' => esc_html__( 'Compact (small avatar)', 'bookpilot-ai' ),
        ];
    }

    // =========================================================================
    // CONTROLS
    // =========================================================================

    protected function register_controls() {

        /* ── Query ──────────────────────────────────────────────────────────── */
        $this->start_controls_section( 'sec_query', [
            'label' => esc_html__( 'Query', 'bookpilot-ai' ),
            'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
        ] );

        $this->add_control( 'layout_style', [
            'label'   => esc_html__( 'Layout Style', 'bookpilot-ai' ),
            'type'    => \Elementor\Controls_Manager::SELECT,
            'default' => 'card',
            'options' => self::layout_styles(),
        ] );

        $this->add_control( 'default_view', [
            'label'   => esc_html__( 'Default View', 'bookpilot-ai' ),
            'type'    => \Elementor\Controls_Manager::CHOOSE,
            'options' => [
                'grid' => [ 'title' => esc_html__( 'Grid', 'bookpilot-ai' ), 'icon' => 'eicon-gallery-grid' ],
                'list' => [ 'title' => esc_html__( 'List', 'bookpilot-ai' ), 'icon' => 'eicon-post-list' ],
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
            'label'          => esc_html__( 'Columns in Grid', 'bookpilot-ai' ),
            'type'           => \Elementor\Controls_Manager::SELECT,
            'default'        => '3',
            'tablet_default' => '2',
            'mobile_default' => '1',
            'options'        => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' ],
            'selectors'      => [
                '{{WRAPPER}} .bpai-sw-grid' => 'grid-template-columns: repeat({{VALUE}}, 1fr);',
            ],
        ] );

        $this->add_control( 'posts_per_page', [
            'label'       => esc_html__( 'Posts Per Page', 'bookpilot-ai' ),
            'type'        => \Elementor\Controls_Manager::NUMBER,
            'min'         => 0,
            'default'     => 6,
            'description' => esc_html__( 'Number of staff per page. Set 0 to show all.', 'bookpilot-ai' ),
        ] );

        $cat_options = [];
        foreach ( $this->get_staff_categories() as $cat ) {
            $cat_options[ (string) $cat->id ] = $cat->name;
        }

        $this->add_control( 'filter_category', [
            'label'       => esc_html__( 'Filter by Category', 'bookpilot-ai' ),
            'type'        => \Elementor\Controls_Manager::SELECT2,
            'multiple'    => true,
            'options'     => $cat_options,
            'label_block' => true,
            'description' => esc_html__( 'Leave empty to show staff from all categories.', 'bookpilot-ai' ),
        ] );

        $this->add_control( 'show_category_filter', [
            'label'        => esc_html__( 'Show Selected Categories', 'bookpilot-ai' ),
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'label_on'     => esc_html__( 'Show', 'bookpilot-ai' ),
            'label_off'    => esc_html__( 'Hide', 'bookpilot-ai' ),
            'return_value' => 'yes',
            'default'      => '',
            'description'  => esc_html__( 'Displays the categories chosen above as clickable AJAX filter chips above the grid.', 'bookpilot-ai' ),
        ] );

        $this->add_control( 'orderby', [
            'label'   => esc_html__( 'Order By', 'bookpilot-ai' ),
            'type'    => \Elementor\Controls_Manager::SELECT,
            'default' => 'name',
            'options' => [
                'name'          => esc_html__( 'Name', 'bookpilot-ai' ),
                'date'          => esc_html__( 'Date Added', 'bookpilot-ai' ),
                'random'        => esc_html__( 'Random', 'bookpilot-ai' ),
                'display_order' => esc_html__( 'Manual (Display Order)', 'bookpilot-ai' ),
            ],
        ] );

        $this->add_control( 'order', [
            'label'     => esc_html__( 'Order', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::SELECT,
            'default'   => 'ASC',
            'options'   => [
                'ASC'  => esc_html__( 'Ascending', 'bookpilot-ai' ),
                'DESC' => esc_html__( 'Descending', 'bookpilot-ai' ),
            ],
            'condition' => [ 'orderby!' => 'random' ],
        ] );

        $this->add_control( 'show_pagination', [
            'label'        => esc_html__( 'Show Pagination', 'bookpilot-ai' ),
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'label_on'     => esc_html__( 'Show', 'bookpilot-ai' ),
            'label_off'    => esc_html__( 'Hide', 'bookpilot-ai' ),
            'return_value' => 'yes',
            'default'      => 'yes',
        ] );

        $this->end_controls_section();

        /* ── Content ─────────────────────────────────────────────────────────── */
        $this->start_controls_section( 'sec_content', [
            'label' => esc_html__( 'Content', 'bookpilot-ai' ),
            'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
        ] );

        $this->add_control( 'show_photo', [
            'label'        => esc_html__( 'Show Photo', 'bookpilot-ai' ),
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default'      => 'yes',
        ] );

        $this->add_control( 'show_bio', [
            'label'        => esc_html__( 'Show Bio', 'bookpilot-ai' ),
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default'      => 'yes',
        ] );

        $this->add_control( 'show_services', [
            'label'        => esc_html__( 'Show Services', 'bookpilot-ai' ),
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default'      => 'yes',
        ] );

        $this->add_control( 'show_book_btn', [
            'label'        => esc_html__( 'Show Book Button', 'bookpilot-ai' ),
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default'      => 'yes',
        ] );

        $this->add_control( 'book_btn_text', [
            'label'     => esc_html__( 'Book Button Text', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::TEXT,
            'default'   => esc_html__( 'Book Now', 'bookpilot-ai' ),
            'condition' => [ 'show_book_btn' => 'yes' ],
        ] );

        $this->add_control( 'book_action', [
            'label'       => esc_html__( 'Book Action', 'bookpilot-ai' ),
            'type'        => \Elementor\Controls_Manager::SELECT,
            'default'     => 'modal',
            'options'     => [
                'modal' => esc_html__( 'Open booking form (this staff\'s services)', 'bookpilot-ai' ),
                'url'   => esc_html__( 'Go to custom URL', 'bookpilot-ai' ),
            ],
            'description' => esc_html__( 'Default opens a popup showing only the selected staff member\'s services, then runs the booking flow with that staff locked in.', 'bookpilot-ai' ),
            'condition'   => [ 'show_book_btn' => 'yes' ],
        ] );

        $this->add_control( 'book_btn_url', [
            'label'         => esc_html__( 'Book Button URL', 'bookpilot-ai' ),
            'description'   => esc_html__( 'Use {staff_id} as a placeholder.', 'bookpilot-ai' ),
            'type'          => \Elementor\Controls_Manager::TEXT,
            'placeholder'   => 'https://example.com/book/?staff={staff_id}',
            'condition'     => [ 'show_book_btn' => 'yes', 'book_action' => 'url' ],
        ] );

        $this->end_controls_section();

        /* ── Style / Layout & Alignment ──────────────────────────────────────── */
        $this->start_controls_section( 'sec_layout_style', [
            'label' => esc_html__( 'Layout & Alignment', 'bookpilot-ai' ),
            'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        ] );

        $this->add_responsive_control( 'content_align', [
            'label'     => esc_html__( 'Content Alignment', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::CHOOSE,
            'options'   => [
                'left'   => [ 'title' => esc_html__( 'Left', 'bookpilot-ai' ),   'icon' => 'eicon-text-align-left' ],
                'center' => [ 'title' => esc_html__( 'Center', 'bookpilot-ai' ), 'icon' => 'eicon-text-align-center' ],
                'right'  => [ 'title' => esc_html__( 'Right', 'bookpilot-ai' ),  'icon' => 'eicon-text-align-right' ],
            ],
            'default'   => 'center',
            'selectors' => [
                '{{WRAPPER}} .bpai-sw-card-body, {{WRAPPER}} .bpai-sw-name, {{WRAPPER}} .bpai-sw-bio, {{WRAPPER}} .bpai-sw-card-footer, {{WRAPPER}} .bpai-sw-services' => 'text-align: {{VALUE}};',
                '{{WRAPPER}} .bpai-sw-services' => 'justify-content: {{VALUE}};',
            ],
        ] );

        $this->add_control( 'photo_shape', [
            'label'   => esc_html__( 'Photo Shape', 'bookpilot-ai' ),
            'type'    => \Elementor\Controls_Manager::SELECT,
            'default' => 'circle',
            'options' => [
                'circle' => esc_html__( 'Circle', 'bookpilot-ai' ),
                'square' => esc_html__( 'Rounded Square', 'bookpilot-ai' ),
                'cover'  => esc_html__( 'Full-width Cover', 'bookpilot-ai' ),
            ],
        ] );

        $this->add_control( 'overlay_color', [
            'label'     => esc_html__( 'Overlay Color', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => 'rgba(0,0,0,0.55)',
            'selectors' => [ '{{WRAPPER}} .bpai-sw-wrap' => '--bpai-sw-overlay: {{VALUE}};' ],
            'condition' => [ 'layout_style' => 'overlay' ],
        ] );

        $this->add_responsive_control( 'overlay_height', [
            'label'      => esc_html__( 'Overlay Card Height', 'bookpilot-ai' ),
            'type'       => \Elementor\Controls_Manager::SLIDER,
            'size_units' => [ 'px' ],
            'range'      => [ 'px' => [ 'min' => 180, 'max' => 600 ] ],
            'default'    => [ 'unit' => 'px', 'size' => 320 ],
            'selectors'  => [ '{{WRAPPER}} .bpai-sw-grid--overlay .bpai-sw-card' => 'min-height: {{SIZE}}{{UNIT}};' ],
            'condition'  => [ 'layout_style' => 'overlay' ],
        ] );

        $this->end_controls_section();

        /* ── Style / Colors ──────────────────────────────────────────────────── */
        $this->start_controls_section( 'sec_colors', [
            'label' => esc_html__( 'Colors', 'bookpilot-ai' ),
            'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        ] );

        $this->add_control( 'primary_color', [
            'label'     => esc_html__( 'Primary Color', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#3858e9',
            'selectors' => [ '{{WRAPPER}} .bpai-sw-wrap' => '--bpai-sw-primary: {{VALUE}};' ],
        ] );

        $this->add_control( 'text_color', [
            'label'     => esc_html__( 'Text Color', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#2c3e50',
            'selectors' => [ '{{WRAPPER}} .bpai-sw-wrap' => '--bpai-sw-text: {{VALUE}};' ],
        ] );

        $this->add_control( 'muted_color', [
            'label'     => esc_html__( 'Muted Text', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#7f8c8d',
            'selectors' => [ '{{WRAPPER}} .bpai-sw-wrap' => '--bpai-sw-muted: {{VALUE}};' ],
        ] );

        $this->add_control( 'card_bg_color', [
            'label'     => esc_html__( 'Card Background', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#ffffff',
            'selectors' => [ '{{WRAPPER}} .bpai-sw-wrap' => '--bpai-sw-card-bg: {{VALUE}};' ],
        ] );

        $this->add_control( 'border_color', [
            'label'     => esc_html__( 'Border Color', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#e8ecf0',
            'selectors' => [ '{{WRAPPER}} .bpai-sw-wrap' => '--bpai-sw-border: {{VALUE}};' ],
        ] );

        $this->end_controls_section();

        /* ── Style / Cards ───────────────────────────────────────────────────── */
        $this->start_controls_section( 'sec_cards', [
            'label' => esc_html__( 'Cards', 'bookpilot-ai' ),
            'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        ] );

        $this->add_control( 'card_radius', [
            'label'      => esc_html__( 'Border Radius', 'bookpilot-ai' ),
            'type'       => \Elementor\Controls_Manager::SLIDER,
            'size_units' => [ 'px' ],
            'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
            'default'    => [ 'unit' => 'px', 'size' => 12 ],
            'selectors'  => [ '{{WRAPPER}} .bpai-sw-wrap' => '--bpai-sw-radius: {{SIZE}}{{UNIT}};' ],
        ] );

        $this->add_group_control( \Elementor\Group_Control_Box_Shadow::get_type(), [
            'name'     => 'card_shadow',
            'selector' => '{{WRAPPER}} .bpai-sw-card, {{WRAPPER}} .bpai-sw-row',
        ] );

        $this->add_responsive_control( 'card_padding', [
            'label'      => esc_html__( 'Card Padding', 'bookpilot-ai' ),
            'type'       => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => [ 'px', 'em' ],
            'selectors'  => [
                '{{WRAPPER}} .bpai-sw-card-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ] );

        $this->add_responsive_control( 'card_gap', [
            'label'      => esc_html__( 'Gap Between Cards', 'bookpilot-ai' ),
            'type'       => \Elementor\Controls_Manager::SLIDER,
            'size_units' => [ 'px' ],
            'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
            'default'    => [ 'unit' => 'px', 'size' => 24 ],
            'selectors'  => [
                '{{WRAPPER}} .bpai-sw-grid' => 'gap: {{SIZE}}{{UNIT}};',
                '{{WRAPPER}} .bpai-sw-list' => 'gap: {{SIZE}}{{UNIT}};',
            ],
        ] );

        $this->add_control( 'photo_size', [
            'label'      => esc_html__( 'Photo Size', 'bookpilot-ai' ),
            'type'       => \Elementor\Controls_Manager::SLIDER,
            'size_units' => [ 'px' ],
            'range'      => [ 'px' => [ 'min' => 60, 'max' => 260 ] ],
            'default'    => [ 'unit' => 'px', 'size' => 120 ],
            'selectors'  => [ '{{WRAPPER}} .bpai-sw-wrap' => '--bpai-sw-photo-size: {{SIZE}}{{UNIT}};' ],
        ] );

        $this->end_controls_section();

        /* ── Style / Typography ──────────────────────────────────────────────── */
        $this->start_controls_section( 'sec_typo', [
            'label' => esc_html__( 'Typography', 'bookpilot-ai' ),
            'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        ] );

        $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), [
            'name'     => 'name_typo',
            'label'    => esc_html__( 'Staff Name', 'bookpilot-ai' ),
            'selector' => '{{WRAPPER}} .bpai-sw-name',
        ] );

        $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), [
            'name'     => 'bio_typo',
            'label'    => esc_html__( 'Bio', 'bookpilot-ai' ),
            'selector' => '{{WRAPPER}} .bpai-sw-bio',
        ] );

        $this->end_controls_section();

        /* ── Style / Filter Chips ────────────────────────────────────────────── */
        $this->start_controls_section( 'sec_chips', [
            'label'     => esc_html__( 'Filter Chips', 'bookpilot-ai' ),
            'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
            'condition' => [ 'show_category_filter' => 'yes' ],
        ] );

        $this->add_control( 'chip_align', [
            'label'     => esc_html__( 'Alignment', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::CHOOSE,
            'options'   => [
                'flex-start' => [ 'title' => esc_html__( 'Left', 'bookpilot-ai' ),   'icon' => 'eicon-text-align-left' ],
                'center'     => [ 'title' => esc_html__( 'Center', 'bookpilot-ai' ), 'icon' => 'eicon-text-align-center' ],
                'flex-end'   => [ 'title' => esc_html__( 'Right', 'bookpilot-ai' ),  'icon' => 'eicon-text-align-right' ],
            ],
            'default'   => 'flex-start',
            'selectors' => [ '{{WRAPPER}} .bpai-sw-chips' => 'justify-content: {{VALUE}};' ],
        ] );

        $this->add_control( 'chip_radius', [
            'label'      => esc_html__( 'Chip Radius', 'bookpilot-ai' ),
            'type'       => \Elementor\Controls_Manager::SLIDER,
            'size_units' => [ 'px' ],
            'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
            'default'    => [ 'unit' => 'px', 'size' => 20 ],
            'selectors'  => [ '{{WRAPPER}} .bpai-sw-chip' => 'border-radius: {{SIZE}}{{UNIT}};' ],
        ] );

        $this->end_controls_section();

        /* ── Style / Book Button ─────────────────────────────────────────────── */
        $this->start_controls_section( 'sec_btn', [
            'label'     => esc_html__( 'Book Button', 'bookpilot-ai' ),
            'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
            'condition' => [ 'show_book_btn' => 'yes' ],
        ] );

        $this->start_controls_tabs( 'btn_tabs' );

        $this->start_controls_tab( 'btn_normal', [ 'label' => esc_html__( 'Normal', 'bookpilot-ai' ) ] );
        $this->add_control( 'btn_bg', [
            'label'     => esc_html__( 'Background', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'selectors' => [ '{{WRAPPER}} .bpai-sw-btn' => 'background: {{VALUE}};' ],
        ] );
        $this->add_control( 'btn_color', [
            'label'     => esc_html__( 'Text Color', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'default'   => '#ffffff',
            'selectors' => [ '{{WRAPPER}} .bpai-sw-btn' => 'color: {{VALUE}};' ],
        ] );
        $this->end_controls_tab();

        $this->start_controls_tab( 'btn_hover', [ 'label' => esc_html__( 'Hover', 'bookpilot-ai' ) ] );
        $this->add_control( 'btn_bg_hover', [
            'label'     => esc_html__( 'Background', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'selectors' => [ '{{WRAPPER}} .bpai-sw-btn:hover' => 'background: {{VALUE}};' ],
        ] );
        $this->add_control( 'btn_color_hover', [
            'label'     => esc_html__( 'Text Color', 'bookpilot-ai' ),
            'type'      => \Elementor\Controls_Manager::COLOR,
            'selectors' => [ '{{WRAPPER}} .bpai-sw-btn:hover' => 'color: {{VALUE}};' ],
        ] );
        $this->end_controls_tab();
        $this->end_controls_tabs();

        $this->add_control( 'btn_radius', [
            'label'      => esc_html__( 'Border Radius', 'bookpilot-ai' ),
            'type'       => \Elementor\Controls_Manager::SLIDER,
            'size_units' => [ 'px' ],
            'range'      => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
            'default'    => [ 'unit' => 'px', 'size' => 6 ],
            'selectors'  => [ '{{WRAPPER}} .bpai-sw-btn' => 'border-radius: {{SIZE}}{{UNIT}};' ],
        ] );

        $this->add_responsive_control( 'btn_padding', [
            'label'      => esc_html__( 'Padding', 'bookpilot-ai' ),
            'type'       => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => [ 'px', 'em' ],
            'default'    => [ 'top' => '9', 'right' => '20', 'bottom' => '9', 'left' => '20', 'unit' => 'px' ],
            'selectors'  => [
                '{{WRAPPER}} .bpai-sw-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ] );

        $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), [
            'name'     => 'btn_typo',
            'selector' => '{{WRAPPER}} .bpai-sw-btn',
        ] );

        $this->end_controls_section();
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    /**
     * Categories usable for staff (type 'staff' or 'both'). Used to build the
     * "Filter by Category" control options.
     *
     * @return array
     */
    protected function get_staff_categories() {
        return BPAI_Staff_Renderer::get_staff_categories();
    }

    /**
     * Map Elementor settings → the canonical render config.
     *
     * @param array $settings
     * @return array
     */
    public static function build_config( $settings ) {
        return BPAI_Staff_Renderer::normalize_config( array(
            'layout'          => $settings['layout_style']      ?? 'card',
            'view'            => $settings['default_view']      ?? 'grid',
            'photo_shape'     => $settings['photo_shape']       ?? 'circle',
            'per_page'        => $settings['posts_per_page']    ?? 6,
            'orderby'         => $settings['orderby']           ?? 'name',
            'order'           => $settings['order']             ?? 'ASC',
            'allowed_cats'    => $settings['filter_category']   ?? array(),
            'show_pagination' => ( $settings['show_pagination']     ?? '' ) === 'yes',
            'show_photo'      => ( $settings['show_photo']          ?? '' ) === 'yes',
            'show_bio'        => ( $settings['show_bio']            ?? '' ) === 'yes',
            'show_services'   => ( $settings['show_services']       ?? '' ) === 'yes',
            'show_btn'        => ( $settings['show_book_btn']       ?? '' ) === 'yes',
            'btn_text'        => $settings['book_btn_text']     ?? __( 'Book Now', 'bookpilot-ai' ),
            'btn_url_tpl'     => $settings['book_btn_url']      ?? '',
            'book_action'     => $settings['book_action']       ?? 'modal',
        ) );
    }

    // =========================================================================
    // RENDER
    // =========================================================================

    protected function render() {
        $settings = $this->get_settings_for_display();
        $cfg      = self::build_config( $settings );

        $opts = array(
            'show_switcher' => ( $settings['show_view_switcher'] ?? '' ) === 'yes',
            'show_chips'    => ( $settings['show_category_filter'] ?? '' ) === 'yes',
        );

        // render_wrap() returns fully-escaped HTML built internally.
        echo BPAI_Staff_Renderer::render_wrap( $cfg, $opts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
}
