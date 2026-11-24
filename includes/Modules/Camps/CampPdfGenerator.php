<?php
namespace SquashClubBooking\Modules\Camps;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Generates dynamic PDF registration documents for 2027 LearnSquash Junior Summer Clinic Series.
 *
 * @package SquashClubBooking\Modules\Camps
 */
class CampPdfGenerator {

    /**
     * Generate registration PDF for a given camp registration ID.
     *
     * @param int $registration_id
     * @return array [ 'success' => bool, 'file_path' => string, 'url' => string, 'error' => string ]
     */
    public static function generate( int $registration_id ): array {
        global $wpdb;

        $reg = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}scb_camp_registrations WHERE id = %d",
            $registration_id
        ), ARRAY_A );

        if ( ! $reg ) {
            return [ 'success' => false, 'error' => 'Registration not found' ];
        }

        // Fetch all 2027 clinics to render selection checkboxes
        $all_clinics = $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}scb_camps ORDER BY start_date ASC",
            ARRAY_A
        );

        // Parse selected clinic IDs
        $selected_ids = [];
        if ( ! empty( $reg['selected_clinics'] ) ) {
            $decoded = json_decode( $reg['selected_clinics'], true );
            if ( is_array( $decoded ) ) {
                $selected_ids = array_map( 'absint', $decoded );
            }
        }
        if ( empty( $selected_ids ) && ! empty( $reg['camp_id'] ) ) {
            $selected_ids[] = absint( $reg['camp_id'] );
        }

        $html = self::build_html( $reg, $all_clinics, $selected_ids );

        try {
            $options = new Options();
            $options->set( 'isRemoteEnabled', true );
            $options->set( 'isHtml5ParserEnabled', true );
            $options->set( 'defaultFont', 'Helvetica' );

            $dompdf = new Dompdf( $options );
            $dompdf->loadHtml( $html, 'UTF-8' );
            $dompdf->setPaper( 'letter', 'portrait' );
            $dompdf->render();

            $upload_dir = wp_upload_dir();
            $dir_path   = trailingslashit( $upload_dir['basedir'] ) . 'scb-documents';
            $dir_url    = trailingslashit( $upload_dir['baseurl'] ) . 'scb-documents';

            if ( ! file_exists( $dir_path ) ) {
                wp_mkdir_p( $dir_path );
                // Add index.php and .htaccess for directory protection
                file_put_contents( $dir_path . '/index.php', '<?php // Silence is golden' );
            }

            $filename  = 'Registration_' . sanitize_file_name( $reg['registration_ref'] ) . '.pdf';
            $file_path = $dir_path . '/' . $filename;
            $file_url  = $dir_url . '/' . $filename;

            file_put_contents( $file_path, $dompdf->output() );

            // Update registration record with pdf_path
            $wpdb->update(
                $wpdb->prefix . 'scb_camp_registrations',
                [ 'pdf_path' => $file_path ],
                [ 'id' => $registration_id ],
                [ '%s' ],
                [ '%d' ]
            );

            return [
                'success'   => true,
                'file_path' => $file_path,
                'url'       => $file_url,
                'filename'  => $filename,
            ];

        } catch ( \Throwable $e ) {
            error_log( 'SCB CampPdfGenerator Error: ' . $e->getMessage() );
            return [ 'success' => false, 'error' => $e->getMessage() ];
        }
    }

    /**
     * Build the HTML markup for the registration PDF.
     *
     * @param array $reg
     * @param array $all_clinics
     * @param array $selected_ids
     * @return string
     */
    private static function build_html( array $reg, array $all_clinics, array $selected_ids ): string {
        $sig_img_html = '';
        if ( ! empty( $reg['signature_data'] ) ) {
            $sig_data = $reg['signature_data'];
            // Check if valid data URL
            if ( str_starts_with( $sig_data, 'data:image/' ) ) {
                $sig_img_html = '<img src="' . esc_attr( $sig_data ) . '" style="max-height: 38px; max-width: 200px; display: inline-block; vertical-align: middle; margin-bottom: -4px;" alt="Signature">';
            }
        }

        $sig_date = ! empty( $reg['signature_date'] ) ? date( 'm/d/Y', strtotime( $reg['signature_date'] ) ) : date( 'm/d/Y', strtotime( $reg['created_at'] ) );
        $reg_date = date( 'F j, Y', strtotime( $reg['created_at'] ) );

        $gender_str = ! empty( $reg['student_gender'] ) ? esc_html( ucfirst( $reg['student_gender'] ) ) : '—';
        $dob_str    = ! empty( $reg['student_dob'] ) ? date( 'm/d/Y', strtotime( $reg['student_dob'] ) ) : '—';
        $exp_str    = ! empty( $reg['squash_experience'] ) ? esc_html( $reg['squash_experience'] ) : ( ! empty( $reg['skill_level'] ) ? esc_html( ucfirst( $reg['skill_level'] ) ) : '—' );

        $total_amount = floatval( $reg['amount'] );
        $pay_status   = strtoupper( $reg['payment_status'] ?? 'UNPAID' );

        // Build clinic list rows
        $clinics_html = '';
        $matched_count = 0;
        foreach ( $all_clinics as $c ) {
            $is_selected = in_array( (int) $c['id'], $selected_ids, true );
            if ( $is_selected ) {
                $matched_count++;
            }
            $check_mark = $is_selected ? '&#9745;' : '&#9744;'; // Unicode checked/unchecked box
            $box_style  = $is_selected ? 'background-color: #ecfdf5; font-weight: bold; color: #065f46;' : 'color: #334155;';
            $badge      = $is_selected ? '<span style="display:inline-block; background:#10b981; color:#fff; font-size:9px; font-weight:bold; padding:2px 6px; border-radius:3px; margin-left:6px;">REGISTERED</span>' : '';

            $clinics_html .= '
            <tr style="' . $box_style . '">
                <td style="width: 32px; text-align: center; font-size: 14px; padding: 5px 4px; border-bottom: 1px solid #e2e8f0;">' . $check_mark . '</td>
                <td style="padding: 5px 8px; border-bottom: 1px solid #e2e8f0; font-size: 11px;">
                    ' . esc_html( $c['title'] ) . ' ' . $badge . '
                    <div style="font-size: 10px; color: #64748b; margin-top: 1px;">' . esc_html( $c['schedule_details'] ?? '' ) . '</div>
                </td>
                <td style="width: 100px; text-align: right; padding: 5px 8px; border-bottom: 1px solid #e2e8f0; font-size: 11px; font-weight: bold;">
                    $' . number_format( (float) $c['price'], 2 ) . '
                </td>
            </tr>';
        }

        $html = '<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>' . esc_html( $reg['registration_ref'] ) . ' - Summer Clinic Registration</title>
<style>
    @page {
        margin: 28px 34px 28px 34px;
    }
    body {
        font-family: Helvetica, Arial, sans-serif;
        font-size: 10.5px;
        color: #1e293b;
        line-height: 1.35;
        margin: 0;
        padding: 0;
    }
    .header-box {
        text-align: center;
        border-bottom: 2px solid #0f172a;
        padding-bottom: 8px;
        margin-bottom: 10px;
    }
    .header-box h1 {
        margin: 0 0 3px 0;
        font-size: 16px;
        color: #0f172a;
        font-weight: bold;
        letter-spacing: -0.01em;
    }
    .header-box h2 {
        margin: 0 0 3px 0;
        font-size: 12px;
        color: #0284c7;
        font-weight: 600;
    }
    .header-box h3 {
        margin: 0 0 4px 0;
        font-size: 13px;
        color: #0f172a;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .notice-box {
        background-color: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        padding: 6px 10px;
        font-size: 9.5px;
        color: #334155;
        line-height: 1.35;
        margin-bottom: 10px;
    }
    .badge-ref {
        float: right;
        font-size: 9px;
        font-weight: bold;
        color: #0f172a;
        background: #e2e8f0;
        padding: 2px 7px;
        border-radius: 3px;
    }
    .section-title {
        font-size: 11px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        background-color: #0f172a;
        color: #ffffff;
        padding: 3px 8px;
        margin: 9px 0 6px 0;
        border-radius: 3px;
    }
    table.data-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 6px;
    }
    table.data-table td {
        padding: 4px 6px;
        border: 1px solid #cbd5e1;
        font-size: 10px;
    }
    .label {
        font-weight: bold;
        color: #475569;
        background-color: #f1f5f9;
        width: 25%;
    }
    .val {
        color: #0f172a;
        width: 25%;
    }
    .legal-text {
        font-size: 9px;
        color: #334155;
        text-align: justify;
        line-height: 1.35;
        margin: 4px 0 6px 0;
    }
    .signature-row {
        margin: 5px 0 9px 0;
        padding: 4px 0;
        border-bottom: 1px dashed #cbd5e1;
    }
    .sig-line {
        display: inline-block;
        border-bottom: 1px solid #334155;
        min-width: 260px;
        height: 24px;
        vertical-align: bottom;
        padding-left: 10px;
    }
    .date-line {
        display: inline-block;
        border-bottom: 1px solid #334155;
        min-width: 110px;
        text-align: center;
        padding: 0 6px;
    }
    .page-break {
        page-break-before: always;
    }
    .summary-box {
        background-color: #f0fdf4;
        border: 1px solid #86efac;
        border-radius: 4px;
        padding: 6px 10px;
        margin-top: 6px;
        font-size: 10px;
    }
