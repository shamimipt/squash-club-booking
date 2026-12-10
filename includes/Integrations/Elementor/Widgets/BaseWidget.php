<?php
namespace SquashClubBooking\Integrations\Elementor\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

/**
 * Base class for Squash Club Booking Elementor widgets.
 *
 * @package SquashClubBooking\Integrations\Elementor\Widgets
 */
abstract class BaseWidget extends Widget_Base {

    /**
     * Assign widget to the "Squash Club Booking" category.
     *
     * @return string[]
     */
    public function get_categories(): array {
        return [ 'squash-club-booking' ];
    }

    /**
     * Declare frontend stylesheet dependency.
     *
     * @return string[]
     */
    public function get_style_depends(): array {
        return [ 'scb-frontend' ];
    }

    /**
     * Declare frontend script dependency.
     *
     * @return string[]
     */
    public function get_script_depends(): array {
        return [ 'scb-frontend' ];
    }

    /**
     * Register shared Style controls mapped to CSS custom properties.
     */
    protected function register_common_style_controls(): void {
        $this->start_controls_section(
            'scb_section_style_theme',
            [
                'label' => esc_html__( 'Theme & Card Styling', 'squash-club-booking' ),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'scb_primary_color',
            [
                'label'     => esc_html__( 'Primary / Accent Color', 'squash-club-booking' ),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .scb-frontend' => '--scb-fe-primary: {{VALUE}}; --scb-fe-teal: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'scb_primary_hover_color',
            [
                'label'     => esc_html__( 'Primary Hover Color', 'squash-club-booking' ),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .scb-frontend' => '--scb-fe-primary-hover: {{VALUE}}; --scb-fe-teal-hover: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'scb_card_bg_color',
            [
                'label'     => esc_html__( 'Card Background Color', 'squash-club-booking' ),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .scb-frontend' => '--scb-fe-card-bg: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'scb_card_border_color',
            [
                'label'     => esc_html__( 'Card Border Color', 'squash-club-booking' ),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .scb-frontend' => '--scb-fe-border: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'scb_card_radius',
            [
                'label'      => esc_html__( 'Border Radius', 'squash-club-booking' ),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range'      => [
                    'px' => [
                        'min' => 0,
                        'max' => 32,
                    ],
                ],
                'selectors'  => [
                    '{{WRAPPER}} .scb-frontend' => '--scb-fe-radius: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();
    }
}
