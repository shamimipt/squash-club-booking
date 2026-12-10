<?php
namespace SquashClubBooking\Integrations\Elementor\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;

/**
 * Elementor Widget: My Bookings (Customer Portal).
 *
 * @package SquashClubBooking\Integrations\Elementor\Widgets
 */
class MyBookingsWidget extends BaseWidget {

    public function get_name(): string {
        return 'scb_my_bookings';
    }

    public function get_title(): string {
        return esc_html__( 'My Bookings Portal', 'squash-club-booking' );
    }

    public function get_icon(): string {
        return 'eicon-user-circle-o';
    }

    public function get_keywords(): array {
        return [ 'squash', 'my bookings', 'portal', 'account', 'scb' ];
    }

    protected function register_controls(): void {
        $this->start_controls_section(
            'scb_section_content',
            [
                'label' => esc_html__( 'Portal Settings', 'squash-club-booking' ),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'scb_portal_notice',
            [
                'type'            => Controls_Manager::RAW_HTML,
                'raw'             => esc_html__( 'Displays the logged-in customer’s Sunday Clinic bookings, Private Lessons, and Summer Camp registrations with PDF downloads.', 'squash-club-booking' ),
                'content_classes' => 'elementor-descriptor',
            ]
        );

        $this->end_controls_section();

        $this->register_common_style_controls();
    }

    protected function render(): void {
        $frontend = scb()->module( 'frontend' );
        if ( $frontend && method_exists( $frontend, 'shortcode_my_bookings' ) ) {
            echo $frontend->shortcode_my_bookings( [] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            return;
        }

        include SCB_PLUGIN_DIR . 'templates/frontend/my-bookings.php';
    }
}
