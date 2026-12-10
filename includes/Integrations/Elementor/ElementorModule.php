<?php
namespace SquashClubBooking\Integrations\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Elementor Page Builder Integration.
 *
 * Registers the "Squash Club Booking" widget category and all
 * drag-and-drop booking widgets when Elementor is active.
 *
 * @package SquashClubBooking\Integrations\Elementor
 */
class ElementorModule {

    /**
     * Register Elementor hooks safely (no-op if Elementor is not installed).
     */
    public function register(): void {
        add_action( 'elementor/elements/categories_registered', [ $this, 'register_category' ] );
        add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );
    }

    /**
     * Register custom "Squash Club Booking" widget category in Elementor panel.
     *
     * @param \Elementor\Elements_Manager $elements_manager
     */
    public function register_category( $elements_manager ): void {
        $elements_manager->add_category(
            'squash-club-booking',
            [
                'title' => esc_html__( 'Squash Club Booking', 'squash-club-booking' ),
                'icon'  => 'eicon-calendar',
            ]
        );
    }

    /**
     * Register all Squash Club Booking Elementor widgets.
     *
     * @param \Elementor\Widgets_Manager $widgets_manager
     */
    public function register_widgets( $widgets_manager ): void {
        if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
            return;
        }

        $widget_classes = [
            Widgets\SundayClinicWidget::class,
            Widgets\PrivateLessonWidget::class,
            Widgets\SummerCampWidget::class,
            Widgets\MyBookingsWidget::class,
            Widgets\BookingStatusWidget::class,
        ];

        foreach ( $widget_classes as $class ) {
            if ( class_exists( $class ) ) {
                $widgets_manager->register( new $class() );
            }
        }
    }
}
