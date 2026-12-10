<?php
namespace SquashClubBooking\Integrations\Elementor\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;
use SquashClubBooking\Core\Settings;

/**
 * Elementor Widget: Summer Camp / Clinic Registration.
 *
 * @package SquashClubBooking\Integrations\Elementor\Widgets
 */
class SummerCampWidget extends BaseWidget {

    public function get_name(): string {
        return 'scb_summer_camp';
    }

    public function get_title(): string {
        return esc_html__( 'Summer Camp Registration', 'squash-club-booking' );
    }

    public function get_icon(): string {
        return 'eicon-form-horizontal';
    }

    public function get_keywords(): array {
        return [ 'squash', 'summer', 'camp', 'clinic', 'registration', 'scb' ];
    }

    protected function register_controls(): void {
        $this->start_controls_section(
            'scb_section_content',
            [
                'label' => esc_html__( 'Layout Settings', 'squash-club-booking' ),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_responsive_control(
            'grid_columns',
            [
                'label'     => esc_html__( 'Grid Columns', 'squash-club-booking' ),
                'type'      => Controls_Manager::SELECT,
                'default'   => '',
                'options'   => [
                    ''  => esc_html__( 'Auto (Default)', 'squash-club-booking' ),
                    '1' => '1',
                    '2' => '2',
                    '3' => '3',
                ],
                'selectors' => [
                    '{{WRAPPER}} .scb-grid-cards' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));',
                ],
            ]
        );

        $this->end_controls_section();

        $this->register_common_style_controls();
    }

    protected function render(): void {
        if ( ! Settings::get( 'camp_enabled', true ) ) {
            echo '<p>' . esc_html__( 'Camp registration is currently unavailable.', 'squash-club-booking' ) . '</p>';
            return;
        }

        include SCB_PLUGIN_DIR . 'templates/frontend/camp-registration.php';
    }
}
