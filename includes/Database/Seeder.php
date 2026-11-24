<?php
namespace SquashClubBooking\Database;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Seeds initial demo/production data for coaches, slots, and camps.
 *
 * @package SquashClubBooking\Database
 */
class Seeder {

    /**
     * Seed initial records if tables are empty.
     */
    public static function seed_if_empty(): void {
        global $wpdb;

        // Avoid executing COUNT queries on every request once seeded.
        if ( get_option( 'scb_seeded', false ) || get_option( 'squash_club_seeded', false ) ) {
            return;
        }

        // Note: Do not auto-generate coaches on fresh install.
        // Coaches should be created manually via "Add New Coach" or generated via "Generate Dummy Data".

        // Note: Do not auto-generate clinic slots on fresh install.
        // Slots should be created by club administration via "Generate Weekly Slots" or "Add Clinic Slot".

        // Check if camps table is empty.
        $camp_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}scb_camps" );
        if ( $camp_count === 0 ) {
            self::seed_camps();
        }

        update_option( 'scb_seeded', 1 );
        update_option( 'squash_club_seeded', 1 );
    }

    /**
     * Seed 3 initial coach profiles with Saturday availability.
     *
     * @return array [ 'created' => int, 'skipped' => int ]
     */
    public static function seed_coaches(): array {
        global $wpdb;

        $coaches = [
            [
                'first_name'   => 'Marcus',
                'last_name'    => 'Sterling',
                'slug'         => 'marcus-sterling',
                'email'        => 'marcus.sterling@squashclub.example.com',
                'phone'        => '(555) 234-8901',
                'photo_url'    => set_url_scheme( SCB_PLUGIN_URL . 'assets/frontend/images/coaches/coach-1.jpg', 'https' ),
                'bio'          => 'Former PSA World Top 35 professional with over 14 years of international tournament experience. Marcus specializes in modern deceptive racket technique, high-paced length rallying, and tactical game plans for tournament contenders.',
                'specialties'  => 'Deceptive Drops, Volley Kills, Match Strategy, High-Paced Rallies',
                'lesson_types' => 'private,semi_private',
                'hourly_rate'  => 95.00,
                'semi_private_rate' => 55.00,
                'status'       => 'active',
                'display_order'=> 1,
            ],
            [
                'first_name'   => 'Elena',
                'last_name'    => 'Rostova',
                'slug'         => 'elena-rostova',
                'email'        => 'elena.rostova@squashclub.example.com',
                'phone'        => '(555) 345-6789',
                'photo_url'    => set_url_scheme( SCB_PLUGIN_URL . 'assets/frontend/images/coaches/coach-2.jpg', 'https' ),
                'bio'          => 'Certified Level 3 Elite Coach and former European national champion. Elena is renowned for her biomechanical approach to swing fundamentals, explosive footwork development, and junior elite training.',
                'specialties'  => 'Biomechanical Swing, Explosive Movement, Junior Development, Forehand Technique',
                'lesson_types' => 'private,semi_private',
                'hourly_rate'  => 90.00,
                'semi_private_rate' => 50.00,
                'status'       => 'active',
                'display_order'=> 2,
            ],
            [
                'first_name'   => 'Tariq',
                'last_name'    => 'Al-Mansoor',
                'slug'         => 'tariq-al-mansoor',
                'email'        => 'tariq.mansoor@squashclub.example.com',
                'phone'        => '(555) 456-7890',
                'photo_url'    => set_url_scheme( SCB_PLUGIN_URL . 'assets/frontend/images/coaches/coach-3.jpg', 'https' ),
                'bio'          => 'Egyptian style squash specialist focusing on wrist deception, devastating boast variations, and tight dying lengths. Tariq has developed multiple junior national team players.',
                'specialties'  => 'Egyptian Attack, Trick Boasts, Nick Hunting, Front Court Agility',
                'lesson_types' => 'private,semi_private',
                'hourly_rate'  => 85.00,
                'semi_private_rate' => 45.00,
                'status'       => 'active',
                'display_order'=> 3,
            ],
            [
                'first_name'   => 'Chloe',
                'last_name'    => 'Beaumont',
                'slug'         => 'chloe-beaumont',
                'email'        => 'chloe.beaumont@squashclub.example.com',
                'phone'        => '(555) 567-8901',
                'photo_url'    => set_url_scheme( SCB_PLUGIN_URL . 'assets/frontend/images/coaches/coach-4.jpg', 'https' ),
                'bio'          => 'Former British Junior Open champion and certified high-performance fitness conditioning specialist. Chloe focuses on dynamic court coverage, endurance rallies, wrist control, and mental resilience under pressure.',
                'specialties'  => 'Agility & Footwork, Cross-Court Volleys, Mental Toughness, Match Conditioning',
                'lesson_types' => 'private,semi_private',
                'hourly_rate'  => 80.00,
                'semi_private_rate' => 40.00,
                'status'       => 'active',
                'display_order'=> 4,
            ],
        ];

        $today = current_time( 'Y-m-d' );
        $created = 0;
        $skipped = 0;

        foreach ( $coaches as $c ) {
            // Check if coach with this slug or email already exists.
            $exists = $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}scb_coaches WHERE slug = %s OR email = %s LIMIT 1",
                $c['slug'],
                $c['email']
            ) );

            if ( $exists ) {
                $skipped++;
                continue;
            }

            $c['created_at'] = current_time( 'mysql' );
            $wpdb->insert(
                $wpdb->prefix . 'scb_coaches',
                $c
            );
            $coach_id = $wpdb->insert_id;

            if ( $coach_id ) {
                $created++;
                // Saturday availability: 09:00 - 17:00.
                $wpdb->insert(
                    $wpdb->prefix . 'scb_coach_availability',
                    [
                        'coach_id'       => $coach_id,
                        'effective_date' => $today,
                        'day_of_week'    => 6, // Saturday
                        'start_time'     => '09:00:00',
                        'end_time'       => '17:00:00',
                        'lesson_type'    => 'both',
                        'is_blocked'     => 0,
                        'notes'          => 'Standard Saturday Lessons',
                        'created_at'     => current_time( 'mysql' ),
                    ],
                    [ '%d', '%s', '%d', '%s', '%s', '%s', '%d', '%s', '%s' ]
                );
            }
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
        ];
    }

    /**
     * Seed summer camps demo data.
     *
     * @return array [ 'created' => int, 'skipped' => int ]
     */
    public static function seed_camps(): array {
        global $wpdb;

        $camps = [
            [
                'title'                 => 'Clinic 1 (June 9-11: Wed-Fri)',
                'slug'                  => 'clinic-1-june-9-11-2027',
                'description'           => '2027 LearnSquash Junior Summer Clinic Series — Clinic 1 at The Winsor School Squash Center (102 Pilgrim Rd., Boston MA). 3-day intensive squash clinic covering stroke mechanics, footwork patterns, agility drills, tactical game scenarios, and supervised match play.',
                'image_url'             => plugins_url( 'assets/frontend/images/camps/camp-1.jpg', SCB_PLUGIN_FILE ),
                'location'              => 'The Winsor School Squash Center (102 Pilgrim Rd., Boston MA)',
                'start_date'            => '2027-06-09',
                'end_date'              => '2027-06-11',
                'schedule_details'      => 'Wednesday to Friday, 10:00 AM – 3:00 PM',
                'min_age'               => 6,
                'max_age'               => 18,
                'price'                 => 499.00,
                'capacity'              => 20,
                'registered_count'      => 0,
                'registration_deadline' => '2027-06-02',
                'registration_status'   => 'open',
                'publication_status'    => 'published',
                'notes'                 => 'Limited to 20 players. Waiting list maintained once full. No refunds 7 days prior to clinic start.',
                'created_at'            => current_time( 'mysql' ),
            ],
            [
                'title'                 => 'Clinic 2 (June 15-17: Tue-Thurs)',
                'slug'                  => 'clinic-2-june-15-17-2027',
                'description'           => '2027 LearnSquash Junior Summer Clinic Series — Clinic 2 at The Winsor School Squash Center (102 Pilgrim Rd., Boston MA). 3-day intensive squash clinic covering racquet technique, length control, deceptive volleys, and competitive match simulations.',
                'image_url'             => plugins_url( 'assets/frontend/images/camps/camp-2.jpg', SCB_PLUGIN_FILE ),
                'location'              => 'The Winsor School Squash Center (102 Pilgrim Rd., Boston MA)',
                'start_date'            => '2027-06-15',
                'end_date'              => '2027-06-17',
                'schedule_details'      => 'Tuesday to Thursday, 10:00 AM – 3:00 PM',
                'min_age'               => 6,
                'max_age'               => 18,
                'price'                 => 499.00,
                'capacity'              => 20,
                'registered_count'      => 0,
                'registration_deadline' => '2027-06-08',
                'registration_status'   => 'open',
                'publication_status'    => 'published',
                'notes'                 => 'Limited to 20 players. Waiting list maintained once full. No refunds 7 days prior to clinic start.',
                'created_at'            => current_time( 'mysql' ),
            ],
            [
                'title'                 => 'Clinic 3 (June 22-24: Tue-Thurs)',
                'slug'                  => 'clinic-3-june-22-24-2027',
                'description'           => '2027 LearnSquash Junior Summer Clinic Series — Clinic 3 at The Winsor School Squash Center (102 Pilgrim Rd., Boston MA). 3-day high-performance squash clinic with video swing analysis, mental strategy, endurance conditioning, and situational rallies.',
                'image_url'             => plugins_url( 'assets/frontend/images/camps/camp-3.jpg', SCB_PLUGIN_FILE ),
                'location'              => 'The Winsor School Squash Center (102 Pilgrim Rd., Boston MA)',
                'start_date'            => '2027-06-22',
                'end_date'              => '2027-06-24',
                'schedule_details'      => 'Tuesday to Thursday, 10:00 AM – 3:00 PM',
                'min_age'               => 6,
                'max_age'               => 18,
                'price'                 => 499.00,
                'capacity'              => 20,
                'registered_count'      => 0,
                'registration_deadline' => '2027-06-15',
                'registration_status'   => 'open',
                'publication_status'    => 'published',
                'notes'                 => 'Limited to 20 players. Waiting list maintained once full. No refunds 7 days prior to clinic start.',
                'created_at'            => current_time( 'mysql' ),
            ],
            [
                'title'                 => 'Clinic 4 (Aug 10-12: Tue-Thurs)',
                'slug'                  => 'clinic-4-aug-10-12-2027',
                'description'           => '2027 LearnSquash Junior Summer Clinic Series — Clinic 4 at The Winsor School Squash Center (102 Pilgrim Rd., Boston MA). Late summer prep clinic focusing on tactical depth, cross-court pressure, drop shot precision, and physical conditioning.',
                'image_url'             => plugins_url( 'assets/frontend/images/camps/camp-4.jpg', SCB_PLUGIN_FILE ),
                'location'              => 'The Winsor School Squash Center (102 Pilgrim Rd., Boston MA)',
                'start_date'            => '2027-08-10',
                'end_date'              => '2027-08-12',
                'schedule_details'      => 'Tuesday to Thursday, 10:00 AM – 3:00 PM',
                'min_age'               => 6,
                'max_age'               => 18,
                'price'                 => 499.00,
                'capacity'              => 20,
                'registered_count'      => 0,
                'registration_deadline' => '2027-08-03',
                'registration_status'   => 'open',
                'publication_status'    => 'published',
                'notes'                 => 'Limited to 20 players. Waiting list maintained once full. No refunds 7 days prior to clinic start.',
                'created_at'            => current_time( 'mysql' ),
            ],
            [
                'title'                 => 'Clinic 5 (Aug 17-19: Tue-Thurs)',
                'slug'                  => 'clinic-5-aug-17-19-2027',
                'description'           => '2027 LearnSquash Junior Summer Clinic Series — Clinic 5 at The Winsor School Squash Center (102 Pilgrim Rd., Boston MA). Final pre-season intensive clinic designed to sharpen tournament readiness, stamina, footwork speed, and tactical decision-making.',
                'image_url'             => plugins_url( 'assets/frontend/images/camps/camp-5.jpg', SCB_PLUGIN_FILE ),
                'location'              => 'The Winsor School Squash Center (102 Pilgrim Rd., Boston MA)',
                'start_date'            => '2027-08-17',
                'end_date'              => '2027-08-19',
                'schedule_details'      => 'Tuesday to Thursday, 10:00 AM – 3:00 PM',
                'min_age'               => 6,
                'max_age'               => 18,
                'price'                 => 499.00,
                'capacity'              => 20,
                'registered_count'      => 0,
                'registration_deadline' => '2027-08-10',
                'registration_status'   => 'open',
                'publication_status'    => 'published',
                'notes'                 => 'Limited to 20 players. Waiting list maintained once full. No refunds 7 days prior to clinic start.',
                'created_at'            => current_time( 'mysql' ),
            ],
        ];

        $created = 0;
        $skipped = 0;

        foreach ( $camps as $camp ) {
            $exists = $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}scb_camps WHERE slug = %s",
                $camp['slug']
            ) );

            if ( $exists ) {
                $skipped++;
                continue;
            }

            $wpdb->insert(
                $wpdb->prefix . 'scb_camps',
                $camp,
                [ '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%f', '%d', '%d', '%s', '%s', '%s', '%s' ]
            );

            if ( $wpdb->insert_id ) {
                $created++;
            }
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
        ];
    }
}
