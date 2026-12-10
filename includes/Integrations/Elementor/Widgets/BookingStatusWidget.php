<?php
namespace SquashClubBooking\Integrations\Elementor\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;

/**
 * Elementor Widget: Booking Status Lookup.
 *
 * @package SquashClubBooking\Integrations\Elementor\Widgets
 */
class BookingStatusWidget extends BaseWidget {

    public function get_name(): string {
        return 'scb_booking_status';
    }

    public function get_title(): string {
        return esc_html__( 'Booking Status Lookup', 'squash-club-booking' );
    }

    public function get_icon(): string {
        return 'eicon-search';
    }

    public function get_keywords(): array {
        return [ 'squash', 'status', 'lookup', 'reference', 'scb' ];
    }

    protected function register_controls(): void {
        $this->start_controls_section(
            'scb_section_content',
            [
                'label' => esc_html__( 'Lookup Settings', 'squash-club-booking' ),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'ref',
            [
                'label'       => esc_html__( 'Default Reference Code', 'squash-club-booking' ),
                'type'        => Controls_Manager::TEXT,
                'default'     => '',
                'placeholder' => 'SCB-CLN-...',
                'description' => esc_html__( 'Optional pre-filled booking or camp registration reference.', 'squash-club-booking' ),
            ]
        );

        $this->end_controls_section();

        $this->register_common_style_controls();
    }

    protected function render(): void {
        $settings = $this->get_settings_for_display();
        $atts     = [
            'ref' => sanitize_text_field( $settings['ref'] ?? '' ),
        ];

        include SCB_PLUGIN_DIR . 'templates/frontend/booking-status.php';
    }
}
