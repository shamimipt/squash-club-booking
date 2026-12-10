<?php
namespace SquashClubBooking\Integrations\Elementor\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;
use SquashClubBooking\Core\Settings;

/**
 * Elementor Widget: Sunday Clinic Booking.
 *
 * @package SquashClubBooking\Integrations\Elementor\Widgets
 */
class SundayClinicWidget extends BaseWidget {

    public function get_name(): string {
        return 'scb_sunday_clinic';
    }

    public function get_title(): string {
        return esc_html__( 'Sunday Clinic Booking', 'squash-club-booking' );
    }

    public function get_icon(): string {
        return 'eicon-calendar';
    }

    public function get_keywords(): array {
        return [ 'squash', 'clinic', 'sunday', 'booking', 'scb' ];
    }

    protected function register_controls(): void {
        $this->start_controls_section(
            'scb_section_content',
            [
                'label' => esc_html__( 'Clinic Settings', 'squash-club-booking' ),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $category_options = [
            '' => esc_html__( 'All Categories', 'squash-club-booking' ),
        ];
        foreach ( Settings::get_clinic_categories() as $cat ) {
            if ( ! empty( $cat['key'] ) ) {
                $category_options[ sanitize_key( $cat['key'] ) ] = esc_html( $cat['name'] ?? $cat['key'] );
            }
        }

        $this->add_control(
            'category',
            [
                'label'       => esc_html__( 'Filter by Category', 'squash-club-booking' ),
                'type'        => Controls_Manager::SELECT,
                'default'     => '',
                'options'     => $category_options,
                'description' => esc_html__( 'Show all Sunday clinic categories or filter to a specific category.', 'squash-club-booking' ),
            ]
        );

        $this->end_controls_section();

        $this->register_common_style_controls();
    }

    protected function render(): void {
        if ( ! Settings::get( 'clinic_enabled', true ) ) {
            echo '<p>' . esc_html__( 'Clinic booking is currently unavailable.', 'squash-club-booking' ) . '</p>';
            return;
        }

        $settings = $this->get_settings_for_display();
        $category = sanitize_key( strtolower( trim( $settings['category'] ?? '' ) ) );

        include SCB_PLUGIN_DIR . 'templates/frontend/clinic-booking.php';
    }
}
