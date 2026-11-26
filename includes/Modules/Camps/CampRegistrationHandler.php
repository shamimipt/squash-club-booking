<?php
namespace SquashClubBooking\Modules\Camps;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use SquashClubBooking\Core\Settings;
use SquashClubBooking\Core\AuditLog;
use SquashClubBooking\Modules\Payments\PaymentManager;
use SquashClubBooking\Modules\Notifications\NotificationModule;

/**
 * Handles summer camp registration submissions.
 *
 * @package SquashClubBooking\Modules\Camps
 */
class CampRegistrationHandler {

    /**
     * Handle camp registration REST request.
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public static function handle_registration( \WP_REST_Request $request ): \WP_REST_Response {
        global $wpdb;

        // Enforce login requirement: guest registrations are strictly disallowed.
        if ( ! is_user_logged_in() ) {
            $login_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
            return new \WP_REST_Response( [
                'success'      => false,
                'require_auth' => true,
                'login_url'    => $login_url,
                'message'      => __( 'You must be logged in to register for a summer camp. Please log in or create an account.', 'squash-club-booking' ),
            ], 401 );
        }

        $current_user    = wp_get_current_user();
        $current_user_id = $current_user->ID;

        // Clinic selection: support multiple clinics or single camp_id
        $raw_clinic_ids = $request->get_param( 'selected_clinic_ids' );
        $selected_clinic_ids = [];
        if ( is_array( $raw_clinic_ids ) && ! empty( $raw_clinic_ids ) ) {
            $selected_clinic_ids = array_values( array_unique( array_filter( array_map( 'absint', $raw_clinic_ids ) ) ) );
        }

        $camp_id = absint( $request->get_param( 'camp_id' ) );
        if ( empty( $selected_clinic_ids ) && $camp_id > 0 ) {
            $selected_clinic_ids = [ $camp_id ];
        } elseif ( ! empty( $selected_clinic_ids ) && empty( $camp_id ) ) {
            $camp_id = $selected_clinic_ids[0];
        }

        // Student details
        $student_name      = sanitize_text_field( $request->get_param( 'student_name' ) ?? '' );
        $student_gender    = sanitize_text_field( $request->get_param( 'student_gender' ) ?? '' );
        $student_dob       = sanitize_text_field( $request->get_param( 'student_dob' ) ?? '' );
        $student_age       = absint( $request->get_param( 'student_age' ) ?? 0 );
        $skill_level       = sanitize_text_field( $request->get_param( 'skill_level' ) ?? 'all_levels' );
        $squash_experience = sanitize_text_field( $request->get_param( 'squash_experience' ) ?? '' );

        // Address details
        $address = sanitize_text_field( $request->get_param( 'address' ) ?? '' );
        $city    = sanitize_text_field( $request->get_param( 'city' ) ?? '' );
        $state   = sanitize_text_field( $request->get_param( 'state' ) ?? '' );
        $zip     = sanitize_text_field( $request->get_param( 'zip' ) ?? '' );

        // Parent / Guardian details
        $parent_name  = sanitize_text_field( $request->get_param( 'parent_name' ) ?? '' );
        $parent_email = sanitize_email( $request->get_param( 'parent_email' ) ?? '' );
        $parent_phone = sanitize_text_field( $request->get_param( 'parent_phone' ) ?? '' );

        // Medical & Insurance details
        $emergency_contact       = sanitize_textarea_field( $request->get_param( 'emergency_contact' ) ?? '' );
        $insurance_carrier       = sanitize_text_field( $request->get_param( 'insurance_carrier' ) ?? '' );
        $insurance_policy_number = sanitize_text_field( $request->get_param( 'insurance_policy_number' ) ?? '' );
        $notes                   = sanitize_textarea_field( $request->get_param( 'additional_notes' ) ?? '' );
        $consents_input          = $request->get_param( 'consents' );

        // Digital signature
        $signature_data = $request->get_param( 'signature_data' );
        if ( is_string( $signature_data ) && str_starts_with( $signature_data, 'data:image/' ) ) {
            // Keep valid base64 data URI
            $signature_data = trim( $signature_data );
        } else {
            $signature_data = null;
        }

        $signature_date = sanitize_text_field( $request->get_param( 'signature_date' ) ?? current_time( 'Y-m-d' ) );

        // Fallback to user account info if parent info left empty.
        if ( empty( $parent_name ) ) {
            $parent_name = trim( $current_user->first_name . ' ' . $current_user->last_name ) ?: $current_user->display_name;
        }
        if ( empty( $parent_email ) ) {
            $parent_email = $current_user->user_email;
        }
        if ( empty( $parent_phone ) ) {
            $parent_phone = get_user_meta( $current_user_id, 'billing_phone', true );
        }

        // Validation.
        if ( empty( $selected_clinic_ids ) ) {
            return new \WP_REST_Response( [ 'success' => false, 'message' => __( 'Please select at least one summer clinic session.', 'squash-club-booking' ) ], 400 );
        }
        if ( empty( $student_name ) ) {
            return new \WP_REST_Response( [ 'success' => false, 'message' => __( 'Please provide the student\'s name.', 'squash-club-booking' ) ], 400 );
        }
        if ( empty( $parent_name ) ) {
            return new \WP_REST_Response( [ 'success' => false, 'message' => __( 'Please provide parent/guardian name.', 'squash-club-booking' ) ], 400 );
        }
        if ( ! is_email( $parent_email ) ) {
            return new \WP_REST_Response( [ 'success' => false, 'message' => __( 'Please provide a valid parent email address.', 'squash-club-booking' ) ], 400 );
        }

        $wpdb->query( 'START TRANSACTION' );

        try {
            $in_clause = implode( ',', array_map( 'absint', $selected_clinic_ids ) );
            $camps = $wpdb->get_results(
                "SELECT * FROM {$wpdb->prefix}scb_camps WHERE id IN ({$in_clause}) AND publication_status = 'published' FOR UPDATE",
                ARRAY_A
            );

            if ( count( $camps ) !== count( $selected_clinic_ids ) ) {
                $wpdb->query( 'ROLLBACK' );
                return new \WP_REST_Response( [ 'success' => false, 'message' => __( 'One or more selected summer clinics are unavailable.', 'squash-club-booking' ) ], 404 );
            }

            $total_price = 0.00;
            $primary_camp = null;

            foreach ( $camps as $c ) {
                if ( ! $primary_camp || (int) $c['id'] === $camp_id ) {
                    $primary_camp = (object) $c;
                }

                if ( $c['registration_status'] === 'closed' || $c['registration_status'] === 'cancelled' ) {
                    $wpdb->query( 'ROLLBACK' );
                    return new \WP_REST_Response( [ 'success' => false, 'message' => sprintf( __( 'Registration is closed for %s.', 'squash-club-booking' ), $c['title'] ) ], 400 );
                }

                $active_count = (int) $wpdb->get_var( $wpdb->prepare(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}scb_camp_registrations WHERE (camp_id = %d OR selected_clinics LIKE %s) AND registration_status != 'cancelled'",
                    $c['id'],
                    '%' . $wpdb->esc_like( '"' . $c['id'] . '"' ) . '%'
                ) );

                if ( $active_count >= (int) $c['capacity'] || $c['registration_status'] === 'full' ) {
                    $wpdb->query( 'ROLLBACK' );
                    return new \WP_REST_Response( [ 'success' => false, 'message' => sprintf( __( '%s has reached maximum capacity.', 'squash-club-booking' ), $c['title'] ) ], 400 );
                }

                if ( ! empty( $c['registration_deadline'] ) && current_time( 'Y-m-d' ) > $c['registration_deadline'] ) {
                    $wpdb->query( 'ROLLBACK' );
                    return new \WP_REST_Response( [ 'success' => false, 'message' => sprintf( __( 'The registration deadline for %s has passed.', 'squash-club-booking' ), $c['title'] ) ], 400 );
                }

                $total_price += floatval( $c['price'] );
            }

            // Duplicate submission prevention for the same student on primary camp
            $existing = $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}scb_camp_registrations
                 WHERE camp_id = %d AND parent_email = %s AND student_name = %s AND registration_status != 'cancelled'
                 LIMIT 1",
                $camp_id,
                $parent_email,
                $student_name
            ) );
            if ( $existing ) {
                $wpdb->query( 'ROLLBACK' );
                return new \WP_REST_Response( [ 'success' => false, 'message' => __( 'A registration for this student has already been submitted under this email address.', 'squash-club-booking' ) ], 400 );
            }

            // Unique reference: SCB-CMP-YYYYMMDD-XXXX.
            $date_tag = date( 'Ymd' );
            $rand_tag = strtoupper( wp_generate_password( 4, false ) );
            $reg_ref  = "SCB-CMP-{$date_tag}-{$rand_tag}";

            $auto_approve  = ! Settings::get( 'require_admin_approval', false );
            $reg_status    = $total_price > 0 ? 'pending' : ( $auto_approve ? 'confirmed' : 'pending' );
            $pay_status    = $total_price > 0 ? 'unpaid' : 'paid';
            $consents_json = is_array( $consents_input ) ? wp_json_encode( $consents_input ) : ( $consents_input ? wp_json_encode( [ $consents_input ] ) : '[]' );
            $selected_json = wp_json_encode( $selected_clinic_ids );
            $ip_address    = AuditLog::get_client_ip();

            $wpdb->insert(
                $wpdb->prefix . 'scb_camp_registrations',
                [
                    'registration_ref'        => $reg_ref,
                    'camp_id'                 => $camp_id,
                    'selected_clinics'        => $selected_json,
                    'customer_user_id'        => $current_user_id,
                    'student_name'            => $student_name,
                    'student_gender'          => $student_gender ?: null,
                    'student_dob'             => ! empty( $student_dob ) ? $student_dob : null,
                    'student_age'             => $student_age ?: null,
                    'address'                 => $address ?: null,
                    'city'                    => $city ?: null,
                    'state'                   => $state ?: null,
                    'zip'                     => $zip ?: null,
                    'skill_level'             => $skill_level,
                    'squash_experience'       => $squash_experience ?: null,
                    'parent_name'             => $parent_name,
                    'parent_email'            => $parent_email,
                    'parent_phone'            => $parent_phone,
                    'emergency_contact'       => $emergency_contact,
                    'insurance_carrier'       => $insurance_carrier ?: null,
                    'insurance_policy_number' => $insurance_policy_number ?: null,
                    'additional_notes'        => $notes,
                    'consents'                => $consents_json,
                    'signature_data'          => $signature_data,
                    'signature_date'          => $signature_date ?: current_time( 'Y-m-d' ),
                    'registration_status'     => $reg_status,
                    'payment_status'          => $pay_status,
                    'amount'                  => $total_price,
                    'ip_address'              => $ip_address,
                    'created_at'              => current_time( 'mysql' ),
                ],
                [
                    '%s', '%d', '%s', '%d', '%s', '%s', '%s', '%d', '%s', '%s',
                    '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s',
                    '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%s', '%s',
                ]
            );

            $reg_id = $wpdb->insert_id;

            // Synchronize registered counts for all selected clinics
            foreach ( $camps as $c ) {
                $new_count = (int) $wpdb->get_var( $wpdb->prepare(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}scb_camp_registrations WHERE (camp_id = %d OR selected_clinics LIKE %s) AND registration_status != 'cancelled'",
                    $c['id'],
                    '%' . $wpdb->esc_like( '"' . $c['id'] . '"' ) . '%'
                ) );
                $new_status = ( $new_count >= (int) $c['capacity'] ) ? 'full' : $c['registration_status'];
                $wpdb->update(
                    $wpdb->prefix . 'scb_camps',
                    [ 'registered_count' => $new_count, 'registration_status' => $new_status ],
                    [ 'id' => $c['id'] ],
                    [ '%d', '%s' ],
                    [ '%d' ]
                );
            }

            $wpdb->query( 'COMMIT' );

        } catch ( \Throwable $e ) {
            $wpdb->query( 'ROLLBACK' );
            error_log( 'SCB Camp Registration Exception: ' . $e->getMessage() );
            return new \WP_REST_Response( [
                'success' => false,
                'message' => __( 'A database error occurred while registering for the camp. Please try again.', 'squash-club-booking' ),
            ], 500 );
        }

        $new_reg = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}scb_camp_registrations WHERE id = %d", $reg_id ) );

        // 1. WooCommerce order creation if price > 0
        $checkout_url = '';
        if ( $total_price > 0 && PaymentManager::is_available() ) {
            $order_info   = PaymentManager::create_order_for_camp( $new_reg, $primary_camp );
            $checkout_url = $order_info['checkout_url'] ?? '';
        }

        $pdf_url  = '';
        $pdf_path = '';

        // Only generate PDF & send confirmation email immediately if the camp is free or payment gateway is unavailable.
        // For paid camps, the PDF is generated and emailed only AFTER payment is completed successfully in PaymentModule::on_order_paid.
        if ( empty( $checkout_url ) ) {
            $pdf_res  = CampPdfGenerator::generate( $reg_id );
            $pdf_url  = $pdf_res['url'] ?? '';
            $pdf_path = $pdf_res['file_path'] ?? '';

            NotificationModule::send_camp_confirmation( $new_reg, $primary_camp, $pdf_path );
        }

        AuditLog::log(
            'camp_registered',
            'camp_registration',
            $reg_id,
            [],
            [ 'ref' => $reg_ref, 'camp_id' => $camp_id, 'student' => $student_name, 'clinics' => $selected_clinic_ids ]
        );

        return new \WP_REST_Response( [
            'success'          => true,
            'registration_ref' => $reg_ref,
            'registration_id'  => $reg_id,
            'pdf_url'          => $pdf_url,
            'checkout_url'     => $checkout_url,
            'status'           => $reg_status,
            'amount'           => $total_price,
            'message'          => ! empty( $checkout_url )
                ? __( 'Registration details saved. Redirecting to checkout…', 'squash-club-booking' )
                : __( 'Summer clinic registration submitted successfully! Your completed registration form has been generated and emailed to you.', 'squash-club-booking' ),
        ] );
    }
}
