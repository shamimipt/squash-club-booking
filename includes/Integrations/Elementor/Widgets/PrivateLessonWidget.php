<?php
namespace SquashClubBooking\Integrations\Elementor\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;
use SquashClubBooking\Core\Settings;

/**
 * Elementor Widget: Private & Semi-Private Lesson Booking.
 *
 * @package SquashClubBooking\Integrations\Elementor\Widgets
 */
class PrivateLessonWidget extends BaseWidget {

    public function get_name(): string {
        return 'scb_private_lesson';
    }

    public function get_title(): string {
        return esc_html__( 'Private Lesson Booking', 'squash-club-booking' );
    }

    public function get_icon(): string {
        return 'eicon-person';
    }

    public function get_keywords(): array {
        return [ 'squash', 'private', 'lesson', 'coach', 'booking', 'scb' ];
    }

    protected function register_controls(): void {
        $this->start_controls_section(
            'scb_section_content',
            [
                'label' => esc_html__( 'Lesson Settings', 'squash-club-booking' ),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'scb_info_notice',
            [
                'type'            => Controls_Manager::RAW_HTML,
                'raw'             => esc_html__( 'Displays the interactive coach selector, private/semi-private lesson type picker, and live availability calendar.', 'squash-club-booking' ),
                'content_classes' => 'elementor-descriptor',
            ]
        );

        $this->end_controls_section();

        $this->register_common_style_controls();
    }

    protected function render(): void {
        if ( ! Settings::get( 'lesson_enabled', true ) ) {
            echo '<p>' . esc_html__( 'Lesson booking is currently unavailable.', 'squash-club-booking' ) . '</p>';
            return;
        }

        include SCB_PLUGIN_DIR . 'templates/frontend/lesson-booking.php';
    }
}