</style>
</head>
<body>

    <div class="header-box">
        <span class="badge-ref">Ref: ' . esc_html( $reg['registration_ref'] ) . '</span>
        <h1>2027 LearnSquash Junior Summer Clinic Series</h1>
        <h2>The Winsor School Squash Center (102 Pilgrim Rd., Boston MA)</h2>
        <h3>Registration Form</h3>
    </div>

    <div class="notice-box">
        <strong>Important Notice:</strong> Please make sure to fill out everything and sign at the end! Your registration will not be complete until we receive your payment. Please note that there are <strong>no refunds 7 days prior</strong> to the start of each clinic.
    </div>

    <div class="section-title">1. Player & Contact Information</div>
    <table class="data-table">
        <tr>
            <td class="label">Player\'s Name:</td>
            <td class="val"><strong>' . esc_html( $reg['student_name'] ) . '</strong></td>
            <td class="label">Gender:</td>
            <td class="val">' . $gender_str . '</td>
        </tr>
        <tr>
            <td class="label">Address:</td>
            <td class="val" colspan="3">' . esc_html( $reg['address'] ?: '—' ) . '</td>
        </tr>
        <tr>
            <td class="label">City / State / Zip:</td>
            <td class="val">' . esc_html( ( $reg['city'] ?: '' ) . ( $reg['state'] ? ', ' . $reg['state'] : '' ) . ( $reg['zip'] ? ' ' . $reg['zip'] : '' ) ?: '—' ) . '</td>
            <td class="label">Date of Birth / Age:</td>
            <td class="val">' . $dob_str . ( $reg['student_age'] ? ' (Age: ' . $reg['student_age'] . ')' : '' ) . '</td>
        </tr>
        <tr>
            <td class="label">Parent / Guardian:</td>
            <td class="val">' . esc_html( $reg['parent_name'] ) . '</td>
            <td class="label">Contact Phone:</td>
            <td class="val">' . esc_html( $reg['parent_phone'] ?: '—' ) . '</td>
        </tr>
        <tr>
            <td class="label">Parent Email:</td>
            <td class="val">' . esc_html( $reg['parent_email'] ) . '</td>
            <td class="label">Squash Experience:</td>
            <td class="val">' . $exp_str . '</td>
        </tr>
    </table>

    <div class="section-title">2. Clinic Selection — The Winsor School Squash Center (102 Pilgrim Rd., Boston MA)</div>
    <table class="data-table" style="margin-bottom: 4px;">
        <thead>
            <tr style="background:#f1f5f9; color:#475569; font-size:9.5px;">
                <th style="padding:4px; text-align:center;">Select</th>
                <th style="padding:4px; text-align:left;">Clinic Session & Dates</th>
                <th style="padding:4px; text-align:right;">Fee</th>
            </tr>
        </thead>
        <tbody>
            ' . $clinics_html . '
        </tbody>
    </table>

    <div style="font-size: 8.5px; color: #64748b; margin-bottom: 6px;">
        * Note: We limit participation to 20 players in each session. We keep a waiting list above that and send notification as soon as a spot becomes available.
    </div>

    <div class="summary-box">
        <table style="width:100%; border:none;">
            <tr>
                <td style="border:none; font-size:10px;"><strong>Selected Sessions:</strong> ' . $matched_count . ' clinic(s)</td>
                <td style="border:none; text-align:right; font-size:11px;">
                    <strong>Total Fee: $' . number_format( $total_amount, 2 ) . '</strong>
                    <span style="display:inline-block; margin-left:8px; padding:2px 8px; border-radius:3px; background:' . ( $pay_status === 'PAID' ? '#dcfce7; color:#15803d;' : '#fef3c7; color:#b45309;' ) . ' font-weight:bold; font-size:9px;">
                        ' . $pay_status . '
                    </span>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title" style="margin-top: 10px;">3. Medical Form & Parent / Guardian Acknowledgement</div>
    <table class="data-table">
        <tr>
            <td class="label">Emergency Contact:</td>
            <td class="val" colspan="3">' . esc_html( $reg['emergency_contact'] ?: '—' ) . '</td>
        </tr>
        <tr>
            <td class="label">Insurance Carrier & Policy #:</td>
            <td class="val" colspan="3"><strong>' . esc_html( ( $reg['insurance_carrier'] ?: '' ) . ( $reg['insurance_policy_number'] ? ' — Policy: ' . $reg['insurance_policy_number'] : '' ) ?: '—' ) . '</strong></td>
        </tr>
        ' . ( ! empty( $reg['additional_notes'] ) ? '<tr><td class="label">Medical / Allergy Notes:</td><td class="val" colspan="3">' . esc_html( $reg['additional_notes'] ) . '</td></tr>' : '' ) . '
    </table>

    <div class="legal-text">
        <strong>Parent\'s / Guardian Acknowledgement:</strong> I verify that my child has been checked by a licensed physician prior to coming to the LearnSquash junior summer clinic and is physically able to participate fully. I understand the inherent risks involved and I do hereby assume all risks included in my son’s/daughter’s participation in such activities. I assume all risks resulting from the participation in the Winsor School and the squash clinic and will hold harmless the LearnSquash junior summer clinic and its employees of any and all liability, actions, cause of actions, claims and demands of every kind and nature whatsoever which may arise in connection with or resulting from participation in any of its activities.
    </div>
    <div class="signature-row">
        <span>Signed: <span class="sig-line">' . ( $sig_img_html ?: '<span style="font-family:cursive, italic; font-size:13px; color:#0f172a;">' . esc_html( $reg['parent_name'] ) . '</span>' ) . '</span></span>
        <span style="float: right;">Date: <span class="date-line"><strong>' . $sig_date . '</strong></span></span>
    </div>

    <div class="legal-text">
        <strong>Release of liability:</strong> I hereby release, relieve, and forever discharge and agree to indemnify and hold harmless the LearnSquash Junior Summer Clinic series at the Winsor School, their servants, agents, and employees from any claims and demands of any and every kind and character for injury to my person or damage to property as a result of my participation in the Squash Summer series held in the summer of 2027.
    </div>
    <div class="signature-row">
        <span>Signed: <span class="sig-line">' . ( $sig_img_html ?: '<span style="font-family:cursive, italic; font-size:13px; color:#0f172a;">' . esc_html( $reg['parent_name'] ) . '</span>' ) . '</span></span>
        <span style="float: right;">Date: <span class="date-line"><strong>' . $sig_date . '</strong></span></span>
    </div>

    <div class="section-title">4. Photo / Video Release</div>
    <div class="legal-text">
        I hereby grant permission to LearnSquash to use photographs and/or video of my child taken during the LearnSquash summer clinics at the Winsor School and at LCC at SquashBusters in publications, news releases, online, and/or in other communications related to LearnSquash programs.
    </div>
    <div class="signature-row">
        <span>Signed: <span class="sig-line">' . ( $sig_img_html ?: '<span style="font-family:cursive, italic; font-size:13px; color:#0f172a;">' . esc_html( $reg['parent_name'] ) . '</span>' ) . '</span></span>
        <span style="float: right;">Date: <span class="date-line"><strong>' . $sig_date . '</strong></span></span>
    </div>

    <div class="section-title">5. Payment Options & Information</div>
    <table style="width:100%; border: 1px solid #cbd5e1; border-radius: 4px; padding: 6px 10px; background:#f8fafc; font-size: 9.5px;">
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <strong>Electronic Direct Payment:</strong><br>
                &bull; <strong>Venmo:</strong> User ID: <code>LearnSquash</code><br>
                &bull; <strong>Zelle:</strong> ID: <code>info@learnsquash.com</code>
            </td>
            <td style="width: 50%; vertical-align: top;">
                <strong>Online Card Checkout:</strong><br>
                Status: <strong>' . $pay_status . '</strong> ' . ( ! empty( $reg['wc_order_id'] ) ? '(WooCommerce Order #' . $reg['wc_order_id'] . ')' : '' ) . '<br>
                Registered on: ' . $reg_date . '
            </td>
        </tr>
    </table>

</body>
</html>';

        return $html;
    }
}
