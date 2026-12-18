<?php
/**
 * Plugin Name: BPU Headless Connector
 * Plugin URI: https://blackprofessionals.uk
 * Description: Custom Headless API connector for Black Professionals United (BPU). Provides Cross-Subdomain SSO verification, SSO Token Relay for PAIRED, headless Job Board Click Tracking, headless Tutor LMS progress triggers, Gemini AI CV parsing, CV Clinic manual reviews dashboard, Mentor Directory endpoints, and Mentorship Booking system.
 * Version: 2.20.0
 * Author: Antigravity AI & BPU Tech Team
 * Author URI: https://blackprofessionals.uk
 * License: GPL2
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

class BPU_Headless_Connector {

    private $namespace = 'bpu/v1';

    /**
     * Allowed redirect origins for SSO handoff.
     */
    private $allowed_sso_origins = array(
        'https://web.blackprofessionals.uk',
        'https://pairedbybpu.uk',
        'https://www.pairedbybpu.uk',
    );

    public function __construct() {
        // Register custom post types (CV Reviews + Mentorship Bookings)
        add_action( 'init', array( $this, 'register_cv_review_post_type' ) );
        add_action( 'init', array( $this, 'register_mentorship_booking_post_type' ) );
        add_action( 'init', array( $this, 'register_paired_session_post_type' ) );
        add_action( 'init', array( $this, 'register_mentor_experience_post_type' ) );
        add_action( 'init', array( $this, 'register_mentor_education_post_type' ) );
        add_action( 'init', array( $this, 'register_mentor_review_post_type' ) );
        add_action( 'init', array( $this, 'register_paired_message_post_type' ) );
        add_action( 'init', array( $this, 'register_paired_notification_post_type' ) );
        add_action( 'init', array( $this, 'register_paired_referral_post_type' ) );
        add_action( 'init', array( $this, 'register_bpu_coupon_post_type' ) );
        add_action( 'init', array( $this, 'register_network_post_post_type' ) );
        add_action( 'init', array( $this, 'register_bpu_support_ticket_post_type' ) );
        add_action( 'init', array( $this, 'register_bpu_service_request_post_type' ) );
        add_action( 'init', array( $this, 'register_bpu_ticket_statuses' ) );

        // Register bpu_pro role
        add_action( 'init', array( $this, 'register_pro_role' ) );

        // Register mentor role
        add_action( 'init', array( $this, 'register_mentor_role' ) );

        // Register admin team roles (editor, moderator)
        add_action( 'init', array( $this, 'register_admin_team_roles' ) );

        // SSO token relay handoff (runs on every page load, checks for handoff query param)
        add_action( 'init', array( $this, 'handle_sso_handoff' ) );

        // Register API routes
        add_action( 'rest_api_init', array( $this, 'register_api_routes' ) );

        // CORS headers for REST API responses
        add_filter( 'rest_pre_serve_request', array( $this, 'add_cors_headers' ), 10, 4 );

        // CORS and Cookie domain reminders in Admin Panel
        add_action( 'admin_notices', array( $this, 'display_cookie_domain_check' ) );

        // Hook when manual CV review is published to trigger alerts
        add_action( 'publish_cv_clinic_review', array( $this, 'notify_candidate_of_cv_review' ), 10, 2 );

        // Notify pro members when a new job is published
        add_action( 'publish_job_listing', array( $this, 'notify_matched_members_of_new_job' ), 10, 2 );

        // Notify matched mentees when a user is promoted to the mentor role
        add_action( 'set_user_role', array( $this, 'notify_matched_mentees_of_new_mentor' ), 10, 3 );

        // Weekly job digest (WP Cron)
        add_filter( 'cron_schedules', array( $this, 'add_weekly_cron_schedule' ) );
        add_action( 'bpu_weekly_job_digest', array( $this, 'send_weekly_job_digests' ) );

        // Daily birthday reminders (WP Cron)
        add_action( 'bpu_daily_birthday_check', array( $this, 'send_birthday_reminders' ) );

        // Sync bpu_pro role with WooCommerce Subscription status
        add_action( 'woocommerce_subscription_status_active',     array( $this, 'on_subscription_activated' ) );
        add_action( 'woocommerce_subscription_status_cancelled',  array( $this, 'on_subscription_deactivated' ) );
        add_action( 'woocommerce_subscription_status_expired',    array( $this, 'on_subscription_deactivated' ) );
        add_action( 'woocommerce_subscription_status_on-hold',    array( $this, 'on_subscription_deactivated' ) );

        // Sync WooCommerce billing name → WP first_name / last_name
        add_action( 'woocommerce_created_customer',           array( $this, 'sync_woo_customer_name' ), 10, 3 );
        add_action( 'woocommerce_checkout_order_processed',   array( $this, 'sync_order_customer_name' ), 10, 3 );

        // One-time backfill: populate first_name/last_name from display_name for
        // existing accounts that were created without those meta fields.
        add_action( 'admin_init', array( $this, 'backfill_missing_names_once' ) );

        // Job platform CPTs and roles
        add_action( 'init', array( $this, 'register_job_post_type' ) );
        add_action( 'init', array( $this, 'register_job_application_post_type' ) );
        add_action( 'init', array( $this, 'register_employer_role' ) );
        add_action( 'init', array( $this, 'register_employer_taxonomy' ) );
        add_action( 'add_meta_boxes', array( $this, 'register_job_meta_boxes' ) );
        add_action( 'save_post_bpu_job', array( $this, 'save_job_meta_boxes' ), 10, 2 );
        add_action( 'admin_menu', array( $this, 'register_bpu_settings_admin_page' ) );
        add_action( 'admin_menu', array( $this, 'register_employer_link_admin_page' ) );
        add_action( 'admin_menu', array( $this, 'register_job_reports_admin_page' ) );
        add_action( 'admin_menu', array( $this, 'register_spam_cleanup_admin_page' ) );
        add_action( 'admin_menu', array( $this, 'register_import_members_admin_page' ) );
        add_action( 'admin_post_bpu_save_settings', array( $this, 'handle_bpu_save_settings' ) );
        add_filter( 'manage_bpu_job_posts_columns',       array( $this, 'job_list_columns' ) );
        add_action( 'manage_bpu_job_posts_custom_column', array( $this, 'job_list_column_content' ), 10, 2 );
        add_action( 'wp_ajax_bpu_reports_export_csv', array( $this, 'ajax_reports_export_csv' ) );
        add_action( 'wp_ajax_bpu_delete_spam_users', array( $this, 'ajax_delete_spam_users' ) );
        add_action( 'wp_ajax_bpu_employer_search_users', array( $this, 'ajax_employer_search_users' ) );
        add_action( 'wp_ajax_bpu_employer_link_user',   array( $this, 'ajax_employer_link_user' ) );
        add_action( 'wp_ajax_bpu_employer_unlink_user', array( $this, 'ajax_employer_unlink_user' ) );
        add_action( 'wp_ajax_bpu_import_members_upload',  array( $this, 'ajax_import_members_upload' ) );
        add_action( 'wp_ajax_bpu_import_members_process', array( $this, 'ajax_import_members_process' ) );
        add_action( 'wp_ajax_bpu_import_members_cleanup', array( $this, 'ajax_import_members_cleanup' ) );

        // Job preview button on edit screen
        add_filter( 'preview_post_link',      array( $this, 'bpu_job_preview_link' ), 10, 2 );
        add_filter( 'post_row_actions',       array( $this, 'bpu_job_row_view_link' ), 10, 2 );
        add_action( 'post_submitbox_misc_actions', array( $this, 'bpu_job_preview_button' ) );

        // Employer taxonomy — logo + profile fields on Add / Edit screens
        add_action( 'bpu_employer_add_form_fields',  array( $this, 'employer_term_add_fields' ) );
        add_action( 'bpu_employer_edit_form_fields', array( $this, 'employer_term_edit_fields' ), 10, 2 );
        add_action( 'created_bpu_employer',          array( $this, 'employer_term_save_fields' ) );
        add_action( 'edited_bpu_employer',           array( $this, 'employer_term_save_fields' ) );
        add_action( 'admin_enqueue_scripts',         array( $this, 'employer_term_enqueue_media' ) );

        // Newsletter management & sender (SendGrid)
        add_action( 'init', array( $this, 'maybe_create_newsletter_tables' ) );
        add_action( 'bpu_send_newsletter_campaign', array( $this, 'process_newsletter_campaign_send' ) );
    }

    /**
     * Register Custom Post Type for Manual CV Reviews
     */
    public function register_network_post_post_type() {
        register_post_type( 'bpu_network_post', array(
            'labels'             => array(
                'name'          => 'Network Posts',
                'singular_name' => 'Network Post',
                'menu_name'     => 'Network Feed',
            ),
            'public'             => false,
            'publicly_queryable' => false,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => false,
            'capability_type'    => 'post',
            'has_archive'        => false,
            'hierarchical'       => false,
            'menu_position'      => 30,
            'menu_icon'          => 'dashicons-networking',
            'supports'           => array( 'title', 'editor', 'author', 'custom-fields' ),
        ) );
    }

    public function register_cv_review_post_type() {
        $labels = array(
            'name'               => _x( 'CV Reviews', 'post type general name', 'bpu' ),
            'singular_name'      => _x( 'CV Review', 'post type singular name', 'bpu' ),
            'menu_name'          => _x( 'CV Clinic Reviews', 'admin menu', 'bpu' ),
            'add_new'            => _x( 'Add New Review', 'review', 'bpu' ),
            'add_new_item'       => __( 'Add New CV Critique Review', 'bpu' ),
            'edit_item'          => __( 'Edit CV Review', 'bpu' ),
            'new_item'           => __( 'New CV Review', 'bpu' ),
            'all_items'          => __( 'All Reviews', 'bpu' ),
            'view_item'          => __( 'View Review', 'bpu' ),
            'search_items'       => __( 'Search Reviews', 'bpu' ),
            'not_found'          => __( 'No reviews found', 'bpu' ),
            'not_found_in_trash' => __( 'No reviews found in Trash', 'bpu' ),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false, // Internal backend only
            'publicly_queryable' => false,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => array( 'slug' => 'cv-clinic-review' ),
            'capability_type'    => 'post',
            'has_archive'        => false,
            'hierarchical'       => false,
            'menu_position'      => 28,
            'menu_icon'          => 'dashicons-welcome-learn-more',
            'supports'           => array( 'title', 'editor', 'custom-fields' ),
        );

        register_post_type( 'cv_clinic_review', $args );
    }

    /**
     * Register Custom Post Type for Mentorship Bookings
     */
    public function register_mentorship_booking_post_type() {
        $labels = array(
            'name'               => _x( 'Mentorship Bookings', 'post type general name', 'bpu' ),
            'singular_name'      => _x( 'Mentorship Booking', 'post type singular name', 'bpu' ),
            'menu_name'          => _x( 'Mentorship Bookings', 'admin menu', 'bpu' ),
            'add_new'            => _x( 'Add New Booking', 'booking', 'bpu' ),
            'add_new_item'       => __( 'Add New Mentorship Booking', 'bpu' ),
            'edit_item'          => __( 'Edit Booking', 'bpu' ),
            'new_item'           => __( 'New Booking', 'bpu' ),
            'all_items'          => __( 'All Bookings', 'bpu' ),
            'view_item'          => __( 'View Booking', 'bpu' ),
            'search_items'       => __( 'Search Bookings', 'bpu' ),
            'not_found'          => __( 'No bookings found', 'bpu' ),
            'not_found_in_trash' => __( 'No bookings found in Trash', 'bpu' ),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'publicly_queryable' => false,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => array( 'slug' => 'mentorship-booking' ),
            'capability_type'    => 'post',
            'has_archive'        => false,
            'hierarchical'       => false,
            'menu_position'      => 29,
            'menu_icon'          => 'dashicons-calendar-alt',
            'supports'           => array( 'title', 'custom-fields' ),
        );

        register_post_type( 'mentorship_booking', $args );
    }

    // ── Support Tickets CPT ────────────────────────────────────────────────────

    public function register_bpu_support_ticket_post_type() {
        register_post_type( 'bpu_support_ticket', array(
            'labels' => array(
                'name'               => _x( 'Support Tickets', 'post type general name', 'bpu' ),
                'singular_name'      => _x( 'Support Ticket', 'post type singular name', 'bpu' ),
                'menu_name'          => _x( 'Support Tickets', 'admin menu', 'bpu' ),
                'add_new_item'       => __( 'Add New Ticket', 'bpu' ),
                'edit_item'          => __( 'Edit Ticket', 'bpu' ),
                'all_items'          => __( 'All Tickets', 'bpu' ),
                'not_found'          => __( 'No tickets found', 'bpu' ),
                'not_found_in_trash' => __( 'No tickets found in Trash', 'bpu' ),
            ),
            'public'              => false,
            'publicly_queryable'  => false,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'query_var'           => true,
            'capability_type'     => 'post',
            'has_archive'         => false,
            'hierarchical'        => false,
            'menu_position'       => 27,
            'menu_icon'           => 'dashicons-sos',
            'supports'            => array( 'title', 'editor', 'custom-fields', 'comments' ),
            'rewrite'             => false,
        ) );
    }

    public function register_bpu_ticket_statuses() {
        foreach ( array(
            'ticket_open'     => array( 'Open',        'Open',        'Open ticket' ),
            'ticket_progress' => array( 'In Progress', 'In Progress', 'In progress ticket' ),
            'ticket_resolved' => array( 'Resolved',    'Resolved',    'Resolved ticket' ),
            'ticket_closed'   => array( 'Closed',      'Closed',      'Closed ticket' ),
        ) as $status => $labels ) {
            register_post_status( $status, array(
                'label'                     => $labels[0],
                'public'                    => false,
                'internal'                  => true,
                'show_in_admin_all_list'    => true,
                'show_in_admin_status_list' => true,
                'label_count'               => _n_noop( $labels[1] . ' <span class="count">(%s)</span>', $labels[2] . ' <span class="count">(%s)</span>' ),
            ) );
        }
    }

    // ── Service Requests CPT (interview prep, work placement, ambassadorship) ──

    public function register_bpu_service_request_post_type() {
        register_post_type( 'bpu_service_request', array(
            'labels' => array(
                'name'               => _x( 'Service Requests', 'post type general name', 'bpu' ),
                'singular_name'      => _x( 'Service Request', 'post type singular name', 'bpu' ),
                'menu_name'          => _x( 'Service Requests', 'admin menu', 'bpu' ),
                'add_new_item'       => __( 'Add New Request', 'bpu' ),
                'edit_item'          => __( 'Edit Request', 'bpu' ),
                'all_items'          => __( 'All Requests', 'bpu' ),
                'not_found'          => __( 'No requests found', 'bpu' ),
                'not_found_in_trash' => __( 'No requests found in Trash', 'bpu' ),
            ),
            'public'              => false,
            'publicly_queryable'  => false,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'query_var'           => true,
            'capability_type'     => 'post',
            'has_archive'         => false,
            'hierarchical'        => false,
            'menu_position'       => 28,
            'menu_icon'           => 'dashicons-forms',
            'supports'            => array( 'title', 'editor', 'custom-fields' ),
            'rewrite'             => false,
        ) );
    }

    public function register_paired_session_post_type() {
        register_post_type( 'paired_session', array(
            'labels'              => array(
                'name'          => _x( 'Mentor Sessions', 'post type general name', 'bpu' ),
                'singular_name' => _x( 'Mentor Session', 'post type singular name', 'bpu' ),
                'menu_name'     => _x( 'Mentor Sessions', 'admin menu', 'bpu' ),
            ),
            'public'              => false,
            'publicly_queryable'  => false,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'query_var'           => true,
            'rewrite'             => array( 'slug' => 'paired-session' ),
            'capability_type'     => 'post',
            'has_archive'         => false,
            'hierarchical'        => false,
            'menu_position'       => 30,
            'menu_icon'           => 'dashicons-welcome-learn-more',
            'supports'            => array( 'title', 'custom-fields' ),
        ) );
    }

    public function register_mentor_experience_post_type() {
        register_post_type( 'mentor_experience', array(
            'labels'              => array(
                'name'          => _x( 'Mentor Experiences', 'post type general name', 'bpu' ),
                'singular_name' => _x( 'Mentor Experience', 'post type singular name', 'bpu' ),
            ),
            'public'              => false,
            'publicly_queryable'  => false,
            'show_ui'             => false,
            'capability_type'     => 'post',
            'has_archive'         => false,
            'hierarchical'        => false,
            'supports'            => array( 'title', 'custom-fields' ),
        ) );
    }

    public function register_mentor_education_post_type() {
        register_post_type( 'mentor_education', array(
            'labels'              => array(
                'name'          => _x( 'Mentor Education', 'post type general name', 'bpu' ),
                'singular_name' => _x( 'Mentor Education Entry', 'post type singular name', 'bpu' ),
            ),
            'public'              => false,
            'publicly_queryable'  => false,
            'show_ui'             => false,
            'capability_type'     => 'post',
            'has_archive'         => false,
            'hierarchical'        => false,
            'supports'            => array( 'title', 'custom-fields' ),
        ) );
    }

    public function register_mentor_review_post_type() {
        register_post_type( 'mentor_review', array(
            'labels'              => array(
                'name'          => _x( 'Mentor Reviews', 'post type general name', 'bpu' ),
                'singular_name' => _x( 'Mentor Review', 'post type singular name', 'bpu' ),
            ),
            'public'              => false,
            'publicly_queryable'  => false,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'capability_type'     => 'post',
            'has_archive'         => false,
            'hierarchical'        => false,
            'menu_position'       => 31,
            'menu_icon'           => 'dashicons-star-filled',
            'supports'            => array( 'title', 'custom-fields' ),
        ) );
    }

    public function register_paired_message_post_type() {
        register_post_type( 'paired_message', array(
            'labels'              => array(
                'name'          => _x( 'Messages', 'post type general name', 'bpu' ),
                'singular_name' => _x( 'Message', 'post type singular name', 'bpu' ),
            ),
            'public'              => false,
            'publicly_queryable'  => false,
            'show_ui'             => false,
            'capability_type'     => 'post',
            'has_archive'         => false,
            'hierarchical'        => false,
            'supports'            => array( 'title', 'custom-fields' ),
        ) );
    }

    public function register_paired_notification_post_type() {
        register_post_type( 'paired_notification', array(
            'labels'              => array(
                'name'          => _x( 'Notifications', 'post type general name', 'bpu' ),
                'singular_name' => _x( 'Notification', 'post type singular name', 'bpu' ),
            ),
            'public'              => false,
            'publicly_queryable'  => false,
            'show_ui'             => false,
            'capability_type'     => 'post',
            'has_archive'         => false,
            'hierarchical'        => false,
            'supports'            => array( 'title', 'custom-fields' ),
        ) );
    }

    public function register_paired_referral_post_type() {
        register_post_type( 'paired_referral', array(
            'labels'              => array(
                'name'          => _x( 'Referrals', 'post type general name', 'bpu' ),
                'singular_name' => _x( 'Referral', 'post type singular name', 'bpu' ),
            ),
            'public'              => false,
            'publicly_queryable'  => false,
            'show_ui'             => false,
            'capability_type'     => 'post',
            'has_archive'         => false,
            'hierarchical'        => false,
            'supports'            => array( 'title', 'custom-fields' ),
        ) );
    }

    public function register_bpu_coupon_post_type() {
        register_post_type( 'bpu_coupon', array(
            'labels'              => array(
                'name'          => _x( 'Coupons', 'post type general name', 'bpu' ),
                'singular_name' => _x( 'Coupon', 'post type singular name', 'bpu' ),
            ),
            'public'              => false,
            'publicly_queryable'  => false,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'capability_type'     => 'post',
            'has_archive'         => false,
            'hierarchical'        => false,
            'menu_position'       => 30,
            'menu_icon'           => 'dashicons-tag',
            'supports'            => array( 'title', 'custom-fields' ),
        ) );
    }

    /**
     * Register the bpu_pro role (idempotent).
     */
    public function register_pro_role() {
        if ( ! get_role( 'bpu_pro' ) ) {
            add_role( 'bpu_pro', __( 'BPU Pro Member', 'bpu' ), array( 'read' => true ) );
        }
    }

    /**
     * Register the mentor role (idempotent).
     */
    public function register_mentor_role() {
        if ( ! get_role( 'mentor' ) ) {
            add_role( 'mentor', __( 'Mentor', 'bpu' ), array( 'read' => true ) );
        }
    }

    /**
     * Register admin team roles with granular capabilities.
     */
    public function register_admin_team_roles() {
        if ( ! get_role( 'bpu_editor' ) ) {
            add_role( 'bpu_editor', __( 'BPU Editor', 'bpu' ), array(
                'read'                    => true,
                'bpu_view_dashboard'      => true,
                'bpu_manage_jobs'         => true,
                'bpu_manage_applications' => true,
                'bpu_view_reports'        => true,
            ) );
        }
        if ( ! get_role( 'bpu_moderator' ) ) {
            add_role( 'bpu_moderator', __( 'BPU Moderator', 'bpu' ), array(
                'read'                    => true,
                'bpu_view_dashboard'      => true,
                'bpu_manage_applications' => true,
            ) );
        }
        $admin = get_role( 'administrator' );
        if ( $admin ) {
            $admin->add_cap( 'bpu_view_dashboard' );
            $admin->add_cap( 'bpu_manage_jobs' );
            $admin->add_cap( 'bpu_manage_applications' );
            $admin->add_cap( 'bpu_manage_team' );
            $admin->add_cap( 'bpu_view_reports' );
        }
    }

    /**
     * Check if JWT user has a specific BPU capability.
     */
    public function check_bpu_capability( WP_REST_Request $request, string $capability ): bool {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return false;
        }
        $user = get_userdata( intval( $payload['user_id'] ) );
        return $user && $user->has_cap( $capability );
    }

    /**
     * True if the user is a BPU job manager — someone who publishes and
     * moderates jobs directly rather than submitting them for review.
     *
     * Gated on `bpu_manage_jobs`, the same capability every /admin/jobs route
     * checks. The job authoring endpoints previously tested for the literal
     * `administrator` role instead, which locked out the BPU Editor role: it
     * carries bpu_manage_jobs and reaches the admin job manager UI, but was
     * treated as an outside submitter. The administrator fallback is belt and
     * braces for sites where the capability was stripped from that role.
     */
    private function user_can_manage_jobs( $user ): bool {
        if ( ! $user instanceof WP_User ) {
            return false;
        }
        return $user->has_cap( 'bpu_manage_jobs' )
            || in_array( 'administrator', (array) $user->roles, true );
    }

    /**
     * True if the user may read and action job applications for any job.
     *
     * Gated on `bpu_manage_applications`, the same capability the
     * /admin/applications routes check — so this grants nothing new: BPU
     * Editors and Moderators already read every application through those
     * routes, and were only being turned away from the per-job view.
     */
    private function user_can_manage_applications( $user ): bool {
        if ( ! $user instanceof WP_User ) {
            return false;
        }
        return $user->has_cap( 'bpu_manage_applications' )
            || in_array( 'administrator', (array) $user->roles, true );
    }

    /**
     * Returns true if user_id is a Pro member.
     * Checks (in order): administrator role, bpu_pro role, active WooCommerce Subscription.
     */
    private function is_pro_member( int $user_id ): bool {
        $user = get_userdata( $user_id );
        if ( ! $user ) {
            return false;
        }
        $roles = (array) $user->roles;
        if ( in_array( 'administrator', $roles, true ) ) {
            return true;
        }
        if ( in_array( 'bpu_pro', $roles, true ) ) {
            return true;
        }
        // Check WooCommerce Subscriptions if available
        if ( function_exists( 'wcs_user_has_subscription' ) ) {
            return (bool) wcs_user_has_subscription( $user_id, '', 'active' );
        }
        return false;
    }

    /** Auto-assign bpu_pro role when a WooCommerce Subscription becomes active. */
    // ── Name sync helpers ─────────────────────────────────────────────────────

    /**
     * WooCommerce creates a new customer account at checkout — copy the billing
     * name into WP first_name / last_name if they are not already set.
     */
    public function sync_woo_customer_name( $customer_id, $new_customer_data, $password_generated ) {
        $first = sanitize_text_field( $new_customer_data['first_name'] ?? '' );
        $last  = sanitize_text_field( $new_customer_data['last_name']  ?? '' );
        if ( $first || $last ) {
            $this->maybe_set_wp_name( $customer_id, $first, $last );
        }
    }

    /**
     * When an order is placed, ensure the billing name makes it into the WP
     * user record — catches existing customers who had no name on their account.
     */
    public function sync_order_customer_name( $order_id, $posted_data, $order ) {
        if ( ! is_a( $order, 'WC_Order' ) ) {
            return;
        }
        $user_id = $order->get_user_id();
        if ( ! $user_id ) {
            return;
        }
        $first = sanitize_text_field( $order->get_billing_first_name() );
        $last  = sanitize_text_field( $order->get_billing_last_name() );
        if ( $first || $last ) {
            $this->maybe_set_wp_name( $user_id, $first, $last );
        }
    }

    /**
     * Set first_name / last_name on a WP user only when both are currently empty,
     * to avoid overwriting names the user has already set through the BPU profile.
     */
    private function maybe_set_wp_name( $user_id, $first, $last ) {
        if ( get_user_meta( $user_id, 'first_name', true ) || get_user_meta( $user_id, 'last_name', true ) ) {
            return;
        }
        $display = trim( "$first $last" ) ?: get_userdata( $user_id )->user_login;
        wp_update_user( array(
            'ID'           => $user_id,
            'first_name'   => $first,
            'last_name'    => $last,
            'display_name' => $display,
        ) );
    }

    /**
     * One-time admin_init backfill: for every user whose first_name meta is blank
     * but whose display_name looks like a real name, split the display_name and
     * write it into first_name / last_name. Runs once then sets a year-long flag.
     */
    public function backfill_missing_names_once() {
        if ( get_transient( 'bpu_name_backfill_v1' ) ) {
            return;
        }
        $users = get_users( array(
            'number'     => 1000,
            'meta_query' => array(
                'relation' => 'OR',
                array( 'key' => 'first_name', 'value' => '',  'compare' => '=' ),
                array( 'key' => 'first_name', 'compare' => 'NOT EXISTS' ),
            ),
        ) );
        foreach ( $users as $user ) {
            if ( ! empty( $user->first_name ) ) {
                continue;
            }
            $display = trim( $user->display_name );
            if ( ! $display ) {
                continue;
            }
            // Skip if the display_name is just the login or looks like an email
            if ( $display === $user->user_login || strpos( $display, '@' ) !== false ) {
                continue;
            }
            $parts = explode( ' ', $display, 2 );
            update_user_meta( $user->ID, 'first_name', $parts[0] );
            update_user_meta( $user->ID, 'last_name',  $parts[1] ?? '' );
        }
        set_transient( 'bpu_name_backfill_v1', 1, YEAR_IN_SECONDS );
    }

    public function on_subscription_activated( $subscription ) {
        $user_id = is_callable( array( $subscription, 'get_user_id' ) )
            ? $subscription->get_user_id()
            : ( $subscription->user_id ?? 0 );
        if ( $user_id ) {
            $user = new WP_User( $user_id );
            $user->add_role( 'bpu_pro' );
        }
    }

    /** Remove bpu_pro role when all WooCommerce Subscriptions are inactive. */
    public function on_subscription_deactivated( $subscription ) {
        $user_id = is_callable( array( $subscription, 'get_user_id' ) )
            ? $subscription->get_user_id()
            : ( $subscription->user_id ?? 0 );
        if ( ! $user_id ) {
            return;
        }
        // Only strip role if no remaining active subscriptions
        if ( function_exists( 'wcs_user_has_subscription' ) && ! wcs_user_has_subscription( $user_id, '', 'active' ) ) {
            $user = new WP_User( $user_id );
            $user->remove_role( 'bpu_pro' );
        }
    }

    /**
     * Register Custom REST API routes
     */
    public function register_api_routes() {
        
        // 1. SSO Session Verification
        register_rest_route( $this->namespace, '/sso/validate', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'validate_sso_session' ),
            'permission_callback' => '__return_true', 
        ) );

        // 2. Job Click Tracking (For guest and authenticated members)
        register_rest_route( $this->namespace, '/track-click', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'track_job_click' ),
            'permission_callback' => '__return_true',
            'args'                => array(
                'job_id' => array(
                    'required'          => true,
                    'sanitize_callback' => 'absint',
                ),
                'user_id' => array(
                    'required'          => false,
                    'sanitize_callback' => 'absint',
                ),
            ),
        ) );

        // 3. Tutor LMS Course Progress Trigger
        register_rest_route( $this->namespace, '/courses/progress', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'track_course_progress' ),
            'permission_callback' => array( $this, 'check_auth_permissions' ),
            'args'                => array(
                'course_id' => array(
                    'required'          => true,
                    'sanitize_callback' => 'absint',
                ),
            ),
        ) );

        // 3b. Course listing (always-public, works with or without Tutor LMS REST API)
        register_rest_route( $this->namespace, '/courses', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_courses' ),
            'permission_callback' => '__return_true',
            'args'                => array(
                'per_page' => array( 'default' => 50, 'sanitize_callback' => 'absint' ),
                'page'     => array( 'default' => 1,  'sanitize_callback' => 'absint' ),
                'search'   => array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
                'category' => array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
                'tag'      => array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
            ),
        ) );

        // 3c. Enrolled courses for the authenticated member (JWT Bearer)
        register_rest_route( $this->namespace, '/member/enrolled-courses', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_enrolled_courses' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // 4. CV Upload & Gemini Pro Autofill parser (Pro — JWT Bearer)
        register_rest_route( $this->namespace, '/member/cv-upload', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'handle_member_cv_upload' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // 4b. CV Analyzer — instant ATS feedback (Free — JWT Bearer)
        register_rest_route( $this->namespace, '/member/cv-analyze', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'handle_member_cv_analyze' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // 5. Interview Prep — generate culture-add questions from CV + JD
        register_rest_route( $this->namespace, '/member/interview-prep', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'handle_member_interview_prep' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // 6. Get Member CV Reviews List
        register_rest_route( $this->namespace, '/member/cv-reviews', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_member_cv_reviews' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // 7. CV Clinic History — unified read + per-tool save
        register_rest_route( $this->namespace, '/member/cv-clinic-history', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'handle_get_cv_clinic_history' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );
        register_rest_route( $this->namespace, '/member/save-cv-analysis', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'handle_save_cv_analysis' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );
        register_rest_route( $this->namespace, '/member/save-interview-prep', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'handle_save_interview_prep' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // ──────────────────────────────────────────────────────
        // 6. SSO Token Exchange (for PAIRED mentorship app)
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/sso/exchange', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'exchange_sso_token' ),
            'permission_callback' => '__return_true',
            'args'                => array(
                'token' => array(
                    'required'          => true,
                    'type'              => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                    'validate_callback' => function ( $value ) {
                        return is_string( $value ) && preg_match( '/^[a-f0-9]{64}$/', $value );
                    },
                ),
            ),
        ) );

        // ──────────────────────────────────────────────────────
        // 6c. Member Profile Update (JWT Bearer auth)
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/member/profile', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'update_member_profile' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // ──────────────────────────────────────────────────────
        // 6d. In-app Login (public — returns JWT)
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/auth/login', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'handle_login' ),
            'permission_callback' => '__return_true',
        ) );

        // ──────────────────────────────────────────────────────
        // 6e. In-app Register (public — creates account, returns JWT)
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/auth/register', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'handle_register' ),
            'permission_callback' => '__return_true',
        ) );

        // ──────────────────────────────────────────────────────
        // 6f. Forgot Password (public — sends reset email)
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/auth/forgot-password', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'handle_forgot_password' ),
            'permission_callback' => '__return_true',
        ) );

        // ──────────────────────────────────────────────────────
        // 6g. Reset Password (public — validates token, updates password)
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/auth/reset-password', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'handle_reset_password' ),
            'permission_callback' => '__return_true',
        ) );

        // ──────────────────────────────────────────────────────
        // 6h. Forgot Password via SMS (public — sends a 6-digit OTP)
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/auth/forgot-password-sms', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'handle_forgot_password_sms' ),
            'permission_callback' => '__return_true',
        ) );

        // ──────────────────────────────────────────────────────
        // 6i. Verify SMS OTP + set new password (public)
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/auth/verify-reset-code', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'handle_verify_reset_code' ),
            'permission_callback' => '__return_true',
        ) );

        // ──────────────────────────────────────────────────────
        // 6b. SSO Profile (JWT Bearer auth — for Next.js profile refresh)
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/sso/profile', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_sso_profile' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // ──────────────────────────────────────────────────────
        // 7. Mentor Directory (public)
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/mentors', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_mentors' ),
            'permission_callback' => '__return_true',
            'args'                => array(
                'page' => array(
                    'default'           => 1,
                    'sanitize_callback' => 'absint',
                ),
                'per_page' => array(
                    'default'           => 12,
                    'sanitize_callback' => 'absint',
                ),
                'industry' => array(
                    'default'           => '',
                    'sanitize_callback' => 'sanitize_text_field',
                ),
                'search' => array(
                    'default'           => '',
                    'sanitize_callback' => 'sanitize_text_field',
                ),
            ),
        ) );

        // 7b. Single Mentor Profile (public)
        register_rest_route( $this->namespace, '/mentors/(?P<id>\d+)', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_single_mentor' ),
            'permission_callback' => '__return_true',
            'args'                => array(
                'id' => array(
                    'required'          => true,
                    'sanitize_callback' => 'absint',
                    'validate_callback' => function ( $value ) {
                        return is_numeric( $value ) && intval( $value ) > 0;
                    },
                ),
            ),
        ) );

        // ──────────────────────────────────────────────────────
        // 8. Mentorship Bookings (authenticated)
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/bookings', array(
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'create_booking' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
                'args'                => array(
                    'mentor_id' => array(
                        'required'          => true,
                        'sanitize_callback' => 'absint',
                        'validate_callback' => function ( $value ) {
                            return is_numeric( $value ) && intval( $value ) > 0;
                        },
                    ),
                    'date' => array(
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                        'validate_callback' => function ( $value ) {
                            // Accepts YYYY-MM-DD, must be today or in the future
                            $d = DateTime::createFromFormat( 'Y-m-d', $value );
                            return $d && $d->format( 'Y-m-d' ) === $value;
                        },
                    ),
                    'time_slot' => array(
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                        'validate_callback' => function ( $value ) {
                            // Accepts HH:MM-HH:MM format
                            return (bool) preg_match( '/^\d{2}:\d{2}-\d{2}:\d{2}$/', $value );
                        },
                    ),
                    'session_id' => array(
                        'required'          => false,
                        'default'           => 0,
                        'sanitize_callback' => 'absint',
                    ),
                    'notes' => array(
                        'required'          => false,
                        'default'           => '',
                        'sanitize_callback' => 'sanitize_textarea_field',
                    ),
                ),
            ),
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_bookings' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
                'args'                => array(
                    'page' => array(
                        'default'           => 1,
                        'sanitize_callback' => 'absint',
                    ),
                    'per_page' => array(
                        'default'           => 20,
                        'sanitize_callback' => 'absint',
                    ),
                ),
            ),
        ) );

        // 8b. Single Booking
        register_rest_route( $this->namespace, '/bookings/(?P<id>\d+)', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_single_booking' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            'args'                => array(
                'id' => array(
                    'required'          => true,
                    'sanitize_callback' => 'absint',
                ),
            ),
        ) );

        // ──────────────────────────────────────────────────────
        // 9. Events (The Events Calendar — public)
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/events', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_events' ),
            'permission_callback' => '__return_true',
            'args'                => array(
                'page'     => array( 'default' => 1,  'sanitize_callback' => 'absint' ),
                'per_page' => array( 'default' => 12, 'sanitize_callback' => 'absint' ),
                'type'     => array( 'default' => 'upcoming', 'sanitize_callback' => 'sanitize_text_field' ),
            ),
        ) );

        // ──────────────────────────────────────────────────────
        // 9a-single. Single Event by ID
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/events/(?P<id>\d+)', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_event_by_id' ),
            'permission_callback' => '__return_true',
            'args'                => array(
                'id' => array( 'validate_callback' => 'is_numeric' ),
            ),
        ) );

        // ──────────────────────────────────────────────────────
        // 9b. Member Registered Events (JWT Bearer)
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/member/registered-events', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_registered_events' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // ──────────────────────────────────────────────────────
        // 10. Member Preferences (Pro — JWT Bearer)
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/member/preferences', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'update_member_preferences' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // ──────────────────────────────────────────────────────
        // 11. Request CV Review (Pro — JWT Bearer)
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/member/request-cv-review', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'handle_request_cv_review' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // ──────────────────────────────────────────────────────
        // 12. Job Platform
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/jobs', array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_jobs' ),
                'permission_callback' => '__return_true',
                'args'                => array(
                    'page'            => array( 'default' => 1,  'sanitize_callback' => 'absint' ),
                    'per_page'        => array( 'default' => 20, 'sanitize_callback' => 'absint' ),
                    'job_type'        => array( 'default' => '',  'sanitize_callback' => 'sanitize_text_field' ),
                    'industry'        => array( 'default' => '',  'sanitize_callback' => 'sanitize_text_field' ),
                    'search'          => array( 'default' => '',  'sanitize_callback' => 'sanitize_text_field' ),
                    'company'         => array( 'default' => '',  'sanitize_callback' => 'sanitize_text_field' ),
                    'employment_type' => array( 'default' => '',  'sanitize_callback' => 'sanitize_text_field' ),
                    'remote'          => array( 'default' => '',  'sanitize_callback' => 'sanitize_text_field' ),
                ),
            ),
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'create_job' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
        ) );

        register_rest_route( $this->namespace, '/jobs/(?P<id>\d+)', array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_single_job' ),
                'permission_callback' => '__return_true',
                'args'                => array( 'id' => array( 'required' => true, 'sanitize_callback' => 'absint' ) ),
            ),
            array(
                'methods'             => WP_REST_Server::EDITABLE,
                'callback'            => array( $this, 'update_job' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
            array(
                'methods'             => WP_REST_Server::DELETABLE,
                'callback'            => array( $this, 'delete_job' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
        ) );

        register_rest_route( $this->namespace, '/jobs/(?P<id>\d+)/click', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'track_job_outbound_click' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( $this->namespace, '/jobs/(?P<id>\d+)/apply', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'submit_job_application' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/jobs/(?P<id>\d+)/applications', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_job_applications' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/employer/register', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'handle_employer_register' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( $this->namespace, '/employer/jobs', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_employer_jobs' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/employer/profile', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_employer_profile' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/employer/profile', array(
            'methods'             => WP_REST_Server::EDITABLE,
            'callback'            => array( $this, 'update_employer_profile' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/employer/logo', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'upload_employer_logo' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/paired/mentor-apply', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'submit_mentor_application' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/paired/mentor-approve/(?P<user_id>\d+)', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'approve_mentor_application' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        register_rest_route( $this->namespace, '/paired/mentor-reject/(?P<user_id>\d+)', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'reject_mentor_application' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        register_rest_route( $this->namespace, '/paired/mentor-applications', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'list_mentor_applications' ),
            'permission_callback' => function ( $request ) {
                return $this->check_jwt_bearer_auth( $request ) && current_user_can( 'promote_users' );
            },
        ) );

        // ── Mentor self-service endpoints ─────────────────────────

        // Mentor own profile (GET / PUT)
        register_rest_route( $this->namespace, '/paired/mentor/profile', array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_mentor_own_profile' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
            array(
                'methods'             => WP_REST_Server::EDITABLE,
                'callback'            => array( $this, 'update_mentor_profile' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
        ) );

        // Mentor's mentees list
        register_rest_route( $this->namespace, '/paired/mentor/mentees', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_mentor_mentees' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // Mentor stats
        register_rest_route( $this->namespace, '/paired/mentor/stats', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_mentor_stats' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // Update booking status (mentor only)
        register_rest_route( $this->namespace, '/bookings/(?P<id>\d+)/status', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'update_booking_status' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            'args'                => array(
                'id'     => array( 'required' => true, 'sanitize_callback' => 'absint' ),
                'status' => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
            ),
        ) );

        // ── Mentor session types ─────────────────────────────
        register_rest_route( $this->namespace, '/paired/mentor/sessions', array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_mentor_sessions' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'create_mentor_session' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
        ) );

        register_rest_route( $this->namespace, '/paired/mentor/sessions/(?P<id>\d+)', array(
            array(
                'methods'             => WP_REST_Server::EDITABLE,
                'callback'            => array( $this, 'update_mentor_session' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
                'args'                => array( 'id' => array( 'required' => true, 'sanitize_callback' => 'absint' ) ),
            ),
            array(
                'methods'             => WP_REST_Server::DELETABLE,
                'callback'            => array( $this, 'delete_mentor_session' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
                'args'                => array( 'id' => array( 'required' => true, 'sanitize_callback' => 'absint' ) ),
            ),
        ) );

        // Public: list mentor's visible sessions
        register_rest_route( $this->namespace, '/paired/mentors/(?P<id>\d+)/sessions', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_public_mentor_sessions' ),
            'permission_callback' => '__return_true',
            'args'                => array( 'id' => array( 'required' => true, 'sanitize_callback' => 'absint' ) ),
        ) );

        // ── Session-specific custom hours ───────────────────
        register_rest_route( $this->namespace, '/paired/mentor/sessions/(?P<id>\d+)/hours', array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_session_custom_hours' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
                'args'                => array( 'id' => array( 'required' => true, 'sanitize_callback' => 'absint' ) ),
            ),
            array(
                'methods'             => WP_REST_Server::EDITABLE,
                'callback'            => array( $this, 'set_session_custom_hours' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
                'args'                => array( 'id' => array( 'required' => true, 'sanitize_callback' => 'absint' ) ),
            ),
        ) );

        // ── Work experience CRUD ─────────────────────────────
        register_rest_route( $this->namespace, '/paired/mentor/experiences', array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_mentor_experiences' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'create_mentor_experience' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
        ) );

        register_rest_route( $this->namespace, '/paired/mentor/experiences/(?P<id>\d+)', array(
            array(
                'methods'             => WP_REST_Server::EDITABLE,
                'callback'            => array( $this, 'update_mentor_experience' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
                'args'                => array( 'id' => array( 'required' => true, 'sanitize_callback' => 'absint' ) ),
            ),
            array(
                'methods'             => WP_REST_Server::DELETABLE,
                'callback'            => array( $this, 'delete_mentor_experience' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
                'args'                => array( 'id' => array( 'required' => true, 'sanitize_callback' => 'absint' ) ),
            ),
        ) );

        // ── Education CRUD ───────────────────────────────────
        register_rest_route( $this->namespace, '/paired/mentor/education', array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_mentor_education' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'create_mentor_education' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
        ) );

        register_rest_route( $this->namespace, '/paired/mentor/education/(?P<id>\d+)', array(
            array(
                'methods'             => WP_REST_Server::EDITABLE,
                'callback'            => array( $this, 'update_mentor_education' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
                'args'                => array( 'id' => array( 'required' => true, 'sanitize_callback' => 'absint' ) ),
            ),
            array(
                'methods'             => WP_REST_Server::DELETABLE,
                'callback'            => array( $this, 'delete_mentor_education' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
                'args'                => array( 'id' => array( 'required' => true, 'sanitize_callback' => 'absint' ) ),
            ),
        ) );

        // ── Availability schedule ────────────────────────────
        register_rest_route( $this->namespace, '/paired/mentor/availability', array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_mentor_availability' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
            array(
                'methods'             => WP_REST_Server::EDITABLE,
                'callback'            => array( $this, 'update_mentor_availability' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
        ) );

        // Public: available slots for a mentor
        register_rest_route( $this->namespace, '/paired/mentors/(?P<id>\d+)/slots', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_mentor_available_slots' ),
            'permission_callback' => '__return_true',
            'args'                => array(
                'id'       => array( 'required' => true, 'sanitize_callback' => 'absint' ),
                'date'     => array( 'sanitize_callback' => 'sanitize_text_field' ),
                'duration' => array( 'sanitize_callback' => 'absint' ),
            ),
        ) );

        // ── Skills list (hardcoded) ──────────────────────────
        register_rest_route( $this->namespace, '/paired/skills', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_paired_skills' ),
            'permission_callback' => '__return_true',
        ) );

        // ── Profile photo upload ─────────────────────────────
        register_rest_route( $this->namespace, '/paired/mentor/photo', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'upload_mentor_photo' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // ── Phase 2: Reviews & Ratings ──────────────────────────
        register_rest_route( $this->namespace, '/paired/reviews', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'submit_mentor_review' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/paired/mentors/(?P<id>\d+)/reviews', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_mentor_reviews' ),
            'permission_callback' => '__return_true',
        ) );

        // ── Phase 2: In-App Messaging ───────────────────────────
        register_rest_route( $this->namespace, '/paired/messages', array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_message_conversations' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'send_message' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
        ) );

        register_rest_route( $this->namespace, '/paired/messages/(?P<user_id>\d+)', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_message_thread' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // ── Phase 2: In-App Notifications ───────────────────────
        register_rest_route( $this->namespace, '/paired/notifications', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_notifications' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/paired/notifications/(?P<id>\d+)/read', array(
            'methods'             => 'PUT',
            'callback'            => array( $this, 'mark_notification_read' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/paired/notifications/read-all', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'mark_all_notifications_read' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // ── Phase 2: Favourite Mentors ──────────────────────────
        register_rest_route( $this->namespace, '/paired/favourites', array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_favourites' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'add_favourite' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
        ) );

        register_rest_route( $this->namespace, '/paired/favourites/(?P<mentor_id>\d+)', array(
            'methods'             => WP_REST_Server::DELETABLE,
            'callback'            => array( $this, 'remove_favourite' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // ── Phase 2: Mentee Profile ─────────────────────────────
        register_rest_route( $this->namespace, '/paired/mentee/profile', array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_mentee_profile' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
            array(
                'methods'             => 'PUT',
                'callback'            => array( $this, 'update_mentee_profile' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
        ) );

        // ── Change Password ──────────────────────────────────────
        register_rest_route( $this->namespace, '/paired/account/change-password', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'change_password' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // ── Phase 2: Admin Mentor Management ────────────────────
        register_rest_route( $this->namespace, '/paired/admin/mentors', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_list_mentors' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        register_rest_route( $this->namespace, '/paired/admin/mentors/(?P<id>\d+)', array(
            'methods'             => 'PUT',
            'callback'            => array( $this, 'admin_update_mentor' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        register_rest_route( $this->namespace, '/paired/admin/mentors/(?P<id>\d+)/deactivate', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'admin_deactivate_mentor' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        register_rest_route( $this->namespace, '/paired/admin/mentors/(?P<id>\d+)/activate', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'admin_activate_mentor' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // ── Phase 2: Admin Platform Analytics ───────────────────
        register_rest_route( $this->namespace, '/paired/admin/stats', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_get_platform_stats' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // ═══════════════════════════════════════════════════════════
        //  PHASE 3 ROUTES
        // ═══════════════════════════════════════════════════════════

        // ── Stripe: Checkout ────────────────────────────────────────
        register_rest_route( $this->namespace, '/paired/checkout/create-session', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'stripe_create_checkout' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/paired/stripe/webhook', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'stripe_webhook' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( $this->namespace, '/paired/mentor/payout-settings', array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_payout_settings' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
            array(
                'methods'             => 'PUT',
                'callback'            => array( $this, 'update_payout_settings' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
        ) );

        register_rest_route( $this->namespace, '/paired/admin/payouts', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_get_payouts' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // ── Meeting Settings ────────────────────────────────────────
        register_rest_route( $this->namespace, '/paired/mentor/meeting-settings', array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_meeting_settings' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
            array(
                'methods'             => 'PUT',
                'callback'            => array( $this, 'update_meeting_settings' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
        ) );

        register_rest_route( $this->namespace, '/paired/mentor/calendar-connect', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'toggle_calendar_sync' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // ── Mentor Onboarding ───────────────────────────────────────
        register_rest_route( $this->namespace, '/paired/mentor/onboarding', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_onboarding_status' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/paired/mentor/onboarding/(?P<step>[a-z_]+)/complete', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'complete_onboarding_step' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // ── Referral Programme ──────────────────────────────────────
        register_rest_route( $this->namespace, '/paired/referral/code', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_referral_code' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/paired/referral/stats', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_referral_stats' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/paired/referral/apply', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'apply_referral_code' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( $this->namespace, '/paired/admin/referrals', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_get_referrals' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // ── KYC Verification ────────────────────────────────────────
        register_rest_route( $this->namespace, '/paired/mentor/kyc/submit', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'kyc_submit' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/paired/mentor/kyc/status', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'kyc_get_status' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/paired/admin/kyc', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_list_kyc' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        register_rest_route( $this->namespace, '/paired/admin/kyc/(?P<id>\d+)', array(
            'methods'             => 'PUT',
            'callback'            => array( $this, 'admin_review_kyc' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // Admin: Bookings
        register_rest_route( $this->namespace, '/paired/admin/bookings', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_list_bookings' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/bookings/(?P<id>\d+)/status', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_update_booking_status' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // Admin: Mentees
        register_rest_route( $this->namespace, '/paired/admin/mentees', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_list_mentees' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/mentees/(?P<id>\d+)/deactivate', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_deactivate_mentee' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/mentees/(?P<id>\d+)/activate', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_activate_mentee' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // Admin: Transaction History
        register_rest_route( $this->namespace, '/paired/admin/transactions', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_list_transactions' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // Admin: Financial Reports
        register_rest_route( $this->namespace, '/paired/admin/reports', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_financial_reports' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // Admin: Coupon Management
        register_rest_route( $this->namespace, '/paired/admin/coupons', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_list_coupons' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/coupons', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_create_coupon' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/coupons/(?P<id>\d+)', array(
            'methods'             => 'PUT',
            'callback'            => array( $this, 'admin_update_coupon' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/coupons/(?P<id>\d+)', array(
            'methods'             => 'DELETE',
            'callback'            => array( $this, 'admin_delete_coupon' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // Admin: Platform Settings
        register_rest_route( $this->namespace, '/paired/admin/settings', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_get_settings' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/settings', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_update_settings' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // Admin: Email Templates
        register_rest_route( $this->namespace, '/paired/admin/email-templates', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_get_email_templates' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/email-templates', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_update_email_template' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // Admin: Newsletter management & sender
        register_rest_route( $this->namespace, '/paired/admin/newsletter/audience-counts', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_newsletter_audience_counts' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/settings', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_get_newsletter_settings' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/settings', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_update_newsletter_settings' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/campaigns', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_list_newsletter_campaigns' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/campaigns', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_create_newsletter_campaign' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/campaigns/(?P<id>\d+)', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_get_newsletter_campaign' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/campaigns/(?P<id>\d+)', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_update_newsletter_campaign' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/campaigns/(?P<id>\d+)', array(
            'methods'             => 'DELETE',
            'callback'            => array( $this, 'admin_delete_newsletter_campaign' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/campaigns/(?P<id>\d+)/test', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_send_newsletter_test' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/campaigns/(?P<id>\d+)/send', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_send_newsletter_campaign' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // Admin: Newsletter list management (custom lists, à la MailPoet)
        register_rest_route( $this->namespace, '/paired/admin/newsletter/lists', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_list_newsletter_lists' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/lists', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_create_newsletter_list' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/lists/(?P<id>\d+)', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_get_newsletter_list' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/lists/(?P<id>\d+)', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_update_newsletter_list' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/lists/(?P<id>\d+)', array(
            'methods'             => 'DELETE',
            'callback'            => array( $this, 'admin_delete_newsletter_list' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/lists/(?P<id>\d+)/subscribers', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_list_newsletter_list_subscribers' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/lists/(?P<id>\d+)/subscribers', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_add_newsletter_list_subscriber' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/lists/(?P<id>\d+)/subscribers/(?P<sub_id>\d+)', array(
            'methods'             => 'DELETE',
            'callback'            => array( $this, 'admin_remove_newsletter_list_subscriber' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/lists/(?P<id>\d+)/import-csv', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_import_newsletter_list_csv' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // Admin: MailPoet import (campaigns + lists/subscribers, read directly from wp_mailpoet_* tables)
        register_rest_route( $this->namespace, '/paired/admin/newsletter/mailpoet/settings', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_get_mailpoet_db_settings' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/mailpoet/settings', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_update_mailpoet_db_settings' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/mailpoet/status', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_mailpoet_status' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/mailpoet/import-campaigns', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_mailpoet_import_campaigns' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/newsletter/mailpoet/import-lists', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_mailpoet_import_lists' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // Public: one-click newsletter unsubscribe
        register_rest_route( $this->namespace, '/newsletter/unsubscribe', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'newsletter_unsubscribe' ),
            'permission_callback' => '__return_true',
        ) );

        // Admin: Category/Skill Management
        register_rest_route( $this->namespace, '/paired/admin/skills', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_get_skills' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/skills', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_update_skills' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/skills/reset', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_reset_skills' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // Admin: Referral Settings
        register_rest_route( $this->namespace, '/paired/admin/referral-settings', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_get_referral_settings' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/paired/admin/referral-settings', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_update_referral_settings' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // Admin: Job Management (requires bpu_manage_jobs)
        register_rest_route( $this->namespace, '/admin/jobs', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_get_jobs' ),
            'permission_callback' => function( $req ) { return $this->check_bpu_capability( $req, 'bpu_manage_jobs' ); },
            'args'                => array(
                'page'     => array( 'default' => 1,  'sanitize_callback' => 'absint' ),
                'per_page' => array( 'default' => 20, 'sanitize_callback' => 'absint' ),
                'status'   => array( 'default' => '',  'sanitize_callback' => 'sanitize_text_field' ),
                'search'   => array( 'default' => '',  'sanitize_callback' => 'sanitize_text_field' ),
            ),
        ) );

        // Explains why published jobs are or aren't on the public board.
        // Declared before the /(?P<id>\d+) routes for clarity; the numeric
        // pattern means it cannot collide with them.
        register_rest_route( $this->namespace, '/admin/jobs/board-diagnostics', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_job_board_diagnostics' ),
            'permission_callback' => function( $req ) { return $this->check_bpu_capability( $req, 'bpu_manage_jobs' ); },
        ) );

        register_rest_route( $this->namespace, '/admin/jobs/(?P<id>\d+)/status', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'admin_update_job_status' ),
            'permission_callback' => function( $req ) { return $this->check_bpu_capability( $req, 'bpu_manage_jobs' ); },
        ) );

        register_rest_route( $this->namespace, '/admin/jobs/(?P<id>\d+)', array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'admin_get_single_job' ),
                'permission_callback' => function( $req ) { return $this->check_bpu_capability( $req, 'bpu_manage_jobs' ); },
            ),
            array(
                'methods'             => WP_REST_Server::DELETABLE,
                'callback'            => array( $this, 'admin_delete_job' ),
                'permission_callback' => function( $req ) { return $this->check_bpu_capability( $req, 'bpu_manage_jobs' ); },
            ),
        ) );

        // Admin: Job Applications Management (requires bpu_manage_applications)
        register_rest_route( $this->namespace, '/admin/applications', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_get_applications' ),
            'permission_callback' => function( $req ) { return $this->check_bpu_capability( $req, 'bpu_manage_applications' ); },
            'args'                => array(
                'page'     => array( 'default' => 1,  'sanitize_callback' => 'absint' ),
                'per_page' => array( 'default' => 20, 'sanitize_callback' => 'absint' ),
                'status'   => array( 'default' => '',  'sanitize_callback' => 'sanitize_text_field' ),
                'search'   => array( 'default' => '',  'sanitize_callback' => 'sanitize_text_field' ),
                'job_id'   => array( 'default' => 0,   'sanitize_callback' => 'absint' ),
            ),
        ) );

        register_rest_route( $this->namespace, '/admin/applications/(?P<id>\d+)/status', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'admin_update_application_status' ),
            'permission_callback' => function( $req ) { return $this->check_bpu_capability( $req, 'bpu_manage_applications' ); },
        ) );

        register_rest_route( $this->namespace, '/admin/applications/export', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_export_applications' ),
            'permission_callback' => function( $req ) { return $this->check_bpu_capability( $req, 'bpu_manage_applications' ); },
            'args'                => array(
                'status' => array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
                'search' => array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
                'job_id' => array( 'default' => 0,  'sanitize_callback' => 'absint' ),
            ),
        ) );

        // Admin: Team Management (requires bpu_manage_team — administrators only)
        register_rest_route( $this->namespace, '/admin/team', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_get_team' ),
            'permission_callback' => function( $req ) { return $this->check_bpu_capability( $req, 'bpu_manage_team' ); },
        ) );

        register_rest_route( $this->namespace, '/admin/team/(?P<id>\d+)/role', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'admin_update_team_role' ),
            'permission_callback' => function( $req ) { return $this->check_bpu_capability( $req, 'bpu_manage_team' ); },
        ) );

        register_rest_route( $this->namespace, '/admin/team/invite', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'admin_invite_team_member' ),
            'permission_callback' => function( $req ) { return $this->check_bpu_capability( $req, 'bpu_manage_team' ); },
        ) );

        register_rest_route( $this->namespace, '/admin/team/(?P<id>\d+)/remove', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'admin_remove_team_member' ),
            'permission_callback' => function( $req ) { return $this->check_bpu_capability( $req, 'bpu_manage_team' ); },
        ) );

        // Admin: Employer list (for job form dropdown)
        register_rest_route( $this->namespace, '/admin/employers', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_get_employers' ),
            'permission_callback' => function( $req ) { return $this->check_bpu_capability( $req, 'bpu_manage_jobs' ); },
        ) );

        // Admin: Job board reports
        register_rest_route( $this->namespace, '/admin/job-reports', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_get_job_reports' ),
            'permission_callback' => function( $req ) { return $this->check_bpu_capability( $req, 'bpu_manage_jobs' ); },
        ) );

        // Admin: Employer Accounts — list terms with linked users
        register_rest_route( $this->namespace, '/admin/employer-accounts', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_get_employer_accounts' ),
            'permission_callback' => function( $req ) { return $this->check_bpu_capability( $req, 'bpu_manage_jobs' ); },
        ) );

        // Admin: Link a user to an employer term
        register_rest_route( $this->namespace, '/admin/employer-accounts/link', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'admin_link_employer_account' ),
            'permission_callback' => function( $req ) { return $this->check_bpu_capability( $req, 'bpu_manage_jobs' ); },
        ) );

        // Admin: Unlink a user from an employer term
        register_rest_route( $this->namespace, '/admin/employer-accounts/unlink', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'admin_unlink_employer_account' ),
            'permission_callback' => function( $req ) { return $this->check_bpu_capability( $req, 'bpu_manage_jobs' ); },
        ) );

        // Admin: Search users for employer linking (live search)
        register_rest_route( $this->namespace, '/admin/user-search', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_search_users' ),
            'permission_callback' => function( $req ) { return $this->check_bpu_capability( $req, 'bpu_manage_jobs' ); },
        ) );

        // Admin: Members management
        register_rest_route( $this->namespace, '/admin/members', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_list_members' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        register_rest_route( $this->namespace, '/admin/members/(?P<id>\d+)/grant-pro', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'admin_grant_pro' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        register_rest_route( $this->namespace, '/admin/members/(?P<id>\d+)/revoke-pro', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'admin_revoke_pro' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // Admin: Birthday dashboard
        register_rest_route( $this->namespace, '/admin/birthdays', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_get_birthdays_dashboard' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        register_rest_route( $this->namespace, '/admin/birthdays/send', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'admin_send_birthday_email' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // Admin: Profile completeness dashboard
        register_rest_route( $this->namespace, '/admin/profile-completeness', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_get_profile_completeness' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        register_rest_route( $this->namespace, '/admin/profile-completeness/export', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_export_profile_completeness' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // ── Public member profile endpoint ───────────────────────────────
        // Uses query param (?u=username) to avoid dynamic path-segment routing issues.
        register_rest_route( $this->namespace, '/member-profile', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_public_member_profile' ),
            'permission_callback' => '__return_true',
            'args'                => array(
                'u' => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
            ),
        ) );

        register_rest_route( $this->namespace, '/members', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_public_members_directory' ),
            'permission_callback' => '__return_true',
        ) );

        // Profile photo upload (JWT-authenticated)
        register_rest_route( $this->namespace, '/member/photo', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'upload_member_photo' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/member/cover-photo', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'upload_member_cover_photo' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // Passport unlocked notification email (JWT-authenticated)
        register_rest_route( $this->namespace, '/member/passport-unlocked', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'send_passport_unlocked_email' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // Work history, education & certifications (JWT-authenticated)
        register_rest_route( $this->namespace, '/member/history', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'update_member_history' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // Direct message to a member (JWT-authenticated)
        register_rest_route( $this->namespace, '/member/message', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'send_member_message' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // Write a recommendation / testimonial for a member (JWT-authenticated)
        register_rest_route( $this->namespace, '/member/testimonial', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'create_member_testimonial' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // Endorse / un-endorse a skill on a member profile (JWT-authenticated)
        register_rest_route( $this->namespace, '/member/endorse', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'endorse_member_skill' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/member/mentorship-request', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'handle_mentorship_intro_request' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // Connections
        register_rest_route( $this->namespace, '/member/connection-status/(?P<username>[a-zA-Z0-9\-_.@]+)', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'get_connection_status' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( $this->namespace, '/member/connect', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'handle_connection_action' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // Network Feed
        register_rest_route( $this->namespace, '/feed', array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_feed_posts' ),
                'permission_callback' => '__return_true',
            ),
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'create_feed_post' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
        ) );

        register_rest_route( $this->namespace, '/feed/(?P<id>\d+)/react', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'react_to_feed_post' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/feed/(?P<id>\d+)/comment', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'comment_on_feed_post' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/feed/(?P<id>\d+)/bookmark', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'bookmark_feed_post' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        register_rest_route( $this->namespace, '/feed/(?P<id>\d+)/vote', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'vote_on_feed_poll' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // ──────────────────────────────────────────────────────
        // Support Tickets — member endpoints
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/member/support/tickets', array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'member_list_tickets' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'member_create_ticket' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
        ) );
        register_rest_route( $this->namespace, '/member/support/tickets/(?P<id>\d+)', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'member_get_ticket' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );
        register_rest_route( $this->namespace, '/member/support/tickets/(?P<id>\d+)/reply', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'member_reply_ticket' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );

        // ──────────────────────────────────────────────────────
        // Support Tickets — admin endpoints
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/admin/support/tickets', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_list_tickets' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/admin/support/tickets/(?P<id>\d+)', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_get_ticket' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/admin/support/tickets/(?P<id>\d+)/status', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'admin_update_ticket_status' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/admin/support/tickets/(?P<id>\d+)/reply', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'admin_reply_ticket' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // ──────────────────────────────────────────────────────
        // Service Requests — member endpoints (submit + list)
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/member/work-placement', array(
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'member_submit_work_placement' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'member_list_service_requests' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
                'args'                => array(
                    'type' => array( 'default' => 'work_placement', 'sanitize_callback' => 'sanitize_text_field' ),
                ),
            ),
        ) );
        register_rest_route( $this->namespace, '/member/interview-prep-submit', array(
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'member_submit_interview_prep_request' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'member_list_service_requests' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
                'args'                => array(
                    'type' => array( 'default' => 'interview_prep', 'sanitize_callback' => 'sanitize_text_field' ),
                ),
            ),
        ) );
        register_rest_route( $this->namespace, '/member/ambassadorship', array(
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'member_submit_ambassadorship' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'member_list_service_requests' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
                'args'                => array(
                    'type' => array( 'default' => 'ambassadorship', 'sanitize_callback' => 'sanitize_text_field' ),
                ),
            ),
        ) );

        // ──────────────────────────────────────────────────────
        // Service Requests — admin endpoints
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/admin/service-requests', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_list_service_requests' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
            'args'                => array(
                'type'     => array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
                'status'   => array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
                'search'   => array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
                'page'     => array( 'default' => 1,  'sanitize_callback' => 'absint' ),
                'per_page' => array( 'default' => 25, 'sanitize_callback' => 'absint' ),
            ),
        ) );
        register_rest_route( $this->namespace, '/admin/service-requests/(?P<id>\d+)', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_get_service_request' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/admin/service-requests/(?P<id>\d+)/status', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'admin_update_service_request_status' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/admin/service-requests/(?P<id>\d+)/note', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'admin_add_service_request_note' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // ──────────────────────────────────────────────────────
        // Programme Applications — member submission (JWT required for member programmes)
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/programmes/black-interns', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => function( $r ) { return $this->programmes_submit( $r, 'black-interns' ); },
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );
        register_rest_route( $this->namespace, '/programmes/experienced-talent', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => function( $r ) { return $this->programmes_submit( $r, 'experienced-talent' ); },
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );
        register_rest_route( $this->namespace, '/programmes/nextgen', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => function( $r ) { return $this->programmes_submit( $r, 'nextgen' ); },
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );
        register_rest_route( $this->namespace, '/programmes/talent-access', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => function( $r ) { return $this->programmes_submit( $r, 'talent-access' ); },
            'permission_callback' => '__return_true',
        ) );

        // ──────────────────────────────────────────────────────
        // Programme Applications — admin endpoints
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/admin/programme-applications', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_list_programme_applications' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
            'args'                => array(
                'programme' => array( 'default' => '',  'sanitize_callback' => 'sanitize_text_field' ),
                'status'    => array( 'default' => '',  'sanitize_callback' => 'sanitize_text_field' ),
                'search'    => array( 'default' => '',  'sanitize_callback' => 'sanitize_text_field' ),
                'page'      => array( 'default' => 1,   'sanitize_callback' => 'absint' ),
                'per_page'  => array( 'default' => 25,  'sanitize_callback' => 'absint' ),
            ),
        ) );
        register_rest_route( $this->namespace, '/admin/programme-applications/(?P<id>\d+)/status', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'admin_update_programme_application' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        // ──────────────────────────────────────────────────────
        // Talent Pool — member opt-in and employer browse
        // ──────────────────────────────────────────────────────
        register_rest_route( $this->namespace, '/member/talent-pool', array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'member_get_talent_pool_status' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'member_update_talent_pool_opt_in' ),
                'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            ),
        ) );
        register_rest_route( $this->namespace, '/talent-pool', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'employer_browse_talent_pool' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
            'args'                => array(
                'programme' => array( 'default' => '',  'sanitize_callback' => 'sanitize_text_field' ),
                'search'    => array( 'default' => '',  'sanitize_callback' => 'sanitize_text_field' ),
                'page'      => array( 'default' => 1,   'sanitize_callback' => 'absint' ),
                'per_page'  => array( 'default' => 20,  'sanitize_callback' => 'absint' ),
            ),
        ) );

        // ── General contact form (public POST) ─────────────────────────────
        register_rest_route( $this->namespace, '/contact', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'contact_submit' ),
            'permission_callback' => '__return_true',
        ) );

        // ── Report policy engagement (public POST) ─────────────────────────
        register_rest_route( $this->namespace, '/report-engage', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'report_engage_submit' ),
            'permission_callback' => '__return_true',
        ) );

        // ── Partnership enquiry (public POST) ──────────────────────────────
        register_rest_route( $this->namespace, '/safe-space', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'safe_space_submit' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( $this->namespace, '/partnership', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'partnership_submit' ),
            'permission_callback' => '__return_true',
        ) );

        // ── Admin: partnership submissions ─────────────────────────────────
        // ── Safe Space — admin endpoints ────────────────────────────────────
        register_rest_route( $this->namespace, '/admin/safe-space', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'admin_list_safe_space' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );
        register_rest_route( $this->namespace, '/admin/safe-space/(?P<id>\d+)/status', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'admin_update_safe_space' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
        ) );

        register_rest_route( $this->namespace, '/admin/partnerships', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( $this, 'admin_list_partnerships' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
            'args'                => array(
                'status'   => array( 'default' => '',  'sanitize_callback' => 'sanitize_text_field' ),
                'search'   => array( 'default' => '',  'sanitize_callback' => 'sanitize_text_field' ),
                'page'     => array( 'default' => 1,   'sanitize_callback' => 'absint' ),
                'per_page' => array( 'default' => 25,  'sanitize_callback' => 'absint' ),
            ),
        ) );
        register_rest_route( $this->namespace, '/admin/partnerships/(?P<id>\d+)/status', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'admin_update_partnership' ),
            'permission_callback' => array( $this, 'check_admin_jwt_auth' ),
            'args'                => array(
                'id' => array( 'required' => true, 'sanitize_callback' => 'absint' ),
            ),
        ) );

        register_rest_route( $this->namespace, '/member/change-username', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'member_change_username' ),
            'permission_callback' => array( $this, 'check_jwt_bearer_auth' ),
        ) );
    }

    /**
     * 1. Validate SSO Session
     */
    public function validate_sso_session( WP_REST_Request $request ) {
        $current_user = wp_get_current_user();

        if ( ! $current_user->exists() ) {
            return new WP_Error(
                'rest_not_logged_in',
                __( 'No active session found. Please log in.', 'bpu' ),
                array( 'status' => 401 )
            );
        }

        $user_id = $current_user->ID;
        $acf_profile = array();

        if ( function_exists( 'get_fields' ) ) {
            $fields = get_fields( 'user_' . $user_id );
            if ( $fields ) {
                $acf_profile = $fields;
            }
        }

        // Fetch CV upload metadata
        $cv_id = get_user_meta( $user_id, '_bpu_member_cv_id', true );
        $cv_url = $cv_id ? wp_get_attachment_url( $cv_id ) : '';

        return new WP_REST_Response( array(
            'authenticated' => true,
            'user'          => array(
                'id'           => $user_id,
                'username'     => $current_user->user_login,
                'email'        => $current_user->user_email,
                'display_name' => $current_user->display_name,
                'roles'        => $current_user->roles,
                'profile'      => $acf_profile,
                'cv_url'       => $cv_url,
            )
        ), 200 );
    }

    /**
     * 2. Headless Job Click Tracker
     */
    public function track_job_click( WP_REST_Request $request ) {
        global $wpdb;
        $job_id  = $request->get_param( 'job_id' );
        $user_id = $request->get_param( 'user_id' );
        $ip_addr = $_SERVER['REMOTE_ADDR'];

        $post_type = get_post_type( $job_id );
        $allowed   = array( 'bpu_job', 'job_listing', 'post' );
        if ( ! in_array( $post_type, $allowed, true ) ) {
            return new WP_Error(
                'rest_invalid_job_id',
                __( 'Invalid Job Listing ID.', 'bpu' ),
                array( 'status' => 400 )
            );
        }

        // Always update the canonical BPU click counter (used by admin reports)
        if ( 'bpu_job' === $post_type ) {
            $bpu_clicks = intval( get_post_meta( $job_id, '_bpu_clicks', true ) ?: 0 ) + 1;
            update_post_meta( $job_id, '_bpu_clicks', $bpu_clicks );
        }

        // Legacy click counter (used by WJM-era reports)
        $current_clicks = (int) get_post_meta( $job_id, '_click_count', true );
        update_post_meta( $job_id, '_click_count', $current_clicks + 1 );

        $clicks_table = $wpdb->prefix . 'job_manager_clicks';
        $alt_table    = $wpdb->prefix . 'job_clicks';

        $inserted = false;

        if ( $wpdb->get_var( "SHOW TABLES LIKE '$clicks_table'" ) === $clicks_table ) {
            $wpdb->insert(
                $clicks_table,
                array(
                    'job_id'     => $job_id,
                    'user_id'    => $user_id ? $user_id : 0,
                    'click_time' => current_time( 'mysql' ),
                    'ip_address' => $ip_addr,
                ),
                array( '%d', '%d', '%s', '%s' )
            );
            $inserted = true;
        } elseif ( $wpdb->get_var( "SHOW TABLES LIKE '$alt_table'" ) === $alt_table ) {
            $wpdb->insert(
                $alt_table,
                array(
                    'job_id'     => $job_id,
                    'user_id'    => $user_id ? $user_id : 0,
                    'clicked_at' => current_time( 'mysql' ),
                ),
                array( '%d', '%d', '%s' )
            );
            $inserted = true;
        }

        return new WP_REST_Response( array(
            'success'           => true,
            'job_id'            => $job_id,
            'total_meta_clicks' => $current_clicks + 1,
            'legacy_db_logged'  => $inserted,
        ), 200 );
    }

    /**
     * GET /member/enrolled-courses — returns courses the JWT user is enrolled in, with progress.
     */
    public function get_enrolled_courses( WP_REST_Request $request ) {
        // Prefer the JWT payload user_id — verify_jwt_bearer also sets wp_set_current_user,
        // but extracting directly is a belt-and-braces guard against edge cases.
        $payload = $this->verify_jwt_bearer( $request );
        $user_id = ( $payload && ! empty( $payload['user_id'] ) )
            ? intval( $payload['user_id'] )
            : get_current_user_id();

        if ( ! $user_id ) {
            return new WP_REST_Response( array( 'success' => false, 'courses' => array() ), 401 );
        }

        // Get all course IDs this user is enrolled in via Tutor LMS enrolment records.
        $enrolled_ids = array();
        if ( function_exists( 'tutor_utils' ) ) {
            $enrolled_courses = tutor_utils()->get_enrolled_courses_ids_by_user( $user_id );
            if ( is_array( $enrolled_courses ) ) {
                $enrolled_ids = array_map( 'intval', $enrolled_courses );
            }
        }

        // Fallback: query tutor_enrolled post type directly.
        if ( empty( $enrolled_ids ) ) {
            $enrol_posts = get_posts( array(
                'post_type'      => 'tutor_enrolled',
                'post_status'    => 'completed',
                'author'         => $user_id,
                'posts_per_page' => -1,
                'fields'         => 'ids',
            ) );
            foreach ( $enrol_posts as $ep_id ) {
                $cid = (int) wp_get_post_parent_id( $ep_id );
                if ( $cid ) $enrolled_ids[] = $cid;
            }
            $enrolled_ids = array_unique( $enrolled_ids );
        }

        if ( empty( $enrolled_ids ) ) {
            return new WP_REST_Response( array( 'success' => true, 'courses' => array() ), 200 );
        }

        $query = new WP_Query( array(
            'post_type'      => 'courses',
            'post_status'    => 'publish',
            'post__in'       => $enrolled_ids,
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        $courses = array();
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $post_id  = get_the_ID();
                $percent  = function_exists( 'tutor_utils' )
                    ? (int) tutor_utils()->get_course_completed_percent( $post_id, $user_id )
                    : 0;
                $completed = function_exists( 'tutor_utils' )
                    ? (bool) tutor_utils()->is_completed_course( $post_id, $user_id )
                    : false;
                $status = $completed ? 'Completed' : ( $percent > 0 ? 'In Progress' : 'Enrolled' );
                $courses[] = array(
                    'id'             => $post_id,
                    'title'          => get_the_title(),
                    'excerpt'        => wp_strip_all_tags( get_the_excerpt() ),
                    'provider'       => get_post_meta( $post_id, '_tutor_course_instructor', true )
                        ? ( get_userdata( (int) get_post_meta( $post_id, '_tutor_course_instructor', true ) )->display_name ?? 'BPU Partner' )
                        : 'BPU Partner',
                    'category'       => wp_get_post_terms( $post_id, 'course-category', array( 'fields' => 'names' ) )[0] ?? 'Professional Development',
                    'learn_more_url' => get_the_permalink(),
                    'image'          => get_the_post_thumbnail_url( $post_id, 'medium' ) ?: '',
                    'duration'       => get_post_meta( $post_id, '_course_duration', true ) ?: '',
                    'level'          => get_post_meta( $post_id, '_tutor_course_level', true ) ?: '',
                    'status'         => $status,
                    'progress'       => $percent,
                );
            }
            wp_reset_postdata();
        }

        return new WP_REST_Response( array( 'success' => true, 'courses' => $courses ), 200 );
    }

    /**
     * GET /courses — Paginated course listing sourced directly from Tutor LMS post type.
     * Works regardless of whether Tutor LMS exposes its own REST routes.
     */
    public function get_courses( WP_REST_Request $request ) {
        $per_page = min( 50, max( 1, $request->get_param( 'per_page' ) ) );
        $page     = max( 1, $request->get_param( 'page' ) );
        $search   = $request->get_param( 'search' );
        $category = $request->get_param( 'category' );
        $tag      = $request->get_param( 'tag' );

        $query_args = array(
            'post_type'      => 'courses',
            'post_status'    => 'publish',
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'orderby'        => 'date',
            'order'          => 'DESC',
        );

        if ( ! empty( $search ) ) {
            $query_args['s'] = $search;
        }

        $tax_query = array();

        if ( ! empty( $category ) ) {
            $tax_query[] = array(
                'taxonomy' => 'course-category',
                'field'    => 'name',
                'terms'    => $category,
            );
        }

        if ( ! empty( $tag ) ) {
            $tax_query[] = array(
                'taxonomy' => 'course-tag',
                'field'    => 'name',
                'terms'    => $tag,
            );
        }

        if ( ! empty( $tax_query ) ) {
            $tax_query['relation']       = 'AND';
            $query_args['tax_query']     = $tax_query;
        }

        $query = new WP_Query( $query_args );

        $courses = array();

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $post_id    = get_the_ID();
                $categories = wp_get_post_terms( $post_id, 'course-category', array( 'fields' => 'names' ) );
                $tags       = wp_get_post_terms( $post_id, 'course-tag',      array( 'fields' => 'names' ) );
                $courses[]  = array(
                    'id'             => $post_id,
                    'title'          => get_the_title(),
                    'excerpt'        => wp_strip_all_tags( get_the_excerpt() ),
                    'provider'       => get_post_meta( $post_id, '_tutor_course_instructor', true )
                        ? get_userdata( (int) get_post_meta( $post_id, '_tutor_course_instructor', true ) )->display_name ?? 'BPU Partner'
                        : 'BPU Partner',
                    'category'       => ! empty( $categories ) && ! is_wp_error( $categories ) ? $categories[0] : 'Professional Development',
                    'categories'     => ! is_wp_error( $categories ) ? array_values( $categories ) : array(),
                    'tags'           => ! is_wp_error( $tags )       ? array_values( $tags )       : array(),
                    'learn_more_url' => get_the_permalink(),
                    'image'          => get_the_post_thumbnail_url( $post_id, 'medium' ) ?: '',
                    'duration'       => get_post_meta( $post_id, '_course_duration', true ) ?: '',
                    'level'          => get_post_meta( $post_id, '_tutor_course_level', true ) ?: '',
                );
            }
            wp_reset_postdata();
        }

        $total       = $query->found_posts;
        $total_pages = (int) ceil( $total / $per_page );

        $response = new WP_REST_Response( array(
            'success'     => true,
            'courses'     => $courses,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $per_page,
            'total_pages' => $total_pages,
        ), 200 );

        $response->header( 'X-WP-Total',      $total );
        $response->header( 'X-WP-TotalPages', $total_pages );

        return $response;
    }

    /**
     * 3. Tutor LMS Course Progress Trigger
     */
    public function track_course_progress( WP_REST_Request $request ) {
        $course_id = $request->get_param( 'course_id' );
        $user_id   = wp_get_current_user()->ID;

        if ( ! function_exists( 'tutor' ) || ! function_exists( 'tutor_utils' ) ) {
            return new WP_Error(
                'tutor_lms_inactive',
                __( 'Tutor LMS is not active on the WordPress backend.', 'bpu' ),
                array( 'status' => 500 )
            );
        }

        $is_enrolled = tutor_utils()->is_enrolled_to_course( $course_id, $user_id );
        
        if ( ! $is_enrolled ) {
            tutor_utils()->do_enroll( $course_id, $user_id );
        }

        do_action( 'tutor_course/enrolled', $course_id, $user_id );

        return new WP_REST_Response( array(
            'success'     => true,
            'course_id'   => $course_id,
            'user_id'     => $user_id,
            'status'      => 'Enrolled & Started',
            'is_enrolled_before' => $is_enrolled,
        ), 200 );
    }

    /**
     * 4. CV Upload & Gemini Pro Parser — Pro members only, JWT Bearer auth.
     */
    public function handle_member_cv_upload( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'bpu_unauthorized', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );

        if ( ! $this->is_pro_member( $user_id ) ) {
            return new WP_Error( 'bpu_not_pro', __( 'CV upload requires a BPU Pro membership.', 'bpu' ), array( 'status' => 403 ) );
        }

        // Ensure files are present in the request
        $files = $request->get_file_params();
        if ( empty( $files ) || ! isset( $files['cv_file'] ) ) {
            return new WP_Error(
                'rest_upload_no_file',
                __( 'No file was uploaded. Please attach a "cv_file" field.', 'bpu' ),
                array( 'status' => 400 )
            );
        }

        $cv_file   = $files['cv_file'];
        $max_bytes = 10 * 1024 * 1024; // 10 MB

        // File size check before reading or storing anything.
        if ( $cv_file['size'] > $max_bytes ) {
            return new WP_Error( 'bpu_file_too_large', __( 'CV file must be 10 MB or smaller.', 'bpu' ), array( 'status' => 400 ) );
        }

        // MIME type check on actual bytes BEFORE storing to the media library.
        if ( function_exists( 'finfo_open' ) ) {
            $finfo = finfo_open( FILEINFO_MIME_TYPE );
            $mime  = finfo_file( $finfo, $cv_file['tmp_name'] );
            finfo_close( $finfo );
            if ( 'application/pdf' !== $mime ) {
                return new WP_Error( 'rest_invalid_file_type', __( 'Only PDF files are supported.', 'bpu' ), array( 'status' => 400 ) );
            }
        } else {
            $file_type = wp_check_filetype( $cv_file['name'] );
            if ( 'pdf' !== $file_type['ext'] ) {
                return new WP_Error( 'rest_invalid_file_type', __( 'Only PDF files are supported.', 'bpu' ), array( 'status' => 400 ) );
            }
        }

        // Include WordPress media uploading libraries
        require_once( ABSPATH . 'wp-admin/includes/file.php' );
        require_once( ABSPATH . 'wp-admin/includes/media.php' );
        require_once( ABSPATH . 'wp-admin/includes/image.php' );

        // Upload and attach the CV to the database
        $attachment_id = media_handle_upload( 'cv_file', 0 ); // 0 links it globally
        if ( is_wp_error( $attachment_id ) ) {
            return $attachment_id;
        }

        // Save CV Attachment ID in member metavalues
        update_user_meta( $user_id, '_bpu_member_cv_id', $attachment_id );

        // Extract PDF content and feed to Gemini.
        $file_path = get_attached_file( $attachment_id );
        if ( ! $file_path || filesize( $file_path ) > $max_bytes ) {
            return new WP_Error( 'bpu_file_too_large', __( 'Stored CV exceeds the 10 MB processing limit.', 'bpu' ), array( 'status' => 400 ) );
        }
        $base64_pdf = base64_encode( file_get_contents( $file_path ) );

        // Trigger Google Cloud Vertex AI / Gemini API
        $parsed_profile = $this->parse_cv_with_gemini( $base64_pdf );

        if ( is_wp_error( $parsed_profile ) ) {
            return $parsed_profile; // Return API failure gracefully
        }

        // Populate Member ACF profile fields programmatically based on the parsed results
        $this->update_member_acf_profile( $user_id, $parsed_profile );

        return new WP_REST_Response( array(
            'success'       => true,
            'attachment_id' => $attachment_id,
            'cv_url'        => wp_get_attachment_url( $attachment_id ),
            'parsed_data'   => $parsed_profile,
        ), 200 );
    }

    /**
     * POST /bpu/v1/member/cv-analyze — instant ATS analysis, free for all authenticated users.
     */
    public function handle_member_cv_analyze( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'bpu_unauthorized', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );

        // Per-user rate limit: one analysis per 20 seconds (free endpoint — highest abuse risk).
        $rate_key = 'bpu_cvanalyze_rl_' . $user_id;
        if ( get_transient( $rate_key ) ) {
            return new WP_Error( 'bpu_rate_limit', __( 'Please wait a moment before running another analysis.', 'bpu' ), array( 'status' => 429 ) );
        }

        $body        = $request->get_body_params();
        $target_role = isset( $body['target_role'] )     ? sanitize_text_field( $body['target_role'] )         : '';
        $job_desc    = isset( $body['job_description'] ) ? sanitize_textarea_field( $body['job_description'] ) : '';

        if ( empty( $target_role ) ) {
            return new WP_Error( 'bpu_missing_field', __( 'target_role is required.', 'bpu' ), array( 'status' => 400 ) );
        }

        if ( mb_strlen( $target_role ) > 200 ) {
            return new WP_Error( 'bpu_field_too_long', __( 'Target role must be 200 characters or fewer.', 'bpu' ), array( 'status' => 400 ) );
        }

        // Determine the PDF to analyze: new upload takes precedence, else stored CV.
        $files     = $request->get_file_params();
        $max_bytes = 10 * 1024 * 1024; // 10 MB
        $base64_pdf = '';

        if ( ! empty( $files['cv_file'] ) && $files['cv_file']['error'] === UPLOAD_ERR_OK ) {
            if ( $files['cv_file']['size'] > $max_bytes ) {
                return new WP_Error( 'bpu_file_too_large', __( 'CV file must be 10 MB or smaller.', 'bpu' ), array( 'status' => 400 ) );
            }
            if ( function_exists( 'finfo_open' ) ) {
                $finfo = finfo_open( FILEINFO_MIME_TYPE );
                $mime  = finfo_file( $finfo, $files['cv_file']['tmp_name'] );
                finfo_close( $finfo );
                if ( 'application/pdf' !== $mime ) {
                    return new WP_Error( 'bpu_invalid_file', __( 'Only PDF files are supported.', 'bpu' ), array( 'status' => 400 ) );
                }
            } else {
                $file_type = wp_check_filetype( $files['cv_file']['name'] );
                if ( 'pdf' !== $file_type['ext'] ) {
                    return new WP_Error( 'bpu_invalid_file', __( 'Only PDF files are supported.', 'bpu' ), array( 'status' => 400 ) );
                }
            }
            $base64_pdf = base64_encode( file_get_contents( $files['cv_file']['tmp_name'] ) );
        } else {
            $cv_id = get_user_meta( $user_id, '_bpu_member_cv_id', true );
            if ( $cv_id ) {
                $cv_path = get_attached_file( $cv_id );
                if ( $cv_path && file_exists( $cv_path ) && filesize( $cv_path ) <= $max_bytes ) {
                    $base64_pdf = base64_encode( file_get_contents( $cv_path ) );
                }
            }
        }

        if ( empty( $base64_pdf ) ) {
            return new WP_Error( 'bpu_no_cv', __( 'No CV found. Please upload a PDF (max 10 MB).', 'bpu' ), array( 'status' => 400 ) );
        }

        // Lock rate limit only after all validation passes.
        set_transient( $rate_key, 1, 20 );

        $results = $this->analyze_cv_with_gemini( $base64_pdf, $target_role, $job_desc );
        if ( is_wp_error( $results ) ) {
            return $results;
        }

        return new WP_REST_Response( array_merge( array( 'success' => true ), $results ), 200 );
    }

    // ══════════════════════════════════════════════════════════════
    //  SMS (Twilio)
    // ══════════════════════════════════════════════════════════════

    /**
     * Twilio credentials — wp-config.php constants take priority, falling
     * back to wp_options (same convention as GEMINI_API_KEY).
     */
    private function get_twilio_credentials(): array {
        return array(
            'sid'   => defined( 'TWILIO_ACCOUNT_SID' ) ? TWILIO_ACCOUNT_SID : get_option( 'bpu_twilio_account_sid', '' ),
            'token' => defined( 'TWILIO_AUTH_TOKEN' ) ? TWILIO_AUTH_TOKEN : get_option( 'bpu_twilio_auth_token', '' ),
            'from'  => defined( 'TWILIO_FROM_NUMBER' ) ? TWILIO_FROM_NUMBER : get_option( 'bpu_twilio_from_number', '' ),
        );
    }

    /**
     * Normalise a UK/international phone number to E.164 for Twilio.
     * Returns '' if the number can't be confidently normalised.
     */
    private function normalize_phone_e164( string $phone ): string {
        $phone = trim( $phone );
        if ( '' === $phone ) {
            return '';
        }
        $digits = preg_replace( '/[^\d+]/', '', $phone );
        if ( 0 === strpos( $digits, '+' ) ) {
            return $digits;
        }
        if ( preg_match( '/^0\d{9,10}$/', $digits ) ) {
            return '+44' . substr( $digits, 1 ); // UK trunk prefix.
        }
        if ( preg_match( '/^\d{10,15}$/', $digits ) ) {
            return '+' . $digits;
        }
        return '';
    }

    /**
     * Send an SMS via the Twilio Messages API. Never throws — returns
     * false (and logs nothing) if credentials are missing or the send fails,
     * so a misconfigured/unavailable SMS provider never breaks the caller's
     * primary flow (registration, password reset, birthday email, etc).
     */
    private function send_sms( string $to, string $message ): bool {
        $creds = $this->get_twilio_credentials();
        if ( empty( $creds['sid'] ) || empty( $creds['token'] ) || empty( $creds['from'] ) ) {
            return false;
        }

        $to = $this->normalize_phone_e164( $to );
        if ( '' === $to ) {
            return false;
        }

        $response = wp_remote_post(
            "https://api.twilio.com/2010-04-01/Accounts/{$creds['sid']}/Messages.json",
            array(
                'headers' => array(
                    'Authorization' => 'Basic ' . base64_encode( $creds['sid'] . ':' . $creds['token'] ),
                ),
                'body'    => array(
                    'From' => $creds['from'],
                    'To'   => $to,
                    'Body' => $message,
                ),
                'timeout' => 15,
            )
        );

        if ( is_wp_error( $response ) ) {
            return false;
        }

        $status = wp_remote_retrieve_response_code( $response );
        return $status >= 200 && $status < 300;
    }

    /**
     * Shared Gemini API request helper with automatic model fallback.
     * Tries gemini-2.5-flash first, falls back to gemini-2.0-flash on 429/503.
     */
    private function gemini_request( array $body, string $api_key, int $timeout = 90 ) {
        $models = array( 'gemini-2.5-flash', 'gemini-2.0-flash' );
        $base   = 'https://generativelanguage.googleapis.com/v1beta/models/';
        foreach ( $models as $model ) {
            $url      = $base . $model . ':generateContent?key=' . $api_key;
            $response = wp_remote_post( $url, array(
                'headers' => array( 'Content-Type' => 'application/json' ),
                'body'    => wp_json_encode( $body ),
                'timeout' => $timeout,
            ) );
            if ( is_wp_error( $response ) ) {
                return new WP_Error( 'gemini_request_failed', $response->get_error_message(), array( 'status' => 502 ) );
            }
            $status = wp_remote_retrieve_response_code( $response );
            $raw    = wp_remote_retrieve_body( $response );
            if ( 200 === $status ) {
                return json_decode( $raw, true );
            }
            if ( in_array( $status, array( 429, 503 ), true ) ) {
                continue; // try next model
            }
            $decoded = json_decode( $raw, true );
            $message = $decoded['error']['message'] ?? "Gemini returned status {$status}";
            return new WP_Error( 'gemini_api_error', $message, array( 'status' => 502 ) );
        }
        return new WP_Error(
            'gemini_unavailable',
            __( 'The AI service is currently experiencing high demand. Please try again in a few minutes.', 'bpu' ),
            array( 'status' => 503 )
        );
    }

    /**
     * ATS-style CV analysis via Gemini (returns score, strengths, weaknesses, recommendation).
     */
    private function analyze_cv_with_gemini( $base64_pdf, $target_role, $job_description = '' ) {
        $api_key = defined( 'GEMINI_API_KEY' ) ? GEMINI_API_KEY : get_option( 'bpu_gemini_api_key', '' );

        if ( empty( $api_key ) ) {
            return new WP_Error( 'gemini_missing_api_key', __( 'Gemini API Key is not configured.', 'bpu' ), array( 'status' => 500 ) );
        }

        $prompt = sprintf(
            'You are an expert ATS system and Senior HR Recruiter. Review the candidate\'s CV for the role of "%s".%s

Provide a critical and constructive evaluation. Return a single valid JSON object with these exact keys:
- score: integer 0-100 representing how well the CV matches the target role
- strengths: array of 3-4 strings describing key strengths of this CV for the role
- weaknesses: array of 3-4 strings describing gaps or improvements needed
- recommendation: single string with the most important action the candidate should take

Return only the JSON object, no markdown.',
            esc_attr( $target_role ),
            $job_description ? "\n\nJob Description:\n" . mb_substr( $job_description, 0, 5000 ) : ''
        );

        $body = array(
            'contents' => array(
                array(
                    'parts' => array(
                        array( 'text' => $prompt ),
                        array(
                            'inline_data' => array(
                                'mime_type' => 'application/pdf',
                                'data'      => $base64_pdf,
                            ),
                        ),
                    ),
                ),
            ),
            'generationConfig' => array( 'responseMimeType' => 'application/json' ),
        );

        $data = $this->gemini_request( $body, $api_key, 90 );

        if ( is_wp_error( $data ) ) {
            return $data;
        }

        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';

        if ( empty( $text ) ) {
            return new WP_Error( 'gemini_empty', __( 'Empty response from AI.', 'bpu' ), array( 'status' => 502 ) );
        }

        $result = json_decode( trim( $text ), true );
        if ( ! $result || ! isset( $result['score'] ) ) {
            return new WP_Error( 'gemini_invalid_json', __( 'Could not parse AI response.', 'bpu' ), array( 'status' => 502 ) );
        }

        return array(
            'score'          => intval( $result['score'] ),
            'strengths'      => array_slice( (array) ( $result['strengths'] ?? [] ), 0, 4 ),
            'weaknesses'     => array_slice( (array) ( $result['weaknesses'] ?? [] ), 0, 4 ),
            'recommendation' => sanitize_textarea_field( $result['recommendation'] ?? '' ),
        );
    }

    /**
     * Parse base64 PDF CV directly via Gemini multimodal API.
     */
    private function parse_cv_with_gemini( $base64_pdf ) {
        $api_key = defined( 'GEMINI_API_KEY' ) ? GEMINI_API_KEY : get_option( 'bpu_gemini_api_key', '' );

        if ( empty( $api_key ) ) {
            return new WP_Error(
                'gemini_missing_api_key',
                __( 'Gemini API Key is not configured on the WordPress host.', 'bpu' ),
                array( 'status' => 500 )
            );
        }

        $prompt = 'You are a professional CV parser. Extract all information from this PDF CV and return a single valid JSON object with the following keys.

Flat profile fields (strings):
- first_name
- last_name
- phone_number
- current_employment_status: one of [Employed Full-Time, Employed Part-Time, Self-employed, Not employed but looking for work, Student]
- level_of_education: one of [High School, Bachelor\'s Degree, Masters Degree, PhD, Other]
- industry: one of [Information Technology, Legal, Banking & Financial Services, Engineering, Healthcare, Sales & Retail]
- industryfield_of_expertise: one of [Technology, Finance and Accounting, Legal, Human Resources, Engineering, Sciences (STEM)]
- years_of_experience: one of [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11-15, 16-20, 20+]
- skills_separate: comma-separated list of key technical and professional skills
- user_bio: a one-paragraph professional summary written in third person based on the CV
- residence: city and country of the candidate if present (e.g. "Edinburgh, UK")
- linkedin_profile: LinkedIn URL if present, else empty string

Structured arrays (output as JSON arrays — include ALL entries found):
- work_experiences: array of objects, each with keys: title (job title), company, start_date (e.g. "Jan 2020"), end_date (e.g. "Mar 2023" or "" if current), is_current (true/false), description (one sentence summary of role)
- education_history: array of objects, each with keys: institution, degree, field_of_study, start_year (4-digit string), end_year (4-digit string or "" if ongoing)
- certifications: array of objects, each with keys: name, issuer, year (4-digit string or "")
- languages: array of language name strings (e.g. ["English", "French"])

Rules:
- Output ONLY the raw JSON object. No markdown, no backticks, no explanation.
- If a field cannot be determined, use an empty string "" or empty array [] as appropriate.
- Never invent information not present in the CV.';

        $body = array(
            'contents' => array(
                array(
                    'parts' => array(
                        array( 'text' => $prompt ),
                        array(
                            'inlineData' => array(
                                'mimeType' => 'application/pdf',
                                'data'     => $base64_pdf,
                            ),
                        ),
                    ),
                ),
            ),
            'generationConfig' => array(
                'responseMimeType' => 'application/json',
            ),
        );

        $data = $this->gemini_request( $body, $api_key, 60 );

        if ( is_wp_error( $data ) ) {
            return $data;
        }

        if ( ! isset( $data['candidates'][0]['content']['parts'][0]['text'] ) ) {
            return new WP_Error(
                'gemini_invalid_response',
                __( 'Invalid response format returned by AI engine.', 'bpu' ),
                array( 'status' => 500 )
            );
        }

        $raw_json_text = $data['candidates'][0]['content']['parts'][0]['text'];
        $parsed_data   = json_decode( trim( $raw_json_text ), true );

        if ( empty( $parsed_data ) ) {
            return new WP_Error(
                'gemini_json_parse_error',
                __( 'Failed to decode structured resume JSON.', 'bpu' ),
                array( 'status' => 500 )
            );
        }

        return $parsed_data;
    }

    /**
     * Store all CV-parsed data into WordPress user meta.
     * Always overwrites on re-upload — the CV is the source of truth.
     */
    private function update_member_acf_profile( $user_id, $data ) {
        $selector = 'user_' . $user_id;

        // ── Flat scalar fields ────────────────────────────────
        $flat_fields = [
            'first_name'               => 'sanitize_text_field',
            'last_name'                => 'sanitize_text_field',
            'phone_number'             => 'sanitize_text_field',
            'current_employment_status'=> 'sanitize_text_field',
            'level_of_education'       => 'sanitize_text_field',
            'industry'                 => 'sanitize_text_field',
            'industryfield_of_expertise' => 'sanitize_text_field',
            'years_of_experience'      => 'sanitize_text_field',
            'skills_separate'          => 'sanitize_text_field',
            'user_bio'                 => 'sanitize_textarea_field',
            'residence'                => 'sanitize_text_field',
            'linkedin_profile'         => 'sanitize_url',
        ];

        foreach ( $flat_fields as $key => $sanitizer ) {
            if ( ! isset( $data[ $key ] ) || $data[ $key ] === '' ) {
                continue;
            }
            $value = call_user_func( $sanitizer, $data[ $key ] );
            // Write via ACF if available, always write via user_meta as fallback/mirror
            if ( function_exists( 'update_field' ) ) {
                update_field( $key, $value, $selector );
            }
            update_user_meta( $user_id, $key, $value );
        }

        // ── Structured array fields ───────────────────────────
        // work_experiences → bpu_experiences
        if ( ! empty( $data['work_experiences'] ) && is_array( $data['work_experiences'] ) ) {
            $experiences = array_map( function( $e ) {
                return [
                    'title'       => sanitize_text_field( $e['title']       ?? '' ),
                    'company'     => sanitize_text_field( $e['company']     ?? '' ),
                    'start_date'  => sanitize_text_field( $e['start_date']  ?? '' ),
                    'end_date'    => sanitize_text_field( $e['end_date']    ?? '' ),
                    'is_current'  => ! empty( $e['is_current'] ),
                    'description' => sanitize_textarea_field( $e['description'] ?? '' ),
                ];
            }, $data['work_experiences'] );
            update_user_meta( $user_id, 'bpu_experiences', $experiences );
        }

        // education_history → bpu_educations (same key used by the PAIRED importer)
        if ( ! empty( $data['education_history'] ) && is_array( $data['education_history'] ) ) {
            $educations = array_map( function( $e ) {
                return [
                    'institute'  => sanitize_text_field( $e['institution']    ?? '' ),
                    'degree'     => sanitize_text_field( $e['degree']         ?? '' ),
                    'field'      => sanitize_text_field( $e['field_of_study'] ?? '' ),
                    'start_year' => sanitize_text_field( $e['start_year']     ?? '' ),
                    'end_year'   => sanitize_text_field( $e['end_year']       ?? '' ),
                ];
            }, $data['education_history'] );
            update_user_meta( $user_id, 'bpu_educations', $educations );
        }

        // certifications
        if ( ! empty( $data['certifications'] ) && is_array( $data['certifications'] ) ) {
            $certs = array_map( function( $c ) {
                return [
                    'name'   => sanitize_text_field( $c['name']   ?? '' ),
                    'issuer' => sanitize_text_field( $c['issuer'] ?? '' ),
                    'year'   => sanitize_text_field( $c['year']   ?? '' ),
                ];
            }, $data['certifications'] );
            update_user_meta( $user_id, 'bpu_certifications', $certs );
        }

        // languages
        if ( ! empty( $data['languages'] ) && is_array( $data['languages'] ) ) {
            $languages = implode( ', ', array_map( 'sanitize_text_field', $data['languages'] ) );
            update_user_meta( $user_id, 'bpu_languages', $languages );
        }

        // Timestamp of last CV parse
        update_user_meta( $user_id, 'bpu_cv_parsed_at', current_time( 'mysql' ) );
    }

    /**
     * 5. Get Member CV Reviews List
     * Retrieves all manual critique reviews published by BPU professionals for this user.
     */
    public function get_member_cv_reviews( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $user_id = intval( $payload['user_id'] );

        $query = new WP_Query( array(
            'post_type'      => 'cv_clinic_review',
            'post_status'    => 'publish',
            'posts_per_page' => 15,
            'meta_query'     => array(
                array(
                    'key'     => '_bpu_candidate_id',
                    'value'   => $user_id,
                    'compare' => '=',
                )
            )
        ) );

        $reviews = array();

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                
                // Get review custom meta values
                $score    = get_post_meta( get_the_ID(), '_bpu_review_score', true );
                $cv_link  = get_post_meta( get_the_ID(), '_bpu_cv_attachment_url', true );
                
                $reviews[] = array(
                    'id'         => get_the_ID(),
                    'title'      => get_the_title(),
                    'critique'   => get_the_content(),
                    'score'      => $score ? (int) $score : null,
                    'cv_link'    => $cv_link,
                    'date'       => get_the_date( 'c' ),
                    'reviewer'   => get_the_author(),
                );
            }
            wp_reset_postdata();
        }

        // Clear dashboard unread reviews counter
        update_user_meta( $user_id, '_bpu_unread_reviews', 0 );

        return new WP_REST_Response( array(
            'success' => true,
            'reviews' => $reviews,
        ), 200 );
    }

    /**
     * Hook to notify candidate via email & dashboard alert when a manual review is published
     */
    public function notify_candidate_of_cv_review( $post_id, $post ) {
        $candidate_id = get_post_meta( $post_id, '_bpu_candidate_id', true );
        if ( ! $candidate_id ) {
            return;
        }

        // 1. Log unread alert counter in user metadata
        $unread = (int) get_user_meta( $candidate_id, '_bpu_unread_reviews', true );
        update_user_meta( $candidate_id, '_bpu_unread_reviews', $unread + 1 );

        // 2. Send transaction email notification via wp_mail
        $candidate = get_userdata( $candidate_id );
        if ( $candidate ) {
            $to      = $candidate->user_email;
            $subject = __( 'Your CV Clinic Review is Ready! - Black Professionals UK', 'bpu' );
            
            $message  = sprintf( __( 'Hello %s,', 'bpu' ), $candidate->display_name ) . "\r\n\r\n";
            $message .= __( 'Good news! A BPU career professional has manually reviewed your CV and posted detailed critiques and strategy suggestions to help you stand out.', 'bpu' ) . "\r\n\r\n";
            $message .= sprintf( __( 'Review Title: %s', 'bpu' ), $post->post_title ) . "\r\n";
            $message .= __( 'Log in to your member portal to view the full details of your review:', 'bpu' ) . "\r\n";
            $message .= 'https://web.blackprofessionals.uk/dashboard/cv-clinic' . "\r\n\r\n";
            $message .= __( 'To your career success,', 'bpu' ) . "\r\n";
            $message .= __( 'The BPU CV Clinic Team', 'bpu' );

            $headers = array( 'Content-Type: text/plain; charset=UTF-8' );

            wp_mail( $to, $subject, $message, $headers );
        }
    }

    // ══════════════════════════════════════════════════════════════
    //  MATCH-BASED EMAIL NOTIFICATIONS
    // ══════════════════════════════════════════════════════════════

    /**
     * Fires when a job_listing post transitions to 'publish'.
     * Scores every member profile against the new job and emails those
     * whose match score is >= 70. Deduped via post meta flag.
     */
    public function notify_matched_members_of_new_job( $post_id, $post ) {
        if ( get_post_meta( $post_id, '_bpu_job_notified', true ) ) {
            return;
        }

        $job_title = $post->post_title;
        $job_type  = get_post_meta( $post_id, '_job_type', true );
        $company   = get_post_meta( $post_id, '_company_name', true ) ?: 'A partner organisation';
        $location  = get_post_meta( $post_id, '_job_location', true ) ?: 'United Kingdom';

        $members  = $this->get_pro_members_with_profiles( 150 );
        $notified = 0;

        foreach ( $members as $member ) {
            $profile = function_exists( 'get_fields' )
                ? ( get_fields( 'user_' . $member->ID ) ?: array() )
                : array();

            $score = $this->score_job_match( $profile, $job_title, $job_type );
            if ( $score < 70 ) {
                continue;
            }

            $subject  = sprintf( __( 'New job match (%d%%): %s — BPU', 'bpu' ), $score, $job_title );
            $message  = sprintf( __( 'Hi %s,', 'bpu' ), $member->display_name ) . "\r\n\r\n";
            $message .= __( 'A new job has been posted that matches your BPU profile.', 'bpu' ) . "\r\n\r\n";
            $message .= sprintf( __( 'Role:     %s', 'bpu' ), $job_title ) . "\r\n";
            $message .= sprintf( __( 'Company:  %s', 'bpu' ), $company ) . "\r\n";
            $message .= sprintf( __( 'Location: %s', 'bpu' ), $location ) . "\r\n";
            $message .= sprintf( __( 'Match:    %d%%', 'bpu' ), $score ) . "\r\n\r\n";
            $message .= __( 'View and apply in your member portal:', 'bpu' ) . "\r\n";
            $message .= 'https://web.blackprofessionals.uk' . "\r\n\r\n";
            $message .= __( 'To your career success,', 'bpu' ) . "\r\n";
            $message .= __( 'The BPU Team', 'bpu' );

            wp_mail( $member->user_email, $subject, $message, array( 'Content-Type: text/plain; charset=UTF-8' ) );
            $notified++;
        }

        update_post_meta( $post_id, '_bpu_job_notified', 1 );
        update_post_meta( $post_id, '_bpu_job_notified_count', $notified );
    }

    /**
     * Fires when a WordPress user's role is changed via WP_User::set_role().
     * If the new role is 'mentor', scores every member profile against the
     * mentor's profile and emails those with a match score >= 60.
     * Deduped via user meta flag so the mentor only triggers one round.
     */
    public function notify_matched_mentees_of_new_mentor( $user_id, $new_role, $old_roles ) {
        if ( $new_role !== 'mentor' ) {
            return;
        }
        if ( get_user_meta( $user_id, '_bpu_mentor_notified', true ) ) {
            return;
        }

        $mentor = get_userdata( $user_id );
        if ( ! $mentor ) {
            return;
        }

        $mentor_profile = function_exists( 'get_fields' )
            ? ( get_fields( 'user_' . $user_id ) ?: array() )
            : array();

        $mentor_industry = $mentor_profile['industry'] ?? '';
        $mentor_field    = $mentor_profile['industryfield_of_expertise'] ?? '';

        $members  = $this->get_pro_members_with_profiles( 150 );
        $notified = 0;

        foreach ( $members as $member ) {
            if ( $member->ID === $user_id ) {
                continue;
            }

            $member_profile = function_exists( 'get_fields' )
                ? ( get_fields( 'user_' . $member->ID ) ?: array() )
                : array();

            $score = $this->score_mentor_match( $member_profile, $mentor_profile );
            if ( $score < 60 ) {
                continue;
            }

            $subject  = sprintf( __( 'New mentor match on PAIRED: %s', 'bpu' ), $mentor->display_name );
            $message  = sprintf( __( 'Hi %s,', 'bpu' ), $member->display_name ) . "\r\n\r\n";
            $message .= __( 'A new mentor has joined PAIRED who looks like a great fit for your career goals.', 'bpu' ) . "\r\n\r\n";
            $message .= sprintf( __( 'Mentor:   %s', 'bpu' ), $mentor->display_name ) . "\r\n";
            if ( $mentor_industry ) {
                $message .= sprintf( __( 'Industry: %s', 'bpu' ), $mentor_industry ) . "\r\n";
            }
            if ( $mentor_field ) {
                $message .= sprintf( __( 'Field:    %s', 'bpu' ), $mentor_field ) . "\r\n";
            }
            $message .= "\r\n" . __( 'View their profile and book a free session:', 'bpu' ) . "\r\n";
            $message .= 'https://pairedbybpu.uk/mentors/' . $user_id . "\r\n\r\n";
            $message .= __( 'The PAIRED Team', 'bpu' );

            wp_mail( $member->user_email, $subject, $message, array( 'Content-Type: text/plain; charset=UTF-8' ) );
            $notified++;
        }

        update_user_meta( $user_id, '_bpu_mentor_notified', 1 );
    }

    /**
     * Query members who have at least a partial profile (industry or skills set).
     * Excludes admins, editors, and mentors. Capped at $limit to avoid timeouts.
     */
    private function get_members_with_profiles( int $limit = 150 ): array {
        return ( new WP_User_Query( array(
            'role__not_in' => array( 'administrator', 'editor', 'author', 'contributor', 'mentor' ),
            'number'       => $limit,
            'orderby'      => 'registered',
            'order'        => 'DESC',
            'meta_query'   => array(
                'relation' => 'OR',
                array( 'key' => 'industry',        'value' => '', 'compare' => '!=' ),
                array( 'key' => 'skills_separate', 'value' => '', 'compare' => '!=' ),
            ),
        ) ) )->get_results();
    }

    /** Pro members who have at least a partial profile — used for job/mentor notifications. */
    private function get_pro_members_with_profiles( int $limit = 150 ): array {
        return ( new WP_User_Query( array(
            'role'    => 'bpu_pro',
            'number'  => $limit,
            'orderby' => 'registered',
            'order'   => 'DESC',
            'meta_query' => array(
                'relation' => 'OR',
                array( 'key' => 'industry',        'value' => '', 'compare' => '!=' ),
                array( 'key' => 'skills_separate', 'value' => '', 'compare' => '!=' ),
            ),
        ) ) )->get_results();
    }

    /** Pro members who have opted in to the weekly digest. */
    private function get_pro_members_with_digest( int $limit = 200 ): array {
        return ( new WP_User_Query( array(
            'role'    => 'bpu_pro',
            'number'  => $limit,
            'orderby' => 'registered',
            'order'   => 'DESC',
            'meta_query' => array(
                array( 'key' => '_bpu_weekly_emails', 'value' => '1', 'compare' => '=' ),
            ),
        ) ) )->get_results();
    }

    /**
     * Score a member's ACF profile against a job title and type.
     * Returns an integer from 50–99. Mirrors the scoring logic in lib/api.ts.
     */
    private function score_job_match( array $profile, string $job_title, string $job_type ): int {
        $score       = 60;
        $u_industry  = strtolower( $profile['industry'] ?? '' );
        $u_field     = strtolower( $profile['industryfield_of_expertise'] ?? '' );
        $u_skills    = strtolower( $profile['skills_separate'] ?? '' );
        $u_status    = strtolower( $profile['current_employment_status'] ?? '' );
        $u_exp       = intval( $profile['years_of_experience'] ?? 0 );
        $target      = strtolower( "$job_type $job_title" );

        foreach ( (array) preg_split( '/\W+/', $u_industry ) as $w ) {
            if ( strlen( $w ) > 3 && strpos( $target, $w ) !== false ) $score += 8;
        }
        foreach ( (array) preg_split( '/\W+/', $u_field ) as $w ) {
            if ( strlen( $w ) > 3 && strpos( $target, $w ) !== false ) $score += 6;
        }
        foreach ( (array) preg_split( '/[,\s]+/', $u_skills ) as $w ) {
            if ( strlen( $w ) > 2 && strpos( $target, $w ) !== false ) $score += 4;
        }

        if ( $u_exp >= 5 )  $score += 6;
        if ( $u_exp >= 10 ) $score += 4;
        if ( strpos( $u_status, 'looking' ) !== false || strpos( $u_status, 'student' ) !== false ) {
            $score += 5;
        }

        return min( 99, max( 50, $score ) );
    }

    /**
     * Score a member's profile against a mentor's profile.
     * Returns an integer from 0–99. Shared industry = +30, shared field = +20,
     * overlapping skills = up to +20 (5 pts per shared skill).
     */
    private function score_mentor_match( array $member_profile, array $mentor_profile ): int {
        $score    = 40;
        $m_ind    = strtolower( $member_profile['industry'] ?? '' );
        $m_field  = strtolower( $member_profile['industryfield_of_expertise'] ?? '' );
        $m_skills = array_filter( array_map( 'trim', explode( ',', strtolower( $member_profile['skills_separate'] ?? '' ) ) ) );
        $t_ind    = strtolower( $mentor_profile['industry'] ?? '' );
        $t_field  = strtolower( $mentor_profile['industryfield_of_expertise'] ?? '' );
        $t_skills = array_filter( array_map( 'trim', explode( ',', strtolower( $mentor_profile['skills_separate'] ?? '' ) ) ) );

        if ( $m_ind   && $t_ind   && $m_ind   === $t_ind   ) $score += 30;
        if ( $m_field && $t_field && $m_field === $t_field ) $score += 20;

        $overlap = count( array_intersect( $m_skills, $t_skills ) );
        $score  += min( 20, $overlap * 5 );

        return min( 99, $score );
    }

    /**
     * Return standard per-user template variables for a given WP_User.
     * Always provides: name, first_name, last_name, email, username.
     */
    private function user_vars( WP_User $user ): array {
        $first = trim( (string) get_user_meta( $user->ID, 'first_name', true ) );
        $last  = trim( (string) get_user_meta( $user->ID, 'last_name',  true ) );
        $full  = trim( "$first $last" );
        if ( '' === $full ) {
            $full = $user->display_name;
        }
        return array(
            'name'       => $full,
            'first_name' => $first ?: $user->display_name,
            'last_name'  => $last,
            'email'      => $user->user_email,
            'username'   => $user->user_login,
            'phone'      => (string) get_user_meta( $user->ID, 'phone_number', true ),
        );
    }

    /**
     * Send a welcome email to a newly registered member.
     */
    private function send_welcome_email( WP_User $user ) {
        $tpl = $this->render_email_template( 'welcome', $this->user_vars( $user ) );

        wp_mail( $user->user_email, $tpl['subject'], $tpl['html'], array( 'Content-Type: text/html; charset=UTF-8' ) );

        $this->maybe_send_sms( $user->ID, sprintf(
            'Welcome to Black Professionals United, %s! Your account is ready — explore jobs, mentoring and more at app.blackprofessionals.uk',
            $user->display_name
        ) );
    }

    /**
     * Send $message by SMS to $user_id's phone on file, but only if they have
     * opted in to SMS notifications (_bpu_sms_notifications user meta) and a
     * phone number is on record. Silently no-ops otherwise.
     */
    private function maybe_send_sms( int $user_id, string $message ): bool {
        $opted_in = '1' === get_user_meta( $user_id, '_bpu_sms_notifications', true );
        $phone    = (string) get_user_meta( $user_id, 'phone_number', true );
        if ( ! $opted_in || empty( $phone ) ) {
            return false;
        }
        return $this->send_sms( $phone, $message );
    }

    /**
     * Send confirmation email to mentee and notification email to mentor on booking creation.
     */
    private function send_booking_emails( WP_User $mentee, WP_User $mentor, string $date, string $time_slot, string $notes ) {
        $headers       = array( 'Content-Type: text/html; charset=UTF-8' );
        $readable_date = date_i18n( get_option( 'date_format' ), strtotime( $date ) );
        $readable_time = str_replace( '-', ' – ', $time_slot ) . ' GMT';

        $mentee_full = trim( get_user_meta( $mentee->ID, 'first_name', true ) . ' ' . get_user_meta( $mentee->ID, 'last_name', true ) ) ?: $mentee->display_name;
        $mentor_full = trim( get_user_meta( $mentor->ID, 'first_name', true ) . ' ' . get_user_meta( $mentor->ID, 'last_name', true ) ) ?: $mentor->display_name;

        // 1. Mentee confirmation
        $mentee_tpl = $this->render_email_template( 'booking_mentee', array_merge( $this->user_vars( $mentee ), array(
            'mentor_name' => $mentor_full,
            'date'        => $readable_date,
            'time'        => $readable_time,
            'notes'       => $notes,
        ) ) );
        wp_mail( $mentee->user_email, $mentee_tpl['subject'], $mentee_tpl['html'], $headers );

        // 2. Mentor notification
        $mentor_tpl = $this->render_email_template( 'booking_mentor', array_merge( $this->user_vars( $mentor ), array(
            'mentee_name' => $mentee_full,
            'date'        => $readable_date,
            'time'        => $readable_time,
            'notes'       => $notes,
        ) ) );
        wp_mail( $mentor->user_email, $mentor_tpl['subject'], $mentor_tpl['html'], $headers );
    }

    /**
     * Helper permission check for authenticated API requests
     */
    public function check_auth_permissions() {
        return wp_get_current_user()->exists();
    }

    // ══════════════════════════════════════════════════════════════
    //  SSO TOKEN RELAY SYSTEM
    // ══════════════════════════════════════════════════════════════

    /**
     * SSO Handoff — runs on every `init`.
     * When ?bpu_sso_handoff=1&redirect_to=<url> is detected:
     *   • Logged-in  → generate one-time token, redirect to target with ?token=XYZ
     *   • Logged-out → redirect to /login?redirect_to=<handoff url>
     */
    public function handle_sso_handoff() {
        if ( empty( $_GET['bpu_sso_handoff'] ) ) {
            return;
        }

        $redirect_to = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : '';

        // Validate the redirect target against allowed origins
        if ( ! $this->is_allowed_sso_origin( $redirect_to ) ) {
            wp_die(
                esc_html__( 'Invalid redirect target. Only authorised BPU applications are allowed.', 'bpu' ),
                esc_html__( 'SSO Error', 'bpu' ),
                array( 'response' => 403 )
            );
        }

        if ( is_user_logged_in() ) {
            // Generate a one-time token
            $token   = bin2hex( random_bytes( 32 ) ); // 64-char hex
            $user_id = get_current_user_id();

            // Store with 5-minute TTL
            $option_key = 'bpu_sso_token_' . $token;
            update_option( $option_key, array(
                'user_id'    => $user_id,
                'expires_at' => time() + 300, // 5 minutes
            ), false ); // autoload = false

            // Append token to the redirect URL.
            // wp_redirect() is intentional — wp_safe_redirect() only allows
            // redirects to the WordPress host and would block the SSO callback
            // on web.blackprofessionals.uk / pairedbybpu.uk. The target has
            // already been validated against $this->allowed_sso_origins above.
            $target_url = add_query_arg( 'token', $token, $redirect_to );
            wp_redirect( $target_url );
            exit;
        } else {
            // Build the handoff URL to return to after login
            $handoff_url = add_query_arg( array(
                'bpu_sso_handoff' => '1',
                'redirect_to'     => rawurlencode( $redirect_to ),
            ), home_url( '/' ) );

            $login_url = add_query_arg( 'redirect_to', rawurlencode( $handoff_url ), wp_login_url() );

            wp_redirect( $login_url );
            exit;
        }
    }

    /**
     * Validate a URL belongs to an allowed SSO origin.
     */
    private function is_allowed_sso_origin( $url ) {
        if ( empty( $url ) ) {
            return false;
        }

        $parsed = wp_parse_url( $url );
        if ( empty( $parsed['host'] ) || empty( $parsed['scheme'] ) ) {
            return false;
        }

        $origin = $parsed['scheme'] . '://' . $parsed['host'];

        foreach ( $this->allowed_sso_origins as $allowed ) {
            if ( strcasecmp( $origin, $allowed ) === 0 ) {
                return true;
            }
        }

        return false;
    }

    /**
     * POST /sso/exchange — Exchange a one-time SSO token for user data + JWT.
     */
    public function exchange_sso_token( WP_REST_Request $request ) {
        $token      = $request->get_param( 'token' );
        $option_key = 'bpu_sso_token_' . $token;

        $stored = get_option( $option_key );

        if ( empty( $stored ) || ! is_array( $stored ) ) {
            return new WP_Error(
                'sso_invalid_token',
                __( 'Invalid or expired SSO token.', 'bpu' ),
                array( 'status' => 401 )
            );
        }

        // Check TTL
        if ( time() > intval( $stored['expires_at'] ) ) {
            delete_option( $option_key );
            return new WP_Error(
                'sso_token_expired',
                __( 'SSO token has expired. Please initiate login again.', 'bpu' ),
                array( 'status' => 401 )
            );
        }

        // Consume the token (one-time use)
        delete_option( $option_key );

        $user_id = intval( $stored['user_id'] );
        $user    = get_userdata( $user_id );

        if ( ! $user ) {
            return new WP_Error(
                'sso_user_not_found',
                __( 'User associated with this token no longer exists.', 'bpu' ),
                array( 'status' => 404 )
            );
        }

        // Build user profile payload — ACF fields with user meta fallback
        $acf_profile = array();
        if ( function_exists( 'get_fields' ) ) {
            $fields = get_fields( 'user_' . $user_id );
            if ( $fields ) {
                $acf_profile = $fields;
            }
        }

        $flat_keys = array(
            'first_name', 'last_name', 'phone_number', 'current_employment_status',
            'level_of_education', 'industry', 'industryfield_of_expertise',
            'years_of_experience', 'skills_separate', 'user_bio', 'residence', 'linkedin_profile',
        );
        foreach ( $flat_keys as $key ) {
            if ( empty( $acf_profile[ $key ] ) ) {
                $meta = get_user_meta( $user_id, $key, true );
                if ( $meta !== '' && $meta !== false ) {
                    $acf_profile[ $key ] = $meta;
                }
            }
        }

        $cv_id  = get_user_meta( $user_id, '_bpu_member_cv_id', true );
        $cv_url = $cv_id ? wp_get_attachment_url( $cv_id ) : '';

        // Generate JWT — embed profile so the Next.js app needs no extra API call
        $now = time();
        $jwt_payload = array(
            'user_id'      => $user_id,
            'username'     => $user->user_login,
            'email'        => $user->user_email,
            'display_name' => $user->display_name,
            'roles'        => $user->roles,
            'profile'      => $acf_profile ?: null,
            'cv_url'       => $cv_url ?: null,
            'iat'          => $now,
            'exp'          => $now + DAY_IN_SECONDS, // 24 hours
        );

        $jwt = $this->generate_jwt( $jwt_payload );

        return new WP_REST_Response( array(
            'success' => true,
            'user'    => array(
                'id'           => $user_id,
                'username'     => $user->user_login,
                'email'        => $user->user_email,
                'display_name' => $user->display_name,
                'roles'        => $user->roles,
                'profile'      => $acf_profile,
                'cv_url'       => $cv_url,
            ),
            'jwt'     => $jwt,
        ), 200 );
    }

    // ══════════════════════════════════════════════════════════════
    //  MEMBER PROFILE UPDATE
    // ══════════════════════════════════════════════════════════════

    // ══════════════════════════════════════════════════════════════
    //  IN-APP AUTH ENDPOINTS
    // ══════════════════════════════════════════════════════════════

    /**
     * POST /bpu/v1/auth/login — authenticate with username/password, return JWT.
     *
     * Rate-limited: 5 attempts per IP per 5 minutes.
     */
    public function handle_login( WP_REST_Request $request ) {
        $ip       = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
        $rate_key = 'bpu_login_rate_' . md5( $ip );
        $attempts = (int) get_transient( $rate_key );

        if ( $attempts >= 5 ) {
            return new WP_Error( 'too_many_attempts', __( 'Too many login attempts. Please wait 5 minutes.', 'bpu' ), array( 'status' => 429 ) );
        }

        $body     = $request->get_json_params();
        $username = sanitize_text_field( $body['username'] ?? '' );
        $password = $body['password'] ?? '';

        if ( empty( $username ) || empty( $password ) ) {
            return new WP_Error( 'missing_fields', __( 'Username and password are required.', 'bpu' ), array( 'status' => 400 ) );
        }

        $user = wp_authenticate( $username, $password );

        if ( is_wp_error( $user ) ) {
            set_transient( $rate_key, $attempts + 1, 5 * MINUTE_IN_SECONDS );
            return new WP_Error( 'invalid_credentials', __( 'Invalid username or password.', 'bpu' ), array( 'status' => 401 ) );
        }

        // Clear rate-limit counter on success.
        delete_transient( $rate_key );

        $jwt = $this->generate_jwt( array(
            'user_id'      => $user->ID,
            'username'     => $user->user_login,
            'email'        => $user->user_email,
            'display_name' => $user->display_name,
            'roles'        => array_values( (array) $user->roles ),
            'profile'      => get_field( 'profile_photo', 'user_' . $user->ID ) ?: '',
            'cv_url'       => get_field( 'cv_file', 'user_' . $user->ID ) ?: '',
            'iat'          => time(),
            'exp'          => time() + DAY_IN_SECONDS,
        ) );

        return rest_ensure_response( array(
            'jwt'          => $jwt,
            'display_name' => $user->display_name,
            'email'        => $user->user_email,
            'roles'        => array_values( (array) $user->roles ),
        ) );
    }

    /**
     * POST /bpu/v1/auth/register — create a WP user, save ACF fields, return JWT.
     */
    public function handle_register( WP_REST_Request $request ) {
        $body = $request->get_json_params();

        $username = sanitize_user( $body['username'] ?? '' );
        $email    = sanitize_email( $body['email'] ?? '' );
        $password = $body['password'] ?? '';

        if ( empty( $username ) || empty( $email ) || empty( $password ) ) {
            return new WP_Error( 'missing_fields', __( 'Username, email, and password are required.', 'bpu' ), array( 'status' => 400 ) );
        }

        // ── Honeypot: bots fill hidden fields, humans don't ──
        if ( ! empty( $body['website'] ) || ! empty( $body['_confirm_email'] ) ) {
            return new WP_Error( 'invalid_request', __( 'Registration failed.', 'bpu' ), array( 'status' => 400 ) );
        }

        // ── Rate limit: max 5 registrations per IP per hour ──
        $ip       = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
        $reg_key  = 'bpu_reg_rate_' . md5( $ip );
        $reg_hits = (int) get_transient( $reg_key );
        if ( $reg_hits >= 5 ) {
            return new WP_Error( 'too_many_attempts', __( 'Too many registration attempts. Please try again later.', 'bpu' ), array( 'status' => 429 ) );
        }
        set_transient( $reg_key, $reg_hits + 1, HOUR_IN_SECONDS );

        // ── Block URL-as-username (e.g. www.something.com) ──
        if ( preg_match( '/\.(com|uk|net|org|io|in|co|info|biz|xyz|top|site|online|store|shop|blogspot|wordpress)\b/i', $username ) ) {
            return new WP_Error( 'invalid_username', __( 'That username is not allowed.', 'bpu' ), array( 'status' => 400 ) );
        }
        if ( preg_match( '#https?://#i', $username ) ) {
            return new WP_Error( 'invalid_username', __( 'That username is not allowed.', 'bpu' ), array( 'status' => 400 ) );
        }

        // ── Block disposable / known spam email domains ──
        $disposable_domains = array(
            'mailinator.com', 'guerrillamail.com', 'throwam.com', 'tempmail.com',
            'yopmail.com', 'sharklasers.com', 'spam4.me', 'trashmail.com',
            'dispostable.com', 'maildrop.cc', 'fakeinbox.com', 'getnada.com',
            'discard.email', 'mailnull.com', 'spamgourmet.com', 'mytemp.email',
        );
        $email_domain = strtolower( substr( strrchr( $email, '@' ), 1 ) );
        if ( in_array( $email_domain, $disposable_domains, true ) ) {
            return new WP_Error( 'invalid_email', __( 'Please use a permanent email address to register.', 'bpu' ), array( 'status' => 400 ) );
        }

        if ( username_exists( $username ) ) {
            return new WP_Error( 'username_taken', __( 'That username is already taken.', 'bpu' ), array( 'status' => 409 ) );
        }

        if ( email_exists( $email ) ) {
            return new WP_Error( 'email_taken', __( 'An account with that email already exists.', 'bpu' ), array( 'status' => 409 ) );
        }

        $user_id = wp_create_user( $username, $password, $email );

        if ( is_wp_error( $user_id ) ) {
            return new WP_Error( 'register_failed', $user_id->get_error_message(), array( 'status' => 500 ) );
        }

        // Core WP display name fields.
        $first = sanitize_text_field( $body['first_name'] ?? '' );
        $last  = sanitize_text_field( $body['last_name'] ?? '' );
        wp_update_user( array(
            'ID'           => $user_id,
            'first_name'   => $first,
            'last_name'    => $last,
            'display_name' => trim( "$first $last" ) ?: $username,
        ) );

        // ACF field mapping: form key => ACF field key.
        $acf_map = array(
            'phone_number'         => 'phone_number',
            'birthday'             => 'birthday',
            'gender'               => 'what_is_your_gender',
            'sexuality'            => 'sexuality',
            'education'            => 'level_of_education',
            'ethnicity'            => 'ethnicity',
            'first_gen_immigrant'  => 'first_generation_uk_immigrant',
            'disability'           => 'do_you_have_a_disability',
            'other_disability'     => 'if_yes_please_specify',
            'employment_status'    => 'current_employment_status',
            'industry'             => 'industry',
            'field_of_expertise'   => 'industryfield_of_expertise',
            'expertise_not_listed' => 'if_expertise_not_listed_please_enter_it_here',
            'years_experience'     => 'years_of_experience',
            'skills'               => 'skills_separate',
            'country'              => 'country_location',
            'where_in_uk'          => 'where_in_the_uk',
            'city'                 => 'location_city',
            'user_bio'             => 'user_bio',
        );

        foreach ( $acf_map as $form_key => $acf_key ) {
            if ( isset( $body[ $form_key ] ) && $body[ $form_key ] !== '' ) {
                update_field( $acf_key, sanitize_text_field( $body[ $form_key ] ), 'user_' . $user_id );
            }
        }

        if ( isset( $body['sms_notifications'] ) ) {
            update_user_meta( $user_id, '_bpu_sms_notifications', $body['sms_notifications'] ? '1' : '0' );
        }

        $user = get_userdata( $user_id );

        $jwt = $this->generate_jwt( array(
            'user_id'      => $user_id,
            'username'     => $user->user_login,
            'email'        => $user->user_email,
            'display_name' => $user->display_name,
            'roles'        => array_values( (array) $user->roles ),
            'profile'      => '',
            'cv_url'       => '',
            'iat'          => time(),
            'exp'          => time() + DAY_IN_SECONDS,
        ) );

        $this->send_welcome_email( $user );

        return new WP_REST_Response( array(
            'jwt'          => $jwt,
            'display_name' => $user->display_name,
            'email'        => $user->user_email,
            'roles'        => array_values( (array) $user->roles ),
        ), 201 );
    }

    /**
     * POST /bpu/v1/auth/forgot-password — send password reset email.
     *
     * Accepts email or username. Always returns 200 to prevent user enumeration.
     * Rate-limited to 3 requests per IP per 15 minutes.
     */
    public function handle_forgot_password( WP_REST_Request $request ) {
        $ip       = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
        $rate_key = 'bpu_forgot_rate_' . md5( $ip );
        $attempts = (int) get_transient( $rate_key );
        if ( $attempts >= 3 ) {
            return new WP_REST_Response( array(
                'success' => true,
                'message' => 'If an account exists with that email, a reset link has been sent.',
            ), 200 );
        }
        set_transient( $rate_key, $attempts + 1, 15 * MINUTE_IN_SECONDS );

        $body  = $request->get_json_params();
        $login = sanitize_text_field( $body['email'] ?? '' );

        if ( empty( $login ) ) {
            return new WP_Error( 'bpu_missing', __( 'Email is required.', 'bpu' ), array( 'status' => 400 ) );
        }

        // Always respond with success to prevent user enumeration
        $user = is_email( $login )
            ? get_user_by( 'email', $login )
            : get_user_by( 'login', $login );

        if ( $user ) {
            $token   = bin2hex( random_bytes( 32 ) ); // 64 hex chars
            $expires = time() + HOUR_IN_SECONDS;

            update_user_meta( $user->ID, '_bpu_password_reset_token',   $token );
            update_user_meta( $user->ID, '_bpu_password_reset_expires', $expires );

            $app_url   = defined( 'BPU_APP_URL' ) ? BPU_APP_URL : 'https://app.blackprofessionals.uk';
            $reset_url = $app_url . '/reset-password?token=' . $token;

            $reset_tpl = $this->render_email_template( 'password_reset', array_merge( $this->user_vars( $user ), array(
                'reset_link' => $reset_url,
            ) ) );

            wp_mail(
                $user->user_email,
                $reset_tpl['subject'],
                $reset_tpl['html'],
                array( 'Content-Type: text/html; charset=UTF-8' )
            );
        }

        return new WP_REST_Response( array(
            'success' => true,
            'message' => 'If an account exists with that email, a reset link has been sent.',
        ), 200 );
    }

    /**
     * POST /bpu/v1/auth/reset-password — validate token and set new password.
     */
    public function handle_reset_password( WP_REST_Request $request ) {
        $body     = $request->get_json_params();
        $token    = sanitize_text_field( $body['token'] ?? '' );
        $password = $body['password'] ?? '';

        if ( empty( $token ) || empty( $password ) ) {
            return new WP_Error( 'bpu_missing', __( 'Token and password are required.', 'bpu' ), array( 'status' => 400 ) );
        }

        if ( strlen( $password ) < 8 ) {
            return new WP_Error( 'bpu_weak_password', __( 'Password must be at least 8 characters.', 'bpu' ), array( 'status' => 400 ) );
        }

        // Find user with this token
        $users = get_users( array(
            'meta_key'   => '_bpu_password_reset_token',
            'meta_value' => $token,
            'number'     => 1,
        ) );

        if ( empty( $users ) ) {
            return new WP_Error( 'bpu_invalid_token', __( 'Invalid or expired reset link.', 'bpu' ), array( 'status' => 400 ) );
        }

        $user    = $users[0];
        $expires = (int) get_user_meta( $user->ID, '_bpu_password_reset_expires', true );

        if ( time() > $expires ) {
            delete_user_meta( $user->ID, '_bpu_password_reset_token' );
            delete_user_meta( $user->ID, '_bpu_password_reset_expires' );
            return new WP_Error( 'bpu_token_expired', __( 'This reset link has expired. Please request a new one.', 'bpu' ), array( 'status' => 400 ) );
        }

        wp_set_password( $password, $user->ID );
        delete_user_meta( $user->ID, '_bpu_password_reset_token' );
        delete_user_meta( $user->ID, '_bpu_password_reset_expires' );

        return new WP_REST_Response( array(
            'success' => true,
            'message' => 'Your password has been updated. You can now sign in.',
        ), 200 );
    }

    /**
     * POST /bpu/v1/auth/forgot-password-sms — text a 6-digit verification
     * code to the phone number on file. Accepts email or username.
     * Always returns 200 to prevent user/phone enumeration.
     * Rate-limited to 3 requests per IP per 15 minutes.
     */
    public function handle_forgot_password_sms( WP_REST_Request $request ) {
        $ip       = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
        $rate_key = 'bpu_forgot_sms_rate_' . md5( $ip );
        $attempts = (int) get_transient( $rate_key );
        $generic  = array(
            'success' => true,
            'message' => 'If an account with a phone number on file exists, a verification code has been sent.',
        );
        if ( $attempts >= 3 ) {
            return new WP_REST_Response( $generic, 200 );
        }
        set_transient( $rate_key, $attempts + 1, 15 * MINUTE_IN_SECONDS );

        $body  = $request->get_json_params();
        $login = sanitize_text_field( $body['email'] ?? '' );

        if ( empty( $login ) ) {
            return new WP_Error( 'bpu_missing', __( 'Email is required.', 'bpu' ), array( 'status' => 400 ) );
        }

        $user = is_email( $login )
            ? get_user_by( 'email', $login )
            : get_user_by( 'login', $login );

        if ( $user ) {
            $phone = $this->normalize_phone_e164( (string) get_user_meta( $user->ID, 'phone_number', true ) );
            if ( $phone ) {
                $code = str_pad( (string) random_int( 0, 999999 ), 6, '0', STR_PAD_LEFT );
                set_transient( 'bpu_sms_otp_' . $user->ID, array(
                    'code_hash' => wp_hash_password( $code ),
                    'attempts'  => 0,
                ), 10 * MINUTE_IN_SECONDS );

                $this->send_sms( $phone, sprintf(
                    'Your Black Professionals United verification code is %s. It expires in 10 minutes. Never share this code with anyone.',
                    $code
                ) );
            }
        }

        return new WP_REST_Response( $generic, 200 );
    }

    /**
     * POST /bpu/v1/auth/verify-reset-code — verify the SMS OTP and set a new
     * password in one step. Accepts email/username, code and new password.
     */
    public function handle_verify_reset_code( WP_REST_Request $request ) {
        $ip       = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
        $rate_key = 'bpu_verify_sms_rate_' . md5( $ip );
        $attempts = (int) get_transient( $rate_key );
        if ( $attempts >= 10 ) {
            return new WP_Error( 'bpu_rate_limited', __( 'Too many attempts. Please try again later.', 'bpu' ), array( 'status' => 429 ) );
        }
        set_transient( $rate_key, $attempts + 1, 15 * MINUTE_IN_SECONDS );

        $body     = $request->get_json_params();
        $login    = sanitize_text_field( $body['email'] ?? '' );
        $code     = sanitize_text_field( $body['code'] ?? '' );
        $password = $body['password'] ?? '';

        if ( empty( $login ) || empty( $code ) || empty( $password ) ) {
            return new WP_Error( 'bpu_missing', __( 'Email, code and password are required.', 'bpu' ), array( 'status' => 400 ) );
        }
        if ( strlen( $password ) < 8 ) {
            return new WP_Error( 'bpu_weak_password', __( 'Password must be at least 8 characters.', 'bpu' ), array( 'status' => 400 ) );
        }

        $user = is_email( $login )
            ? get_user_by( 'email', $login )
            : get_user_by( 'login', $login );

        if ( ! $user ) {
            return new WP_Error( 'bpu_invalid_code', __( 'Invalid or expired code.', 'bpu' ), array( 'status' => 400 ) );
        }

        $otp_key = 'bpu_sms_otp_' . $user->ID;
        $otp     = get_transient( $otp_key );

        if ( ! is_array( $otp ) || empty( $otp['code_hash'] ) ) {
            return new WP_Error( 'bpu_invalid_code', __( 'Invalid or expired code. Please request a new one.', 'bpu' ), array( 'status' => 400 ) );
        }

        if ( (int) $otp['attempts'] >= 5 ) {
            delete_transient( $otp_key );
            return new WP_Error( 'bpu_too_many_attempts', __( 'Too many incorrect attempts. Please request a new code.', 'bpu' ), array( 'status' => 429 ) );
        }

        if ( ! wp_check_password( $code, $otp['code_hash'] ) ) {
            $otp['attempts'] = (int) $otp['attempts'] + 1;
            set_transient( $otp_key, $otp, 10 * MINUTE_IN_SECONDS );
            return new WP_Error( 'bpu_invalid_code', __( 'Incorrect code. Please try again.', 'bpu' ), array( 'status' => 400 ) );
        }

        wp_set_password( $password, $user->ID );
        delete_transient( $otp_key );

        return new WP_REST_Response( array(
            'success' => true,
            'message' => 'Your password has been updated. You can now sign in.',
        ), 200 );
    }

    /**
     * POST /bpu/v1/member/profile — update ACF profile fields for the JWT holder.
     */
    public function update_member_profile( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $body    = $request->get_json_params();

        $allowed = array(
            'first_name', 'last_name', 'phone_number', 'age_range',
            'birthday',
            'what_is_your_gender',
            'your_sexuality',
            'level_of_education', 'industry',
            'country_location', 'where_in_the_uk', 'location_city',
            'current_employment_status', 'industryfield_of_expertise',
            'expertise_not_listed',
            'years_of_experience', 'skills_separate', 'user_bio',
            'how_would_you_best_describe_your_ethnicity',
            'first-generation_immigrant',
            'do_you_have_any_disabilities_or_accessibility_needs_we_should_be_aware_of',
            'other_disability',
            // Passport / public profile fields
            'job_title', 'current_employer', 'profile_headline',
            'linkedin_url', 'open_to_opportunities',
            // Status fields
            'placement_scheme',
        );

        if ( ! function_exists( 'update_field' ) ) {
            return new WP_Error(
                'acf_missing',
                __( 'Advanced Custom Fields is not active.', 'bpu' ),
                array( 'status' => 500 )
            );
        }

        foreach ( $allowed as $field ) {
            if ( isset( $body[ $field ] ) ) {
                update_field( $field, sanitize_textarea_field( (string) $body[ $field ] ), 'user_' . $user_id );
            }
        }

        // Non-ACF user meta fields
        if ( isset( $body['mentorship_status'] ) ) {
            $valid  = array( 'Accepting Mentees', 'On Pause', 'Not Accepting', '' );
            $status = sanitize_text_field( (string) $body['mentorship_status'] );
            if ( in_array( $status, $valid, true ) ) {
                // 'Accepting Mentees' requires the user to have a Paired mentor profile
                if ( $status === 'Accepting Mentees' ) {
                    $current_user = get_userdata( $user_id );
                    if ( ! $current_user || ! in_array( 'mentor', (array) $current_user->roles, true ) ) {
                        return new WP_REST_Response( array(
                            'success'         => false,
                            'error'           => 'You must complete your Paired mentor profile before accepting mentees.',
                            'requires_paired' => true,
                            'redirect'        => '/paired/apply',
                        ), 400 );
                    }
                }
                update_user_meta( $user_id, '_bpu_mentorship_status', $status );
            }
        }

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    /**
     * POST /bpu/v1/member/history — save work experience, education, certifications manually.
     */
    public function update_member_history( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $body    = $request->get_json_params();

        if ( array_key_exists( 'experiences', $body ) ) {
            $experiences = is_array( $body['experiences'] ) ? array_map( function( $e ) {
                return array(
                    'title'       => sanitize_text_field( $e['title']       ?? '' ),
                    'company'     => sanitize_text_field( $e['company']     ?? '' ),
                    'start_date'  => sanitize_text_field( $e['start_date']  ?? '' ),
                    'end_date'    => sanitize_text_field( $e['end_date']    ?? '' ),
                    'is_current'  => ! empty( $e['is_current'] ),
                    'description' => sanitize_textarea_field( $e['description'] ?? '' ),
                );
            }, $body['experiences'] ) : array();
            update_user_meta( $user_id, 'bpu_experiences', $experiences );
        }

        if ( array_key_exists( 'educations', $body ) ) {
            $educations = is_array( $body['educations'] ) ? array_map( function( $e ) {
                return array(
                    'institution'   => sanitize_text_field( $e['institution']   ?? $e['institute'] ?? '' ),
                    'degree'        => sanitize_text_field( $e['degree']        ?? '' ),
                    'field_of_study'=> sanitize_text_field( $e['field_of_study']?? $e['field']    ?? '' ),
                    'start_year'    => sanitize_text_field( $e['start_year']    ?? '' ),
                    'end_year'      => sanitize_text_field( $e['end_year']      ?? '' ),
                );
            }, $body['educations'] ) : array();
            update_user_meta( $user_id, 'bpu_educations', $educations );
        }

        if ( array_key_exists( 'certifications', $body ) ) {
            $certs = is_array( $body['certifications'] ) ? array_map( function( $c ) {
                return array(
                    'name'   => sanitize_text_field( $c['name']   ?? '' ),
                    'issuer' => sanitize_text_field( $c['issuer'] ?? '' ),
                    'year'   => sanitize_text_field( $c['year']   ?? '' ),
                );
            }, $body['certifications'] ) : array();
            update_user_meta( $user_id, 'bpu_certifications', $certs );
        }

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    /**
     * POST /bpu/v1/member/message — send a direct message (email) to a member.
     */
    public function send_member_message( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $sender_id = intval( $payload['user_id'] );
        $sender    = get_userdata( $sender_id );
        $body      = $request->get_json_params();

        $to_username = sanitize_text_field( $body['to_username'] ?? '' );
        $subject     = sanitize_text_field( $body['subject']     ?? '' );
        $message     = sanitize_textarea_field( $body['message'] ?? '' );

        if ( ! $to_username || ! $subject || ! $message ) {
            return new WP_Error( 'missing_fields', __( 'to_username, subject and message are required.', 'bpu' ), array( 'status' => 400 ) );
        }

        $recipient = get_user_by( 'login', $to_username );
        if ( ! $recipient ) {
            return new WP_Error( 'user_not_found', __( 'Recipient not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        if ( $sender_id === $recipient->ID ) {
            return new WP_Error( 'self_message', __( 'You cannot message yourself.', 'bpu' ), array( 'status' => 400 ) );
        }

        $sender_name  = $sender ? ( $sender->display_name ?: $sender->user_login ) : 'A BPU member';
        $profile_url  = home_url( '/members/' . $sender->user_login );

        $email_body = sprintf(
            "Hi %s,\n\nYou have a new message from %s via Black Professionals UK.\n\nSubject: %s\n\n%s\n\n--\nView %s's profile: %s\n\nThis message was sent via the BPU member network. To reply, log in to your BPU account.\n",
            $recipient->display_name,
            $sender_name,
            $subject,
            $message,
            $sender_name,
            $profile_url
        );

        $sent = wp_mail(
            $recipient->user_email,
            '[BPU Message] ' . $subject,
            $email_body,
            array( 'From: Black Professionals UK <noreply@blackprofessionals.uk>' )
        );

        if ( ! $sent ) {
            return new WP_Error( 'mail_failed', __( 'Message could not be delivered.', 'bpu' ), array( 'status' => 500 ) );
        }

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    /**
     * POST /bpu/v1/member/testimonial — write a recommendation for a member.
     */
    public function create_member_testimonial( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $author_id = intval( $payload['user_id'] );
        $body      = $request->get_json_params();

        $to_username  = sanitize_text_field( $body['to_username']  ?? '' );
        $quote        = sanitize_textarea_field( $body['quote']    ?? '' );
        $author_name  = sanitize_text_field( $body['author_name']  ?? '' );
        $role         = sanitize_text_field( $body['role']         ?? '' );

        if ( ! $to_username || ! $quote || ! $author_name ) {
            return new WP_Error( 'missing_fields', __( 'to_username, quote and author_name are required.', 'bpu' ), array( 'status' => 400 ) );
        }

        $recipient = get_user_by( 'login', $to_username );
        if ( ! $recipient ) {
            return new WP_Error( 'user_not_found', __( 'Member not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        if ( $author_id === $recipient->ID ) {
            return new WP_Error( 'self_testimonial', __( 'You cannot recommend yourself.', 'bpu' ), array( 'status' => 400 ) );
        }

        $existing = get_user_meta( $recipient->ID, 'bpu_testimonials', true );
        $existing = is_array( $existing ) ? $existing : array();

        $existing[] = array(
            'quote'     => $quote,
            'author'    => $author_name,
            'role'      => $role,
            'author_id' => $author_id,
            'date'      => current_time( 'mysql' ),
        );

        update_user_meta( $recipient->ID, 'bpu_testimonials', $existing );

        return new WP_REST_Response( array(
            'success'     => true,
            'testimonial' => array(
                'quote'  => $quote,
                'author' => $author_name,
                'role'   => $role,
            ),
        ), 200 );
    }

    /**
     * POST /bpu/v1/member/endorse — toggle a skill endorsement for a member.
     * Returns { success, action: 'added'|'removed', skill, count, total }.
     */
    public function endorse_member_skill( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $endorser_id = intval( $payload['user_id'] );
        $body        = $request->get_json_params();

        $to_username = sanitize_text_field( $body['to_username'] ?? '' );
        $skill       = sanitize_text_field( $body['skill']       ?? '' );

        if ( ! $to_username || ! $skill ) {
            return new WP_Error( 'missing_fields', __( 'to_username and skill are required.', 'bpu' ), array( 'status' => 400 ) );
        }

        $recipient = get_user_by( 'login', $to_username );
        if ( ! $recipient ) {
            return new WP_Error( 'user_not_found', __( 'Member not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        if ( $endorser_id === $recipient->ID ) {
            return new WP_Error( 'self_endorse', __( 'You cannot endorse yourself.', 'bpu' ), array( 'status' => 400 ) );
        }

        $endorsements = get_user_meta( $recipient->ID, 'bpu_endorsements', true );
        if ( ! is_array( $endorsements ) ) {
            $endorsements = array();
        }

        $action     = 'added';
        $skill_count = 1;
        $found      = false;

        foreach ( $endorsements as &$entry ) {
            if ( $entry['skill'] === $skill ) {
                $found      = true;
                $ids        = is_array( $entry['endorser_ids'] ?? null ) ? $entry['endorser_ids'] : array();
                if ( in_array( $endorser_id, $ids, true ) ) {
                    $entry['endorser_ids'] = array_values( array_diff( $ids, array( $endorser_id ) ) );
                    $action = 'removed';
                } else {
                    $entry['endorser_ids'][] = $endorser_id;
                }
                $skill_count = count( $entry['endorser_ids'] );
                break;
            }
        }
        unset( $entry );

        if ( ! $found ) {
            $endorsements[] = array( 'skill' => $skill, 'endorser_ids' => array( $endorser_id ) );
        }

        update_user_meta( $recipient->ID, 'bpu_endorsements', $endorsements );

        $total = array_sum( array_map( function( $e ) {
            return count( is_array( $e['endorser_ids'] ?? null ) ? $e['endorser_ids'] : array() );
        }, $endorsements ) );

        return new WP_REST_Response( array(
            'success' => true,
            'action'  => $action,
            'skill'   => $skill,
            'count'   => $skill_count,
            'total'   => $total,
        ), 200 );
    }

    /**
     * POST /bpu/v1/member/mentorship-request
     * Send a mentorship intro request to a member who is 'Accepting Mentees'.
     */
    public function handle_mentorship_intro_request( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', 'Invalid or missing token.', array( 'status' => 401 ) );
        }

        $mentee_id    = intval( $payload['user_id'] );
        $body         = $request->get_json_params();
        $to_username  = sanitize_text_field( $body['to_username'] ?? '' );
        $career_stage = sanitize_text_field( $body['career_stage'] ?? '' );
        $goal         = sanitize_textarea_field( $body['goal'] ?? '' );

        if ( ! $to_username || ! $career_stage || ! $goal ) {
            return new WP_Error( 'missing_fields', 'to_username, career_stage and goal are required.', array( 'status' => 400 ) );
        }

        $mentor_user = get_user_by( 'login', $to_username );
        if ( ! $mentor_user ) {
            return new WP_Error( 'not_found', 'Member not found.', array( 'status' => 404 ) );
        }

        $mentor_id = $mentor_user->ID;

        // Gate: only allow if mentor is 'Accepting Mentees'
        $status = get_user_meta( $mentor_id, '_bpu_mentorship_status', true );
        if ( $status !== 'Accepting Mentees' ) {
            return new WP_Error( 'not_accepting', 'This member is not currently accepting mentorship requests.', array( 'status' => 403 ) );
        }

        if ( $mentee_id === $mentor_id ) {
            return new WP_Error( 'self_request', 'You cannot request mentorship from yourself.', array( 'status' => 400 ) );
        }

        $mentee      = get_userdata( $mentee_id );
        $mentee_name = $mentee ? ( trim( $mentee->display_name ) ?: $mentee->user_login ) : 'A BPU member';
        $mentee_email = $mentee ? $mentee->user_email : '';

        // Append to mentor's pending requests
        $requests = get_user_meta( $mentor_id, '_bpu_mentorship_requests', true );
        if ( ! is_array( $requests ) ) {
            $requests = array();
        }
        $requests[] = array(
            'mentee_id'    => $mentee_id,
            'mentee_name'  => $mentee_name,
            'mentee_email' => $mentee_email,
            'career_stage' => $career_stage,
            'goal'         => $goal,
            'requested_at' => current_time( 'c' ),
            'status'       => 'pending',
        );
        update_user_meta( $mentor_id, '_bpu_mentorship_requests', $requests );

        // Email to mentor
        $mentor_name  = trim( $mentor_user->display_name ) ?: $mentor_user->user_login;
        $mentor_email = $mentor_user->user_email;
        $subject      = '[BPU] New Mentorship Request from ' . $mentee_name;
        $message      = "Hi {$mentor_name},\n\n{$mentee_name} has sent you a mentorship request via Black Professionals UK.\n\nCareer Stage: {$career_stage}\n\nWhat they're looking for:\n{$goal}\n\n";
        if ( $mentee_email ) {
            $message .= "You can reply directly to {$mentee_name} at: {$mentee_email}\n\n";
        }
        $message .= "— The BPU Team\nhttps://web.blackprofessionals.uk";

        wp_mail( $mentor_email, $subject, $message, array( 'Reply-To: ' . $mentee_email ) );

        // Confirmation email to mentee
        wp_mail(
            $mentee_email,
            '[BPU] Your mentorship request has been sent',
            "Hi {$mentee_name},\n\nYour mentorship request to {$mentor_name} has been sent. They will follow up with you directly.\n\n— The BPU Team"
        );

        return new WP_REST_Response( array( 'success' => true, 'message' => 'Mentorship request sent.' ), 200 );
    }

    // ══════════════════════════════════════════════════════════════
    //  NETWORK FEED ENDPOINTS
    // ══════════════════════════════════════════════════════════════

    /**
     * Build the public response shape for a single bpu_network_post.
     * viewer_id of 0 means unauthenticated.
     */
    private function build_feed_post_response( int $post_id, int $viewer_id ): array {
        $post = get_post( $post_id );
        if ( ! $post || $post->post_type !== 'bpu_network_post' ) {
            return array();
        }

        $author    = get_userdata( $post->post_author );
        $acf       = function_exists( 'get_fields' ) ? ( get_fields( 'user_' . $post->post_author ) ?: array() ) : array();
        $photo_url = get_user_meta( $post->post_author, '_bpu_photo_url', true ) ?: null;
        $first     = ! empty( $acf['first_name'] ) ? $acf['first_name'] : ( $author->first_name ?? '' );
        $last      = ! empty( $acf['last_name'] )  ? $acf['last_name']  : ( $author->last_name  ?? '' );
        $dname     = trim( $first . ' ' . $last ) ?: ( $author->display_name ?? $author->user_login );
        $job_title = ! empty( $acf['job_title'] ) ? $acf['job_title'] : get_user_meta( $post->post_author, 'job_title', true );

        $reactions  = get_post_meta( $post_id, '_bpu_post_reactions', true );
        if ( ! is_array( $reactions ) ) $reactions = array( 'celebrate' => array(), 'insightful' => array(), 'support' => array() );
        foreach ( array( 'celebrate', 'insightful', 'support' ) as $t ) {
            if ( ! is_array( $reactions[ $t ] ?? null ) ) $reactions[ $t ] = array();
        }

        $user_reaction = null;
        if ( $viewer_id > 0 ) {
            foreach ( array( 'celebrate', 'insightful', 'support' ) as $t ) {
                if ( in_array( $viewer_id, $reactions[ $t ], true ) ) { $user_reaction = $t; break; }
            }
        }

        $poll_raw = get_post_meta( $post_id, '_bpu_post_poll', true );
        $poll     = null;
        if ( is_array( $poll_raw ) && ! empty( $poll_raw['options'] ) ) {
            $user_voted_idx = null;
            $total_votes    = 0;
            $opts           = array();
            foreach ( $poll_raw['options'] as $i => $opt ) {
                $voter_ids = is_array( $opt['voter_ids'] ?? null ) ? $opt['voter_ids'] : array();
                if ( $viewer_id > 0 && in_array( $viewer_id, $voter_ids, true ) ) {
                    $user_voted_idx = $i;
                }
                $count        = count( $voter_ids );
                $total_votes += $count;
                $opts[]       = array( 'text' => $opt['text'], 'votes' => $count );
            }
            $poll = array( 'options' => $opts, 'total_votes' => $total_votes, 'user_voted_index' => $user_voted_idx );
        }

        $raw_comments = get_post_meta( $post_id, '_bpu_post_comments', true );
        $comments     = array();
        if ( is_array( $raw_comments ) ) {
            foreach ( $raw_comments as $c ) {
                $comments[] = array(
                    'author_id'   => $c['author_id'],
                    'author_name' => $c['author_name'],
                    'author_photo'=> $c['author_photo'] ?? null,
                    'text'        => $c['text'],
                    'created_at'  => $c['created_at'],
                );
            }
        }

        $bookmarks   = get_post_meta( $post_id, '_bpu_post_bookmarks', true );
        $is_bookmarked = $viewer_id > 0 && is_array( $bookmarks ) && in_array( $viewer_id, $bookmarks, true );

        $created_ts = strtotime( $post->post_date );
        $diff       = time() - $created_ts;
        if ( $diff < 3600 )       $timestamp = max( 1, round( $diff / 60 ) ) . ' min ago';
        elseif ( $diff < 86400 )  $timestamp = round( $diff / 3600 ) . 'h ago';
        elseif ( $diff < 604800 ) $timestamp = round( $diff / 86400 ) . 'd ago';
        else                      $timestamp = date( 'j M Y', $created_ts );

        return array(
            'id'             => $post_id,
            'author_id'      => (int) $post->post_author,
            'author_username'=> $author->user_login ?? '',
            'author_name'    => $dname,
            'author_title'   => $job_title ?: '',
            'author_photo'   => $photo_url,
            'timestamp'      => $timestamp,
            'created_at'     => $post->post_date,
            'category'       => get_post_meta( $post_id, '_bpu_post_category', true ) ?: 'General',
            'content'        => $post->post_content,
            'hashtags'       => (array) ( get_post_meta( $post_id, '_bpu_post_hashtags', true ) ?: array() ),
            'reactions'      => array(
                'celebrate'  => count( $reactions['celebrate'] ),
                'insightful' => count( $reactions['insightful'] ),
                'support'    => count( $reactions['support'] ),
            ),
            'user_reaction'  => $user_reaction,
            'poll'           => $poll,
            'comments'       => $comments,
            'is_bookmarked'  => $is_bookmarked,
            'is_own'         => $viewer_id > 0 && (int) $post->post_author === $viewer_id,
        );
    }

    /**
     * GET /bpu/v1/feed — paginated list of network posts.
     * Query params: filter (connections|all|mine|saved), category, sort, search, hashtag, page, per_page
     */
    public function get_feed_posts( WP_REST_Request $request ) {
        $payload   = $this->verify_jwt_bearer( $request );
        $viewer_id = ( $payload && ! empty( $payload['user_id'] ) ) ? intval( $payload['user_id'] ) : 0;

        $filter    = sanitize_text_field( $request->get_param( 'filter' )   ?? 'all' );
        $category  = sanitize_text_field( $request->get_param( 'category' ) ?? '' );
        $sort      = sanitize_text_field( $request->get_param( 'sort' )     ?? 'recent' );
        $search    = sanitize_text_field( $request->get_param( 'search' )   ?? '' );
        $hashtag   = sanitize_text_field( $request->get_param( 'hashtag' )  ?? '' );
        $page      = max( 1, intval( $request->get_param( 'page' )     ?? 1 ) );
        $per_page  = min( 20, max( 1, intval( $request->get_param( 'per_page' ) ?? 10 ) ) );

        $args = array(
            'post_type'      => 'bpu_network_post',
            'post_status'    => 'publish',
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => array(),
        );

        // Author filter
        if ( $viewer_id > 0 ) {
            if ( $filter === 'connections' ) {
                $connections = get_user_meta( $viewer_id, '_bpu_connections', true );
                $conn_ids    = array( $viewer_id );
                if ( is_array( $connections ) ) {
                    foreach ( $connections as $c ) {
                        if ( ( $c['status'] ?? '' ) === 'accepted' ) $conn_ids[] = intval( $c['user_id'] );
                    }
                }
                $args['author__in'] = $conn_ids;
            } elseif ( $filter === 'mine' ) {
                $args['author__in'] = array( $viewer_id );
            } elseif ( $filter === 'saved' ) {
                global $wpdb;
                $saved_ids = $wpdb->get_col( $wpdb->prepare(
                    "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_bpu_post_bookmarks' AND meta_value LIKE %s",
                    '%"' . $viewer_id . '"%'
                ) );
                if ( empty( $saved_ids ) ) {
                    return new WP_REST_Response( array( 'posts' => array(), 'total' => 0, 'pages' => 0 ), 200 );
                }
                $args['post__in'] = array_map( 'intval', $saved_ids );
            }
        } else {
            // Unauthenticated: always show all
            $filter = 'all';
        }

        // Category filter
        if ( $category && $category !== 'ALL' ) {
            $args['meta_query'][] = array( 'key' => '_bpu_post_category', 'value' => $category, 'compare' => '=' );
        }

        // Hashtag filter
        if ( $hashtag ) {
            $args['meta_query'][] = array( 'key' => '_bpu_post_hashtags', 'value' => $hashtag, 'compare' => 'LIKE' );
        }

        // Search
        if ( $search ) {
            $args['s'] = $search;
        }

        // Sort by top engagement: we sort after fetching (limited by per_page*2 window)
        if ( $sort === 'top' ) {
            $args['posts_per_page'] = $per_page * 3;
            $args['paged']          = 1;
        }

        $query = new WP_Query( $args );
        $posts = $query->posts;

        if ( $sort === 'top' ) {
            usort( $posts, function( $a, $b ) {
                $score_a = $this->get_post_engagement_score( $a->ID );
                $score_b = $this->get_post_engagement_score( $b->ID );
                return $score_b - $score_a;
            } );
            $posts = array_slice( $posts, ( $page - 1 ) * $per_page, $per_page );
        }

        $result = array_map( function( $p ) use ( $viewer_id ) {
            return $this->build_feed_post_response( $p->ID, $viewer_id );
        }, $posts );

        return new WP_REST_Response( array(
            'posts' => $result,
            'total' => (int) $query->found_posts,
            'pages' => (int) $query->max_num_pages ?: 1,
        ), 200 );
    }

    private function get_post_engagement_score( int $post_id ): int {
        $reactions = get_post_meta( $post_id, '_bpu_post_reactions', true );
        $score     = 0;
        if ( is_array( $reactions ) ) {
            foreach ( $reactions as $ids ) {
                $score += is_array( $ids ) ? count( $ids ) : 0;
            }
        }
        $comments = get_post_meta( $post_id, '_bpu_post_comments', true );
        $score   += is_array( $comments ) ? count( $comments ) : 0;
        return $score;
    }

    /**
     * POST /bpu/v1/feed — create a new network post.
     */
    public function create_feed_post( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'unauthorized', 'Invalid token.', array( 'status' => 401 ) );
        }

        $author_id = intval( $payload['user_id'] );
        $body      = $request->get_json_params();

        $content  = sanitize_textarea_field( $body['content'] ?? '' );
        $category = sanitize_text_field( $body['category']  ?? 'General' );
        $hashtags = array_map( 'sanitize_text_field', (array) ( $body['hashtags'] ?? array() ) );
        $poll_raw = $body['poll'] ?? null;

        if ( strlen( $content ) < 10 ) {
            return new WP_Error( 'too_short', 'Content must be at least 10 characters.', array( 'status' => 400 ) );
        }

        $post_id = wp_insert_post( array(
            'post_type'    => 'bpu_network_post',
            'post_status'  => 'publish',
            'post_content' => $content,
            'post_author'  => $author_id,
            'post_title'   => 'Network post by user ' . $author_id,
        ), true );

        if ( is_wp_error( $post_id ) ) {
            return new WP_Error( 'create_failed', 'Could not create post.', array( 'status' => 500 ) );
        }

        update_post_meta( $post_id, '_bpu_post_category', $category );
        update_post_meta( $post_id, '_bpu_post_hashtags', $hashtags );
        update_post_meta( $post_id, '_bpu_post_reactions', array( 'celebrate' => array(), 'insightful' => array(), 'support' => array() ) );
        update_post_meta( $post_id, '_bpu_post_comments', array() );
        update_post_meta( $post_id, '_bpu_post_bookmarks', array() );

        if ( is_array( $poll_raw ) && ! empty( $poll_raw['options'] ) ) {
            $opts = array();
            foreach ( array_slice( (array) $poll_raw['options'], 0, 4 ) as $opt ) {
                $text = sanitize_text_field( is_array( $opt ) ? ( $opt['text'] ?? $opt ) : $opt );
                if ( $text ) $opts[] = array( 'text' => $text, 'voter_ids' => array() );
            }
            if ( count( $opts ) >= 2 ) {
                update_post_meta( $post_id, '_bpu_post_poll', array( 'options' => $opts ) );
            }
        }

        return new WP_REST_Response( $this->build_feed_post_response( $post_id, $author_id ), 201 );
    }

    /**
     * POST /bpu/v1/feed/{id}/react — toggle reaction.
     * Body: { type: 'celebrate'|'insightful'|'support' }
     */
    public function react_to_feed_post( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'unauthorized', 'Invalid token.', array( 'status' => 401 ) );
        }

        $user_id  = intval( $payload['user_id'] );
        $post_id  = intval( $request->get_param( 'id' ) );
        $body     = $request->get_json_params();
        $type     = sanitize_text_field( $body['type'] ?? '' );

        if ( ! in_array( $type, array( 'celebrate', 'insightful', 'support' ), true ) ) {
            return new WP_Error( 'invalid_type', 'type must be celebrate, insightful, or support.', array( 'status' => 400 ) );
        }

        $post = get_post( $post_id );
        if ( ! $post || $post->post_type !== 'bpu_network_post' ) {
            return new WP_Error( 'not_found', 'Post not found.', array( 'status' => 404 ) );
        }

        $reactions = get_post_meta( $post_id, '_bpu_post_reactions', true );
        if ( ! is_array( $reactions ) ) $reactions = array( 'celebrate' => array(), 'insightful' => array(), 'support' => array() );
        foreach ( array( 'celebrate', 'insightful', 'support' ) as $t ) {
            if ( ! is_array( $reactions[ $t ] ?? null ) ) $reactions[ $t ] = array();
        }

        // Remove from any existing reaction first
        foreach ( array( 'celebrate', 'insightful', 'support' ) as $t ) {
            $reactions[ $t ] = array_values( array_diff( $reactions[ $t ], array( $user_id ) ) );
        }

        // Toggle: if same type, just removed; if different, add
        $action = 'removed';
        $existing_reaction = null;
        foreach ( array( 'celebrate', 'insightful', 'support' ) as $t ) {
            if ( in_array( $user_id, get_post_meta( $post_id, '_bpu_post_reactions', true )[ $t ] ?? array(), true ) ) {
                $existing_reaction = $t; break;
            }
        }

        if ( $existing_reaction !== $type ) {
            $reactions[ $type ][] = $user_id;
            $action = 'added';
        }

        update_post_meta( $post_id, '_bpu_post_reactions', $reactions );

        return new WP_REST_Response( array(
            'success'      => true,
            'action'       => $action,
            'type'         => $type,
            'counts'       => array(
                'celebrate'  => count( $reactions['celebrate'] ),
                'insightful' => count( $reactions['insightful'] ),
                'support'    => count( $reactions['support'] ),
            ),
            'user_reaction' => $action === 'added' ? $type : null,
        ), 200 );
    }

    /**
     * POST /bpu/v1/feed/{id}/comment — add a comment.
     * Body: { text: string }
     */
    public function comment_on_feed_post( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'unauthorized', 'Invalid token.', array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $post_id = intval( $request->get_param( 'id' ) );
        $body    = $request->get_json_params();
        $text    = sanitize_textarea_field( $body['text'] ?? '' );

        if ( strlen( $text ) < 2 ) {
            return new WP_Error( 'too_short', 'Comment is too short.', array( 'status' => 400 ) );
        }

        $post = get_post( $post_id );
        if ( ! $post || $post->post_type !== 'bpu_network_post' ) {
            return new WP_Error( 'not_found', 'Post not found.', array( 'status' => 404 ) );
        }

        $author    = get_userdata( $user_id );
        $acf       = function_exists( 'get_fields' ) ? ( get_fields( 'user_' . $user_id ) ?: array() ) : array();
        $first     = ! empty( $acf['first_name'] ) ? $acf['first_name'] : ( $author->first_name ?? '' );
        $last      = ! empty( $acf['last_name'] )  ? $acf['last_name']  : ( $author->last_name  ?? '' );
        $dname     = trim( $first . ' ' . $last ) ?: ( $author->display_name ?? $author->user_login );
        $photo_url = get_user_meta( $user_id, '_bpu_photo_url', true ) ?: null;

        $comments   = get_post_meta( $post_id, '_bpu_post_comments', true );
        if ( ! is_array( $comments ) ) $comments = array();

        $new_comment = array(
            'author_id'    => $user_id,
            'author_name'  => $dname,
            'author_photo' => $photo_url,
            'text'         => $text,
            'created_at'   => current_time( 'c' ),
        );
        $comments[] = $new_comment;
        update_post_meta( $post_id, '_bpu_post_comments', $comments );

        return new WP_REST_Response( array( 'success' => true, 'comment' => $new_comment ), 201 );
    }

    /**
     * POST /bpu/v1/feed/{id}/bookmark — toggle bookmark.
     */
    public function bookmark_feed_post( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'unauthorized', 'Invalid token.', array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $post_id = intval( $request->get_param( 'id' ) );

        $post = get_post( $post_id );
        if ( ! $post || $post->post_type !== 'bpu_network_post' ) {
            return new WP_Error( 'not_found', 'Post not found.', array( 'status' => 404 ) );
        }

        $bookmarks = get_post_meta( $post_id, '_bpu_post_bookmarks', true );
        if ( ! is_array( $bookmarks ) ) $bookmarks = array();

        if ( in_array( $user_id, $bookmarks, true ) ) {
            $bookmarks = array_values( array_diff( $bookmarks, array( $user_id ) ) );
            $action    = 'removed';
        } else {
            $bookmarks[] = $user_id;
            $action      = 'added';
        }

        update_post_meta( $post_id, '_bpu_post_bookmarks', $bookmarks );

        return new WP_REST_Response( array( 'success' => true, 'action' => $action, 'is_bookmarked' => $action === 'added' ), 200 );
    }

    /**
     * POST /bpu/v1/feed/{id}/vote — vote on a poll option.
     * Body: { option_index: int }
     */
    public function vote_on_feed_poll( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'unauthorized', 'Invalid token.', array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $post_id = intval( $request->get_param( 'id' ) );
        $body    = $request->get_json_params();
        $idx     = intval( $body['option_index'] ?? -1 );

        $post = get_post( $post_id );
        if ( ! $post || $post->post_type !== 'bpu_network_post' ) {
            return new WP_Error( 'not_found', 'Post not found.', array( 'status' => 404 ) );
        }

        $poll = get_post_meta( $post_id, '_bpu_post_poll', true );
        if ( ! is_array( $poll ) || empty( $poll['options'] ) ) {
            return new WP_Error( 'no_poll', 'This post has no poll.', array( 'status' => 400 ) );
        }

        if ( $idx < 0 || $idx >= count( $poll['options'] ) ) {
            return new WP_Error( 'invalid_option', 'Invalid poll option index.', array( 'status' => 400 ) );
        }

        // Check if already voted
        foreach ( $poll['options'] as $opt ) {
            if ( is_array( $opt['voter_ids'] ?? null ) && in_array( $user_id, $opt['voter_ids'], true ) ) {
                return new WP_Error( 'already_voted', 'You have already voted on this poll.', array( 'status' => 409 ) );
            }
        }

        $poll['options'][ $idx ]['voter_ids'][] = $user_id;
        update_post_meta( $post_id, '_bpu_post_poll', $poll );

        // Build response
        $total_votes = 0;
        $opts        = array();
        foreach ( $poll['options'] as $i => $opt ) {
            $count        = count( is_array( $opt['voter_ids'] ?? null ) ? $opt['voter_ids'] : array() );
            $total_votes += $count;
            $opts[]       = array( 'text' => $opt['text'], 'votes' => $count );
        }

        return new WP_REST_Response( array(
            'success'          => true,
            'user_voted_index' => $idx,
            'poll'             => array( 'options' => $opts, 'total_votes' => $total_votes, 'user_voted_index' => $idx ),
        ), 200 );
    }

    // ══════════════════════════════════════════════════════════════
    //  CONNECTION ENDPOINTS
    // ══════════════════════════════════════════════════════════════

    /**
     * GET /bpu/v1/member/connection-status/{username}
     * Returns the connection status between the JWT viewer and the target member.
     * Unauthenticated requests always return 'not_connected'.
     * Statuses: not_connected | pending_sent | pending_received | connected
     */
    public function get_connection_status( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_REST_Response( array( 'status' => 'not_connected' ), 200 );
        }

        $viewer_id = intval( $payload['user_id'] );
        $username  = $request->get_param( 'username' );
        $target    = get_user_by( 'login', $username );

        if ( ! $target ) {
            return new WP_Error( 'not_found', 'Member not found.', array( 'status' => 404 ) );
        }

        if ( $viewer_id === $target->ID ) {
            return new WP_REST_Response( array( 'status' => 'self' ), 200 );
        }

        $connections = get_user_meta( $viewer_id, '_bpu_connections', true );
        if ( ! is_array( $connections ) ) {
            return new WP_REST_Response( array( 'status' => 'not_connected' ), 200 );
        }

        foreach ( $connections as $c ) {
            if ( intval( $c['user_id'] ) === $target->ID ) {
                if ( $c['status'] === 'accepted' ) {
                    return new WP_REST_Response( array( 'status' => 'connected' ), 200 );
                }
                if ( $c['status'] === 'pending' ) {
                    $status = $c['direction'] === 'sent' ? 'pending_sent' : 'pending_received';
                    return new WP_REST_Response( array( 'status' => $status ), 200 );
                }
            }
        }

        return new WP_REST_Response( array( 'status' => 'not_connected' ), 200 );
    }

    /**
     * POST /bpu/v1/member/connect
     * Actions: send | withdraw | accept | decline
     * Body: { action, to_username } for send/withdraw; { action, from_username } for accept/decline
     */
    public function handle_connection_action( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', 'Invalid or missing token.', array( 'status' => 401 ) );
        }

        $actor_id = intval( $payload['user_id'] );
        $body     = $request->get_json_params();
        $action   = sanitize_text_field( $body['action'] ?? '' );

        if ( ! in_array( $action, array( 'send', 'withdraw', 'accept', 'decline' ), true ) ) {
            return new WP_Error( 'invalid_action', 'action must be send, withdraw, accept, or decline.', array( 'status' => 400 ) );
        }

        // Resolve the other user
        if ( in_array( $action, array( 'send', 'withdraw' ), true ) ) {
            $other_username = sanitize_text_field( $body['to_username'] ?? '' );
        } else {
            $other_username = sanitize_text_field( $body['from_username'] ?? '' );
        }

        if ( ! $other_username ) {
            return new WP_Error( 'missing_username', 'to_username or from_username is required.', array( 'status' => 400 ) );
        }

        $other_user = get_user_by( 'login', $other_username );
        if ( ! $other_user ) {
            return new WP_Error( 'not_found', 'Member not found.', array( 'status' => 404 ) );
        }

        $other_id = $other_user->ID;

        if ( $actor_id === $other_id ) {
            return new WP_Error( 'self_connect', 'You cannot connect with yourself.', array( 'status' => 400 ) );
        }

        $actor_connections = get_user_meta( $actor_id, '_bpu_connections', true );
        $other_connections = get_user_meta( $other_id, '_bpu_connections', true );
        if ( ! is_array( $actor_connections ) ) $actor_connections = array();
        if ( ! is_array( $other_connections ) ) $other_connections = array();

        $actor_entry_idx = null;
        $other_entry_idx = null;
        foreach ( $actor_connections as $i => $c ) {
            if ( intval( $c['user_id'] ) === $other_id ) { $actor_entry_idx = $i; break; }
        }
        foreach ( $other_connections as $i => $c ) {
            if ( intval( $c['user_id'] ) === $actor_id ) { $other_entry_idx = $i; break; }
        }

        $actor_user = get_userdata( $actor_id );

        if ( $action === 'send' ) {
            if ( $actor_entry_idx !== null ) {
                return new WP_Error( 'already_exists', 'A connection request already exists.', array( 'status' => 409 ) );
            }

            $context = sanitize_text_field( $body['context'] ?? 'Peer Professional' );
            $note    = sanitize_textarea_field( $body['note'] ?? '' );
            $now     = current_time( 'c' );

            $actor_connections[] = array(
                'user_id'    => $other_id,
                'status'     => 'pending',
                'direction'  => 'sent',
                'context'    => $context,
                'note'       => $note,
                'created_at' => $now,
            );
            $other_connections[] = array(
                'user_id'    => $actor_id,
                'status'     => 'pending',
                'direction'  => 'received',
                'context'    => $context,
                'note'       => $note,
                'created_at' => $now,
            );

            update_user_meta( $actor_id, '_bpu_connections', $actor_connections );
            update_user_meta( $other_id, '_bpu_connections', $other_connections );

            // Email notification to recipient
            $actor_name  = trim( $actor_user->display_name ) ?: $actor_user->user_login;
            $other_name  = trim( $other_user->display_name ) ?: $other_user->user_login;
            $other_email = $other_user->user_email;
            $profile_url = 'https://web.blackprofessionals.uk/members/' . $actor_user->user_login;
            $subject     = '[BPU] ' . $actor_name . ' wants to connect with you';
            $msg         = "Hi {$other_name},\n\n{$actor_name} has sent you a connection request on Black Professionals UK.\n\nContext: {$context}\n";
            if ( $note ) {
                $msg .= "\nPersonal note:\n\"{$note}\"\n";
            }
            $msg .= "\nView their profile: {$profile_url}\n\n— The BPU Team\nhttps://web.blackprofessionals.uk";
            wp_mail( $other_email, $subject, $msg );

            return new WP_REST_Response( array( 'success' => true, 'status' => 'pending_sent' ), 200 );
        }

        if ( $action === 'withdraw' ) {
            if ( $actor_entry_idx === null || ( $actor_connections[ $actor_entry_idx ]['direction'] ?? '' ) !== 'sent' ) {
                return new WP_Error( 'not_found', 'No pending sent request found.', array( 'status' => 404 ) );
            }
            array_splice( $actor_connections, $actor_entry_idx, 1 );
            update_user_meta( $actor_id, '_bpu_connections', array_values( $actor_connections ) );

            if ( $other_entry_idx !== null ) {
                array_splice( $other_connections, $other_entry_idx, 1 );
                update_user_meta( $other_id, '_bpu_connections', array_values( $other_connections ) );
            }

            return new WP_REST_Response( array( 'success' => true, 'status' => 'not_connected' ), 200 );
        }

        if ( $action === 'accept' ) {
            if ( $actor_entry_idx === null || ( $actor_connections[ $actor_entry_idx ]['direction'] ?? '' ) !== 'received' ) {
                return new WP_Error( 'not_found', 'No pending received request found.', array( 'status' => 404 ) );
            }
            $actor_connections[ $actor_entry_idx ]['status']    = 'accepted';
            $actor_connections[ $actor_entry_idx ]['accepted_at'] = current_time( 'c' );
            update_user_meta( $actor_id, '_bpu_connections', $actor_connections );

            if ( $other_entry_idx !== null ) {
                $other_connections[ $other_entry_idx ]['status']    = 'accepted';
                $other_connections[ $other_entry_idx ]['accepted_at'] = current_time( 'c' );
                update_user_meta( $other_id, '_bpu_connections', $other_connections );
            }

            // Email notification to original requester
            $actor_name  = trim( $actor_user->display_name ) ?: $actor_user->user_login;
            $other_name  = trim( $other_user->display_name ) ?: $other_user->user_login;
            $other_email = $other_user->user_email;
            $profile_url = 'https://web.blackprofessionals.uk/members/' . $actor_user->user_login;
            wp_mail(
                $other_email,
                '[BPU] ' . $actor_name . ' accepted your connection request',
                "Hi {$other_name},\n\n{$actor_name} has accepted your connection request on Black Professionals UK.\n\nView their profile: {$profile_url}\n\n— The BPU Team"
            );

            return new WP_REST_Response( array( 'success' => true, 'status' => 'connected' ), 200 );
        }

        if ( $action === 'decline' ) {
            if ( $actor_entry_idx !== null ) {
                array_splice( $actor_connections, $actor_entry_idx, 1 );
                update_user_meta( $actor_id, '_bpu_connections', array_values( $actor_connections ) );
            }
            if ( $other_entry_idx !== null ) {
                array_splice( $other_connections, $other_entry_idx, 1 );
                update_user_meta( $other_id, '_bpu_connections', array_values( $other_connections ) );
            }
            return new WP_REST_Response( array( 'success' => true, 'status' => 'not_connected' ), 200 );
        }

        return new WP_Error( 'invalid_action', 'Unknown action.', array( 'status' => 400 ) );
    }

    // ══════════════════════════════════════════════════════════════
    //  PUBLIC MEMBER PROFILE ENDPOINTS
    // ══════════════════════════════════════════════════════════════

    /**
     * Build a sanitised public profile array for a given WP_User object.
     * Used by both the single-member and directory endpoints.
     *
     * @param WP_User $user
     * @param bool    $include_cv  Include CV-parsed arrays (slower; skip for list view).
     * @return array
     */
    private function build_public_member_profile( WP_User $user, $include_cv = true ) {
        $user_id = $user->ID;

        // ACF fields
        $acf = array();
        if ( function_exists( 'get_fields' ) ) {
            $raw = get_fields( 'user_' . $user_id );
            if ( $raw ) {
                $acf = $raw;
            }
        }

        // Helper: pull value from ACF first, then raw user meta.
        $get = function( $key ) use ( $user_id, $acf ) {
            if ( ! empty( $acf[ $key ] ) ) {
                return $acf[ $key ];
            }
            $meta = get_user_meta( $user_id, $key, true );
            return ( $meta !== '' && $meta !== false ) ? $meta : null;
        };

        // Roles
        $roles           = (array) $user->roles;
        $is_pro          = in_array( 'bpu_pro', $roles, true ) || in_array( 'bpu_pro_member', $roles, true );
        $is_mentor       = in_array( 'bpu_mentor', $roles, true );
        $is_paired_mentor = in_array( 'mentor', $roles, true ); // Paired-specific role

        // Profile photo: custom upload first, then null (let front-end fall back to Gravatar)
        $photo_url       = get_user_meta( $user_id, '_bpu_photo_url',       true ) ?: null;
        $cover_photo_url = get_user_meta( $user_id, '_bpu_cover_photo_url', true ) ?: null;

        // Display name: prefer first+last, fall back to user_login
        $first = $get( 'first_name' ) ?: $user->first_name;
        $last  = $get( 'last_name' )  ?: $user->last_name;
        $display_name = trim( $first . ' ' . $last );
        if ( ! $display_name ) {
            $display_name = $user->display_name ?: $user->user_login;
        }

        $data = array(
            'id'                      => $user_id,
            'username'                => $user->user_nicename, // URL slug — always safe; profile lookup handles login/slug/id
            'user_login'              => $user->user_login,
            'display_name'            => $display_name,
            'photo_url'               => $photo_url,
            'cover_photo_url'         => $cover_photo_url,
            // Passport
            'job_title'               => $get( 'job_title' ),
            'current_employer'        => $get( 'current_employer' ),
            'profile_headline'        => $get( 'profile_headline' ),
            'linkedin_url'            => $get( 'linkedin_url' ),
            'open_to_opportunities'   => $get( 'open_to_opportunities' ),
            // Location
            'location_city'           => $get( 'location_city' ),
            'where_in_the_uk'         => $get( 'where_in_the_uk' ),
            'country_location'        => $get( 'country_location' ),
            // Career
            'industry'                => $get( 'industry' ),
            'industryfield_of_expertise' => $get( 'industryfield_of_expertise' ),
            'years_of_experience'     => $get( 'years_of_experience' ),
            'skills_separate'         => $get( 'skills_separate' ),
            'level_of_education'      => $get( 'level_of_education' ),
            // Bio
            'user_bio'                => $get( 'user_bio' ),
            // Status fields
            'placement_scheme'        => $get( 'placement_scheme' ),
            'mentorship_status'       => get_user_meta( $user_id, '_bpu_mentorship_status', true ) ?: null,
            // Membership
            'is_pro'                  => $is_pro,
            'is_paired_mentor'        => $is_paired_mentor,
            'roles'                   => array_values( $roles ),
            'member_since'            => date( 'Y-m-d', strtotime( $user->user_registered ) ),
        );

        // Endorsements — public counts only (endorser IDs are never exposed)
        $raw_endorsements = get_user_meta( $user_id, 'bpu_endorsements', true );
        if ( is_array( $raw_endorsements ) && ! empty( $raw_endorsements ) ) {
            $endorsements = array();
            $total        = 0;
            foreach ( $raw_endorsements as $entry ) {
                $count          = is_array( $entry['endorser_ids'] ?? null ) ? count( $entry['endorser_ids'] ) : 0;
                $total         += $count;
                $endorsements[] = array( 'skill' => $entry['skill'], 'count' => $count );
            }
            $data['endorsements']       = $endorsements;
            $data['total_endorsements'] = $total;
        } else {
            $data['endorsements']       = array();
            $data['total_endorsements'] = 0;
        }

        if ( $include_cv ) {
            $experiences    = get_user_meta( $user_id, 'bpu_experiences',    true );
            $educations     = get_user_meta( $user_id, 'bpu_educations',     true );
            $certifications = get_user_meta( $user_id, 'bpu_certifications', true );
            $testimonials   = get_user_meta( $user_id, 'bpu_testimonials',   true );

            $data['experiences']    = is_array( $experiences )    ? $experiences    : array();
            $data['educations']     = is_array( $educations )     ? $educations     : array();
            $data['certifications'] = is_array( $certifications ) ? $certifications : array();
            $data['testimonials']   = is_array( $testimonials )   ? $testimonials   : array();
        }

        return $data;
    }

    /**
     * GET /bpu/v1/member/{username} — public profile for a single member.
     * No authentication required; only non-sensitive fields are returned.
     */
    public function get_public_member_profile( WP_REST_Request $request ) {
        $username = trim( $request->get_param( 'u' ) );
        if ( ctype_digit( $username ) ) {
            $user = get_user_by( 'id', intval( $username ) )
                 ?: get_user_by( 'slug', $username )
                 ?: get_user_by( 'login', $username );
        } else {
            $user = get_user_by( 'slug',  $username )
                 ?: get_user_by( 'login', $username )
                 ?: get_user_by( 'email', $username );
        }

        if ( ! $user ) {
            return new WP_Error( 'bpu_member_not_found', __( 'Member not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        return new WP_REST_Response( $this->build_public_member_profile( $user, true ), 200 );
    }

    /**
     * GET /bpu/v1/members — public directory listing.
     *
     * Query params:
     *   search   — string: matched against display_name / first_name / last_name / user_login
     *   sector   — string: matched against the 'industry' ACF field (user meta)
     *   featured — '1': only users with _bpu_featured meta = '1'
     *   page     — int (default 1)
     *   per_page — int (default 12, max 50)
     *
     * Responds with X-WP-Total and X-WP-TotalPages headers.
     */
    public function get_public_members_directory( WP_REST_Request $request ) {
        $search   = sanitize_text_field( $request->get_param( 'search' )   ?? '' );
        $sector   = sanitize_text_field( $request->get_param( 'sector' )   ?? '' );
        $city     = sanitize_text_field( $request->get_param( 'city' )     ?? '' );
        $featured = $request->get_param( 'featured' ) === '1';
        $page     = max( 1, intval( $request->get_param( 'page' )     ?? 1 ) );
        $per_page = min( 50, max( 1, intval( $request->get_param( 'per_page' ) ?? 12 ) ) );

        $args = array(
            'number'  => $per_page,
            'paged'   => $page,
            'orderby' => 'display_name',
            'order'   => 'ASC',
            // Only return members with at least a subscriber role (excludes admins, editors, etc.)
            'role__in' => array( 'subscriber', 'bpu_pro', 'bpu_pro_member', 'bpu_mentor' ),
            'fields'   => 'all',
            'count_total' => true,
        );

        if ( $search ) {
            $args['search']         = '*' . $search . '*';
            $args['search_columns'] = array( 'user_login', 'display_name', 'user_nicename' );
        }

        // Also capture members whose first_name or last_name meta matches
        // (WP_User_Query search_columns don't cover meta fields)
        $meta_name_ids = array();
        if ( $search ) {
            $name_query = new WP_User_Query( array(
                'number'   => 200,
                'fields'   => 'ID',
                'role__in' => array( 'subscriber', 'bpu_pro', 'bpu_pro_member', 'bpu_mentor' ),
                'meta_query' => array(
                    'relation' => 'OR',
                    array( 'key' => 'first_name', 'value' => $search, 'compare' => 'LIKE' ),
                    array( 'key' => 'last_name',  'value' => $search, 'compare' => 'LIKE' ),
                ),
            ) );
            $meta_name_ids = $name_query->get_results();
        }

        $meta_clauses = array();

        if ( $sector ) {
            $meta_clauses[] = array(
                'key'     => 'industry',
                'value'   => $sector,
                'compare' => 'LIKE',
            );
        }

        if ( $city ) {
            // Match against location_city or where_in_the_uk meta keys.
            $meta_clauses[] = array(
                'relation' => 'OR',
                array(
                    'key'     => 'location_city',
                    'value'   => $city,
                    'compare' => 'LIKE',
                ),
                array(
                    'key'     => 'where_in_the_uk',
                    'value'   => $city,
                    'compare' => 'LIKE',
                ),
            );
        }

        if ( $featured ) {
            $meta_clauses[] = array(
                'key'     => '_bpu_featured',
                'value'   => '1',
                'compare' => '=',
            );
        }

        if ( ! empty( $meta_clauses ) ) {
            $args['meta_query'] = array_merge( array( 'relation' => 'AND' ), $meta_clauses );
        }

        $query = new WP_User_Query( $args );
        $total = $query->get_total();
        $users = $query->get_results();

        // Merge meta-name matches, deduplicating by ID
        if ( ! empty( $meta_name_ids ) ) {
            $seen_ids = array_map( fn( $u ) => $u->ID, $users );
            foreach ( $meta_name_ids as $extra_id ) {
                if ( ! in_array( (int) $extra_id, $seen_ids, true ) ) {
                    $extra_user = get_userdata( $extra_id );
                    if ( $extra_user ) {
                        $users[]    = $extra_user;
                        $seen_ids[] = (int) $extra_id;
                        $total++;
                    }
                }
            }
        }

        $members = array();
        foreach ( $users as $user ) {
            // Lightweight: skip CV arrays for directory listing
            $members[] = $this->build_public_member_profile( $user, false );
        }

        $response = new WP_REST_Response( $members, 200 );
        $response->header( 'X-WP-Total',      (string) $total );
        $response->header( 'X-WP-TotalPages', (string) ceil( $total / $per_page ) );
        return $response;
    }

    /**
     * POST /bpu/v1/member/photo — upload a profile photo for the JWT holder.
     *
     * Expects a multipart/form-data request with a 'photo' file field.
     * Stores the image in the WP media library, saves its URL to
     * _bpu_photo_url user meta, and returns the new URL.
     */
    public function upload_member_photo( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $files   = $request->get_file_params();

        if ( empty( $files['photo'] ) || $files['photo']['error'] !== UPLOAD_ERR_OK ) {
            return new WP_Error( 'bpu_no_photo', __( 'No photo file received.', 'bpu' ), array( 'status' => 400 ) );
        }

        $file = $files['photo'];
        $mime = mime_content_type( $file['tmp_name'] );
        $allowed_mimes = array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif' );

        if ( ! in_array( $mime, $allowed_mimes, true ) ) {
            return new WP_Error( 'bpu_invalid_photo_type', __( 'Photo must be a JPEG, PNG, WebP, or GIF.', 'bpu' ), array( 'status' => 400 ) );
        }

        if ( $file['size'] > 5 * 1024 * 1024 ) {
            return new WP_Error( 'bpu_photo_too_large', __( 'Photo must be under 5 MB.', 'bpu' ), array( 'status' => 400 ) );
        }

        // Hand off to WP's media upload handler
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $attachment_id = media_handle_sideload( $file, 0, sanitize_text_field( $user_id . '-profile-photo' ) );

        if ( is_wp_error( $attachment_id ) ) {
            return new WP_Error( 'bpu_photo_upload_failed', $attachment_id->get_error_message(), array( 'status' => 500 ) );
        }

        // Delete any previous profile photo attachment
        $old_id = get_user_meta( $user_id, '_bpu_photo_attachment_id', true );
        if ( $old_id && intval( $old_id ) !== $attachment_id ) {
            wp_delete_attachment( intval( $old_id ), true );
        }

        $photo_url = wp_get_attachment_url( $attachment_id );
        update_user_meta( $user_id, '_bpu_photo_url',           $photo_url );
        update_user_meta( $user_id, '_bpu_photo_attachment_id', $attachment_id );

        return new WP_REST_Response( array(
            'success'   => true,
            'photo_url' => $photo_url,
        ), 200 );
    }

    public function upload_member_cover_photo( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $files   = $request->get_file_params();

        if ( empty( $files['cover_photo'] ) || $files['cover_photo']['error'] !== UPLOAD_ERR_OK ) {
            return new WP_Error( 'bpu_no_cover_photo', __( 'No cover photo file received.', 'bpu' ), array( 'status' => 400 ) );
        }

        $file          = $files['cover_photo'];
        $mime          = mime_content_type( $file['tmp_name'] );
        $allowed_mimes = array( 'image/jpeg', 'image/png', 'image/webp' );

        if ( ! in_array( $mime, $allowed_mimes, true ) ) {
            return new WP_Error( 'bpu_invalid_cover_type', __( 'Cover photo must be a JPEG, PNG, or WebP.', 'bpu' ), array( 'status' => 400 ) );
        }

        if ( $file['size'] > 8 * 1024 * 1024 ) {
            return new WP_Error( 'bpu_cover_too_large', __( 'Cover photo must be under 8 MB.', 'bpu' ), array( 'status' => 400 ) );
        }

        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $attachment_id = media_handle_sideload( $file, 0, sanitize_text_field( $user_id . '-cover-photo' ) );

        if ( is_wp_error( $attachment_id ) ) {
            return new WP_Error( 'bpu_cover_upload_failed', $attachment_id->get_error_message(), array( 'status' => 500 ) );
        }

        // Delete previous cover photo attachment
        $old_id = get_user_meta( $user_id, '_bpu_cover_photo_attachment_id', true );
        if ( $old_id && intval( $old_id ) !== $attachment_id ) {
            wp_delete_attachment( intval( $old_id ), true );
        }

        $cover_url = wp_get_attachment_url( $attachment_id );
        update_user_meta( $user_id, '_bpu_cover_photo_url',           $cover_url );
        update_user_meta( $user_id, '_bpu_cover_photo_attachment_id', $attachment_id );

        return new WP_REST_Response( array(
            'success'         => true,
            'cover_photo_url' => $cover_url,
        ), 200 );
    }

    // ══════════════════════════════════════════════════════════════
    //  PASSPORT UNLOCKED EMAIL
    // ══════════════════════════════════════════════════════════════

    public function send_passport_unlocked_email( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $user    = get_userdata( $user_id );
        if ( ! $user ) {
            return new WP_Error( 'bpu_no_user', 'User not found.', array( 'status' => 404 ) );
        }

        // Guard: only send once per user
        $already_sent = get_user_meta( $user_id, '_bpu_passport_unlocked_email_sent', true );
        if ( $already_sent ) {
            return new WP_REST_Response( array( 'ok' => true, 'skipped' => true ), 200 );
        }

        $name         = $user->display_name ?: $user->first_name ?: $user->user_login;
        $profile_url  = 'https://web.blackprofessionals.uk/members/' . rawurlencode( $user->user_login );
        $to           = $user->user_email;
        $subject      = '🎉 Your BPU Digital Passport is now unlocked!';
        $message      = "Hi {$name},\n\n"
            . "Congratulations — your Black Professionals UK profile is now 100% complete!\n\n"
            . "Your Digital Passport is unlocked. You can now:\n"
            . "  • Download your official BPU Passport PNG\n"
            . "  • Copy your passport link to share on LinkedIn, CV or email\n"
            . "  • View your full public profile\n\n"
            . "View your passport here:\n{$profile_url}\n\n"
            . "Keep building your professional presence.\n\n"
            . "— The BPU Team\n"
            . "https://web.blackprofessionals.uk";

        $headers = array( 'Content-Type: text/plain; charset=UTF-8' );

        $sent = wp_mail( $to, $subject, $message, $headers );

        if ( $sent ) {
            update_user_meta( $user_id, '_bpu_passport_unlocked_email_sent', '1' );
        }

        return new WP_REST_Response( array( 'ok' => true, 'sent' => $sent ), 200 );
    }

    // ══════════════════════════════════════════════════════════════
    //  SSO PROFILE ENDPOINT
    // ══════════════════════════════════════════════════════════════

    /**
     * Verify a BPU JWT from the Authorization: Bearer header.
     * Returns the decoded payload array on success, WP_Error on failure.
     */
    private function verify_jwt_bearer( WP_REST_Request $request ) {
        $auth = $request->get_header( 'Authorization' );
        if ( ! $auth || ! preg_match( '/^Bearer\s+(.+)$/i', $auth, $m ) ) {
            return false;
        }

        $parts = explode( '.', trim( $m[1] ) );
        if ( count( $parts ) !== 3 ) {
            return false;
        }

        $secret   = defined( 'BPU_JWT_SECRET' ) ? BPU_JWT_SECRET : AUTH_SALT;
        $expected = $this->base64url_encode(
            hash_hmac( 'sha256', $parts[0] . '.' . $parts[1], $secret, true )
        );

        if ( ! hash_equals( $expected, $parts[2] ) ) {
            return false;
        }

        $payload = json_decode( $this->base64url_decode( $parts[1] ), true );
        if ( ! $payload || empty( $payload['exp'] ) || time() > intval( $payload['exp'] ) ) {
            return false;
        }

        return $payload;
    }

    /** Permission callback for JWT-authenticated routes. */
    public function check_jwt_bearer_auth( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( $payload === false ) {
            return false;
        }
        // Set WP's current user so that get_current_user_id() works in callbacks.
        if ( ! empty( $payload['user_id'] ) ) {
            wp_set_current_user( intval( $payload['user_id'] ) );
        }
        return true;
    }

    /** Permission callback for admin-only JWT-authenticated routes. */
    public function check_admin_jwt_auth( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return false;
        }
        $user = get_userdata( intval( $payload['user_id'] ) );
        return $user && ( $user->has_cap( 'promote_users' ) || $user->has_cap( 'bpu_view_dashboard' ) );
    }

    /** GET /bpu/v1/sso/profile — returns fresh profile data for a JWT holder. */
    public function get_sso_profile( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $user    = get_userdata( $user_id );
        if ( ! $user ) {
            return new WP_Error( 'sso_user_not_found', __( 'User not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        // Read ACF fields, then fill any missing flat fields from raw user meta as fallback.
        $acf_profile = array();
        if ( function_exists( 'get_fields' ) ) {
            $fields = get_fields( 'user_' . $user_id );
            if ( $fields ) {
                $acf_profile = $fields;
            }
        }

        $flat_keys = array(
            'first_name', 'last_name', 'phone_number', 'current_employment_status',
            'level_of_education', 'industry', 'industryfield_of_expertise',
            'years_of_experience', 'skills_separate', 'user_bio', 'residence', 'linkedin_profile',
            // Passport / public profile fields
            'job_title', 'current_employer', 'profile_headline', 'linkedin_url', 'open_to_opportunities',
            'location_city', 'where_in_the_uk', 'country_location',
            // Status
            'placement_scheme',
        );
        foreach ( $flat_keys as $key ) {
            if ( empty( $acf_profile[ $key ] ) ) {
                $meta = get_user_meta( $user_id, $key, true );
                if ( $meta !== '' && $meta !== false ) {
                    $acf_profile[ $key ] = $meta;
                }
            }
        }

        $cv_id  = get_user_meta( $user_id, '_bpu_member_cv_id', true );
        $cv_url = $cv_id ? wp_get_attachment_url( $cv_id ) : '';

        $experiences    = get_user_meta( $user_id, 'bpu_experiences', true );
        $educations     = get_user_meta( $user_id, 'bpu_educations', true );
        $certifications = get_user_meta( $user_id, 'bpu_certifications', true );
        $languages      = get_user_meta( $user_id, 'bpu_languages', true );
        $cv_parsed_at   = get_user_meta( $user_id, 'bpu_cv_parsed_at', true );

        $photo_url         = get_user_meta( $user_id, '_bpu_photo_url',         true ) ?: null;
        $mentorship_status = get_user_meta( $user_id, '_bpu_mentorship_status', true ) ?: '';

        return new WP_REST_Response( array(
            'profile'           => $acf_profile,
            'photo_url'         => $photo_url,
            'mentorship_status' => $mentorship_status,
            'cv_url'            => $cv_url,
            'experiences'       => is_array( $experiences )    ? $experiences    : array(),
            'educations'        => is_array( $educations )     ? $educations     : array(),
            'certifications'    => is_array( $certifications ) ? $certifications : array(),
            'languages'         => is_string( $languages )     ? $languages      : '',
            'cv_parsed_at'      => $cv_parsed_at ?: '',
        ), 200 );
    }

    /**
     * POST /bpu/v1/member/preferences — save weekly_emails opt-in + target_role (Pro only).
     */
    public function update_member_preferences( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $body    = $request->get_json_params();

        if ( isset( $body['weekly_emails'] ) || isset( $body['target_role'] ) ) {
            if ( ! $this->is_pro_member( $user_id ) ) {
                return new WP_Error( 'bpu_not_pro', __( 'Email preferences require a BPU Pro membership.', 'bpu' ), array( 'status' => 403 ) );
            }
            if ( isset( $body['weekly_emails'] ) ) {
                update_user_meta( $user_id, '_bpu_weekly_emails', $body['weekly_emails'] ? '1' : '0' );
            }
            if ( isset( $body['target_role'] ) ) {
                update_user_meta( $user_id, '_bpu_target_role', sanitize_text_field( $body['target_role'] ) );
            }
        }

        if ( isset( $body['sms_notifications'] ) ) {
            update_user_meta( $user_id, '_bpu_sms_notifications', $body['sms_notifications'] ? '1' : '0' );
        }

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    /**
     * POST /bpu/v1/member/request-cv-review — create a pending cv_clinic_review (Pro only).
     */
    public function handle_request_cv_review( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        if ( ! $this->is_pro_member( $user_id ) ) {
            return new WP_Error( 'bpu_not_pro', __( 'CV review requests require a BPU Pro membership.', 'bpu' ), array( 'status' => 403 ) );
        }

        $user = get_userdata( $user_id );

        // Prevent duplicate pending requests.
        $existing = get_posts( array(
            'post_type'      => 'cv_clinic_review',
            'post_status'    => 'pending',
            'posts_per_page' => 1,
            'meta_query'     => array(
                array( 'key' => '_bpu_member_id', 'value' => $user_id, 'compare' => '=' ),
            ),
        ) );
        if ( ! empty( $existing ) ) {
            return new WP_Error( 'duplicate_request', __( 'You already have a pending CV review request.', 'bpu' ), array( 'status' => 409 ) );
        }

        $cv_id  = get_user_meta( $user_id, '_bpu_member_cv_id', true );
        if ( ! $cv_id ) {
            return new WP_Error( 'bpu_no_cv', __( 'Please upload your CV before requesting a review.', 'bpu' ), array( 'status' => 400 ) );
        }
        $cv_url = wp_get_attachment_url( $cv_id );

        $post_id = wp_insert_post( array(
            'post_type'   => 'cv_clinic_review',
            'post_status' => 'pending',
            'post_title'  => sprintf( __( 'CV Review Request — %s', 'bpu' ), $user->display_name ),
            'post_author' => $user_id,
            'meta_input'  => array(
                '_bpu_member_id'    => $user_id,
                '_bpu_candidate_id' => $user_id,
                '_bpu_member_email' => $user->user_email,
                '_bpu_cv_url'       => $cv_url,
            ),
        ) );

        if ( is_wp_error( $post_id ) ) {
            return new WP_Error( 'request_failed', __( 'Could not submit CV review request.', 'bpu' ), array( 'status' => 500 ) );
        }

        wp_mail(
            get_option( '_bpu_cv_review_notification_email' ) ?: get_option( '_bpu_form_notification_email' ) ?: get_option( 'admin_email' ),
            sprintf( __( 'New CV Review Request from %s', 'bpu' ), $user->display_name ),
            sprintf(
                "A BPU Pro member has requested a CV review.\n\nName: %s\nEmail: %s\nCV: %s\n\nReview in WP Admin:\n%s",
                $user->display_name,
                $user->user_email,
                $cv_url ?: 'No CV uploaded',
                admin_url( 'post.php?post=' . $post_id . '&action=edit' )
            ),
            array( 'Content-Type: text/plain; charset=UTF-8' )
        );

        return new WP_REST_Response( array( 'success' => true, 'request_id' => $post_id ), 201 );
    }

    // ── CV Clinic History ──────────────────────────────────────────────────────

    public function handle_get_cv_clinic_history( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $user_id = intval( $payload['user_id'] );

        $analyses = get_user_meta( $user_id, '_bpu_cv_analysis_log', true );
        $sessions = get_user_meta( $user_id, '_bpu_interview_prep_log', true );

        return new WP_REST_Response( array(
            'analyses'      => is_array( $analyses ) ? $analyses : array(),
            'prep_sessions' => is_array( $sessions ) ? $sessions : array(),
        ), 200 );
    }

    public function handle_save_cv_analysis( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $user_id = intval( $payload['user_id'] );

        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) {
            return new WP_Error( 'invalid_body', __( 'Invalid request body.', 'bpu' ), array( 'status' => 400 ) );
        }

        foreach ( array( 'role', 'score', 'strengths', 'weaknesses', 'recommendation' ) as $field ) {
            if ( ! isset( $body[ $field ] ) ) {
                return new WP_Error( 'missing_field', sprintf( 'Missing field: %s', $field ), array( 'status' => 400 ) );
            }
        }

        $entry = array(
            'id'             => sanitize_text_field( isset( $body['id'] ) ? (string) $body['id'] : uniqid( 'a_', true ) ),
            'date'           => sanitize_text_field( isset( $body['date'] ) ? (string) $body['date'] : current_time( 'c' ) ),
            'role'           => sanitize_text_field( mb_substr( (string) $body['role'], 0, 200 ) ),
            'jd_snippet'     => sanitize_text_field( mb_substr( (string) ( $body['jd_snippet'] ?? '' ), 0, 200 ) ),
            'score'          => max( 0, min( 100, intval( $body['score'] ) ) ),
            'strengths'      => array_map( 'sanitize_text_field', array_slice( (array) $body['strengths'], 0, 10 ) ),
            'weaknesses'     => array_map( 'sanitize_text_field', array_slice( (array) $body['weaknesses'], 0, 10 ) ),
            'recommendation' => sanitize_text_field( mb_substr( (string) $body['recommendation'], 0, 1000 ) ),
        );

        $log = get_user_meta( $user_id, '_bpu_cv_analysis_log', true );
        if ( ! is_array( $log ) ) {
            $log = array();
        }
        array_unshift( $log, $entry );
        update_user_meta( $user_id, '_bpu_cv_analysis_log', array_slice( $log, 0, 10 ) );

        return new WP_REST_Response( array( 'success' => true, 'entry' => $entry ), 201 );
    }

    public function handle_save_interview_prep( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $user_id = intval( $payload['user_id'] );

        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) {
            return new WP_Error( 'invalid_body', __( 'Invalid request body.', 'bpu' ), array( 'status' => 400 ) );
        }

        if ( strlen( wp_json_encode( $body ) ) > 100 * 1024 ) {
            return new WP_Error( 'payload_too_large', __( 'Session data exceeds 100 KB limit.', 'bpu' ), array( 'status' => 413 ) );
        }

        if ( empty( $body['questions'] ) || ! is_array( $body['questions'] ) ) {
            return new WP_Error( 'missing_questions', __( 'Questions are required.', 'bpu' ), array( 'status' => 400 ) );
        }

        $entry = array(
            'id'             => sanitize_text_field( isset( $body['id'] ) ? (string) $body['id'] : uniqid( 'p_', true ) ),
            'date'           => sanitize_text_field( isset( $body['date'] ) ? (string) $body['date'] : current_time( 'c' ) ),
            'jd_snippet'     => sanitize_text_field( mb_substr( (string) ( $body['jd_snippet'] ?? '' ), 0, 200 ) ),
            'question_count' => intval( $body['question_count'] ?? count( $body['questions'] ) ),
            'answered_count' => max( 0, intval( $body['answered_count'] ?? 0 ) ),
            'questions'      => $body['questions'],
            'answers'        => is_array( $body['answers'] ) ? $body['answers'] : array(),
        );

        $log = get_user_meta( $user_id, '_bpu_interview_prep_log', true );
        if ( ! is_array( $log ) ) {
            $log = array();
        }
        array_unshift( $log, $entry );
        update_user_meta( $user_id, '_bpu_interview_prep_log', array_slice( $log, 0, 5 ) );

        return new WP_REST_Response( array( 'success' => true, 'entry' => $entry ), 201 );
    }

    /**
     * WP Cron handler — sends weekly job digests to opted-in Pro members.
     */
    public function send_weekly_job_digests() {
        $members = $this->get_pro_members_with_digest( 200 );
        if ( empty( $members ) ) {
            return;
        }

        $jobs = get_posts( array(
            'post_type'      => 'job_listing',
            'post_status'    => 'publish',
            'posts_per_page' => 10,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        if ( empty( $jobs ) ) {
            return;
        }

        foreach ( $members as $member ) {
            $profile = function_exists( 'get_fields' )
                ? ( get_fields( 'user_' . $member->ID ) ?: array() )
                : array();

            $matched = array();
            foreach ( $jobs as $job ) {
                $job_type = get_post_meta( $job->ID, '_job_type', true );
                $score    = $this->score_job_match( $profile, $job->post_title, $job_type );
                if ( $score >= 60 ) {
                    $matched[] = array(
                        'title'   => $job->post_title,
                        'company' => get_post_meta( $job->ID, '_company_name', true ) ?: 'Partner Organisation',
                        'score'   => $score,
                    );
                }
            }

            if ( empty( $matched ) ) {
                continue;
            }

            usort( $matched, function ( $a, $b ) { return $b['score'] - $a['score']; } );
            $top = array_slice( $matched, 0, 5 );

            $message  = sprintf( __( 'Hi %s,', 'bpu' ), $member->display_name ) . "\r\n\r\n";
            $message .= __( 'Your top job matches this week from BPU:', 'bpu' ) . "\r\n\r\n";
            foreach ( $top as $i => $j ) {
                $message .= sprintf( "%d. %s — %s (%d%% match)\r\n", $i + 1, $j['title'], $j['company'], $j['score'] );
            }
            $message .= "\r\n" . __( 'View all in your member portal:', 'bpu' ) . "\r\n";
            $message .= "https://web.blackprofessionals.uk\r\n\r\n";
            $message .= __( 'To unsubscribe, visit My Profile › Email Preferences.', 'bpu' ) . "\r\n";
            $message .= __( 'The BPU Team', 'bpu' );

            wp_mail(
                $member->user_email,
                __( 'Your Weekly BPU Job Digest', 'bpu' ),
                $message,
                array( 'Content-Type: text/plain; charset=UTF-8' )
            );
        }
    }

    /** Add a "weekly" interval to WP Cron schedules. */
    public function add_weekly_cron_schedule( $schedules ) {
        if ( ! isset( $schedules['weekly'] ) ) {
            $schedules['weekly'] = array(
                'interval' => 7 * DAY_IN_SECONDS,
                'display'  => __( 'Once Weekly', 'bpu' ),
            );
        }
        return $schedules;
    }

    /** Members whose stored birthday (ACF date_picker, saved as Ymd) falls on today's month/day. */
    private function get_members_with_birthday_today(): array {
        return ( new WP_User_Query( array(
            'number'     => -1,
            'meta_query' => array(
                array(
                    'key'     => 'birthday',
                    'value'   => '^[0-9]{4}' . date( 'md' ) . '$',
                    'compare' => 'REGEXP',
                ),
            ),
        ) ) )->get_results();
    }

    /**
     * WP Cron handler — sends a birthday email to every member whose birthday is today.
     */
    public function send_birthday_reminders() {
        $members = $this->get_members_with_birthday_today();
        if ( empty( $members ) ) {
            return;
        }

        foreach ( $members as $member ) {
            $this->send_single_birthday_email( $member );
        }
    }

    /**
     * Send the birthday email to one member and record the send so the admin
     * dashboard can tell whether this year's email has gone out.
     */
    private function send_single_birthday_email( WP_User $member ): bool {
        $tpl = $this->render_email_template( 'birthday', $this->user_vars( $member ) );

        $sent = wp_mail( $member->user_email, $tpl['subject'], $tpl['html'], array( 'Content-Type: text/html; charset=UTF-8' ) );

        if ( $sent ) {
            update_user_meta( $member->ID, '_bpu_last_birthday_email_year', (int) date( 'Y' ) );
            update_user_meta( $member->ID, '_bpu_last_birthday_email_sent', current_time( 'mysql' ) );
        }

        $this->maybe_send_sms( $member->ID, sprintf(
            'Happy Birthday, %s! The whole BPU team wishes you a wonderful day and another great year ahead. — Black Professionals United',
            $member->display_name
        ) );

        return (bool) $sent;
    }

    /**
     * All members with a birthday on file, with the fields the admin birthday
     * dashboard needs: this year's occurrence, whether it has already happened,
     * and whether the reminder email has been sent for it.
     */
    private function get_all_members_with_birthdays(): array {
        $users = ( new WP_User_Query( array(
            'number'     => -1,
            'meta_query' => array(
                array( 'key' => 'birthday', 'value' => '', 'compare' => '!=' ),
            ),
        ) ) )->get_results();

        $today_ymd    = date( 'Ymd' );
        $current_year = (int) date( 'Y' );
        $rows         = array();

        foreach ( $users as $user ) {
            $raw = get_user_meta( $user->ID, 'birthday', true ); // ACF date_picker, stored as Ymd.
            if ( ! preg_match( '/^(\d{4})(\d{2})(\d{2})$/', (string) $raw, $m ) ) {
                continue;
            }
            list( , $birth_year, $month, $day ) = $m;

            $occurrence_ymd = $current_year . $month . $day;
            $occurred       = $occurrence_ymd <= $today_ymd;
            $sent_year      = (int) get_user_meta( $user->ID, '_bpu_last_birthday_email_year', true );

            $rows[] = array(
                'id'             => $user->ID,
                'name'           => $user->display_name,
                'email'          => $user->user_email,
                'month'          => (int) $month,
                'day'            => (int) $day,
                'turns'          => $current_year - (int) $birth_year,
                'is_today'       => $occurrence_ymd === $today_ymd,
                'occurred'       => $occurred,
                'sent_this_year' => $sent_year === $current_year,
                'last_sent'      => get_user_meta( $user->ID, '_bpu_last_birthday_email_sent', true ) ?: '',
            );
        }

        usort( $rows, function ( $a, $b ) {
            return [ $a['month'], $a['day'] ] <=> [ $b['month'], $b['day'] ];
        } );

        return $rows;
    }

    /** Base64url-decode (RFC 7515). */
    private function base64url_decode( $data ) {
        return base64_decode( strtr( $data, '-_', '+/' ) . str_repeat( '=', 3 - ( 3 + strlen( $data ) ) % 4 ) );
    }

    // ══════════════════════════════════════════════════════════════
    //  JWT HELPERS (HMAC-SHA256, no external library)
    // ══════════════════════════════════════════════════════════════

    /**
     * Base64url-encode (RFC 7515).
     */
    private function base64url_encode( $data ) {
        return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
    }

    /**
     * Generate a signed JWT (HS256).
     */
    private function generate_jwt( array $payload ) {
        $secret = defined( 'BPU_JWT_SECRET' ) ? BPU_JWT_SECRET : AUTH_SALT;

        $header = $this->base64url_encode( wp_json_encode( array(
            'alg' => 'HS256',
            'typ' => 'JWT',
        ) ) );

        $body = $this->base64url_encode( wp_json_encode( $payload ) );

        $signature = $this->base64url_encode(
            hash_hmac( 'sha256', $header . '.' . $body, $secret, true )
        );

        return $header . '.' . $body . '.' . $signature;
    }

    // ══════════════════════════════════════════════════════════════
    //  HTML EMAIL HELPER
    // ══════════════════════════════════════════════════════════════

    private function build_email_html( $heading, $body_html ) {
        return '<!DOCTYPE html><html><head><meta charset="utf-8"></head>'
            . '<body style="margin:0;padding:0;background:#f5f5f5;font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica Neue,Arial,sans-serif;">'
            . '<table width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f5;padding:40px 20px;">'
            . '<tr><td align="center">'
            . '<table width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.1);">'
            . '<tr><td style="background:#ffffff;padding:20px 32px;border-bottom:4px solid #C8102E;">'
            . '<img src="https://blackprofessionals.uk/wp-content/uploads/2025/03/bpu_logo-.png" alt="Black Professionals United" height="32" style="display:block;">'
            . '</td></tr>'
            . '<tr><td style="padding:32px;">'
            . '<h1 style="margin:0 0 16px;font-size:22px;color:#1a1a1a;">' . $heading . '</h1>'
            . $body_html
            . '</td></tr>'
            . '<tr><td style="padding:20px 32px;background:#fafafa;border-top:1px solid #eee;">'
            . '<p style="margin:0;font-size:12px;color:#999;text-align:center;">&copy; ' . date( 'Y' ) . ' Black Professionals United. All rights reserved.</p>'
            . '</td></tr>'
            . '</table>'
            . '</td></tr></table></body></html>';
    }

    // ══════════════════════════════════════════════════════════════
    //  MENTOR DIRECTORY ENDPOINTS
    // ══════════════════════════════════════════════════════════════

    /**
     * GET /mentors — Paginated, filterable list of mentors.
     */
    public function get_mentors( WP_REST_Request $request ) {
        $page     = max( 1, $request->get_param( 'page' ) );
        $per_page = min( 100, max( 1, $request->get_param( 'per_page' ) ) );
        $industry = $request->get_param( 'industry' );
        $search   = $request->get_param( 'search' );

        $user_args = array(
            'role'   => 'mentor',
            'number' => $per_page,
            'paged'  => $page,
            'orderby' => 'display_name',
            'order'   => 'ASC',
        );

        if ( ! empty( $search ) ) {
            $user_args['search']         = '*' . $search . '*';
            $user_args['search_columns'] = array( 'display_name', 'user_login', 'user_email' );
        }

        // If filtering by industry via ACF meta — use LIKE for partial/accent-safe matching
        if ( ! empty( $industry ) ) {
            $user_args['meta_query'] = array(
                array(
                    'key'     => 'industry',
                    'value'   => $industry,
                    'compare' => 'LIKE',
                ),
            );
        }

        $user_query = new WP_User_Query( $user_args );
        $mentors    = array();

        foreach ( $user_query->get_results() as $user ) {
            $mentors[] = $this->format_mentor_summary( $user );
        }

        $total       = $user_query->get_total();
        $total_pages = (int) ceil( $total / $per_page );

        $response = new WP_REST_Response( array(
            'success'     => true,
            'mentors'     => $mentors,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $per_page,
            'total_pages' => $total_pages,
        ), 200 );

        // Standard pagination headers
        $response->header( 'X-WP-Total', $total );
        $response->header( 'X-WP-TotalPages', $total_pages );

        return $response;
    }

    /**
     * GET /mentors/{id} — Single mentor profile.
     */
    public function get_single_mentor( WP_REST_Request $request ) {
        $user_id = $request->get_param( 'id' );
        $user    = get_userdata( $user_id );

        if ( ! $user || ! in_array( 'mentor', (array) $user->roles, true ) ) {
            return new WP_Error(
                'mentor_not_found',
                __( 'Mentor not found.', 'bpu' ),
                array( 'status' => 404 )
            );
        }

        $profile = $this->format_mentor_detail( $user );

        return new WP_REST_Response( array(
            'success' => true,
            'mentor'  => $profile,
        ), 200 );
    }

    /**
     * Compute average rating and review count for a mentor.
     */
    private function get_mentor_review_stats( $mentor_id ) {
        $query = new WP_Query( array(
            'post_type'      => 'mentor_review',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_query'     => array(
                array( 'key' => '_review_mentor_id', 'value' => $mentor_id, 'compare' => '=' ),
            ),
        ) );

        $total_rating = 0;
        $review_count = 0;

        if ( $query->have_posts() ) {
            foreach ( $query->posts as $pid ) {
                $total_rating += (int) get_post_meta( $pid, '_review_rating', true );
                $review_count++;
            }
            wp_reset_postdata();
        }

        return array(
            'average_rating' => $review_count > 0 ? round( $total_rating / $review_count, 2 ) : 0,
            'review_count'   => $review_count,
        );
    }

    /**
     * Format a mentor user for list responses (summary).
     */
    private function format_mentor_summary( WP_User $user ) {
        $acf          = $this->get_mentor_acf_fields( $user->ID );
        $review_stats = $this->get_mentor_review_stats( $user->ID );

        return array(
            'id'                        => $user->ID,
            'display_name'              => $user->display_name,
            'avatar_url'                => get_avatar_url( $user->ID, array( 'size' => 256 ) ),
            'industry'                  => isset( $acf['industry'] ) ? $acf['industry'] : '',
            'years_of_experience'       => isset( $acf['years_of_experience'] ) ? $acf['years_of_experience'] : '',
            'skills_separate'           => isset( $acf['skills_separate'] ) ? $acf['skills_separate'] : '',
            'user_bio'                  => isset( $acf['user_bio'] ) ? $acf['user_bio'] : '',
            'industryfield_of_expertise' => isset( $acf['industryfield_of_expertise'] ) ? $acf['industryfield_of_expertise'] : '',
            'company'                   => isset( $acf['company'] ) ? $acf['company'] : '',
            'current_role'              => isset( $acf['current_role'] ) ? $acf['current_role'] : '',
            'average_rating'            => $review_stats['average_rating'],
            'review_count'              => $review_stats['review_count'],
        );
    }

    /**
     * Format a mentor user for detail responses (full profile).
     */
    private function format_mentor_detail( WP_User $user ) {
        $acf = $this->get_mentor_acf_fields( $user->ID );

        // Availability data (stored as user meta)
        $availability = get_user_meta( $user->ID, '_bpu_mentor_availability', true );

        // Work experience
        $exp_query = new WP_Query( array(
            'post_type'      => 'mentor_experience',
            'post_status'    => 'any',
            'posts_per_page' => 50,
            'meta_query'     => array(
                array( 'key' => '_mentor_exp_user_id', 'value' => $user->ID, 'compare' => '=' ),
            ),
            'orderby'        => 'meta_value',
            'meta_key'       => '_mentor_exp_start_date',
            'order'          => 'DESC',
        ) );
        $experiences = array();
        if ( $exp_query->have_posts() ) {
            while ( $exp_query->have_posts() ) {
                $exp_query->the_post();
                $experiences[] = $this->format_experience( get_the_ID() );
            }
            wp_reset_postdata();
        }

        // Education
        $edu_query = new WP_Query( array(
            'post_type'      => 'mentor_education',
            'post_status'    => 'any',
            'posts_per_page' => 50,
            'meta_query'     => array(
                array( 'key' => '_mentor_edu_user_id', 'value' => $user->ID, 'compare' => '=' ),
            ),
            'orderby'        => 'meta_value',
            'meta_key'       => '_mentor_edu_start_year',
            'order'          => 'DESC',
        ) );
        $education = array();
        if ( $edu_query->have_posts() ) {
            while ( $edu_query->have_posts() ) {
                $edu_query->the_post();
                $education[] = $this->format_education( get_the_ID() );
            }
            wp_reset_postdata();
        }

        $review_stats = $this->get_mentor_review_stats( $user->ID );

        return array(
            'id'                        => $user->ID,
            'display_name'              => $user->display_name,
            'username'                  => $user->user_login,
            'avatar_url'                => get_avatar_url( $user->ID, array( 'size' => 512 ) ),
            'profile'                   => $acf,
            'availability'              => ! empty( $availability ) ? $availability : array(),
            'experiences'               => $experiences,
            'education'                 => $education,
            'registered_date'           => $user->user_registered,
            'average_rating'            => $review_stats['average_rating'],
            'review_count'              => $review_stats['review_count'],
        );
    }

    /**
     * Retrieve relevant ACF fields for a mentor.
     */
    private function get_mentor_acf_fields( $user_id ) {
        if ( ! function_exists( 'get_fields' ) ) {
            // Fallback: return raw usermeta for known keys
            $keys = array(
                'industry',
                'years_of_experience',
                'skills_separate',
                'user_bio',
                'industryfield_of_expertise',
                'first_name',
                'last_name',
                'phone_number',
                'current_employment_status',
                'current_role',
                'company',
                'level_of_education',
                'linkedin_profile',
                'facebook_profile',
                'instagram_profile',
                'x_profile',
                'residence',
                'mentorship_availability',
                'mentorship_requirements',
                'mentees_at_once',
                'gender',
                'employment_status',
            );
            $fields = array();
            foreach ( $keys as $key ) {
                $val = get_user_meta( $user_id, $key, true );
                if ( '' !== $val ) {
                    $fields[ $key ] = $val;
                }
            }
            return $fields;
        }

        $all_fields = get_fields( 'user_' . $user_id );
        return is_array( $all_fields ) ? $all_fields : array();
    }

    // ══════════════════════════════════════════════════════════════
    //  MENTORSHIP BOOKING ENDPOINTS
    // ══════════════════════════════════════════════════════════════

    /**
     * POST /bookings — Create a new mentorship booking.
     */
    public function create_booking( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $user_id    = intval( $payload['user_id'] );
        $mentor_id  = $request->get_param( 'mentor_id' );
        $session_id = absint( $request->get_param( 'session_id' ) );
        $date       = $request->get_param( 'date' );
        $time_slot  = $request->get_param( 'time_slot' );
        $notes      = $request->get_param( 'notes' );

        // Verify the mentor exists and has the mentor role
        $mentor = get_userdata( $mentor_id );
        if ( ! $mentor || ! in_array( 'mentor', (array) $mentor->roles, true ) ) {
            return new WP_Error(
                'booking_invalid_mentor',
                __( 'The specified mentor does not exist.', 'bpu' ),
                array( 'status' => 400 )
            );
        }

        // Prevent booking yourself
        if ( $user_id === $mentor_id ) {
            return new WP_Error(
                'booking_self',
                __( 'You cannot book a session with yourself.', 'bpu' ),
                array( 'status' => 400 )
            );
        }

        // Check group booking capacity
        $is_group  = false;
        $slot_cap  = 1;
        if ( $session_id ) {
            $is_group = (bool) get_post_meta( $session_id, '_session_group_booking', true );
            $slot_cap = (int) get_post_meta( $session_id, '_session_slot_capacity', true ) ?: 1;
        }

        // Check for duplicate bookings (same mentee + mentor + date + time)
        $slot_bookings = new WP_Query( array(
            'post_type'   => 'mentorship_booking',
            'post_status' => array( 'publish', 'pending' ),
            'posts_per_page' => -1,
            'meta_query'  => array(
                'relation' => 'AND',
                array( 'key' => '_bpu_booking_mentor_id', 'value' => $mentor_id, 'compare' => '=' ),
                array( 'key' => '_bpu_booking_date', 'value' => $date, 'compare' => '=' ),
                array( 'key' => '_bpu_booking_time_slot', 'value' => $time_slot, 'compare' => '=' ),
                array( 'key' => '_bpu_booking_status', 'value' => array( 'pending', 'confirmed' ), 'compare' => 'IN' ),
            ),
        ) );

        $existing_count = $slot_bookings->found_posts;

        // Check if this user already booked this exact slot
        foreach ( $slot_bookings->posts as $existing_post ) {
            $existing_mentee = (int) get_post_meta( $existing_post->ID, '_bpu_booking_mentee_id', true );
            if ( $existing_mentee === $user_id ) {
                wp_reset_postdata();
                return new WP_Error(
                    'booking_duplicate',
                    __( 'You already have a booking for this slot.', 'bpu' ),
                    array( 'status' => 409 )
                );
            }
        }
        wp_reset_postdata();

        // For non-group sessions, only 1 booking per slot
        if ( ! $is_group && $existing_count >= 1 ) {
            return new WP_Error( 'slot_full', __( 'This time slot is no longer available.', 'bpu' ), array( 'status' => 409 ) );
        }

        // For group sessions, check capacity
        if ( $is_group && $existing_count >= $slot_cap ) {
            return new WP_Error( 'slot_full', __( 'This group session is full.', 'bpu' ), array( 'status' => 409 ) );
        }

        // Create the booking post
        $mentee = get_userdata( $user_id );
        $title  = sprintf(
            '%s → %s | %s %s',
            $mentee->display_name,
            $mentor->display_name,
            $date,
            $time_slot
        );

        $post_id = wp_insert_post( array(
            'post_type'   => 'mentorship_booking',
            'post_title'  => sanitize_text_field( $title ),
            'post_status' => 'pending', // Admin can approve / auto-publish
            'post_author' => $user_id,
        ), true );

        if ( is_wp_error( $post_id ) ) {
            return $post_id;
        }

        // Save booking metadata
        update_post_meta( $post_id, '_bpu_booking_mentee_id', $user_id );
        update_post_meta( $post_id, '_bpu_booking_mentor_id', $mentor_id );
        update_post_meta( $post_id, '_bpu_booking_session_id', $session_id );
        update_post_meta( $post_id, '_bpu_booking_date', $date );
        update_post_meta( $post_id, '_bpu_booking_time_slot', $time_slot );
        update_post_meta( $post_id, '_bpu_booking_notes', $notes );
        update_post_meta( $post_id, '_bpu_booking_status', 'pending' );
        update_post_meta( $post_id, '_bpu_booking_created_at', current_time( 'mysql' ) );
        if ( $is_group ) {
            update_post_meta( $post_id, '_bpu_booking_is_group', 1 );
        }

        $this->send_booking_emails( $mentee, $mentor, $date, $time_slot, $notes );

        // Create in-app notification for the mentor about the new booking
        $mentee_name = $mentee ? $mentee->display_name : 'A mentee';
        $this->create_notification(
            $mentor_id,
            'new_booking',
            __( 'New Booking Request', 'bpu' ),
            sprintf( '%s has requested a session on %s.', esc_html( $mentee_name ), esc_html( $date ) ),
            '/paired/dashboard'
        );

        return new WP_REST_Response( array(
            'success' => true,
            'booking' => $this->format_booking( $post_id, $user_id ),
        ), 201 );
    }

    /**
     * GET /bookings — List the current user's bookings.
     */
    public function get_bookings( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $user_id  = intval( $payload['user_id'] );
        $page     = max( 1, $request->get_param( 'page' ) );
        $per_page = min( 100, max( 1, $request->get_param( 'per_page' ) ) );

        $query = new WP_Query( array(
            'post_type'      => 'mentorship_booking',
            'post_status'    => array( 'publish', 'pending', 'draft' ),
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'orderby'        => 'meta_value',
            'meta_key'       => '_bpu_booking_date',
            'order'          => 'ASC',
            'meta_query'     => array(
                'relation' => 'OR',
                array( 'key' => '_bpu_booking_mentee_id', 'value' => $user_id, 'compare' => '=' ),
                array( 'key' => '_bpu_booking_mentor_id', 'value' => $user_id, 'compare' => '=' ),
            ),
        ) );

        $bookings = array();
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $bookings[] = $this->format_booking( get_the_ID(), $user_id );
            }
            wp_reset_postdata();
        }

        $total       = $query->found_posts;
        $total_pages = (int) ceil( $total / $per_page );

        $response = new WP_REST_Response( array(
            'success'     => true,
            'bookings'    => $bookings,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $per_page,
            'total_pages' => $total_pages,
        ), 200 );

        $response->header( 'X-WP-Total', $total );
        $response->header( 'X-WP-TotalPages', $total_pages );

        return $response;
    }

    /**
     * GET /bookings/{id} — Single booking detail.
     */
    public function get_single_booking( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $user_id = intval( $payload['user_id'] );
        $post_id = $request->get_param( 'id' );

        $post = get_post( $post_id );
        if ( ! $post || 'mentorship_booking' !== $post->post_type ) {
            return new WP_Error(
                'booking_not_found',
                __( 'Booking not found.', 'bpu' ),
                array( 'status' => 404 )
            );
        }

        // Ensure the current user is either the mentee or the mentor
        $mentee_id = (int) get_post_meta( $post_id, '_bpu_booking_mentee_id', true );
        $mentor_id = (int) get_post_meta( $post_id, '_bpu_booking_mentor_id', true );

        if ( $user_id !== $mentee_id && $user_id !== $mentor_id ) {
            return new WP_Error(
                'booking_forbidden',
                __( 'You do not have permission to view this booking.', 'bpu' ),
                array( 'status' => 403 )
            );
        }

        return new WP_REST_Response( array(
            'success' => true,
            'booking' => $this->format_booking( $post_id, $user_id ),
        ), 200 );
    }

    // ══════════════════════════════════════════════════════════════
    //  EVENTS (THE EVENTS CALENDAR)
    // ══════════════════════════════════════════════════════════════

    /**
     * GET /events — Paginated upcoming event list using The Events Calendar.
     */
    public function get_registered_events( WP_REST_Request $request ) {
        $user_id = get_current_user_id();

        // Query Tribe attendee records belonging to this WP user.
        // Covers both RSVP (tribe_rsvp_attendees) and ticket (tribe_attendee) post types.
        $attendees = get_posts( array(
            'post_type'      => array( 'tribe_rsvp_attendees', 'tribe_attendee' ),
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'meta_query'     => array(
                array(
                    'key'   => '_tribe_rsvp_attendee_user_id',
                    'value' => $user_id,
                ),
            ),
        ) );

        $event_ids = array();
        foreach ( $attendees as $attendee ) {
            $event_id = get_post_meta( $attendee->ID, '_tribe_rsvp_event', true )
                ?: get_post_meta( $attendee->ID, '_tribe_tpp_event', true );
            if ( $event_id ) {
                $event_ids[] = (int) $event_id;
            }
        }
        $event_ids = array_unique( $event_ids );

        if ( empty( $event_ids ) ) {
            return new WP_REST_Response( array( 'success' => true, 'events' => array() ), 200 );
        }

        $query = new WP_Query( array(
            'post_type'      => 'tribe_events',
            'post_status'    => 'publish',
            'post__in'       => $event_ids,
            'posts_per_page' => -1,
            'orderby'        => 'meta_value',
            'meta_key'       => '_EventStartDate',
            'order'          => 'ASC',
        ) );

        $events = array();
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $post_id  = get_the_ID();
                $events[] = array(
                    'id'           => $post_id,
                    'title'        => get_the_title(),
                    'description'  => wp_strip_all_tags( get_the_excerpt() ),
                    'start_date'   => get_post_meta( $post_id, '_EventStartDate', true ),
                    'end_date'     => get_post_meta( $post_id, '_EventEndDate',   true ),
                    'venue'        => get_post_meta( $post_id, '_EventVenueID', true )
                        ? tribe_get_venue( $post_id ) : '',
                    'cost'         => get_post_meta( $post_id, '_EventCost', true ) ?: 'Free',
                    'url'          => get_the_permalink(),
                    'image'        => get_the_post_thumbnail_url( $post_id, 'medium' ) ?: '',
                    'is_virtual'   => (bool) get_post_meta( $post_id, '_tribe_events_venue_show_map', true ),
                    'register_url' => function_exists( 'tribe_get_tickets_link' )
                        ? tribe_get_tickets_link( $post_id ) : get_the_permalink(),
                );
            }
            wp_reset_postdata();
        }

        return new WP_REST_Response( array( 'success' => true, 'events' => $events ), 200 );
    }

    public function get_event_by_id( WP_REST_Request $request ) {
        $id   = (int) $request->get_param( 'id' );
        $post = get_post( $id );

        if ( ! $post || $post->post_type !== 'tribe_events' || $post->post_status !== 'publish' ) {
            return new WP_Error( 'not_found', 'Event not found', array( 'status' => 404 ) );
        }

        $post_id = $post->ID;
        $event   = array(
            'id'           => $post_id,
            'title'        => get_the_title( $post_id ),
            'description'  => wp_strip_all_tags( get_the_excerpt( $post ) ),
            'start_date'   => get_post_meta( $post_id, '_EventStartDate', true ),
            'end_date'     => get_post_meta( $post_id, '_EventEndDate',   true ),
            'venue'        => get_post_meta( $post_id, '_EventVenueID', true )
                ? tribe_get_venue( $post_id )
                : '',
            'cost'         => get_post_meta( $post_id, '_EventCost', true ) ?: 'Free',
            'url'          => get_permalink( $post_id ),
            'image'        => get_the_post_thumbnail_url( $post_id, 'medium' ) ?: '',
            'is_virtual'   => (bool) get_post_meta( $post_id, '_tribe_events_venue_show_map', true ),
            'register_url' => function_exists( 'tribe_get_tickets_link' )
                ? tribe_get_tickets_link( $post_id )
                : get_permalink( $post_id ),
        );

        return new WP_REST_Response( array( 'success' => true, 'event' => $event ), 200 );
    }

    public function get_events( WP_REST_Request $request ) {
        $page     = max( 1, $request->get_param( 'page' ) );
        $per_page = min( 50, max( 1, $request->get_param( 'per_page' ) ) );
        $type     = $request->get_param( 'type' ) === 'past' ? 'past' : 'upcoming';

        // The Events Calendar stores events as the 'tribe_events' post type.
        $today = date( 'Y-m-d' );

        $query_args = array(
            'post_type'      => 'tribe_events',
            'post_status'    => 'publish',
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'orderby'        => 'meta_value',
            'meta_key'       => '_EventStartDate',
            'order'          => $type === 'past' ? 'DESC' : 'ASC',
            'meta_query'     => array(
                array(
                    'key'     => '_EventStartDate',
                    'value'   => $today,
                    'compare' => $type === 'past' ? '<' : '>=',
                    'type'    => 'DATETIME',
                ),
            ),
        );

        $query  = new WP_Query( $query_args );
        $events = array();

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $post_id = get_the_ID();
                $events[] = array(
                    'id'          => $post_id,
                    'title'       => get_the_title(),
                    'description' => wp_strip_all_tags( get_the_excerpt() ),
                    'start_date'  => get_post_meta( $post_id, '_EventStartDate',    true ),
                    'end_date'    => get_post_meta( $post_id, '_EventEndDate',      true ),
                    'venue'       => get_post_meta( $post_id, '_EventVenueID',      true )
                        ? tribe_get_venue( $post_id )
                        : '',
                    'cost'        => get_post_meta( $post_id, '_EventCost',         true ) ?: 'Free',
                    'url'         => get_the_permalink(),
                    'image'       => get_the_post_thumbnail_url( $post_id, 'medium' ) ?: '',
                    'is_virtual'  => (bool) get_post_meta( $post_id, '_tribe_events_venue_show_map', true ),
                    'register_url' => function_exists( 'tribe_get_tickets_link' )
                        ? tribe_get_tickets_link( $post_id )
                        : get_the_permalink(),
                );
            }
            wp_reset_postdata();
        }

        $total       = $query->found_posts;
        $total_pages = (int) ceil( $total / $per_page );

        $response = new WP_REST_Response( array(
            'success'     => true,
            'events'      => $events,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $per_page,
            'total_pages' => $total_pages,
        ), 200 );

        $response->header( 'X-WP-Total',      $total );
        $response->header( 'X-WP-TotalPages', $total_pages );

        return $response;
    }

    /**
     * Format a booking post into a structured response array.
     */
    private function format_booking( $post_id, $current_user_id ) {
        $mentee_id = (int) get_post_meta( $post_id, '_bpu_booking_mentee_id', true );
        $mentor_id = (int) get_post_meta( $post_id, '_bpu_booking_mentor_id', true );

        $mentee = get_userdata( $mentee_id );
        $mentor = get_userdata( $mentor_id );

        return array(
            'id'         => $post_id,
            'date'       => get_post_meta( $post_id, '_bpu_booking_date', true ),
            'time_slot'  => get_post_meta( $post_id, '_bpu_booking_time_slot', true ),
            'notes'      => get_post_meta( $post_id, '_bpu_booking_notes', true ),
            'status'     => get_post_meta( $post_id, '_bpu_booking_status', true ),
            'created_at' => get_post_meta( $post_id, '_bpu_booking_created_at', true ),
            'role'       => ( $current_user_id === $mentee_id ) ? 'mentee' : 'mentor',
            'mentor'     => $mentor ? array(
                'id'           => $mentor->ID,
                'display_name' => $mentor->display_name,
                'avatar_url'   => get_avatar_url( $mentor->ID, array( 'size' => 128 ) ),
            ) : null,
            'mentee'     => $mentee ? array(
                'id'           => $mentee->ID,
                'display_name' => $mentee->display_name,
                'avatar_url'   => get_avatar_url( $mentee->ID, array( 'size' => 128 ) ),
            ) : null,
            'mentee_profile' => $mentee ? array(
                'career_goals'      => get_user_meta( $mentee->ID, '_paired_career_goals', true ) ?: '',
                'skills_to_develop' => get_user_meta( $mentee->ID, '_paired_skills_to_develop', true ) ?: '',
                'industry'          => get_user_meta( $mentee->ID, '_paired_industry', true ) ?: '',
                'bio'               => get_user_meta( $mentee->ID, '_paired_bio', true ) ?: '',
            ) : null,
            'payment_status'  => get_post_meta( $post_id, '_bpu_booking_payment_status', true ) ?: 'not_required',
            'payment_amount'  => (float) get_post_meta( $post_id, '_bpu_booking_payment_amount', true ),
            'meet_link'       => get_post_meta( $post_id, '_bpu_booking_meet_link', true ) ?: '',
            'is_group_session' => (bool) get_post_meta( $post_id, '_bpu_booking_is_group', true ),
            'session_id'      => (int) get_post_meta( $post_id, '_bpu_booking_session_id', true ),
        );
    }

    // ══════════════════════════════════════════════════════════════
    //  MENTOR SELF-SERVICE ENDPOINTS
    // ══════════════════════════════════════════════════════════════

    /**
     * GET /paired/mentor/profile — Return the authenticated mentor's own full profile.
     */
    public function get_mentor_own_profile( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $user    = get_userdata( $user_id );

        if ( ! $user ) {
            return new WP_Error( 'user_not_found', __( 'User not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        if ( ! in_array( 'mentor', (array) $user->roles, true ) ) {
            return new WP_Error( 'not_a_mentor', __( 'You do not have the mentor role.', 'bpu' ), array( 'status' => 403 ) );
        }

        // All profile meta keys we expose
        $keys = array(
            'first_name',
            'last_name',
            'phone_number',
            'residence',
            'gender',
            'bp_network',
            'employment_status',
            'industry',
            'industryfield_of_expertise',
            'current_role',
            'company',
            'years_of_experience',
            'skills_separate',
            'user_bio',
            'mentorship_availability',
            'mentorship_requirements',
            'mentees_at_once',
            'linkedin_profile',
            'facebook_profile',
            'instagram_profile',
            'x_profile',
            'paired_image_path',
            // Legacy keys also returned for backwards compat
            'current_employment_status',
            'level_of_education',
        );

        $profile = array();

        // Prefer ACF fields if available, fall back to raw usermeta
        if ( function_exists( 'get_fields' ) ) {
            $acf = get_fields( 'user_' . $user_id );
            if ( is_array( $acf ) ) {
                $profile = $acf;
            }
        }

        // Always merge the explicit keys from raw usermeta so nothing is missed
        foreach ( $keys as $key ) {
            if ( ! isset( $profile[ $key ] ) ) {
                $val = get_user_meta( $user_id, $key, true );
                if ( '' !== $val ) {
                    $profile[ $key ] = $val;
                }
            }
        }

        return new WP_REST_Response( array(
            'success'      => true,
            'profile'      => $profile,
            'display_name' => $user->display_name,
            'email'        => $user->user_email,
            'avatar_url'   => get_avatar_url( $user_id, array( 'size' => 256 ) ),
        ), 200 );
    }

    /**
     * PUT /paired/mentor/profile — Update the authenticated mentor's profile fields.
     */
    public function update_mentor_profile( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $user    = get_userdata( $user_id );

        if ( ! $user ) {
            return new WP_Error( 'user_not_found', __( 'User not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        if ( ! in_array( 'mentor', (array) $user->roles, true ) ) {
            return new WP_Error( 'not_a_mentor', __( 'You do not have the mentor role.', 'bpu' ), array( 'status' => 403 ) );
        }

        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) {
            $body = array();
        }

        $allowed_keys = array(
            'bio'                        => 'user_bio',
            'industry'                   => 'industry',
            'industryfield_of_expertise' => 'industryfield_of_expertise',
            'current_role'               => 'current_role',
            'company'                    => 'company',
            'years_of_experience'        => 'years_of_experience',
            'skills_separate'            => 'skills_separate',
            'employment_status'          => 'employment_status',
            'mentorship_availability'    => 'mentorship_availability',
            'mentorship_requirements'    => 'mentorship_requirements',
            'mentees_at_once'            => 'mentees_at_once',
            'linkedin_profile'           => 'linkedin_profile',
            'facebook_profile'           => 'facebook_profile',
            'instagram_profile'          => 'instagram_profile',
            'x_profile'                  => 'x_profile',
            'residence'                  => 'residence',
            'first_name'                 => 'first_name',
            'last_name'                  => 'last_name',
            'phone_number'               => 'phone_number',
            'bp_network'                 => 'bp_network',
        );

        foreach ( $allowed_keys as $request_key => $meta_key ) {
            if ( array_key_exists( $request_key, $body ) ) {
                $val = sanitize_text_field( (string) $body[ $request_key ] );
                update_user_meta( $user_id, $meta_key, $val );
            }
        }

        // Handle bio separately to preserve line breaks (use sanitize_textarea_field)
        if ( array_key_exists( 'bio', $body ) ) {
            update_user_meta( $user_id, 'user_bio', sanitize_textarea_field( (string) $body['bio'] ) );
        }
        if ( array_key_exists( 'mentorship_requirements', $body ) ) {
            update_user_meta( $user_id, 'mentorship_requirements', sanitize_textarea_field( (string) $body['mentorship_requirements'] ) );
        }

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    /**
     * GET /paired/mentor/mentees — List mentees who have booked the authenticated mentor.
     */
    public function get_mentor_mentees( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $user    = get_userdata( $user_id );

        if ( ! $user || ! in_array( 'mentor', (array) $user->roles, true ) ) {
            return new WP_Error( 'not_a_mentor', __( 'You do not have the mentor role.', 'bpu' ), array( 'status' => 403 ) );
        }

        $query = new WP_Query( array(
            'post_type'      => 'mentorship_booking',
            'post_status'    => array( 'publish', 'pending', 'draft' ),
            'posts_per_page' => -1,
            'meta_query'     => array(
                array(
                    'key'     => '_bpu_booking_mentor_id',
                    'value'   => $user_id,
                    'compare' => '=',
                ),
            ),
        ) );

        // Collect booking counts and last booking dates per mentee
        $mentee_data = array();

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $post_id   = get_the_ID();
                $mentee_id = (int) get_post_meta( $post_id, '_bpu_booking_mentee_id', true );
                if ( ! $mentee_id ) {
                    continue;
                }
                if ( ! isset( $mentee_data[ $mentee_id ] ) ) {
                    $mentee_data[ $mentee_id ] = array(
                        'booking_count'     => 0,
                        'last_booking_date' => '',
                    );
                }
                $mentee_data[ $mentee_id ]['booking_count']++;
                $booking_date = get_post_meta( $post_id, '_bpu_booking_date', true );
                if ( $booking_date > $mentee_data[ $mentee_id ]['last_booking_date'] ) {
                    $mentee_data[ $mentee_id ]['last_booking_date'] = $booking_date;
                }
            }
            wp_reset_postdata();
        }

        $mentees = array();
        foreach ( $mentee_data as $mentee_id => $data ) {
            $mentee_user = get_userdata( $mentee_id );
            if ( ! $mentee_user ) {
                continue;
            }
            $mentees[] = array(
                'id'                => $mentee_id,
                'display_name'      => $mentee_user->display_name,
                'email'             => $mentee_user->user_email,
                'avatar_url'        => get_avatar_url( $mentee_id, array( 'size' => 128 ) ),
                'booking_count'     => $data['booking_count'],
                'last_booking_date' => $data['last_booking_date'],
            );
        }

        // Sort by last booking date descending
        usort( $mentees, function( $a, $b ) {
            return strcmp( $b['last_booking_date'], $a['last_booking_date'] );
        } );

        return new WP_REST_Response( array(
            'success' => true,
            'mentees' => $mentees,
        ), 200 );
    }

    /**
     * GET /paired/mentor/stats — Return aggregate stats for the authenticated mentor.
     */
    public function get_mentor_stats( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $user    = get_userdata( $user_id );

        if ( ! $user || ! in_array( 'mentor', (array) $user->roles, true ) ) {
            return new WP_Error( 'not_a_mentor', __( 'You do not have the mentor role.', 'bpu' ), array( 'status' => 403 ) );
        }

        $query = new WP_Query( array(
            'post_type'      => 'mentorship_booking',
            'post_status'    => array( 'publish', 'pending', 'draft' ),
            'posts_per_page' => -1,
            'meta_query'     => array(
                array(
                    'key'     => '_bpu_booking_mentor_id',
                    'value'   => $user_id,
                    'compare' => '=',
                ),
            ),
        ) );

        $stats = array(
            'total_bookings' => 0,
            'pending'        => 0,
            'confirmed'      => 0,
            'completed'      => 0,
            'cancelled'      => 0,
            'unique_mentees' => 0,
            'total_minutes'  => 0,
        );

        $mentee_ids = array();

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $post_id  = get_the_ID();
                $status   = get_post_meta( $post_id, '_bpu_booking_status', true ) ?: 'pending';
                $mentee_id = (int) get_post_meta( $post_id, '_bpu_booking_mentee_id', true );

                $stats['total_bookings']++;
                $stats['total_minutes'] += 60; // each session = 60 minutes

                if ( isset( $stats[ $status ] ) ) {
                    $stats[ $status ]++;
                }

                if ( $mentee_id ) {
                    $mentee_ids[ $mentee_id ] = true;
                }
            }
            wp_reset_postdata();
        }

        $stats['unique_mentees'] = count( $mentee_ids );

        return new WP_REST_Response( array(
            'success' => true,
            'stats'   => $stats,
        ), 200 );
    }

    /**
     * POST /bookings/{id}/status — Allow a mentor to confirm, cancel, or complete a booking.
     */
    public function update_booking_status( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $post_id = absint( $request->get_param( 'id' ) );
        $status  = sanitize_text_field( $request->get_param( 'status' ) );

        $valid_statuses = array( 'confirmed', 'cancelled', 'completed' );
        if ( ! in_array( $status, $valid_statuses, true ) ) {
            return new WP_Error(
                'booking_invalid_status',
                __( 'Invalid status. Use: confirmed, cancelled, or completed.', 'bpu' ),
                array( 'status' => 400 )
            );
        }

        $post = get_post( $post_id );
        if ( ! $post || 'mentorship_booking' !== $post->post_type ) {
            return new WP_Error( 'booking_not_found', __( 'Booking not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $mentor_id = (int) get_post_meta( $post_id, '_bpu_booking_mentor_id', true );
        if ( $user_id !== $mentor_id ) {
            return new WP_Error(
                'booking_forbidden',
                __( 'Only the mentor of this booking can update its status.', 'bpu' ),
                array( 'status' => 403 )
            );
        }

        update_post_meta( $post_id, '_bpu_booking_status', $status );

        // Generate meeting link on confirmation
        $meet_link = '';
        if ( 'confirmed' === $status ) {
            $meet_link = $this->generate_meeting_link( $post_id, $mentor_id );
        }

        // Delete calendar event on cancellation
        if ( 'cancelled' === $status ) {
            $this->delete_google_calendar_event( $post_id );
        }

        // Send email notification to mentee
        $mentee_id   = (int) get_post_meta( $post_id, '_bpu_booking_mentee_id', true );
        $mentee      = get_userdata( $mentee_id );
        $mentor      = get_userdata( $mentor_id );
        $booking_date = get_post_meta( $post_id, '_bpu_booking_date', true );
        $time_slot    = get_post_meta( $post_id, '_bpu_booking_time_slot', true );
        $mentor_name  = $mentor ? $mentor->display_name : 'your mentor';

        if ( $mentee ) {
            $tpl_key_map = array(
                'confirmed' => 'booking_confirmed',
                'cancelled' => 'booking_cancelled',
                'completed' => 'booking_completed',
            );
            $vars = array_merge( $this->user_vars( $mentee ), array(
                'other_name' => $mentor ? ( trim( get_user_meta( $mentor->ID, 'first_name', true ) . ' ' . get_user_meta( $mentor->ID, 'last_name', true ) ) ?: $mentor->display_name ) : 'your mentor',
                'date'       => $booking_date,
                'time'       => $time_slot ? str_replace( '-', ' – ', $time_slot ) . ' GMT' : '',
            ) );
            if ( 'confirmed' === $status ) {
                $vars['meet_link'] = $meet_link
                    ? sprintf( 'Join the meeting: %s', $meet_link )
                    : 'Your mentor will be in touch about the video call link.';
            } elseif ( 'completed' === $status ) {
                $vars['review_link'] = 'https://pairedbybpu.uk/paired/mentors/' . intval( $mentor_id ) . '/review';
            }

            $tpl = $this->render_email_template( $tpl_key_map[ $status ], $vars );

            wp_mail(
                $mentee->user_email,
                $tpl['subject'],
                $tpl['html'],
                array( 'Content-Type: text/html; charset=UTF-8' )
            );

            // Create in-app notification for mentee
            if ( 'confirmed' === $status ) {
                $notif_date = $booking_date ? $booking_date : 'your scheduled date';
                $this->create_notification(
                    $mentee_id,
                    'booking_status',
                    __( 'Session Confirmed', 'bpu' ),
                    sprintf( '%s confirmed your session on %s.', esc_html( $mentor_name ), esc_html( $notif_date ) ),
                    '/paired/dashboard'
                );
            } elseif ( 'cancelled' === $status ) {
                $this->create_notification(
                    $mentee_id,
                    'booking_status',
                    __( 'Session Declined', 'bpu' ),
                    sprintf( 'Your session request with %s has been declined.', esc_html( $mentor_name ) ),
                    '/paired/mentors'
                );
            } elseif ( 'completed' === $status ) {
                $this->create_notification(
                    $mentee_id,
                    'booking_status',
                    __( 'Session Completed', 'bpu' ),
                    sprintf( 'Your session with %s has been marked as completed. Leave a review!', esc_html( $mentor_name ) ),
                    '/paired/mentors/' . $mentor_id . '/review'
                );
            }
        }

        return new WP_REST_Response( array(
            'success' => true,
            'booking' => $this->format_booking( $post_id, $user_id ),
        ), 200 );
    }

    // ══════════════════════════════════════════════════════════════
    //  PAIRED SESSION TYPE CRUD
    // ══════════════════════════════════════════════════════════════

    private function verify_mentor( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $user_id = intval( $payload['user_id'] );
        $user    = get_userdata( $user_id );
        if ( ! $user || ! in_array( 'mentor', (array) $user->roles, true ) ) {
            return new WP_Error( 'not_a_mentor', __( 'You do not have the mentor role.', 'bpu' ), array( 'status' => 403 ) );
        }
        return $user_id;
    }

    public function get_mentor_sessions( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $query = new WP_Query( array(
            'post_type'      => 'paired_session',
            'post_status'    => 'any',
            'posts_per_page' => 50,
            'meta_query'     => array(
                array( 'key' => '_session_mentor_id', 'value' => $user_id, 'compare' => '=' ),
            ),
        ) );

        $sessions = array();
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $sessions[] = $this->format_session( get_the_ID() );
            }
            wp_reset_postdata();
        }

        return new WP_REST_Response( array( 'success' => true, 'sessions' => $sessions ), 200 );
    }

    public function create_mentor_session( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $body = $request->get_json_params();
        $name = sanitize_text_field( $body['name'] ?? '' );
        if ( empty( $name ) ) {
            return new WP_Error( 'missing_name', __( 'Session name is required.', 'bpu' ), array( 'status' => 400 ) );
        }

        $post_id = wp_insert_post( array(
            'post_type'   => 'paired_session',
            'post_title'  => $name,
            'post_status' => 'publish',
        ) );

        if ( is_wp_error( $post_id ) ) {
            return new WP_Error( 'create_failed', __( 'Failed to create session.', 'bpu' ), array( 'status' => 500 ) );
        }

        update_post_meta( $post_id, '_session_mentor_id',     $user_id );
        update_post_meta( $post_id, '_session_name',           $name );
        update_post_meta( $post_id, '_session_duration',       absint( $body['duration'] ?? 60 ) );
        update_post_meta( $post_id, '_session_description',    sanitize_textarea_field( $body['description'] ?? '' ) );
        update_post_meta( $post_id, '_session_price',          floatval( $body['price'] ?? 0 ) );
        update_post_meta( $post_id, '_session_type',           sanitize_text_field( $body['type'] ?? 'one_off' ) );
        update_post_meta( $post_id, '_session_visibility',     sanitize_text_field( $body['visibility'] ?? 'visible' ) );
        update_post_meta( $post_id, '_session_group_booking',  absint( $body['group_booking'] ?? 0 ) );
        update_post_meta( $post_id, '_session_slot_capacity',  absint( $body['slot_capacity'] ?? 1 ) );
        update_post_meta( $post_id, '_session_cover_image',    esc_url_raw( $body['cover_image'] ?? '' ) );

        return new WP_REST_Response( array( 'success' => true, 'session' => $this->format_session( $post_id ) ), 201 );
    }

    public function update_mentor_session( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $post_id = absint( $request->get_param( 'id' ) );
        $post    = get_post( $post_id );
        if ( ! $post || 'paired_session' !== $post->post_type ) {
            return new WP_Error( 'not_found', __( 'Session not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $owner = (int) get_post_meta( $post_id, '_session_mentor_id', true );
        if ( $owner !== $user_id ) {
            return new WP_Error( 'forbidden', __( 'You can only edit your own sessions.', 'bpu' ), array( 'status' => 403 ) );
        }

        $body = $request->get_json_params();
        $allowed = array(
            'name'          => '_session_name',
            'duration'      => '_session_duration',
            'description'   => '_session_description',
            'price'         => '_session_price',
            'type'          => '_session_type',
            'visibility'    => '_session_visibility',
            'group_booking' => '_session_group_booking',
            'slot_capacity' => '_session_slot_capacity',
            'cover_image'   => '_session_cover_image',
        );

        foreach ( $allowed as $key => $meta_key ) {
            if ( array_key_exists( $key, $body ) ) {
                $val = $body[ $key ];
                if ( in_array( $key, array( 'description' ), true ) ) {
                    $val = sanitize_textarea_field( $val );
                } elseif ( $key === 'cover_image' ) {
                    $val = esc_url_raw( $val );
                } elseif ( in_array( $key, array( 'duration', 'group_booking', 'slot_capacity' ), true ) ) {
                    $val = absint( $val );
                } elseif ( $key === 'price' ) {
                    $val = floatval( $val );
                } else {
                    $val = sanitize_text_field( $val );
                }
                update_post_meta( $post_id, $meta_key, $val );
            }
        }

        if ( isset( $body['name'] ) ) {
            wp_update_post( array( 'ID' => $post_id, 'post_title' => sanitize_text_field( $body['name'] ) ) );
        }

        return new WP_REST_Response( array( 'success' => true, 'session' => $this->format_session( $post_id ) ), 200 );
    }

    public function delete_mentor_session( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $post_id = absint( $request->get_param( 'id' ) );
        $post    = get_post( $post_id );
        if ( ! $post || 'paired_session' !== $post->post_type ) {
            return new WP_Error( 'not_found', __( 'Session not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $owner = (int) get_post_meta( $post_id, '_session_mentor_id', true );
        if ( $owner !== $user_id ) {
            return new WP_Error( 'forbidden', __( 'You can only delete your own sessions.', 'bpu' ), array( 'status' => 403 ) );
        }

        wp_delete_post( $post_id, true );

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    /**
     * GET /paired/mentor/sessions/{id}/hours — Get custom hours for a session type.
     */
    public function get_session_custom_hours( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $session_id = absint( $request->get_param( 'id' ) );
        $post       = get_post( $session_id );
        if ( ! $post || 'paired_session' !== $post->post_type ) {
            return new WP_Error( 'not_found', __( 'Session not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $owner = (int) get_post_meta( $session_id, '_session_mentor_id', true );
        if ( $owner !== $user_id ) {
            return new WP_Error( 'forbidden', __( 'You can only view hours for your own sessions.', 'bpu' ), array( 'status' => 403 ) );
        }

        $hours_json = get_user_meta( $user_id, '_paired_session_hours_' . $session_id, true );
        $hours      = $hours_json ? json_decode( $hours_json, true ) : array();

        return new WP_REST_Response( array(
            'success'    => true,
            'session_id' => $session_id,
            'hours'      => $hours,
        ), 200 );
    }

    /**
     * PUT /paired/mentor/sessions/{id}/hours — Set custom hours for a session type.
     */
    public function set_session_custom_hours( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $session_id = absint( $request->get_param( 'id' ) );
        $post       = get_post( $session_id );
        if ( ! $post || 'paired_session' !== $post->post_type ) {
            return new WP_Error( 'not_found', __( 'Session not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $owner = (int) get_post_meta( $session_id, '_session_mentor_id', true );
        if ( $owner !== $user_id ) {
            return new WP_Error( 'forbidden', __( 'You can only set hours for your own sessions.', 'bpu' ), array( 'status' => 403 ) );
        }

        $body  = $request->get_json_params();
        $hours = isset( $body['hours'] ) && is_array( $body['hours'] ) ? $body['hours'] : array();

        // Sanitize each schedule entry
        $sanitized = array();
        foreach ( $hours as $entry ) {
            if ( isset( $entry['day'], $entry['start'], $entry['end'] ) ) {
                $sanitized[] = array(
                    'day'   => absint( $entry['day'] ),
                    'start' => sanitize_text_field( $entry['start'] ),
                    'end'   => sanitize_text_field( $entry['end'] ),
                );
            }
        }

        update_user_meta( $user_id, '_paired_session_hours_' . $session_id, wp_json_encode( $sanitized ) );

        return new WP_REST_Response( array(
            'success'    => true,
            'session_id' => $session_id,
            'hours'      => $sanitized,
        ), 200 );
    }

    public function get_public_mentor_sessions( WP_REST_Request $request ) {
        $mentor_id = absint( $request->get_param( 'id' ) );
        $user      = get_userdata( $mentor_id );

        if ( ! $user || ! in_array( 'mentor', (array) $user->roles, true ) ) {
            return new WP_Error( 'not_found', __( 'Mentor not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $query = new WP_Query( array(
            'post_type'      => 'paired_session',
            'post_status'    => 'publish',
            'posts_per_page' => 50,
            'meta_query'     => array(
                array( 'key' => '_session_mentor_id', 'value' => $mentor_id, 'compare' => '=' ),
                array( 'key' => '_session_visibility', 'value' => 'visible', 'compare' => '=' ),
            ),
        ) );

        $sessions = array();
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $sessions[] = $this->format_session( get_the_ID() );
            }
            wp_reset_postdata();
        }

        return new WP_REST_Response( array( 'success' => true, 'sessions' => $sessions ), 200 );
    }

    private function format_session( $post_id ) {
        return array(
            'id'            => $post_id,
            'name'          => get_post_meta( $post_id, '_session_name', true ),
            'duration'      => (int) get_post_meta( $post_id, '_session_duration', true ),
            'description'   => get_post_meta( $post_id, '_session_description', true ),
            'price'         => (float) get_post_meta( $post_id, '_session_price', true ),
            'type'          => get_post_meta( $post_id, '_session_type', true ) ?: 'one_off',
            'visibility'    => get_post_meta( $post_id, '_session_visibility', true ) ?: 'visible',
            'group_booking' => (int) get_post_meta( $post_id, '_session_group_booking', true ),
            'slot_capacity' => (int) get_post_meta( $post_id, '_session_slot_capacity', true ) ?: 1,
            'cover_image'   => get_post_meta( $post_id, '_session_cover_image', true ),
        );
    }

    // ══════════════════════════════════════════════════════════════
    //  WORK EXPERIENCE CRUD
    // ══════════════════════════════════════════════════════════════

    public function get_mentor_experiences( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $query = new WP_Query( array(
            'post_type'      => 'mentor_experience',
            'post_status'    => 'any',
            'posts_per_page' => 50,
            'meta_query'     => array(
                array( 'key' => '_mentor_exp_user_id', 'value' => $user_id, 'compare' => '=' ),
            ),
            'orderby'        => 'meta_value',
            'meta_key'       => '_mentor_exp_start_date',
            'order'          => 'DESC',
        ) );

        $experiences = array();
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $experiences[] = $this->format_experience( get_the_ID() );
            }
            wp_reset_postdata();
        }

        return new WP_REST_Response( array( 'success' => true, 'experiences' => $experiences ), 200 );
    }

    public function create_mentor_experience( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $body  = $request->get_json_params();
        $title = sanitize_text_field( $body['title'] ?? '' );
        $company = sanitize_text_field( $body['company'] ?? '' );

        if ( empty( $title ) || empty( $company ) ) {
            return new WP_Error( 'missing_fields', __( 'Job title and company are required.', 'bpu' ), array( 'status' => 400 ) );
        }

        $post_id = wp_insert_post( array(
            'post_type'   => 'mentor_experience',
            'post_title'  => $title . ' at ' . $company,
            'post_status' => 'publish',
        ) );

        if ( is_wp_error( $post_id ) ) {
            return new WP_Error( 'create_failed', __( 'Failed to create experience.', 'bpu' ), array( 'status' => 500 ) );
        }

        update_post_meta( $post_id, '_mentor_exp_user_id',     $user_id );
        update_post_meta( $post_id, '_mentor_exp_title',        $title );
        update_post_meta( $post_id, '_mentor_exp_company',      $company );
        update_post_meta( $post_id, '_mentor_exp_start_date',   sanitize_text_field( $body['start_date'] ?? '' ) );
        update_post_meta( $post_id, '_mentor_exp_end_date',     sanitize_text_field( $body['end_date'] ?? '' ) );
        update_post_meta( $post_id, '_mentor_exp_is_current',   absint( $body['is_current'] ?? 0 ) );
        update_post_meta( $post_id, '_mentor_exp_description',  sanitize_textarea_field( $body['description'] ?? '' ) );

        return new WP_REST_Response( array( 'success' => true, 'experience' => $this->format_experience( $post_id ) ), 201 );
    }

    public function update_mentor_experience( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $post_id = absint( $request->get_param( 'id' ) );
        $post    = get_post( $post_id );
        if ( ! $post || 'mentor_experience' !== $post->post_type ) {
            return new WP_Error( 'not_found', __( 'Experience not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $owner = (int) get_post_meta( $post_id, '_mentor_exp_user_id', true );
        if ( $owner !== $user_id ) {
            return new WP_Error( 'forbidden', __( 'You can only edit your own experiences.', 'bpu' ), array( 'status' => 403 ) );
        }

        $body    = $request->get_json_params();
        $allowed = array(
            'title'       => '_mentor_exp_title',
            'company'     => '_mentor_exp_company',
            'start_date'  => '_mentor_exp_start_date',
            'end_date'    => '_mentor_exp_end_date',
            'is_current'  => '_mentor_exp_is_current',
            'description' => '_mentor_exp_description',
        );

        foreach ( $allowed as $key => $meta_key ) {
            if ( array_key_exists( $key, $body ) ) {
                $val = $body[ $key ];
                if ( $key === 'description' ) {
                    $val = sanitize_textarea_field( $val );
                } elseif ( $key === 'is_current' ) {
                    $val = absint( $val );
                } else {
                    $val = sanitize_text_field( $val );
                }
                update_post_meta( $post_id, $meta_key, $val );
            }
        }

        return new WP_REST_Response( array( 'success' => true, 'experience' => $this->format_experience( $post_id ) ), 200 );
    }

    public function delete_mentor_experience( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $post_id = absint( $request->get_param( 'id' ) );
        $post    = get_post( $post_id );
        if ( ! $post || 'mentor_experience' !== $post->post_type ) {
            return new WP_Error( 'not_found', __( 'Experience not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $owner = (int) get_post_meta( $post_id, '_mentor_exp_user_id', true );
        if ( $owner !== $user_id ) {
            return new WP_Error( 'forbidden', __( 'You can only delete your own experiences.', 'bpu' ), array( 'status' => 403 ) );
        }

        wp_delete_post( $post_id, true );

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    private function format_experience( $post_id ) {
        return array(
            'id'          => $post_id,
            'title'       => get_post_meta( $post_id, '_mentor_exp_title', true ),
            'company'     => get_post_meta( $post_id, '_mentor_exp_company', true ),
            'start_date'  => get_post_meta( $post_id, '_mentor_exp_start_date', true ),
            'end_date'    => get_post_meta( $post_id, '_mentor_exp_end_date', true ),
            'is_current'  => (int) get_post_meta( $post_id, '_mentor_exp_is_current', true ),
            'description' => get_post_meta( $post_id, '_mentor_exp_description', true ),
        );
    }

    // ══════════════════════════════════════════════════════════════
    //  EDUCATION CRUD
    // ══════════════════════════════════════════════════════════════

    public function get_mentor_education( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $query = new WP_Query( array(
            'post_type'      => 'mentor_education',
            'post_status'    => 'any',
            'posts_per_page' => 50,
            'meta_query'     => array(
                array( 'key' => '_mentor_edu_user_id', 'value' => $user_id, 'compare' => '=' ),
            ),
            'orderby'        => 'meta_value',
            'meta_key'       => '_mentor_edu_start_year',
            'order'          => 'DESC',
        ) );

        $education = array();
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $education[] = $this->format_education( get_the_ID() );
            }
            wp_reset_postdata();
        }

        return new WP_REST_Response( array( 'success' => true, 'education' => $education ), 200 );
    }

    public function create_mentor_education( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $body       = $request->get_json_params();
        $institution = sanitize_text_field( $body['institution'] ?? '' );
        $degree      = sanitize_text_field( $body['degree'] ?? '' );

        if ( empty( $institution ) || empty( $degree ) ) {
            return new WP_Error( 'missing_fields', __( 'Institution and degree are required.', 'bpu' ), array( 'status' => 400 ) );
        }

        $post_id = wp_insert_post( array(
            'post_type'   => 'mentor_education',
            'post_title'  => $degree . ' — ' . $institution,
            'post_status' => 'publish',
        ) );

        if ( is_wp_error( $post_id ) ) {
            return new WP_Error( 'create_failed', __( 'Failed to create education entry.', 'bpu' ), array( 'status' => 500 ) );
        }

        update_post_meta( $post_id, '_mentor_edu_user_id',    $user_id );
        update_post_meta( $post_id, '_mentor_edu_institution', $institution );
        update_post_meta( $post_id, '_mentor_edu_degree',      $degree );
        update_post_meta( $post_id, '_mentor_edu_start_year',  sanitize_text_field( $body['start_year'] ?? '' ) );
        update_post_meta( $post_id, '_mentor_edu_end_year',    sanitize_text_field( $body['end_year'] ?? '' ) );

        return new WP_REST_Response( array( 'success' => true, 'education' => $this->format_education( $post_id ) ), 201 );
    }

    public function update_mentor_education( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $post_id = absint( $request->get_param( 'id' ) );
        $post    = get_post( $post_id );
        if ( ! $post || 'mentor_education' !== $post->post_type ) {
            return new WP_Error( 'not_found', __( 'Education entry not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $owner = (int) get_post_meta( $post_id, '_mentor_edu_user_id', true );
        if ( $owner !== $user_id ) {
            return new WP_Error( 'forbidden', __( 'You can only edit your own education.', 'bpu' ), array( 'status' => 403 ) );
        }

        $body    = $request->get_json_params();
        $allowed = array(
            'institution' => '_mentor_edu_institution',
            'degree'      => '_mentor_edu_degree',
            'start_year'  => '_mentor_edu_start_year',
            'end_year'    => '_mentor_edu_end_year',
        );

        foreach ( $allowed as $key => $meta_key ) {
            if ( array_key_exists( $key, $body ) ) {
                update_post_meta( $post_id, $meta_key, sanitize_text_field( $body[ $key ] ) );
            }
        }

        return new WP_REST_Response( array( 'success' => true, 'education' => $this->format_education( $post_id ) ), 200 );
    }

    public function delete_mentor_education( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $post_id = absint( $request->get_param( 'id' ) );
        $post    = get_post( $post_id );
        if ( ! $post || 'mentor_education' !== $post->post_type ) {
            return new WP_Error( 'not_found', __( 'Education entry not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $owner = (int) get_post_meta( $post_id, '_mentor_edu_user_id', true );
        if ( $owner !== $user_id ) {
            return new WP_Error( 'forbidden', __( 'You can only delete your own education.', 'bpu' ), array( 'status' => 403 ) );
        }

        wp_delete_post( $post_id, true );

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    private function format_education( $post_id ) {
        return array(
            'id'          => $post_id,
            'institution' => get_post_meta( $post_id, '_mentor_edu_institution', true ),
            'degree'      => get_post_meta( $post_id, '_mentor_edu_degree', true ),
            'start_year'  => get_post_meta( $post_id, '_mentor_edu_start_year', true ),
            'end_year'    => get_post_meta( $post_id, '_mentor_edu_end_year', true ),
        );
    }

    // ══════════════════════════════════════════════════════════════
    //  AVAILABILITY & SCHEDULE
    // ══════════════════════════════════════════════════════════════

    public function get_mentor_availability( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $schedule = get_user_meta( $user_id, '_paired_weekly_schedule', true );
        $holidays = get_user_meta( $user_id, '_paired_holidays', true );
        $timezone = get_user_meta( $user_id, '_paired_timezone', true ) ?: 'Europe/London';

        return new WP_REST_Response( array(
            'success'  => true,
            'schedule' => $schedule ? json_decode( $schedule, true ) : array(),
            'holidays' => $holidays ? json_decode( $holidays, true ) : array(),
            'timezone' => $timezone,
        ), 200 );
    }

    public function update_mentor_availability( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $body = $request->get_json_params();

        if ( isset( $body['schedule'] ) && is_array( $body['schedule'] ) ) {
            // Validate schedule structure: array of { day, start, end } objects
            $clean_schedule = array();
            foreach ( $body['schedule'] as $slot ) {
                if ( ! isset( $slot['day'] ) ) continue;
                $clean_schedule[] = array(
                    'day'   => absint( $slot['day'] ),
                    'start' => sanitize_text_field( $slot['start'] ?? '09:00' ),
                    'end'   => sanitize_text_field( $slot['end'] ?? '17:00' ),
                );
            }
            update_user_meta( $user_id, '_paired_weekly_schedule', wp_json_encode( $clean_schedule ) );
        }

        if ( isset( $body['holidays'] ) && is_array( $body['holidays'] ) ) {
            $clean_holidays = array_map( 'sanitize_text_field', $body['holidays'] );
            update_user_meta( $user_id, '_paired_holidays', wp_json_encode( array_values( $clean_holidays ) ) );
        }

        if ( isset( $body['timezone'] ) ) {
            update_user_meta( $user_id, '_paired_timezone', sanitize_text_field( $body['timezone'] ) );
        }

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    public function get_mentor_available_slots( WP_REST_Request $request ) {
        $mentor_id = absint( $request->get_param( 'id' ) );
        $user      = get_userdata( $mentor_id );

        if ( ! $user || ! in_array( 'mentor', (array) $user->roles, true ) ) {
            return new WP_Error( 'not_found', __( 'Mentor not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $date     = sanitize_text_field( $request->get_param( 'date' ) ?? '' );
        $duration = absint( $request->get_param( 'duration' ) ?? 60 );

        if ( empty( $date ) ) {
            return new WP_Error( 'missing_date', __( 'Date parameter is required (YYYY-MM-DD).', 'bpu' ), array( 'status' => 400 ) );
        }

        // Validate date format
        $d = DateTime::createFromFormat( 'Y-m-d', $date );
        if ( ! $d || $d->format( 'Y-m-d' ) !== $date ) {
            return new WP_Error( 'invalid_date', __( 'Invalid date format. Use YYYY-MM-DD.', 'bpu' ), array( 'status' => 400 ) );
        }

        // Don't allow dates in the past
        $today = new DateTime( 'now', new DateTimeZone( 'UTC' ) );
        if ( $d < $today->setTime( 0, 0, 0 ) ) {
            return new WP_REST_Response( array( 'success' => true, 'slots' => array() ), 200 );
        }

        // Get mentor schedule — use session-specific hours if session_id is provided
        $session_id = absint( $request->get_param( 'session_id' ) );
        $schedule   = null;

        if ( $session_id ) {
            $session_hours_json = get_user_meta( $mentor_id, '_paired_session_hours_' . $session_id, true );
            if ( $session_hours_json ) {
                $schedule = json_decode( $session_hours_json, true );
            }
        }

        if ( null === $schedule ) {
            $schedule_json = get_user_meta( $mentor_id, '_paired_weekly_schedule', true );
            $schedule      = $schedule_json ? json_decode( $schedule_json, true ) : array();
        }

        $holidays_json = get_user_meta( $mentor_id, '_paired_holidays', true );
        $holidays      = $holidays_json ? json_decode( $holidays_json, true ) : array();

        // Check if date is a holiday
        if ( in_array( $date, $holidays, true ) ) {
            return new WP_REST_Response( array( 'success' => true, 'slots' => array() ), 200 );
        }

        // Get day of week (1=Mon ... 7=Sun, ISO-8601)
        $day_of_week = (int) $d->format( 'N' );

        // Find matching schedule entries for this day
        $day_slots = array_filter( $schedule, function( $s ) use ( $day_of_week ) {
            return (int) $s['day'] === $day_of_week;
        } );

        if ( empty( $day_slots ) ) {
            return new WP_REST_Response( array( 'success' => true, 'slots' => array() ), 200 );
        }

        // Generate time slots based on duration
        $buffer    = 15; // minutes between slots
        $available = array();

        foreach ( $day_slots as $block ) {
            $start = strtotime( $date . ' ' . $block['start'] );
            $end   = strtotime( $date . ' ' . $block['end'] );

            while ( $start + ( $duration * 60 ) <= $end ) {
                $slot_start = date( 'H:i', $start );
                $slot_end   = date( 'H:i', $start + ( $duration * 60 ) );
                $available[] = array(
                    'start' => $slot_start,
                    'end'   => $slot_end,
                );
                $start += ( $duration + $buffer ) * 60;
            }
        }

        // Remove slots that already have confirmed bookings
        $existing = new WP_Query( array(
            'post_type'      => 'mentorship_booking',
            'post_status'    => array( 'publish', 'pending', 'draft' ),
            'posts_per_page' => -1,
            'meta_query'     => array(
                'relation' => 'AND',
                array( 'key' => '_bpu_booking_mentor_id', 'value' => $mentor_id, 'compare' => '=' ),
                array( 'key' => '_bpu_booking_date', 'value' => $date, 'compare' => '=' ),
                array( 'key' => '_bpu_booking_status', 'value' => array( 'pending', 'confirmed' ), 'compare' => 'IN' ),
            ),
        ) );

        $booked_slots = array();
        if ( $existing->have_posts() ) {
            while ( $existing->have_posts() ) {
                $existing->the_post();
                $booked_slots[] = get_post_meta( get_the_ID(), '_bpu_booking_time_slot', true );
            }
            wp_reset_postdata();
        }

        $available = array_filter( $available, function( $slot ) use ( $booked_slots ) {
            $slot_str = $slot['start'] . ' - ' . $slot['end'];
            return ! in_array( $slot_str, $booked_slots, true );
        } );

        return new WP_REST_Response( array(
            'success' => true,
            'slots'   => array_values( $available ),
        ), 200 );
    }

    // ══════════════════════════════════════════════════════════════
    //  SKILLS (HARDCODED)
    // ══════════════════════════════════════════════════════════════

    public function get_paired_skills( WP_REST_Request $request ) {
        $custom = get_option( '_paired_custom_skills' );
        if ( ! empty( $custom ) && is_array( $custom ) ) {
            return new WP_REST_Response( array( 'success' => true, 'skills' => $custom ), 200 );
        }

        $skills = array(
            'Engineering & Technology' => array(
                'Front-end Development', 'Back-end Development', 'Full Stack Development',
                'Mobile Development (iOS)', 'Mobile Development (Android)', 'DevOps',
                'Cloud Engineering (AWS)', 'Cloud Engineering (Azure)', 'Cloud Engineering (GCP)',
                'Site Reliability Engineering', 'QA & Testing', 'Data Engineering',
                'AI & Machine Learning', 'Cybersecurity', 'Blockchain', 'Embedded Systems',
                'Systems Architecture', 'Database Administration', 'API Development', 'Technical Leadership',
            ),
            'Product & Project Management' => array(
                'Product Management', 'Product Strategy', 'Product Analytics',
                'Program Management', 'Project Management', 'Agile & Scrum',
                'Product Operations', 'Technical Product Management',
            ),
            'Design & Creative' => array(
                'UX Design', 'UI Design', 'Graphic Design', 'Motion Design', 'Brand Design',
                'Industrial Design', 'Design Systems', 'Design Ops', 'UX Research',
                'Interaction Design', 'Service Design', '3D Design', 'Game Design', 'XR/VR Design',
            ),
            'Marketing & Communications' => array(
                'Digital Marketing', 'Content Marketing', 'Social Media Marketing',
                'Brand Strategy', 'Growth Marketing', 'SEO & SEM', 'Email Marketing',
                'PR & Communications', 'Event Marketing', 'Influencer Marketing',
                'Marketing Analytics', 'Community Management', 'Product Marketing', 'Performance Marketing',
            ),
            'Data & Analytics' => array(
                'Data Analysis', 'Data Science', 'Machine Learning', 'Business Intelligence',
                'Statistical Modelling', 'Data Visualisation', 'Natural Language Processing',
                'Computer Vision', 'Big Data', 'A/B Testing & Experimentation',
            ),
            'Finance & Banking' => array(
                'Investment Banking', 'Corporate Finance', 'Financial Planning & Analysis',
                'Accounting', 'Risk Management', 'Compliance & Regulation', 'Wealth Management',
                'Fintech', 'Audit', 'Tax', 'Treasury', 'Private Equity', 'Venture Capital',
                'Insurance', 'Actuarial Science',
            ),
            'Legal' => array(
                'Corporate Law', 'Employment Law', 'Intellectual Property', 'Contract Law',
                'Regulatory Compliance', 'Commercial Law', 'Immigration Law', 'Family Law',
                'Criminal Law', 'Legal Operations',
            ),
            'Healthcare & Life Sciences' => array(
                'Clinical Medicine', 'Nursing', 'Public Health', 'Health Tech',
                'Pharmaceutical', 'Biotech', 'Mental Health', 'Health Policy',
                'Clinical Research', 'Health Informatics',
            ),
            'Education & Training' => array(
                'Teaching', 'Curriculum Development', 'EdTech', 'Corporate Training',
                'Academic Research', 'Higher Education', 'STEM Education',
                'Coaching & Mentoring', 'Special Education', 'Learning Design',
            ),
            'Human Resources' => array(
                'Talent Acquisition', 'HR Business Partnering', 'Learning & Development',
                'Compensation & Benefits', 'Employee Relations', 'DEI Strategy',
                'People Analytics', 'Organisational Development', 'HR Tech', 'Employer Branding',
            ),
            'Sales & Business Development' => array(
                'Enterprise Sales', 'B2B Sales', 'Account Management', 'Business Development',
                'Sales Operations', 'Customer Success', 'Partnership Management',
                'Revenue Operations', 'Sales Engineering',
            ),
            'Operations & Strategy' => array(
                'Management Consulting', 'Business Strategy', 'Operations Management',
                'Supply Chain', 'Procurement', 'Change Management', 'Process Improvement',
                'Lean & Six Sigma', 'Logistics',
            ),
            'Media & Entertainment' => array(
                'Journalism', 'Broadcasting', 'Film Production', 'Music Industry',
                'Publishing', 'Podcasting', 'Photography', 'Content Creation',
                'Streaming & Digital Media',
            ),
            'Property & Construction' => array(
                'Property Development', 'Architecture', 'Surveying', 'Construction Management',
                'Urban Planning', 'Estate Management', 'Facilities Management',
            ),
            'Entrepreneurship' => array(
                'Startup Founding', 'Fundraising', 'Business Planning', 'Bootstrapping',
                'Social Enterprise', 'Franchise', 'E-commerce', 'Scaling & Growth',
            ),
            'Public Sector & Policy' => array(
                'Civil Service', 'Policy Analysis', 'Local Government',
                'International Development', 'Charity & Non-profit', 'Public Affairs',
                'Community Development',
            ),
        );

        return new WP_REST_Response( array( 'success' => true, 'skills' => $skills ), 200 );
    }

    // ══════════════════════════════════════════════════════════════
    //  PROFILE PHOTO UPLOAD (CLOUDFLARE R2)
    // ══════════════════════════════════════════════════════════════

    public function upload_mentor_photo( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        // This endpoint will generate a pre-signed upload URL for Cloudflare R2
        // or accept a direct upload and forward to R2.
        // For now, accept a URL and store it.

        $body = $request->get_json_params();
        $url  = esc_url_raw( $body['photo_url'] ?? '' );

        if ( empty( $url ) ) {
            return new WP_Error( 'missing_url', __( 'Photo URL is required.', 'bpu' ), array( 'status' => 400 ) );
        }

        update_user_meta( $user_id, '_paired_photo_url', $url );

        return new WP_REST_Response( array( 'success' => true, 'photo_url' => $url ), 200 );
    }

    // ══════════════════════════════════════════════════════════════
    //  CORS HEADERS
    // ══════════════════════════════════════════════════════════════

    /**
     * Add CORS headers for allowed BPU origins on REST API responses.
     */
    public function add_cors_headers( $served, $result, $request, $server ) {
        $origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? $_SERVER['HTTP_ORIGIN'] : '';

        $allowed_origins = array(
            'https://web.blackprofessionals.uk',
            'https://pairedbybpu.uk',
        );

        if ( in_array( $origin, $allowed_origins, true ) ) {
            header( 'Access-Control-Allow-Origin: ' . $origin );
            header( 'Access-Control-Allow-Credentials: true' );
            header( 'Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE' );
            header( 'Access-Control-Allow-Headers: Authorization, Content-Type, X-WP-Nonce' );
            header( 'Access-Control-Expose-Headers: X-WP-Total, X-WP-TotalPages' );
            header( 'Vary: Origin' );
        }

        return $served;
    }

    /**
     * Admin notice to assist the developer in configuring wp-config.php for SSO
     */
    public function display_cookie_domain_check() {
        if ( ! defined( 'COOKIE_DOMAIN' ) || COOKIE_DOMAIN !== '.blackprofessionals.uk' ) {
            ?>
            <div class="notice notice-warning is-dismissible">
                <p><strong>BPU Headless Connector Notice:</strong> Single Sign-On requires sharing authentication cookies across subdomains.</p>
                <p>Please add the following to your <code>wp-config.php</code> file:</p>
                <pre style="background: #f4f4f4; padding: 10px; border-left: 4px solid #ffb900;">
define( 'COOKIE_DOMAIN', '.blackprofessionals.uk' );
define( 'COOKIEPATH', '/' );
define( 'SITECOOKIEPATH', '/' );
define( 'BPU_JWT_SECRET', 'your-strong-random-secret-here' );</pre>
            </div>
            <?php
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // JOB PLATFORM
    // ═══════════════════════════════════════════════════════════════

    // ── Job meta boxes ────────────────────────────────────────────

    public function register_job_meta_boxes() {
        add_meta_box(
            'bpu_job_details',
            'Job Details',
            array( $this, 'render_job_meta_box' ),
            'bpu_job',
            'normal',
            'high'
        );
    }

    public function render_job_meta_box( WP_Post $post ) {
        wp_nonce_field( 'bpu_job_meta_save', 'bpu_job_meta_nonce' );
        $get = fn( $k ) => get_post_meta( $post->ID, $k, true );

        $location        = $get( '_bpu_location' );
        $employment_type = $get( '_bpu_employment_type' );
        $industry        = $get( '_bpu_industry' );
        $job_type        = $get( '_bpu_job_type' ) ?: 'outbound';
        $apply_url       = $get( '_bpu_apply_url' );
        $expires         = $get( '_bpu_expires_date' );
        $sal_min         = $get( '_bpu_salary_min' );
        $sal_max         = $get( '_bpu_salary_max' );
        $sal_currency    = $get( '_bpu_salary_currency' ) ?: 'GBP';
        $remote          = (bool) $get( '_bpu_remote' );
        $featured        = (bool) $get( '_bpu_featured' );
        $filled          = (bool) $get( '_bpu_filled' );

        $emp_types  = array( 'Full-time', 'Part-time', 'Freelance', 'Contract', 'Internship' );
        $industries = array( 'Technology', 'Finance', 'Healthcare', 'Education', 'Legal', 'Marketing', 'Engineering', 'HR & Recruitment', 'Creative & Media', 'Public Sector', 'Consulting', 'Other' );
        $currencies = array( 'GBP', 'USD', 'EUR' );

        ?>
        <style>
        .bpu-meta-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px 24px; margin-bottom:16px; }
        .bpu-meta-grid label, .bpu-meta-col label { display:block; font-weight:600; font-size:12px; text-transform:uppercase; letter-spacing:.04em; color:#555; margin-bottom:4px; }
        .bpu-meta-grid input, .bpu-meta-grid select, .bpu-meta-col input, .bpu-meta-col select { width:100%; }
        .bpu-meta-flags { display:flex; gap:20px; margin-top:8px; }
        .bpu-meta-flags label { font-weight:400; font-size:13px; text-transform:none; letter-spacing:0; color:#1e1e1e; display:flex; align-items:center; gap:6px; }
        .bpu-meta-section-title { font-size:13px; font-weight:700; color:#1e1e1e; border-bottom:1px solid #eee; padding-bottom:6px; margin:16px 0 12px; }
        .bpu-salary-row { display:grid; grid-template-columns:1fr 1fr 120px; gap:12px; }
        </style>

        <div class="bpu-meta-section-title">Location &amp; Role</div>
        <div class="bpu-meta-grid">
            <div>
                <label for="bpu_location">Location</label>
                <input type="text" id="bpu_location" name="bpu_location"
                    value="<?php echo esc_attr( $location ); ?>"
                    placeholder="e.g. London, United Kingdom" />
            </div>
            <div>
                <label for="bpu_employment_type">Employment Type</label>
                <select id="bpu_employment_type" name="bpu_employment_type">
                    <?php foreach ( $emp_types as $t ) : ?>
                        <option value="<?php echo esc_attr($t); ?>" <?php selected( $employment_type, $t ); ?>><?php echo esc_html($t); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="bpu_industry">Industry</label>
                <select id="bpu_industry" name="bpu_industry">
                    <?php foreach ( $industries as $i ) : ?>
                        <option value="<?php echo esc_attr($i); ?>" <?php selected( $industry, $i ); ?>><?php echo esc_html($i); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="bpu_expires_date">Closing Date</label>
                <input type="date" id="bpu_expires_date" name="bpu_expires_date"
                    value="<?php echo esc_attr( $expires ); ?>" />
            </div>
        </div>

        <div class="bpu-meta-flags">
            <label>
                <input type="checkbox" name="bpu_remote" value="1" <?php checked( $remote ); ?> />
                Remote position
            </label>
            <label>
                <input type="checkbox" name="bpu_featured" value="1" <?php checked( $featured ); ?> />
                Featured listing
            </label>
            <label>
                <input type="checkbox" name="bpu_filled" value="1" <?php checked( $filled ); ?> />
                Position filled
            </label>
        </div>

        <div class="bpu-meta-section-title">Salary</div>
        <div class="bpu-salary-row">
            <div>
                <label for="bpu_salary_min">Minimum (£)</label>
                <input type="number" id="bpu_salary_min" name="bpu_salary_min"
                    value="<?php echo esc_attr( $sal_min ); ?>" min="0" step="1000" placeholder="e.g. 30000" />
            </div>
            <div>
                <label for="bpu_salary_max">Maximum (£)</label>
                <input type="number" id="bpu_salary_max" name="bpu_salary_max"
                    value="<?php echo esc_attr( $sal_max ); ?>" min="0" step="1000" placeholder="e.g. 50000" />
            </div>
            <div>
                <label for="bpu_salary_currency">Currency</label>
                <select id="bpu_salary_currency" name="bpu_salary_currency">
                    <?php foreach ( $currencies as $c ) : ?>
                        <option value="<?php echo esc_attr($c); ?>" <?php selected( $sal_currency, $c ); ?>><?php echo esc_html($c); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="bpu-meta-section-title">Application</div>
        <div class="bpu-meta-grid">
            <div>
                <label for="bpu_job_type">Job Type</label>
                <select id="bpu_job_type" name="bpu_job_type">
                    <option value="outbound" <?php selected( $job_type, 'outbound' ); ?>>Outbound (partner site)</option>
                    <option value="inbound"  <?php selected( $job_type, 'inbound' ); ?>>Inbound (apply on BPU)</option>
                </select>
            </div>
            <div>
                <label for="bpu_apply_url">Apply URL <span style="font-weight:400;text-transform:none;">(outbound only)</span></label>
                <input type="url" id="bpu_apply_url" name="bpu_apply_url"
                    value="<?php echo esc_url( $apply_url ); ?>"
                    placeholder="https://employer.com/apply" />
            </div>
        </div>
        <?php
    }

    public function save_job_meta_boxes( int $post_id, WP_Post $post ) {
        if ( ! isset( $_POST['bpu_job_meta_nonce'] ) ) return;
        if ( ! wp_verify_nonce( $_POST['bpu_job_meta_nonce'], 'bpu_job_meta_save' ) ) return;
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
        if ( ! current_user_can( 'edit_post', $post_id ) ) return;

        $text_fields = array(
            '_bpu_location'        => 'bpu_location',
            '_bpu_employment_type' => 'bpu_employment_type',
            '_bpu_industry'        => 'bpu_industry',
            '_bpu_job_type'        => 'bpu_job_type',
            '_bpu_expires_date'    => 'bpu_expires_date',
            '_bpu_salary_currency' => 'bpu_salary_currency',
        );
        foreach ( $text_fields as $meta_key => $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                update_post_meta( $post_id, $meta_key, sanitize_text_field( $_POST[ $field ] ) );
            }
        }

        // Apply URL
        if ( isset( $_POST['bpu_apply_url'] ) ) {
            update_post_meta( $post_id, '_bpu_apply_url', esc_url_raw( $_POST['bpu_apply_url'] ) );
        }

        // Numeric salary
        foreach ( array( '_bpu_salary_min' => 'bpu_salary_min', '_bpu_salary_max' => 'bpu_salary_max' ) as $meta_key => $field ) {
            if ( isset( $_POST[ $field ] ) && $_POST[ $field ] !== '' ) {
                update_post_meta( $post_id, $meta_key, intval( $_POST[ $field ] ) );
            } else {
                delete_post_meta( $post_id, $meta_key );
            }
        }

        // Checkboxes
        foreach ( array( '_bpu_remote' => 'bpu_remote', '_bpu_featured' => 'bpu_featured', '_bpu_filled' => 'bpu_filled' ) as $meta_key => $field ) {
            update_post_meta( $post_id, $meta_key, isset( $_POST[ $field ] ) ? '1' : '0' );
        }
    }

    // ── All Jobs list table columns ───────────────────────────────

    public function job_list_columns( array $columns ): array {
        $new = array();
        foreach ( $columns as $key => $label ) {
            $new[ $key ] = $label;
            if ( $key === 'title' ) {
                $new['bpu_location'] = __( 'Location', 'bpu' );
                $new['bpu_expires']  = __( 'Closes', 'bpu' );
            }
        }
        return $new;
    }

    public function job_list_column_content( string $column, int $post_id ): void {
        if ( $column === 'bpu_location' ) {
            $location = get_post_meta( $post_id, '_bpu_location', true );
            $remote   = get_post_meta( $post_id, '_bpu_remote', true );
            if ( $remote ) {
                echo '<span style="color:#0a7c42;">Remote</span>';
            } elseif ( $location ) {
                echo esc_html( $location );
            } else {
                echo '<span style="color:#aaa;">—</span>';
            }
        }
        if ( $column === 'bpu_expires' ) {
            $date = get_post_meta( $post_id, '_bpu_expires_date', true );
            if ( $date ) {
                $ts      = strtotime( $date );
                $today   = strtotime( gmdate( 'Y-m-d' ) );
                $expired = $ts < $today;
                $label   = date_i18n( 'd M Y', $ts );
                echo $expired
                    ? '<span style="color:#d63638;">' . esc_html( $label ) . ' (expired)</span>'
                    : esc_html( $label );
            } else {
                echo '<span style="color:#aaa;">—</span>';
            }
        }
    }

    public function register_job_post_type() {
        register_post_type( 'bpu_job', array(
            'labels'             => array(
                'name'          => __( 'Jobs', 'bpu' ),
                'singular_name' => __( 'Job', 'bpu' ),
                'menu_name'     => __( 'BPU Jobs', 'bpu' ),
                'add_new_item'  => __( 'Post New Job', 'bpu' ),
                'edit_item'     => __( 'Edit Job', 'bpu' ),
                'all_items'     => __( 'All Jobs', 'bpu' ),
            ),
            'public'             => false,
            'publicly_queryable' => false,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => false,
            'rewrite'            => array( 'slug' => 'jobs', 'with_front' => false ),
            'capability_type'    => 'post',
            'has_archive'        => false,
            'hierarchical'       => false,
            'menu_position'      => 26,
            'menu_icon'          => 'dashicons-portfolio',
            'supports'           => array( 'title', 'editor', 'custom-fields', 'author', 'slug' ),
            'show_in_rest'       => true,
        ) );
    }

    // ── Job preview helpers ───────────────────────────────────────

    private function generate_job_preview_key( $post_id ) {
        $secret = defined( 'BPU_JWT_SECRET' ) ? BPU_JWT_SECRET : AUTH_SALT;
        return hash_hmac( 'sha256', 'job_preview_' . intval( $post_id ), $secret );
    }

    private function bpu_job_frontend_url( $post_id, $with_preview = false ) {
        $url = 'https://web.blackprofessionals.uk/jobs/' . intval( $post_id );
        if ( $with_preview ) {
            $url .= '?preview_key=' . $this->generate_job_preview_key( $post_id );
        }
        return $url;
    }

    public function bpu_job_preview_link( $link, $post ) {
        if ( 'bpu_job' !== get_post_type( $post ) ) {
            return $link;
        }
        return $this->bpu_job_frontend_url( $post->ID, true );
    }

    public function bpu_job_row_view_link( $actions, $post ) {
        if ( 'bpu_job' !== $post->post_type ) {
            return $actions;
        }
        $published = $post->post_status === 'publish';
        $url = $this->bpu_job_frontend_url( $post->ID, ! $published );
        $actions['view'] = '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . ( $published ? 'View on site' : 'Preview on site' ) . '</a>';
        return $actions;
    }

    public function bpu_job_preview_button( $post ) {
        if ( 'bpu_job' !== $post->post_type ) {
            return;
        }
        $url = $this->bpu_job_frontend_url( $post->ID, true );
        echo '<div class="misc-pub-section">';
        echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener" class="button button-secondary" style="width:100%;text-align:center;margin-top:4px;">';
        echo '&#128065; Preview on BPU Portal</a>';
        echo '</div>';
    }

    public function register_job_application_post_type() {
        register_post_type( 'bpu_job_application', array(
            'labels'             => array(
                'name'          => __( 'Job Applications', 'bpu' ),
                'singular_name' => __( 'Application', 'bpu' ),
                'menu_name'     => __( 'Applications', 'bpu' ),
                'all_items'     => __( 'All Applications', 'bpu' ),
            ),
            'public'             => false,
            'publicly_queryable' => false,
            'show_ui'            => true,
            'show_in_menu'       => 'edit.php?post_type=bpu_job',
            'capability_type'    => 'post',
            'has_archive'        => false,
            'hierarchical'       => false,
            'supports'           => array( 'title', 'custom-fields', 'author' ),
            'show_in_rest'       => false,
        ) );
    }

    public function register_employer_role() {
        if ( ! get_role( 'bpu_employer' ) ) {
            add_role( 'bpu_employer', __( 'BPU Employer', 'bpu' ), array( 'read' => true ) );
        }
    }

    public function register_employer_taxonomy() {
        register_taxonomy( 'bpu_employer', 'bpu_job', array(
            'labels'            => array(
                'name'          => __( 'Employers', 'bpu' ),
                'singular_name' => __( 'Employer', 'bpu' ),
                'menu_name'     => __( 'Employers', 'bpu' ),
                'all_items'     => __( 'All Employers', 'bpu' ),
                'edit_item'     => __( 'Edit Employer', 'bpu' ),
                'add_new_item'  => __( 'Add New Employer', 'bpu' ),
            ),
            'public'            => false,
            'publicly_queryable'=> false,
            'hierarchical'      => false,
            'show_ui'           => true,
            'show_in_menu'      => true,
            'show_in_rest'      => false,
            'show_admin_column' => true,
            'rewrite'           => false,
        ) );
    }

    // ── Employer taxonomy term meta fields ───────────────────────

    public function employer_term_enqueue_media( $hook ) {
        // Only load on taxonomy screens for bpu_employer
        if ( ! in_array( $hook, array( 'edit-tags.php', 'term.php' ), true ) ) {
            return;
        }
        if ( ( $_GET['taxonomy'] ?? '' ) !== 'bpu_employer' ) {
            return;
        }
        wp_enqueue_media();
        wp_add_inline_script( 'jquery', '
jQuery(function($){
    $(document).on("click", ".bpu-upload-logo-btn", function(e){
        e.preventDefault();
        var btn = $(this);
        var frame = wp.media({ title: "Select Employer Logo", button: { text: "Use this logo" }, multiple: false });
        frame.on("select", function(){
            var att = frame.state().get("selection").first().toJSON();
            btn.siblings(".bpu-logo-url-input").val(att.url);
            btn.siblings(".bpu-logo-preview").attr("src", att.url).show();
            btn.siblings(".bpu-remove-logo-btn").show();
        });
        frame.open();
    });
    $(document).on("click", ".bpu-remove-logo-btn", function(e){
        e.preventDefault();
        $(this).siblings(".bpu-logo-url-input").val("");
        $(this).siblings(".bpu-logo-preview").hide().attr("src","");
        $(this).hide();
    });
});
' );
    }

    private function employer_logo_field_html( $logo_url = '' ) {
        $preview_style = $logo_url ? '' : ' style="display:none"';
        ob_start(); ?>
        <div class="bpu-logo-wrap" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
            <img class="bpu-logo-preview" src="<?php echo esc_url( $logo_url ); ?>"
                 alt="Logo preview"
                 style="max-height:60px;max-width:160px;border:1px solid #ddd;border-radius:4px;padding:4px;background:#fff;<?php echo $logo_url ? '' : 'display:none;'; ?>" />
            <input type="hidden" name="bpu_employer_logo_url" class="bpu-logo-url-input" value="<?php echo esc_url( $logo_url ); ?>" />
            <button type="button" class="button bpu-upload-logo-btn">
                <?php echo $logo_url ? 'Change logo' : 'Upload logo'; ?>
            </button>
            <button type="button" class="button bpu-remove-logo-btn"<?php echo $logo_url ? '' : ' style="display:none"'; ?>>Remove</button>
        </div>
        <?php return ob_get_clean();
    }

    public function employer_term_add_fields() {
        wp_nonce_field( 'bpu_employer_term_meta', 'bpu_employer_term_nonce' );
        ?>
        <div class="form-field">
            <label><?php _e( 'Logo', 'bpu' ); ?></label>
            <?php echo $this->employer_logo_field_html(); ?>
            <p class="description"><?php _e( 'Upload or select the employer logo from the media library.', 'bpu' ); ?></p>
        </div>
        <div class="form-field">
            <label for="bpu_employer_tagline"><?php _e( 'Tagline', 'bpu' ); ?></label>
            <input type="text" id="bpu_employer_tagline" name="bpu_employer_tagline" value="" />
        </div>
        <div class="form-field">
            <label for="bpu_employer_website"><?php _e( 'Website URL', 'bpu' ); ?></label>
            <input type="url" id="bpu_employer_website" name="bpu_employer_website" value="" />
        </div>
        <div class="form-field">
            <label for="bpu_employer_twitter"><?php _e( 'Twitter / X handle', 'bpu' ); ?></label>
            <input type="text" id="bpu_employer_twitter" name="bpu_employer_twitter" value="" placeholder="@handle" />
        </div>
        <div class="form-field">
            <label for="bpu_employer_description"><?php _e( 'About the company', 'bpu' ); ?></label>
            <textarea id="bpu_employer_description" name="bpu_employer_description" rows="5" style="width:100%"></textarea>
        </div>
        <?php
    }

    public function employer_term_edit_fields( $term ) {
        wp_nonce_field( 'bpu_employer_term_meta', 'bpu_employer_term_nonce' );
        $logo        = get_term_meta( $term->term_id, 'logo_url',    true );
        $tagline     = get_term_meta( $term->term_id, 'tagline',     true );
        $website     = get_term_meta( $term->term_id, 'website',     true );
        $twitter     = get_term_meta( $term->term_id, 'twitter',     true );
        $description = get_term_meta( $term->term_id, 'description', true );
        ?>
        <tr class="form-field">
            <th><label><?php _e( 'Logo', 'bpu' ); ?></label></th>
            <td>
                <?php echo $this->employer_logo_field_html( $logo ); ?>
                <p class="description"><?php _e( 'Upload or select the employer logo from the media library.', 'bpu' ); ?></p>
            </td>
        </tr>
        <tr class="form-field">
            <th><label for="bpu_employer_tagline"><?php _e( 'Tagline', 'bpu' ); ?></label></th>
            <td><input type="text" id="bpu_employer_tagline" name="bpu_employer_tagline" value="<?php echo esc_attr( $tagline ); ?>" /></td>
        </tr>
        <tr class="form-field">
            <th><label for="bpu_employer_website"><?php _e( 'Website URL', 'bpu' ); ?></label></th>
            <td><input type="url" id="bpu_employer_website" name="bpu_employer_website" value="<?php echo esc_url( $website ); ?>" /></td>
        </tr>
        <tr class="form-field">
            <th><label for="bpu_employer_twitter"><?php _e( 'Twitter / X handle', 'bpu' ); ?></label></th>
            <td><input type="text" id="bpu_employer_twitter" name="bpu_employer_twitter" value="<?php echo esc_attr( $twitter ); ?>" placeholder="@handle" /></td>
        </tr>
        <tr class="form-field">
            <th><label for="bpu_employer_description"><?php _e( 'About the company', 'bpu' ); ?></label></th>
            <td><textarea id="bpu_employer_description" name="bpu_employer_description" rows="5" style="width:100%"><?php echo esc_textarea( $description ); ?></textarea></td>
        </tr>
        <?php
    }

    public function employer_term_save_fields( $term_id ) {
        if ( ! isset( $_POST['bpu_employer_term_nonce'] ) ||
             ! wp_verify_nonce( $_POST['bpu_employer_term_nonce'], 'bpu_employer_term_meta' ) ) {
            return;
        }
        if ( ! current_user_can( 'manage_categories' ) ) {
            return;
        }

        $fields = array(
            'logo_url'    => 'sanitize_url',
            'tagline'     => 'sanitize_text_field',
            'website'     => 'sanitize_url',
            'twitter'     => 'sanitize_text_field',
            'description' => 'wp_kses_post',
        );
        $post_keys = array(
            'logo_url'    => 'bpu_employer_logo_url',
            'tagline'     => 'bpu_employer_tagline',
            'website'     => 'bpu_employer_website',
            'twitter'     => 'bpu_employer_twitter',
            'description' => 'bpu_employer_description',
        );

        foreach ( $fields as $meta_key => $sanitizer ) {
            $raw = $_POST[ $post_keys[ $meta_key ] ] ?? '';
            update_term_meta( $term_id, $meta_key, call_user_func( $sanitizer, $raw ) );
        }
    }

    // ── Employer ↔ User link admin page ──────────────────────────

    // ── Job Reports admin page ────────────────────────────────────

    public function register_job_reports_admin_page() {
        add_submenu_page(
            'edit.php?post_type=bpu_job',
            'Job Board Reports',
            'Reports',
            'manage_options',
            'bpu-job-reports',
            array( $this, 'render_job_reports_page' )
        );
    }

    /** Fetch job stats rows, filtered by employer term, job type, and date. */
    private function get_report_rows( array $filters ): array {
        $args = array(
            'post_type'      => 'bpu_job',
            'post_status'    => array( 'publish', 'pending', 'draft' ),
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        );

        if ( ! empty( $filters['employer_term_id'] ) ) {
            $args['tax_query'] = array( array(
                'taxonomy' => 'bpu_employer',
                'field'    => 'term_id',
                'terms'    => intval( $filters['employer_term_id'] ),
            ) );
        }
        if ( ! empty( $filters['job_type'] ) ) {
            $args['meta_query'] = array( array(
                'key'   => '_bpu_job_type',
                'value' => sanitize_text_field( $filters['job_type'] ),
            ) );
        }
        if ( ! empty( $filters['date_from'] ) ) {
            $args['date_query'][] = array( 'after' => sanitize_text_field( $filters['date_from'] ), 'inclusive' => true );
        }
        if ( ! empty( $filters['date_to'] ) ) {
            $args['date_query'][] = array( 'before' => sanitize_text_field( $filters['date_to'] ), 'inclusive' => true );
        }

        $posts = get_posts( $args );
        $rows  = array();
        foreach ( $posts as $p ) {
            $imp  = intval( get_post_meta( $p->ID, '_bpu_impressions', true ) );
            $clk  = intval( get_post_meta( $p->ID, '_bpu_clicks', true ) );
            $app  = intval( get_post_meta( $p->ID, '_bpu_applications_count', true ) );
            $ctr  = $imp > 0 ? round( $clk / $imp * 100, 1 ) : 0;

            $emp_terms = wp_get_post_terms( $p->ID, 'bpu_employer', array( 'fields' => 'names' ) );
            $company   = ( ! is_wp_error( $emp_terms ) && $emp_terms ) ? $emp_terms[0] : get_post_meta( $p->ID, '_bpu_company', true );

            $rows[] = array(
                'id'          => $p->ID,
                'title'       => $p->post_title,
                'company'     => $company ?: '—',
                'job_type'    => get_post_meta( $p->ID, '_bpu_job_type', true ) ?: 'outbound',
                'industry'    => get_post_meta( $p->ID, '_bpu_industry', true ) ?: '—',
                'location'    => get_post_meta( $p->ID, '_bpu_location', true ) ?: '—',
                'status'      => $p->post_status,
                'date'        => $p->post_date,
                'impressions' => $imp,
                'clicks'      => $clk,
                'applications'=> $app,
                'ctr'         => $ctr,
            );
        }
        return $rows;
    }

    public function render_job_reports_page() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Not allowed.' );

        $filters = array(
            'employer_term_id' => intval( $_GET['employer_term_id'] ?? 0 ),
            'job_type'         => sanitize_text_field( $_GET['job_type'] ?? '' ),
            'date_from'        => sanitize_text_field( $_GET['date_from'] ?? '' ),
            'date_to'          => sanitize_text_field( $_GET['date_to'] ?? '' ),
        );

        $rows = $this->get_report_rows( $filters );

        $total_imp = array_sum( array_column( $rows, 'impressions' ) );
        $total_clk = array_sum( array_column( $rows, 'clicks' ) );
        $total_app = array_sum( array_column( $rows, 'applications' ) );
        $avg_ctr   = $total_imp > 0 ? round( $total_clk / $total_imp * 100, 1 ) : 0;

        $all_employers = get_terms( array( 'taxonomy' => 'bpu_employer', 'hide_empty' => false, 'orderby' => 'name' ) );
        if ( is_wp_error( $all_employers ) ) $all_employers = array();

        $export_url = add_query_arg( array_merge( (array) $filters, array(
            'action' => 'bpu_reports_export_csv',
            'nonce'  => wp_create_nonce( 'bpu_reports_csv' ),
        ) ), admin_url( 'admin-ajax.php' ) );
        ?>
        <div class="wrap">
            <h1 style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                Job Board Reports
                <a href="<?php echo esc_url( $export_url . '&' . http_build_query( $filters ) ); ?>" class="button button-secondary">
                    ⬇ Export CSV
                </a>
            </h1>

            <!-- Filters -->
            <form method="get" style="background:#fff;padding:14px 16px;border:1px solid #ddd;border-radius:4px;display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;margin:16px 0;">
                <input type="hidden" name="post_type" value="bpu_job" />
                <input type="hidden" name="page" value="bpu-job-reports" />

                <div>
                    <label style="display:block;font-size:12px;font-weight:600;margin-bottom:3px;">Employer</label>
                    <select name="employer_term_id">
                        <option value="">All employers</option>
                        <?php foreach ( $all_employers as $t ) : ?>
                            <option value="<?php echo esc_attr( $t->term_id ); ?>" <?php selected( $filters['employer_term_id'], $t->term_id ); ?>>
                                <?php echo esc_html( $t->name ); ?> (<?php echo (int) $t->count; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label style="display:block;font-size:12px;font-weight:600;margin-bottom:3px;">Job Type</label>
                    <select name="job_type">
                        <option value="">All types</option>
                        <option value="inbound"  <?php selected( $filters['job_type'], 'inbound' );  ?>>Inbound (apply on BPU)</option>
                        <option value="outbound" <?php selected( $filters['job_type'], 'outbound' ); ?>>Outbound (partner site)</option>
                    </select>
                </div>

                <div>
                    <label style="display:block;font-size:12px;font-weight:600;margin-bottom:3px;">Posted from</label>
                    <input type="date" name="date_from" value="<?php echo esc_attr( $filters['date_from'] ); ?>" />
                </div>

                <div>
                    <label style="display:block;font-size:12px;font-weight:600;margin-bottom:3px;">Posted to</label>
                    <input type="date" name="date_to" value="<?php echo esc_attr( $filters['date_to'] ); ?>" />
                </div>

                <div style="display:flex;gap:6px;">
                    <button type="submit" class="button button-primary">Filter</button>
                    <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=bpu_job&page=bpu-job-reports' ) ); ?>" class="button">Reset</a>
                </div>
            </form>

            <!-- Summary cards -->
            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px;">
                <?php foreach ( array(
                    array( 'label' => 'Total Jobs', 'value' => count( $rows ), 'color' => '#1a56db' ),
                    array( 'label' => 'Impressions', 'value' => number_format( $total_imp ), 'color' => '#0e9f6e' ),
                    array( 'label' => 'Clicks / Applications', 'value' => number_format( $total_clk ) . ' / ' . number_format( $total_app ), 'color' => '#e3a008' ),
                    array( 'label' => 'Avg CTR', 'value' => $avg_ctr . '%', 'color' => '#7e3af2' ),
                ) as $card ) : ?>
                    <div style="background:#fff;border:1px solid #ddd;border-radius:6px;padding:16px 18px;border-top:3px solid <?php echo $card['color']; ?>;">
                        <p style="font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:#666;margin:0 0 6px;"><?php echo esc_html( $card['label'] ); ?></p>
                        <p style="font-size:24px;font-weight:700;color:#1e1e1e;margin:0;"><?php echo esc_html( $card['value'] ); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Per-job table -->
            <?php if ( empty( $rows ) ) : ?>
                <p>No jobs found for the selected filters.</p>
            <?php else : ?>
            <table class="widefat striped" id="bpu-reports-table">
                <thead>
                    <tr>
                        <th class="sortable" data-col="0">Job Title</th>
                        <th class="sortable" data-col="1">Employer</th>
                        <th class="sortable" data-col="2">Type</th>
                        <th class="sortable" data-col="3">Industry</th>
                        <th class="sortable" data-col="4">Status</th>
                        <th class="sortable" data-col="5" style="text-align:right;">Impressions</th>
                        <th class="sortable" data-col="6" style="text-align:right;">Clicks</th>
                        <th class="sortable" data-col="7" style="text-align:right;">Applications</th>
                        <th class="sortable" data-col="8" style="text-align:right;">CTR</th>
                        <th>Posted</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $rows as $r ) :
                        $status_colour = $r['status'] === 'publish' ? '#0e9f6e' : '#aaa';
                    ?>
                    <tr>
                        <td><a href="<?php echo esc_url( get_edit_post_link( $r['id'] ) ); ?>"><?php echo esc_html( $r['title'] ); ?></a></td>
                        <td><?php echo esc_html( $r['company'] ); ?></td>
                        <td><?php echo esc_html( $r['job_type'] ); ?></td>
                        <td><?php echo esc_html( $r['industry'] ); ?></td>
                        <td><span style="color:<?php echo $status_colour; ?>;font-weight:600;"><?php echo esc_html( $r['status'] ); ?></span></td>
                        <td style="text-align:right;"><?php echo number_format( $r['impressions'] ); ?></td>
                        <td style="text-align:right;"><?php echo number_format( $r['clicks'] ); ?></td>
                        <td style="text-align:right;"><?php echo number_format( $r['applications'] ); ?></td>
                        <td style="text-align:right;"><?php echo esc_html( $r['ctr'] ); ?>%</td>
                        <td><?php echo esc_html( date( 'd M Y', strtotime( $r['date'] ) ) ); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <script>
            (function(){
                const th = document.querySelectorAll('#bpu-reports-table thead th.sortable');
                th.forEach(function(h){
                    h.style.cursor='pointer';
                    h.title='Click to sort';
                    h.addEventListener('click', function(){
                        const col = parseInt(h.dataset.col);
                        const tbody = document.querySelector('#bpu-reports-table tbody');
                        const rows = Array.from(tbody.querySelectorAll('tr'));
                        const asc = h.dataset.dir !== 'asc';
                        h.dataset.dir = asc ? 'asc' : 'desc';
                        th.forEach(function(x){ x.style.fontStyle = 'normal'; });
                        h.style.fontStyle = 'italic';
                        rows.sort(function(a,b){
                            const av = a.cells[col].innerText.replace(/[,%]/g,'').trim();
                            const bv = b.cells[col].innerText.replace(/[,%]/g,'').trim();
                            const an = parseFloat(av), bn = parseFloat(bv);
                            if (!isNaN(an) && !isNaN(bn)) return asc ? an-bn : bn-an;
                            return asc ? av.localeCompare(bv) : bv.localeCompare(av);
                        });
                        rows.forEach(function(r){ tbody.appendChild(r); });
                    });
                });
            })();
            </script>
            <?php endif; ?>
        </div>
        <?php
    }

    public function ajax_reports_export_csv() {
        if ( ! check_ajax_referer( 'bpu_reports_csv', 'nonce', false ) ) wp_die( 'Bad nonce.' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Not allowed.' );

        $filters = array(
            'employer_term_id' => intval( $_GET['employer_term_id'] ?? 0 ),
            'job_type'         => sanitize_text_field( $_GET['job_type'] ?? '' ),
            'date_from'        => sanitize_text_field( $_GET['date_from'] ?? '' ),
            'date_to'          => sanitize_text_field( $_GET['date_to'] ?? '' ),
        );
        $rows = $this->get_report_rows( $filters );

        $filename = 'bpu-job-report-' . date( 'Y-m-d' ) . '.csv';
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
        header( 'Pragma: no-cache' );

        $out = fopen( 'php://output', 'w' );
        fputcsv( $out, array( 'ID', 'Title', 'Employer', 'Job Type', 'Industry', 'Location', 'Status', 'Posted', 'Impressions', 'Clicks', 'Applications', 'CTR %' ) );
        foreach ( $rows as $r ) {
            fputcsv( $out, array(
                $r['id'], $r['title'], $r['company'], $r['job_type'], $r['industry'],
                $r['location'], $r['status'], date( 'd/m/Y', strtotime( $r['date'] ) ),
                $r['impressions'], $r['clicks'], $r['applications'], $r['ctr'],
            ) );
        }
        fclose( $out );
        exit;
    }

    public function register_employer_link_admin_page() {
        add_submenu_page(
            'edit.php?post_type=bpu_job',
            'Link Employers to Users',
            'Employer Accounts',
            'manage_options',
            'bpu-employer-accounts',
            array( $this, 'render_employer_link_admin_page' )
        );
    }

    public function render_employer_link_admin_page() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Not allowed.' );

        $nonce    = wp_create_nonce( 'bpu_employer_link_nonce' );
        $terms    = get_terms( array( 'taxonomy' => 'bpu_employer', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );
        if ( is_wp_error( $terms ) ) $terms = array();

        // Build term → linked user map
        $term_users = array();
        foreach ( $terms as $term ) {
            $linked = get_users( array(
                'meta_key'   => '_bpu_employer_term_id',
                'meta_value' => $term->term_id,
                'number'     => 10,
                'fields'     => array( 'ID', 'display_name', 'user_email' ),
            ) );
            $logo_url = get_term_meta( $term->term_id, 'logo_url', true );
            $term_users[ $term->term_id ] = array(
                'term'     => $term,
                'logo_url' => $logo_url,
                'users'    => $linked,
                'jobs'     => $term->count,
            );
        }
        ?>
        <div class="wrap" id="bpu-employer-wrap">
            <h1>Employer Accounts</h1>
            <p>Link WordPress users with the <code>bpu_employer</code> role to their company's employer term.
               Linked users can manage their company profile (logo, tagline, about text, etc.) from the employer dashboard.</p>

            <?php if ( empty( $terms ) ) : ?>
                <div class="notice notice-warning inline"><p>No employer terms found. Run the WJM importer first, or create employers via the BPU Job Board.</p></div>
            <?php else : ?>

            <div id="bpu-employer-msg" style="display:none;margin-bottom:12px;"></div>

            <table class="widefat striped" style="margin-top:16px;">
                <thead>
                    <tr>
                        <th style="width:40px;"></th>
                        <th>Company</th>
                        <th>Jobs</th>
                        <th>Linked account(s)</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ( $term_users as $tid => $data ) :
                    $term     = $data['term'];
                    $logo_url = $data['logo_url'];
                    $users    = $data['users'];
                    $initials = implode( '', array_map( fn($w) => strtoupper( $w[0] ?? '' ),
                                array_slice( explode( ' ', $term->name ), 0, 2 ) ) );
                ?>
                    <tr id="bpu-erow-<?php echo esc_attr( $tid ); ?>">
                        <td style="vertical-align:middle;">
                            <?php if ( $logo_url ) : ?>
                                <img src="<?php echo esc_url( $logo_url ); ?>" style="width:36px;height:36px;object-fit:contain;border-radius:4px;border:1px solid #ddd;" />
                            <?php else : ?>
                                <div style="width:36px;height:36px;border-radius:4px;background:#e8f0fe;color:#1a56db;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;border:1px solid #ddd;">
                                    <?php echo esc_html( $initials ); ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td style="vertical-align:middle;">
                            <strong><?php echo esc_html( $term->name ); ?></strong>
                            <br><small style="color:#888;">Term ID: <?php echo (int) $tid; ?></small>
                        </td>
                        <td style="vertical-align:middle;"><?php echo (int) $data['jobs']; ?></td>
                        <td style="vertical-align:middle;" id="bpu-eusers-<?php echo esc_attr( $tid ); ?>">
                            <?php if ( $users ) :
                                foreach ( $users as $u ) : ?>
                                    <div style="display:flex;align-items:center;gap:6px;margin-bottom:4px;">
                                        <span><?php echo esc_html( $u->display_name ); ?> <small style="color:#888;">(<?php echo esc_html( $u->user_email ); ?>)</small></span>
                                        <button class="button button-small bpu-unlink-btn"
                                            data-term="<?php echo esc_attr( $tid ); ?>"
                                            data-user="<?php echo esc_attr( $u->ID ); ?>"
                                            data-nonce="<?php echo esc_attr( $nonce ); ?>">
                                            Unlink
                                        </button>
                                    </div>
                                <?php endforeach;
                            else : ?>
                                <em style="color:#aaa;">No account linked</em>
                            <?php endif; ?>
                        </td>
                        <td style="vertical-align:middle;min-width:260px;">
                            <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                                <input type="text"
                                    class="bpu-user-search"
                                    data-term="<?php echo esc_attr( $tid ); ?>"
                                    placeholder="Search by name or email…"
                                    style="width:200px;"
                                    autocomplete="off"
                                />
                                <div class="bpu-user-results" data-term="<?php echo esc_attr( $tid ); ?>"
                                    style="display:none;position:absolute;background:#fff;border:1px solid #ddd;z-index:9999;max-width:280px;border-radius:4px;box-shadow:0 2px 8px rgba(0,0,0,.12);">
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <?php endif; ?>
        </div>

        <style>
        .bpu-user-results a { display:block; padding:7px 12px; font-size:13px; text-decoration:none; color:#1e1e1e; }
        .bpu-user-results a:hover { background:#f0f0f0; }
        #bpu-employer-wrap td { position:relative; }
        </style>

        <script>
        (function($){
            const nonce = '<?php echo esc_js( $nonce ); ?>';

            // ── Live user search ──────────────────────────────────
            let searchTimer = null;
            $(document).on('input', '.bpu-user-search', function(){
                const $input  = $(this);
                const termId  = $input.data('term');
                const q       = $input.val().trim();
                const $res    = $('.bpu-user-results[data-term="' + termId + '"]');

                clearTimeout(searchTimer);
                if ( q.length < 2 ) { $res.hide().empty(); return; }

                searchTimer = setTimeout(function(){
                    $.post(ajaxurl, { action: 'bpu_employer_search_users', nonce, q }, function(r){
                        $res.empty();
                        if ( !r.success || !r.data.length ) {
                            $res.html('<a href="#">No users found</a>').show();
                            return;
                        }
                        r.data.forEach(function(u){
                            $res.append(
                                $('<a href="#">').text(u.display_name + ' (' + u.user_email + ')')
                                    .data({ user: u.ID, term: termId })
                            );
                        });
                        $res.show();
                    });
                }, 300);
            });

            // ── Pick a user from search results ───────────────────
            $(document).on('click', '.bpu-user-results a', function(e){
                e.preventDefault();
                const $a     = $(this);
                const userId = $a.data('user');
                const termId = $a.data('term');
                if ( !userId ) return;

                const $res    = $('.bpu-user-results[data-term="' + termId + '"]');
                const $input  = $('.bpu-user-search[data-term="' + termId + '"]');
                $res.hide().empty();
                $input.val('');

                $.post(ajaxurl, { action: 'bpu_employer_link_user', nonce, term_id: termId, user_id: userId }, function(r){
                    if ( !r.success ) { showMsg(r.data || 'Error linking user.', 'error'); return; }
                    $('#bpu-eusers-' + termId).html(r.data.users_html);
                    showMsg(r.data.message, 'success');
                });
            });

            // ── Unlink ────────────────────────────────────────────
            $(document).on('click', '.bpu-unlink-btn', function(){
                const $btn   = $(this);
                const termId = $btn.data('term');
                const userId = $btn.data('user');
                if ( !confirm('Unlink this user from the employer term?') ) return;

                $.post(ajaxurl, { action: 'bpu_employer_unlink_user', nonce, term_id: termId, user_id: userId }, function(r){
                    if ( !r.success ) { showMsg(r.data || 'Error unlinking.', 'error'); return; }
                    $('#bpu-eusers-' + termId).html(r.data.users_html);
                    showMsg(r.data.message, 'success');
                });
            });

            // Close dropdown on outside click
            $(document).on('click', function(e){
                if ( !$(e.target).closest('.bpu-user-search, .bpu-user-results').length ) {
                    $('.bpu-user-results').hide().empty();
                }
            });

            function showMsg(msg, type){
                const colour = type === 'success' ? '#d1e7dd' : '#f8d7da';
                const border = type === 'success' ? '#a3cfbb' : '#f1aeb5';
                $('#bpu-employer-msg')
                    .html('<div style="padding:10px 14px;border:1px solid ' + border + ';background:' + colour + ';border-radius:4px;">' + msg + '</div>')
                    .show();
                setTimeout(function(){ $('#bpu-employer-msg').fadeOut(); }, 4000);
            }
        })(jQuery);
        </script>
        <?php
    }

    public function ajax_employer_search_users() {
        check_ajax_referer( 'bpu_employer_link_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Unauthorized' );

        $q = sanitize_text_field( $_POST['q'] ?? '' );
        if ( strlen( $q ) < 2 ) wp_send_json_success( array() );

        $users = get_users( array(
            'role__in'   => array( 'bpu_employer', 'administrator' ),
            'search'     => '*' . $q . '*',
            'search_columns' => array( 'display_name', 'user_email', 'user_login' ),
            'number'     => 10,
            'fields'     => array( 'ID', 'display_name', 'user_email' ),
        ) );

        wp_send_json_success( $users );
    }

    public function ajax_employer_link_user() {
        check_ajax_referer( 'bpu_employer_link_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Unauthorized' );

        $term_id = intval( $_POST['term_id'] ?? 0 );
        $user_id = intval( $_POST['user_id'] ?? 0 );

        if ( ! $term_id || ! $user_id ) wp_send_json_error( 'Invalid data.' );

        $term = get_term( $term_id, 'bpu_employer' );
        if ( ! $term || is_wp_error( $term ) ) wp_send_json_error( 'Employer term not found.' );

        $user = get_userdata( $user_id );
        if ( ! $user ) wp_send_json_error( 'User not found.' );

        // Ensure user has bpu_employer role
        if ( ! in_array( 'bpu_employer', (array) $user->roles, true ) && ! in_array( 'administrator', (array) $user->roles, true ) ) {
            $user->add_role( 'bpu_employer' );
        }

        update_user_meta( $user_id, '_bpu_employer_term_id', $term_id );
        update_user_meta( $user_id, '_bpu_company_name', $term->name );

        wp_send_json_success( array(
            'message'   => esc_html( $user->display_name ) . ' linked to <strong>' . esc_html( $term->name ) . '</strong>.',
            'users_html'=> $this->build_linked_users_html( $term_id ),
        ) );
    }

    public function ajax_employer_unlink_user() {
        check_ajax_referer( 'bpu_employer_link_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Unauthorized' );

        $term_id = intval( $_POST['term_id'] ?? 0 );
        $user_id = intval( $_POST['user_id'] ?? 0 );

        if ( ! $term_id || ! $user_id ) wp_send_json_error( 'Invalid data.' );

        delete_user_meta( $user_id, '_bpu_employer_term_id' );

        $term = get_term( $term_id, 'bpu_employer' );
        $name = $term && ! is_wp_error( $term ) ? $term->name : "term #{$term_id}";

        $user = get_userdata( $user_id );
        $uname = $user ? $user->display_name : "user #{$user_id}";

        wp_send_json_success( array(
            'message'   => esc_html( $uname ) . ' unlinked from <strong>' . esc_html( $name ) . '</strong>.',
            'users_html'=> $this->build_linked_users_html( $term_id ),
        ) );
    }

    private function build_linked_users_html( int $term_id ): string {
        $nonce = wp_create_nonce( 'bpu_employer_link_nonce' );
        $users = get_users( array(
            'meta_key'   => '_bpu_employer_term_id',
            'meta_value' => $term_id,
            'number'     => 10,
            'fields'     => array( 'ID', 'display_name', 'user_email' ),
        ) );
        if ( ! $users ) return '<em style="color:#aaa;">No account linked</em>';
        $html = '';
        foreach ( $users as $u ) {
            $html .= '<div style="display:flex;align-items:center;gap:6px;margin-bottom:4px;">'
                . '<span>' . esc_html( $u->display_name ) . ' <small style="color:#888;">(' . esc_html( $u->user_email ) . ')</small></span>'
                . '<button class="button button-small bpu-unlink-btn"'
                . ' data-term="' . esc_attr( $term_id ) . '"'
                . ' data-user="' . esc_attr( $u->ID ) . '"'
                . ' data-nonce="' . esc_attr( $nonce ) . '">'
                . 'Unlink</button></div>';
        }
        return $html;
    }

    /**
     * Get or create a bpu_employer term by company name.
     * Optionally seeds term meta on creation/update if $meta array is provided.
     */
    public static function get_or_create_employer_term( string $name, array $meta = [] ): ?int {
        if ( ! $name ) return null;
        $term = get_term_by( 'name', $name, 'bpu_employer' );
        if ( ! $term ) {
            $result = wp_insert_term( $name, 'bpu_employer' );
            if ( is_wp_error( $result ) ) return null;
            $term_id = (int) $result['term_id'];
        } else {
            $term_id = (int) $term->term_id;
        }
        // Description goes into the built-in term description column, not term meta
        if ( isset( $meta['description'] ) && $meta['description'] !== '' ) {
            wp_update_term( $term_id, 'bpu_employer', array( 'description' => $meta['description'] ) );
        }
        foreach ( $meta as $key => $value ) {
            if ( $key === 'description' ) continue; // handled above
            if ( $value !== '' && $value !== null ) {
                update_term_meta( $term_id, $key, $value );
            }
        }
        return $term_id;
    }

    /**
     * Return the employer object for a given term_id (or null).
     */
    private function get_employer_data( int $term_id ): ?array {
        if ( ! $term_id ) return null;
        $term = get_term( $term_id, 'bpu_employer' );
        if ( ! $term || is_wp_error( $term ) ) return null;
        $gm = fn( $k ) => get_term_meta( $term_id, $k, true );
        return array(
            'id'          => $term_id,
            'name'        => $term->name,
            'logo_url'    => (string) $gm( 'logo_url' ),
            'website'     => (string) $gm( 'website' ),
            'tagline'     => (string) $gm( 'tagline' ),
            'twitter'     => (string) $gm( 'twitter' ),
            'video'       => (string) $gm( 'video' ),
            // Use the built-in WP term description (wp_term_taxonomy.description),
            // not term meta — this is what the WP admin edit page writes to.
            'description' => (string) $term->description,
        );
    }

    private function make_excerpt( string $html, ?array $employer, int $length = 140 ): string {
        // Strip HTML tags and normalise whitespace
        $text = wp_strip_all_tags( $html );
        $text = preg_replace( '/\s+/', ' ', $text );
        $text = trim( $text );

        // Fall back to employer description if job has no content
        if ( $text === '' && $employer && ! empty( $employer['description'] ) ) {
            $text = wp_strip_all_tags( $employer['description'] );
            $text = preg_replace( '/\s+/', ' ', $text );
            $text = trim( $text );
        }

        if ( $text === '' ) return '';
        return mb_strlen( $text ) > $length
            ? rtrim( mb_substr( $text, 0, $length ) ) . '…'
            : $text;
    }

    private function format_job_for_api( $post ) {
        $get = function ( $key ) use ( $post ) {
            return get_post_meta( $post->ID, $key, true );
        };
        $questions = maybe_unserialize( $get( '_bpu_screening_questions' ) );

        // Resolve bpu_employer taxonomy term
        $employer_terms   = wp_get_post_terms( $post->ID, 'bpu_employer', array( 'fields' => 'ids' ) );
        $employer_term_id = ( ! is_wp_error( $employer_terms ) && ! empty( $employer_terms ) ) ? (int) $employer_terms[0] : 0;

        // If the job has no term assigned, try looking up by company name and auto-tagging
        if ( ! $employer_term_id ) {
            $company_meta = (string) $get( '_bpu_company' );
            if ( $company_meta ) {
                $found = get_term_by( 'name', $company_meta, 'bpu_employer' );
                if ( $found && ! is_wp_error( $found ) ) {
                    $employer_term_id = (int) $found->term_id;
                    wp_set_post_terms( $post->ID, array( $employer_term_id ), 'bpu_employer' );
                }
            }
        }

        $employer     = $this->get_employer_data( $employer_term_id );
        $company_name = $employer ? $employer['name'] : (string) $get( '_bpu_company' );

        return array(
            'id'                  => $post->ID,
            'title'               => $post->post_title,
            'slug'                => $post->post_name,
            'description'         => wpautop( $post->post_content ),
            'company'             => $company_name,
            'location'            => (string) $get( '_bpu_location' ),
            'employment_type'     => (string) $get( '_bpu_employment_type' ),
            'industry'            => (string) $get( '_bpu_industry' ),
            'salary_min'          => $get( '_bpu_salary_min' ) !== '' ? intval( $get( '_bpu_salary_min' ) ) : null,
            'salary_max'          => $get( '_bpu_salary_max' ) !== '' ? intval( $get( '_bpu_salary_max' ) ) : null,
            'salary_currency'     => $get( '_bpu_salary_currency' ) ?: 'GBP',
            'job_type'            => $get( '_bpu_job_type' ) ?: 'outbound',
            'apply_url'           => (string) $get( '_bpu_apply_url' ),
            'expires'             => (string) $get( '_bpu_expires_date' ),
            'remote'              => (bool) $get( '_bpu_remote' ),
            'featured'            => (bool) $get( '_bpu_featured' ),
            'filled'              => (bool) $get( '_bpu_filled' ),
            'impressions'         => intval( $get( '_bpu_impressions' ) ?: 0 ),
            'clicks'              => intval( $get( '_bpu_clicks' ) ?: 0 ),
            'applications'        => intval( $get( '_bpu_applications_count' ) ?: 0 ),
            'screening_questions' => is_array( $questions ) ? $questions : array(),
            'date_posted'         => $post->post_date,
            'employer_id'         => intval( $post->post_author ),
            'employer'            => $employer,
        );
    }

    /**
     * Matches jobs that have NOT expired, for the public board.
     *
     * `_bpu_expires_date` is compared as a plain string, which is only correct
     * for values stored as YYYY-MM-DD. Anything else — a d/m/Y date, a Unix
     * timestamp, a stray label — sorts below today's date and silently drops a
     * published job off the board with no trace anywhere in the admin UI.
     * Imported feed listings are the likely source of odd values, so treat
     * anything unreadable as "not expired": failing to parse a date is not
     * evidence that a job is over. Only a value we can actually read, and that
     * has actually passed, hides a job.
     */
    private function job_not_expired_meta_clause(): array {
        return array(
            'relation' => 'OR',
            array( 'key' => '_bpu_expires_date', 'compare' => 'NOT EXISTS' ),
            array( 'key' => '_bpu_expires_date', 'value' => '', 'compare' => '=' ),
            // Not an ISO date, so the string comparison below is meaningless
            // for it. No trailing anchor: 'YYYY-MM-DD HH:MM:SS' is still fine.
            array( 'key' => '_bpu_expires_date', 'value' => '^[0-9]{4}-[0-9]{2}-[0-9]{2}', 'compare' => 'NOT REGEXP' ),
            array( 'key' => '_bpu_expires_date', 'value' => gmdate( 'Y-m-d' ), 'compare' => '>=' ),
        );
    }

    /**
     * True only when an expiry value is readable AND has passed. Mirrors
     * job_not_expired_meta_clause() for single-record checks.
     */
    private function is_job_expired( $expires ): bool {
        $expires = trim( (string) $expires );
        if ( '' === $expires ) {
            return false;
        }
        $ts = strtotime( $expires );
        if ( false === $ts ) {
            return false; // unreadable — do not treat as expired
        }
        return gmdate( 'Y-m-d', $ts ) < gmdate( 'Y-m-d' );
    }

    public function get_jobs( WP_REST_Request $request ) {
        $per_page    = min( 50, max( 1, intval( $request->get_param( 'per_page' ) ?: 20 ) ) );
        $page        = max( 1, intval( $request->get_param( 'page' ) ?: 1 ) );
        $job_type    = sanitize_text_field( $request->get_param( 'job_type' ) ?: '' );
        $industry    = sanitize_text_field( $request->get_param( 'industry' ) ?: '' );
        $search      = sanitize_text_field( $request->get_param( 'search' ) ?: '' );
        $company     = sanitize_text_field( $request->get_param( 'company' ) ?: '' );
        $remote_only = (bool) $request->get_param( 'remote' );
        $emp_type    = sanitize_text_field( $request->get_param( 'employment_type' ) ?: '' );

        $args = array(
            'post_type'      => 'bpu_job',
            'post_status'    => 'publish',
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'orderby'        => 'date',
            'order'          => 'DESC',
        );

        $meta_query = array(
            'relation' => 'AND',
            $this->job_not_expired_meta_clause(),
        );
        if ( $job_type && in_array( $job_type, array( 'inbound', 'outbound' ), true ) ) {
            $meta_query[] = array( 'key' => '_bpu_job_type', 'value' => $job_type );
        }
        if ( $industry ) {
            $meta_query[] = array( 'key' => '_bpu_industry', 'value' => $industry, 'compare' => 'LIKE' );
        }
        if ( $remote_only ) {
            $meta_query[] = array( 'key' => '_bpu_remote', 'value' => '1' );
        }
        if ( $emp_type ) {
            $meta_query[] = array( 'key' => '_bpu_employment_type', 'value' => sanitize_text_field( $emp_type ) );
        }
        $args['meta_query'] = $meta_query;
        if ( $search ) {
            $args['s'] = $search;
        }

        // Company filter: match either the _bpu_company meta OR the linked
        // bpu_employer taxonomy term name, so both legacy and employer-linked
        // jobs are found regardless of which storage path was used.
        if ( $company ) {
            $company_val    = $company;
            $company_filter = function ( $where ) use ( $company_val ) {
                global $wpdb;
                $like = '%' . $wpdb->esc_like( $company_val ) . '%';
                $where .= $wpdb->prepare(
                    " AND (
                        EXISTS (
                            SELECT 1 FROM {$wpdb->postmeta} _cpm
                            WHERE _cpm.post_id = {$wpdb->posts}.ID
                              AND _cpm.meta_key = '_bpu_company'
                              AND _cpm.meta_value LIKE %s
                        )
                        OR EXISTS (
                            SELECT 1 FROM {$wpdb->term_relationships} _ctr
                            JOIN {$wpdb->term_taxonomy} _ctt
                              ON _ctt.term_taxonomy_id = _ctr.term_taxonomy_id
                             AND _ctt.taxonomy = 'bpu_employer'
                            JOIN {$wpdb->terms} _ct ON _ct.term_id = _ctt.term_id
                            WHERE _ctr.object_id = {$wpdb->posts}.ID
                              AND _ct.name LIKE %s
                        )
                    )",
                    $like,
                    $like
                );
                return $where;
            };
            add_filter( 'posts_where', $company_filter );
        }

        $query = new WP_Query( $args );

        if ( $company ) {
            remove_filter( 'posts_where', $company_filter );
        }

        $jobs  = array_map( array( $this, 'format_job_for_api' ), $query->posts );

        $response = new WP_REST_Response( array(
            'jobs'  => $jobs,
            'total' => $query->found_posts,
            'pages' => $query->max_num_pages,
        ), 200 );

        // The job list changes constantly (new postings, expiries) — make sure no
        // server-level cache (e.g. LiteSpeed's built-in REST API cache, which
        // caches by exact URL independently of anything WordPress's own
        // Cache-Control headers say) ever serves a stale copy of this endpoint.
        $response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
        $response->header( 'Pragma', 'no-cache' );
        $response->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );

        return $response;
    }

    public function get_single_job( WP_REST_Request $request ) {
        $job_id = intval( $request->get_param( 'id' ) );
        $post   = get_post( $job_id );

        if ( ! $post || $post->post_type !== 'bpu_job' ) {
            return new WP_Error( 'bpu_not_found', __( 'Job not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        // Allow previewing unpublished jobs with a valid signed preview key
        $preview_key = (string) $request->get_param( 'preview_key' );
        $is_preview  = $preview_key && hash_equals(
            $this->generate_job_preview_key( $job_id ),
            $preview_key
        );

        if ( ! $is_preview && $post->post_status !== 'publish' ) {
            return new WP_Error( 'bpu_not_found', __( 'Job not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        // Return 404 for expired jobs
        $expires = get_post_meta( $job_id, '_bpu_expires_date', true );
        if ( $this->is_job_expired( $expires ) ) {
            return new WP_Error( 'bpu_not_found', __( 'Job not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $job = $this->format_job_for_api( $post );

        // Track impression unless the caller passes skip_impression=1
        if ( ! $request->get_param( 'skip_impression' ) ) {
            $impressions = intval( get_post_meta( $job_id, '_bpu_impressions', true ) ?: 0 ) + 1;
            update_post_meta( $job_id, '_bpu_impressions', $impressions );
            $job['impressions'] = $impressions;
        }

        return new WP_REST_Response( array( 'job' => $job ), 200 );
    }

    public function track_job_outbound_click( WP_REST_Request $request ) {
        $job_id = intval( $request->get_param( 'id' ) );
        $post   = get_post( $job_id );

        if ( ! $post || $post->post_type !== 'bpu_job' ) {
            return new WP_Error( 'bpu_not_found', __( 'Job not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $clicks = intval( get_post_meta( $job_id, '_bpu_clicks', true ) ?: 0 ) + 1;
        update_post_meta( $job_id, '_bpu_clicks', $clicks );

        // Return apply_url so the caller can redirect without a second request
        $apply_url = (string) get_post_meta( $job_id, '_bpu_apply_url', true );

        return new WP_REST_Response( array(
            'success'   => true,
            'clicks'    => $clicks,
            'apply_url' => $apply_url,
        ), 200 );
    }

    public function create_job( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'bpu_unauthorized', __( 'Unauthorized.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $user    = get_userdata( $user_id );
        if ( ! $user ) {
            return new WP_Error( 'bpu_unauthorized', __( 'Unauthorized.', 'bpu' ), array( 'status' => 401 ) );
        }

        $can_manage_jobs = $this->user_can_manage_jobs( $user );
        $is_employer     = in_array( 'bpu_employer', (array) $user->roles, true );

        if ( ! $can_manage_jobs && ! $is_employer ) {
            return new WP_Error( 'bpu_forbidden', __( 'Only employers can post jobs.', 'bpu' ), array( 'status' => 403 ) );
        }

        $body     = $request->get_json_params();
        $title    = sanitize_text_field( $body['title'] ?? '' );
        $job_type = in_array( $body['job_type'] ?? '', array( 'inbound', 'outbound' ), true ) ? $body['job_type'] : 'outbound';

        if ( empty( $title ) ) {
            return new WP_Error( 'bpu_missing', __( 'Job title is required.', 'bpu' ), array( 'status' => 400 ) );
        }
        if ( 'outbound' === $job_type && empty( $body['apply_url'] ) ) {
            return new WP_Error( 'bpu_missing', __( 'apply_url is required for outbound jobs.', 'bpu' ), array( 'status' => 400 ) );
        }

        $post_id = wp_insert_post( array(
            'post_type'    => 'bpu_job',
            'post_title'   => $title,
            'post_content' => wp_kses_post( $body['description'] ?? '' ),
            'post_status'  => $can_manage_jobs ? 'publish' : 'pending',
            'post_author'  => $user_id,
        ) );

        if ( is_wp_error( $post_id ) ) {
            return $post_id;
        }

        $meta = array(
            '_bpu_company'         => sanitize_text_field( $body['company'] ?? '' ),
            '_bpu_location'        => sanitize_text_field( $body['location'] ?? '' ),
            '_bpu_employment_type' => sanitize_text_field( $body['employment_type'] ?? '' ),
            '_bpu_industry'        => sanitize_text_field( $body['industry'] ?? '' ),
            '_bpu_job_type'        => $job_type,
            '_bpu_apply_url'       => esc_url_raw( $body['apply_url'] ?? '' ),
            '_bpu_salary_min'      => intval( $body['salary_min'] ?? 0 ),
            '_bpu_salary_max'      => intval( $body['salary_max'] ?? 0 ),
            '_bpu_salary_currency' => sanitize_text_field( $body['salary_currency'] ?? 'GBP' ),
            '_bpu_expires_date'    => sanitize_text_field( $body['expires_date'] ?? '' ),
            '_bpu_employer_id'     => $user_id,
            '_bpu_posted_by_admin' => $can_manage_jobs ? 1 : 0,
            '_bpu_impressions'     => 0,
            '_bpu_clicks'          => 0,
            '_bpu_applications_count' => 0,
        );

        if ( ! empty( $body['screening_questions'] ) && is_array( $body['screening_questions'] ) ) {
            $questions = array_map( function ( $q ) {
                return array(
                    'id'       => sanitize_key( $q['id'] ?? uniqid( 'q_' ) ),
                    'question' => sanitize_text_field( $q['question'] ?? '' ),
                    'required' => ! empty( $q['required'] ),
                );
            }, $body['screening_questions'] );
            $meta['_bpu_screening_questions'] = maybe_serialize( $questions );
        }

        foreach ( $meta as $key => $value ) {
            update_post_meta( $post_id, $key, $value );
        }

        // Link employer taxonomy term — prefer the value from the request body,
        // but always fall back to the user's own stored term so get_employer_jobs
        // (which filters by this taxonomy) can find the post.
        $term_id_to_link = 0;
        if ( ! empty( $body['employer_term_id'] ) ) {
            $term_id_to_link = intval( $body['employer_term_id'] );
        }
        if ( ! $term_id_to_link ) {
            $term_id_to_link = intval( get_user_meta( $user_id, '_bpu_employer_term_id', true ) );
        }
        if ( $term_id_to_link && term_exists( $term_id_to_link, 'bpu_employer' ) ) {
            wp_set_post_terms( $post_id, array( $term_id_to_link ), 'bpu_employer' );
        }

        // Notify admin of a new job awaiting review, so the moderation queue
        // doesn't go unnoticed — employer-submitted jobs stay hidden from the
        // public board until someone approves them.
        if ( ! $can_manage_jobs ) {
            $notify_to = trim( (string) get_option( '_bpu_job_admin_notification_email', '' ) );
            if ( ! $notify_to || ! is_email( $notify_to ) ) {
                $notify_to = get_option( 'admin_email' );
            }
            if ( $notify_to ) {
                $tpl = $this->render_email_template( 'job_pending_review', array(
                    'job_title'   => $title,
                    'company'     => sanitize_text_field( $body['company'] ?? '' ) ?: 'Unknown Company',
                    'employer'    => $user->display_name,
                    'review_link' => 'https://web.blackprofessionals.uk/admin/jobs',
                ) );
                wp_mail(
                    $notify_to,
                    $tpl['subject'],
                    $tpl['html'],
                    array( 'Content-Type: text/html; charset=UTF-8', 'From: BPU <noreply@blackprofessionals.uk>' )
                );
            }
        }

        return new WP_REST_Response( array(
            'success' => true,
            'job_id'  => $post_id,
            'status'  => $can_manage_jobs ? 'published' : 'pending_review',
        ), 201 );
    }

    public function update_job( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'bpu_unauthorized', __( 'Unauthorized.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $job_id  = intval( $request->get_param( 'id' ) );
        $post    = get_post( $job_id );

        if ( ! $post || $post->post_type !== 'bpu_job' ) {
            return new WP_Error( 'bpu_not_found', __( 'Job not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $user            = get_userdata( $user_id );
        $can_manage_jobs = $this->user_can_manage_jobs( $user );
        if ( ! $can_manage_jobs && intval( $post->post_author ) !== $user_id ) {
            return new WP_Error( 'bpu_forbidden', __( 'You can only edit your own jobs.', 'bpu' ), array( 'status' => 403 ) );
        }

        $body   = $request->get_json_params();
        $update = array( 'ID' => $job_id );
        if ( isset( $body['title'] ) )       $update['post_title']   = sanitize_text_field( $body['title'] );
        if ( isset( $body['description'] ) ) $update['post_content'] = wp_kses_post( $body['description'] );
        wp_update_post( $update );

        $str_fields = array( 'company', 'location', 'employment_type', 'industry', 'apply_url', 'expires_date', 'salary_currency' );
        foreach ( $str_fields as $f ) {
            if ( isset( $body[ $f ] ) ) {
                update_post_meta( $job_id, "_bpu_$f", sanitize_text_field( $body[ $f ] ) );
            }
        }
        foreach ( array( 'salary_min', 'salary_max' ) as $f ) {
            if ( isset( $body[ $f ] ) ) {
                update_post_meta( $job_id, "_bpu_$f", intval( $body[ $f ] ) );
            }
        }
        if ( isset( $body['job_type'] ) && in_array( $body['job_type'], array( 'inbound', 'outbound' ), true ) ) {
            update_post_meta( $job_id, '_bpu_job_type', $body['job_type'] );
        }
        if ( isset( $body['screening_questions'] ) && is_array( $body['screening_questions'] ) ) {
            $questions = array_map( function ( $q ) {
                return array(
                    'id'       => sanitize_key( $q['id'] ?? uniqid( 'q_' ) ),
                    'question' => sanitize_text_field( $q['question'] ?? '' ),
                    'required' => ! empty( $q['required'] ),
                );
            }, $body['screening_questions'] );
            update_post_meta( $job_id, '_bpu_screening_questions', maybe_serialize( $questions ) );
        }

        // Update employer taxonomy term if provided
        if ( isset( $body['employer_term_id'] ) ) {
            if ( $body['employer_term_id'] ) {
                $term_id = intval( $body['employer_term_id'] );
                if ( term_exists( $term_id, 'bpu_employer' ) ) {
                    wp_set_post_terms( $job_id, array( $term_id ), 'bpu_employer' );
                }
            } else {
                wp_set_post_terms( $job_id, array(), 'bpu_employer' );
            }
        }

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    public function delete_job( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'bpu_unauthorized', __( 'Unauthorized.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $job_id  = intval( $request->get_param( 'id' ) );
        $post    = get_post( $job_id );

        if ( ! $post || $post->post_type !== 'bpu_job' ) {
            return new WP_Error( 'bpu_not_found', __( 'Job not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $user = get_userdata( $user_id );
        if ( ! $this->user_can_manage_jobs( $user ) && intval( $post->post_author ) !== $user_id ) {
            return new WP_Error( 'bpu_forbidden', __( 'Forbidden.', 'bpu' ), array( 'status' => 403 ) );
        }

        wp_trash_post( $job_id );
        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    // ── Admin Job Management ────────────────────────────────────

    public function admin_get_jobs( WP_REST_Request $request ) {
        $per_page = min( 50, max( 1, intval( $request->get_param( 'per_page' ) ?: 20 ) ) );
        $page     = max( 1, intval( $request->get_param( 'page' ) ?: 1 ) );
        $status   = sanitize_text_field( $request->get_param( 'status' ) ?: '' );
        $search   = sanitize_text_field( $request->get_param( 'search' ) ?: '' );

        $post_statuses = array( 'publish', 'pending', 'draft', 'trash' );
        if ( $status && in_array( $status, $post_statuses, true ) ) {
            $post_statuses = array( $status );
        }

        $args = array(
            'post_type'      => 'bpu_job',
            'post_status'    => $post_statuses,
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'orderby'        => 'date',
            'order'          => 'DESC',
        );
        if ( $search ) {
            $args['s'] = $search;
        }

        $query = new WP_Query( $args );
        $jobs  = array();
        foreach ( $query->posts as $post ) {
            $job                = $this->format_job_for_api( $post );
            // `status` is what the admin job manager UI reads. It used to be sent
            // only as `post_status`, so every row rendered with an undefined status
            // — the moderation dropdown fell back to its first option ("Published")
            // and pending jobs looked live while the public board (publish-only)
            // correctly skipped them. Keep `post_status` for any other consumer.
            $job['status']      = $post->post_status;
            $job['post_status'] = $post->post_status;
            $job['author_name'] = get_the_author_meta( 'display_name', $post->post_author );
            $jobs[]             = $job;
        }

        // Also get counts per status for the tab badges
        $counts = array(
            'all'     => intval( wp_count_posts( 'bpu_job' )->publish ) + intval( wp_count_posts( 'bpu_job' )->pending ) + intval( wp_count_posts( 'bpu_job' )->draft ),
            'pending' => intval( wp_count_posts( 'bpu_job' )->pending ),
            'publish' => intval( wp_count_posts( 'bpu_job' )->publish ),
            'draft'   => intval( wp_count_posts( 'bpu_job' )->draft ),
            'trash'   => intval( wp_count_posts( 'bpu_job' )->trash ),
        );

        return new WP_REST_Response( array(
            'jobs'        => $jobs,
            'total'       => $query->found_posts,
            'total_pages' => $query->max_num_pages,
            'counts'      => $counts,
        ), 200 );
    }

    /**
     * Reports why published jobs do or don't reach the public board.
     *
     * The board applies one filter the admin job manager does not — the
     * expiry check — and nothing in the UI shows its effect, so a job can read
     * "Published" while being invisible to the public with no explanation.
     * This buckets every published job by the state of its expiry value and
     * lists the newest ones with a verdict, which distinguishes "correctly
     * hidden because it genuinely expired" from "hidden because its date is
     * stored in a format the comparison cannot read".
     */
    public function admin_job_board_diagnostics( WP_REST_Request $request ) {
        global $wpdb;

        $today = gmdate( 'Y-m-d' );

        $buckets = $wpdb->get_results( $wpdb->prepare(
            "SELECT CASE
                        WHEN pm.meta_value IS NULL THEN 'missing'
                        WHEN pm.meta_value = '' THEN 'empty'
                        WHEN pm.meta_value NOT REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}' THEN 'unreadable'
                        WHEN pm.meta_value < %s THEN 'expired'
                        ELSE 'live'
                    END AS bucket,
                    COUNT(*) AS total
             FROM {$wpdb->posts} p
             LEFT JOIN {$wpdb->postmeta} pm
                    ON pm.post_id = p.ID AND pm.meta_key = '_bpu_expires_date'
             WHERE p.post_type = 'bpu_job' AND p.post_status = 'publish'
             GROUP BY bucket",
            $today
        ), ARRAY_A );

        // Sample the values that cannot be compared as dates — if this is
        // non-empty, the board is dropping jobs over a storage format.
        $unreadable = $wpdb->get_col(
            "SELECT DISTINCT pm.meta_value
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm
                     ON pm.post_id = p.ID AND pm.meta_key = '_bpu_expires_date'
             WHERE p.post_type = 'bpu_job' AND p.post_status = 'publish'
               AND pm.meta_value <> ''
               AND pm.meta_value NOT REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}'
             LIMIT 20"
        );

        // The newest published jobs, with the board's verdict on each.
        $recent = array();
        $newest = new WP_Query( array(
            'post_type'      => 'bpu_job',
            'post_status'    => 'publish',
            'posts_per_page' => 20,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'no_found_rows'  => true,
        ) );
        foreach ( $newest->posts as $post ) {
            $expires  = get_post_meta( $post->ID, '_bpu_expires_date', true );
            $recent[] = array(
                'id'          => $post->ID,
                'title'       => $post->post_title,
                'posted'      => $post->post_date,
                'expires_raw' => (string) $expires,
                'on_board'    => ! $this->is_job_expired( $expires ),
            );
        }

        // What the public board query itself returns right now.
        $board = new WP_Query( array(
            'post_type'      => 'bpu_job',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => array( 'relation' => 'AND', $this->job_not_expired_meta_clause() ),
        ) );

        $counts = wp_count_posts( 'bpu_job' );

        return new WP_REST_Response( array(
            'today'              => $today,
            'post_status_counts' => array(
                'publish' => intval( $counts->publish ),
                'pending' => intval( $counts->pending ),
                'draft'   => intval( $counts->draft ),
                'trash'   => intval( $counts->trash ),
            ),
            'published_by_expiry' => $buckets,
            'unreadable_samples'  => $unreadable,
            'board_total'         => intval( $board->found_posts ),
            'newest_published'    => $recent,
        ), 200 );
    }

    public function admin_get_single_job( WP_REST_Request $request ) {
        $job_id = intval( $request->get_param( 'id' ) );
        $post   = get_post( $job_id );

        if ( ! $post || $post->post_type !== 'bpu_job' ) {
            return new WP_Error( 'bpu_not_found', __( 'Job not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $job                = $this->format_job_for_api( $post );
        $job['status']      = $post->post_status;
        $job['post_status'] = $post->post_status;

        return new WP_REST_Response( array( 'job' => $job ), 200 );
    }

    public function admin_update_job_status( WP_REST_Request $request ) {
        $job_id     = intval( $request->get_param( 'id' ) );
        $body       = $request->get_json_params();
        $new_status = sanitize_text_field( $body['status'] ?? '' );

        $allowed = array( 'publish', 'pending', 'draft', 'trash' );
        if ( ! in_array( $new_status, $allowed, true ) ) {
            return new WP_Error( 'bpu_invalid', __( 'Invalid status.', 'bpu' ), array( 'status' => 400 ) );
        }

        $post = get_post( $job_id );
        if ( ! $post || $post->post_type !== 'bpu_job' ) {
            return new WP_Error( 'bpu_not_found', __( 'Job not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        wp_update_post( array( 'ID' => $job_id, 'post_status' => $new_status ) );

        return new WP_REST_Response( array(
            'success' => true,
            'job_id'  => $job_id,
            'status'  => $new_status,
        ), 200 );
    }

    public function admin_delete_job( WP_REST_Request $request ) {
        $job_id = intval( $request->get_param( 'id' ) );
        $post   = get_post( $job_id );

        if ( ! $post || $post->post_type !== 'bpu_job' ) {
            return new WP_Error( 'bpu_not_found', __( 'Job not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        wp_delete_post( $job_id, true );

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    /**
     * Build the meta_query for the admin applications list/export from shared filter params.
     */
    private function build_applications_meta_query( $status, $search, $job_id ) {
        $valid_statuses = array( 'pending', 'reviewed', 'shortlisted', 'rejected' );
        $meta_query     = array();

        if ( $status && in_array( $status, $valid_statuses, true ) ) {
            $meta_query[] = array( 'key' => '_bpu_status', 'value' => $status );
        }

        if ( $job_id ) {
            $meta_query[] = array( 'key' => '_bpu_job_id', 'value' => $job_id );
        }

        if ( $search ) {
            $meta_query[] = array(
                'relation' => 'OR',
                array( 'key' => '_bpu_applicant_name',  'value' => $search, 'compare' => 'LIKE' ),
                array( 'key' => '_bpu_applicant_email', 'value' => $search, 'compare' => 'LIKE' ),
            );
        }

        return $meta_query;
    }

    private function format_application_for_admin( WP_Post $post ) {
        $job_id  = intval( get_post_meta( $post->ID, '_bpu_job_id', true ) );
        $cv_id   = intval( get_post_meta( $post->ID, '_bpu_cv_id', true ) );
        $answers = maybe_unserialize( get_post_meta( $post->ID, '_bpu_screening_answers', true ) );

        return array(
            'id'                 => $post->ID,
            'applicant_name'     => get_post_meta( $post->ID, '_bpu_applicant_name', true ),
            'applicant_email'    => get_post_meta( $post->ID, '_bpu_applicant_email', true ),
            'applicant_phone'    => get_post_meta( $post->ID, '_bpu_applicant_phone', true ),
            'cv_url'             => $cv_id ? wp_get_attachment_url( $cv_id ) : '',
            'cover_letter'       => get_post_meta( $post->ID, '_bpu_cover_letter', true ),
            'screening_answers'  => is_array( $answers ) ? $answers : array(),
            'status'             => get_post_meta( $post->ID, '_bpu_status', true ) ?: 'pending',
            'applied_at'         => get_post_meta( $post->ID, '_bpu_applied_at', true ),
            'job_id'             => $job_id,
            'job_title'          => $job_id ? get_the_title( $job_id ) : '(Deleted job)',
            'job_company'        => $job_id ? get_post_meta( $job_id, '_bpu_company', true ) : '',
        );
    }

    public function admin_get_applications( WP_REST_Request $request ) {
        $per_page = min( 50, max( 1, intval( $request->get_param( 'per_page' ) ?: 20 ) ) );
        $page     = max( 1, intval( $request->get_param( 'page' ) ?: 1 ) );
        $status   = sanitize_text_field( $request->get_param( 'status' ) ?: '' );
        $search   = sanitize_text_field( $request->get_param( 'search' ) ?: '' );
        $job_id   = intval( $request->get_param( 'job_id' ) ?: 0 );

        $meta_query = $this->build_applications_meta_query( $status, $search, $job_id );

        $args = array(
            'post_type'      => 'bpu_job_application',
            'post_status'    => 'any',
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'orderby'        => 'date',
            'order'          => 'DESC',
        );
        if ( ! empty( $meta_query ) ) {
            $args['meta_query'] = $meta_query;
        }

        $query        = new WP_Query( $args );
        $applications = array_map( array( $this, 'format_application_for_admin' ), $query->posts );

        // Count by status, and collect the distinct set of jobs that have applications
        // (used to populate the "Job" filter dropdown), across ALL applications —
        // independent of the currently-applied filters.
        $count_args = array(
            'post_type'      => 'bpu_job_application',
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        );
        $all_ids     = get_posts( $count_args );
        $counts      = array( 'all' => count( $all_ids ), 'pending' => 0, 'reviewed' => 0, 'shortlisted' => 0, 'rejected' => 0 );
        $jobs_filter = array();
        foreach ( $all_ids as $aid ) {
            $s = get_post_meta( $aid, '_bpu_status', true ) ?: 'pending';
            if ( isset( $counts[ $s ] ) ) {
                $counts[ $s ]++;
            }

            $aid_job_id = intval( get_post_meta( $aid, '_bpu_job_id', true ) );
            if ( $aid_job_id && ! isset( $jobs_filter[ $aid_job_id ] ) ) {
                $jobs_filter[ $aid_job_id ] = array(
                    'job_id'  => $aid_job_id,
                    'title'   => get_the_title( $aid_job_id ) ?: '(Deleted job)',
                    'company' => get_post_meta( $aid_job_id, '_bpu_company', true ),
                );
            }
        }

        return new WP_REST_Response( array(
            'applications' => $applications,
            'total'        => $query->found_posts,
            'total_pages'  => $query->max_num_pages,
            'counts'       => $counts,
            'jobs_filter'  => array_values( $jobs_filter ),
        ), 200 );
    }

    /**
     * Admin: Export job applications matching the current filters as CSV.
     *
     * Returns the CSV as a JSON string rather than a raw file response — the
     * frontend turns it into a Blob and triggers the browser download, which
     * keeps this on the same JSON REST pipeline as the rest of the admin API.
     */
    public function admin_export_applications( WP_REST_Request $request ) {
        $status = sanitize_text_field( $request->get_param( 'status' ) ?: '' );
        $search = sanitize_text_field( $request->get_param( 'search' ) ?: '' );
        $job_id = intval( $request->get_param( 'job_id' ) ?: 0 );

        $meta_query = $this->build_applications_meta_query( $status, $search, $job_id );

        $args = array(
            'post_type'      => 'bpu_job_application',
            'post_status'    => 'any',
            'posts_per_page' => 10000,
            'orderby'        => 'date',
            'order'          => 'DESC',
        );
        if ( ! empty( $meta_query ) ) {
            $args['meta_query'] = $meta_query;
        }

        $posts = get_posts( $args );

        $columns = array(
            'ID', 'Applicant Name', 'Applicant Email', 'Applicant Phone',
            'Job Title', 'Company', 'Status', 'Applied At', 'CV URL',
            'Cover Letter', 'Screening Answers',
        );

        $csv_rows   = array();
        $csv_rows[] = implode( ',', array_map( array( $this, 'csv_escape' ), $columns ) );

        foreach ( $posts as $post ) {
            $app = $this->format_application_for_admin( $post );

            $answers_flat = implode( ' | ', array_map( function ( $qa ) {
                $q = isset( $qa['question'] ) ? $qa['question'] : '';
                $a = isset( $qa['answer'] ) ? $qa['answer'] : '';
                return sprintf( 'Q: %s — A: %s', $q, $a );
            }, $app['screening_answers'] ) );

            $row = array(
                $app['id'],
                $app['applicant_name'],
                $app['applicant_email'],
                $app['applicant_phone'],
                $app['job_title'],
                $app['job_company'],
                $app['status'],
                $app['applied_at'],
                $app['cv_url'],
                $app['cover_letter'],
                $answers_flat,
            );

            $csv_rows[] = implode( ',', array_map( array( $this, 'csv_escape' ), $row ) );
        }

        return new WP_REST_Response( array(
            'success'  => true,
            'filename' => 'job-applications-' . gmdate( 'Y-m-d' ) . '.csv',
            'count'    => count( $posts ),
            'csv'      => implode( "\r\n", $csv_rows ),
        ), 200 );
    }

    /**
     * Escape a single value for inclusion in a CSV file.
     */
    private function csv_escape( $value ) {
        $value = str_replace( '"', '""', (string) $value );
        return '"' . $value . '"';
    }

    public function admin_update_application_status( WP_REST_Request $request ) {
        $app_id     = intval( $request->get_param( 'id' ) );
        $body       = $request->get_json_params();
        $new_status = sanitize_text_field( $body['status'] ?? '' );

        $allowed = array( 'pending', 'reviewed', 'shortlisted', 'rejected' );
        if ( ! in_array( $new_status, $allowed, true ) ) {
            return new WP_Error( 'bpu_invalid', __( 'Invalid status.', 'bpu' ), array( 'status' => 400 ) );
        }

        $post = get_post( $app_id );
        if ( ! $post || $post->post_type !== 'bpu_job_application' ) {
            return new WP_Error( 'bpu_not_found', __( 'Application not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        update_post_meta( $app_id, '_bpu_status', $new_status );

        return new WP_REST_Response( array(
            'success'        => true,
            'application_id' => $app_id,
            'status'         => $new_status,
        ), 200 );
    }

    public function submit_job_application( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'bpu_unauthorized', __( 'Unauthorized.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $job_id  = intval( $request->get_param( 'id' ) );
        $post    = get_post( $job_id );

        if ( ! $post || $post->post_type !== 'bpu_job' || $post->post_status !== 'publish' ) {
            return new WP_Error( 'bpu_not_found', __( 'Job not found.', 'bpu' ), array( 'status' => 404 ) );
        }
        if ( get_post_meta( $job_id, '_bpu_job_type', true ) !== 'inbound' ) {
            return new WP_Error( 'bpu_invalid', __( 'This job requires an external application.', 'bpu' ), array( 'status' => 400 ) );
        }

        // Prevent duplicates
        $existing = get_posts( array(
            'post_type'      => 'bpu_job_application',
            'post_status'    => 'any',
            'posts_per_page' => 1,
            'meta_query'     => array(
                array( 'key' => '_bpu_job_id',       'value' => $job_id ),
                array( 'key' => '_bpu_applicant_id', 'value' => $user_id ),
            ),
        ) );
        if ( ! empty( $existing ) ) {
            return new WP_Error( 'bpu_duplicate', __( 'You have already applied to this job.', 'bpu' ), array( 'status' => 409 ) );
        }

        $user          = get_userdata( $user_id );
        $body          = $request->get_body_params();
        $cover_letter  = sanitize_textarea_field( $body['cover_letter'] ?? '' );
        $answers_raw   = wp_unslash( $body['screening_answers'] ?? '[]' );
        $answers       = json_decode( $answers_raw, true ) ?: array();

        // CV: new upload > stored
        $cv_id = intval( get_user_meta( $user_id, '_bpu_member_cv_id', true ) );
        $files = $request->get_file_params();
        if ( ! empty( $files['cv_file'] ) && UPLOAD_ERR_OK === $files['cv_file']['error'] ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
            $uploaded = media_handle_upload( 'cv_file', 0 );
            if ( ! is_wp_error( $uploaded ) ) {
                $cv_id = $uploaded;
            }
        }

        $job_title = $post->post_title;
        $company   = get_post_meta( $job_id, '_bpu_company', true );

        $app_id = wp_insert_post( array(
            'post_type'   => 'bpu_job_application',
            'post_title'  => sprintf( '%s — %s (%s)', $user->display_name, $job_title, $company ),
            'post_status' => 'pending',
            'post_author' => $user_id,
            'meta_input'  => array(
                '_bpu_job_id'             => $job_id,
                '_bpu_applicant_id'       => $user_id,
                '_bpu_applicant_name'     => $user->display_name,
                '_bpu_applicant_email'    => $user->user_email,
                '_bpu_applicant_phone'    => sanitize_text_field( $body['phone'] ?? get_user_meta( $user_id, 'phone_number', true ) ),
                '_bpu_cv_id'              => $cv_id,
                '_bpu_cover_letter'       => $cover_letter,
                '_bpu_screening_answers'  => maybe_serialize( $answers ),
                '_bpu_status'             => 'pending',
                '_bpu_applied_at'         => current_time( 'mysql' ),
            ),
        ) );

        if ( is_wp_error( $app_id ) ) {
            return $app_id;
        }

        // Increment application count
        $count = intval( get_post_meta( $job_id, '_bpu_applications_count', true ) ?: 0 );
        update_post_meta( $job_id, '_bpu_applications_count', $count + 1 );

        // Notify employer — for jobs posted by an administrator, prefer the
        // configured admin notification address over the poster's own inbox.
        $employer_id     = intval( get_post_meta( $job_id, '_bpu_employer_id', true ) );
        $employer        = get_userdata( $employer_id );
        $posted_by_admin = (bool) get_post_meta( $job_id, '_bpu_posted_by_admin', true );
        $admin_notify_to = $posted_by_admin ? trim( (string) get_option( '_bpu_job_admin_notification_email', '' ) ) : '';
        $notify_email    = ( $admin_notify_to && is_email( $admin_notify_to ) ) ? $admin_notify_to : ( $employer ? $employer->user_email : '' );

        if ( $notify_email ) {
            $applicant_full = trim( get_user_meta( $user->ID, 'first_name', true ) . ' ' . get_user_meta( $user->ID, 'last_name', true ) ) ?: $user->display_name;
            $employer_email = $this->render_email_template( 'job_application_employer', array(
                'job_title'       => $job_title,
                'applicant_name'  => $applicant_full,
                'applicant_email' => $user->user_email,
                'dashboard_link'  => sprintf( 'https://web.blackprofessionals.uk/employer/jobs/%d', $job_id ),
            ) );
            wp_mail(
                $notify_email,
                $employer_email['subject'],
                $employer_email['html'],
                array( 'Content-Type: text/html; charset=UTF-8', 'From: BPU <noreply@blackprofessionals.uk>' )
            );
        }

        // Confirm to applicant
        $applicant_email = $this->render_email_template( 'job_application_applicant', array_merge( $this->user_vars( $user ), array(
            'job_title' => $job_title,
            'company'   => $company,
        ) ) );
        wp_mail(
            $user->user_email,
            $applicant_email['subject'],
            $applicant_email['html'],
            array( 'Content-Type: text/html; charset=UTF-8', 'From: BPU <noreply@blackprofessionals.uk>' )
        );

        return new WP_REST_Response( array( 'success' => true, 'application_id' => $app_id ), 201 );
    }

    public function get_job_applications( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'bpu_unauthorized', __( 'Unauthorized.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $job_id  = intval( $request->get_param( 'id' ) );
        $post    = get_post( $job_id );

        if ( ! $post || $post->post_type !== 'bpu_job' ) {
            return new WP_Error( 'bpu_not_found', __( 'Job not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $user = get_userdata( $user_id );
        if ( ! $this->user_can_manage_applications( $user ) && intval( $post->post_author ) !== $user_id ) {
            return new WP_Error( 'bpu_forbidden', __( 'Forbidden.', 'bpu' ), array( 'status' => 403 ) );
        }

        $apps = get_posts( array(
            'post_type'      => 'bpu_job_application',
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'meta_query'     => array( array( 'key' => '_bpu_job_id', 'value' => $job_id ) ),
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        $result = array_map( function ( $app ) {
            $cv_id = get_post_meta( $app->ID, '_bpu_cv_id', true );
            return array(
                'id'               => $app->ID,
                'applicant_name'   => get_post_meta( $app->ID, '_bpu_applicant_name', true ),
                'applicant_email'  => get_post_meta( $app->ID, '_bpu_applicant_email', true ),
                'applicant_phone'  => get_post_meta( $app->ID, '_bpu_applicant_phone', true ),
                'cv_url'           => $cv_id ? wp_get_attachment_url( $cv_id ) : '',
                'cover_letter'     => get_post_meta( $app->ID, '_bpu_cover_letter', true ),
                'screening_answers'=> maybe_unserialize( get_post_meta( $app->ID, '_bpu_screening_answers', true ) ) ?: array(),
                'status'           => get_post_meta( $app->ID, '_bpu_status', true ) ?: 'pending',
                'applied_at'       => get_post_meta( $app->ID, '_bpu_applied_at', true ),
            );
        }, $apps );

        return new WP_REST_Response( array( 'applications' => $result, 'total' => count( $result ) ), 200 );
    }

    public function get_employer_jobs( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'bpu_unauthorized', __( 'Unauthorized.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id  = intval( $payload['user_id'] );
        $user     = get_userdata( $user_id );
        $is_admin = in_array( 'administrator', (array) $user->roles, true );

        $args = array(
            'post_type'      => 'bpu_job',
            'post_status'    => array( 'publish', 'pending', 'draft' ),
            'posts_per_page' => 50,
            'orderby'        => 'date',
            'order'          => 'DESC',
        );
        if ( ! $is_admin ) {
            $employer_term_id = intval( get_user_meta( $user_id, '_bpu_employer_term_id', true ) );
            if ( $employer_term_id ) {
                $args['tax_query'] = array(
                    array(
                        'taxonomy' => 'bpu_employer',
                        'field'    => 'term_id',
                        'terms'    => $employer_term_id,
                    ),
                );
            } else {
                $args['author'] = $user_id;
            }
        }

        $posts = get_posts( $args );
        $jobs  = array();
        foreach ( $posts as $post ) {
            $job                = $this->format_job_for_api( $post );
            $job['post_status'] = $post->post_status;
            $jobs[]             = $job;
        }

        return new WP_REST_Response( array( 'jobs' => $jobs ), 200 );
    }

    public function handle_employer_register( WP_REST_Request $request ) {
        $body         = $request->get_json_params();
        $email        = sanitize_email( $body['email'] ?? '' );
        $password     = $body['password'] ?? '';
        $company_name = sanitize_text_field( $body['company_name'] ?? '' );
        $contact_name = sanitize_text_field( $body['contact_name'] ?? '' );

        if ( empty( $email ) || empty( $password ) || empty( $company_name ) || empty( $contact_name ) ) {
            return new WP_Error( 'bpu_missing', __( 'All fields are required.', 'bpu' ), array( 'status' => 400 ) );
        }
        if ( ! is_email( $email ) ) {
            return new WP_Error( 'bpu_invalid_email', __( 'Invalid email address.', 'bpu' ), array( 'status' => 400 ) );
        }
        if ( strlen( $password ) < 8 ) {
            return new WP_Error( 'bpu_weak_password', __( 'Password must be at least 8 characters.', 'bpu' ), array( 'status' => 400 ) );
        }
        if ( email_exists( $email ) ) {
            return new WP_Error( 'bpu_duplicate', __( 'An account with this email already exists.', 'bpu' ), array( 'status' => 409 ) );
        }

        $user_id = wp_create_user( sanitize_user( $email ), $password, $email );
        if ( is_wp_error( $user_id ) ) {
            return $user_id;
        }

        $user = new WP_User( $user_id );
        $user->set_role( 'bpu_employer' );
        $name_parts = explode( ' ', trim( $contact_name ), 2 );
        wp_update_user( array(
            'ID'           => $user_id,
            'display_name' => $contact_name,
            'first_name'   => $name_parts[0],
            'last_name'    => $name_parts[1] ?? '',
        ) );
        update_user_meta( $user_id, '_bpu_company_name', $company_name );
        update_user_meta( $user_id, '_bpu_contact_name', $contact_name );

        // Create/find the employer taxonomy term and link to this user
        $term_id = self::get_or_create_employer_term( $company_name );
        if ( $term_id ) {
            update_user_meta( $user_id, '_bpu_employer_term_id', $term_id );
        }

        $jwt = $this->generate_jwt( array(
            'user_id'      => $user_id,
            'email'        => $email,
            'display_name' => $contact_name,
            'username'     => $email,
            'roles'        => array( 'bpu_employer' ),
            'iat'          => time(),
            'exp'          => time() + ( 7 * DAY_IN_SECONDS ),
        ) );

        return new WP_REST_Response( array(
            'success'      => true,
            'token'        => $jwt,
            'user_id'      => $user_id,
            'company_name' => $company_name,
        ), 201 );
    }

    // ── Employer profile ──────────────────────────────────────────────

    /** Returns the current employer's taxonomy term profile. */
    public function get_employer_profile( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload ) {
            return new WP_Error( 'bpu_unauthorized', __( 'Authentication required.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] ?? 0 );
        $user    = get_userdata( $user_id );
        if ( ! $user ) {
            return new WP_Error( 'bpu_not_found', __( 'User not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $is_employer = in_array( 'bpu_employer', (array) $user->roles, true );
        $is_admin    = in_array( 'administrator', (array) $user->roles, true );
        if ( ! $is_employer && ! $is_admin ) {
            return new WP_Error( 'bpu_forbidden', __( 'Employer account required.', 'bpu' ), array( 'status' => 403 ) );
        }

        $term_id = intval( get_user_meta( $user_id, '_bpu_employer_term_id', true ) );

        // Auto-create term if user registered before this feature existed
        if ( ! $term_id ) {
            $company_name = (string) get_user_meta( $user_id, '_bpu_company_name', true );
            if ( $company_name ) {
                $term_id = (int) self::get_or_create_employer_term( $company_name );
                if ( $term_id ) {
                    update_user_meta( $user_id, '_bpu_employer_term_id', $term_id );
                }
            }
        }

        $profile = $term_id ? $this->get_employer_data( $term_id ) : null;

        return new WP_REST_Response( array(
            'profile'  => $profile,
            'term_id'  => $term_id,
        ), 200 );
    }

    /** Updates the current employer's taxonomy term profile. */
    public function update_employer_profile( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload ) {
            return new WP_Error( 'bpu_unauthorized', __( 'Authentication required.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] ?? 0 );
        $user    = get_userdata( $user_id );
        if ( ! $user ) {
            return new WP_Error( 'bpu_not_found', __( 'User not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $is_employer = in_array( 'bpu_employer', (array) $user->roles, true );
        $is_admin    = in_array( 'administrator', (array) $user->roles, true );
        if ( ! $is_employer && ! $is_admin ) {
            return new WP_Error( 'bpu_forbidden', __( 'Employer account required.', 'bpu' ), array( 'status' => 403 ) );
        }

        $term_id = intval( get_user_meta( $user_id, '_bpu_employer_term_id', true ) );
        if ( ! $term_id ) {
            return new WP_Error( 'bpu_no_profile', __( 'No employer profile found. Please contact support.', 'bpu' ), array( 'status' => 404 ) );
        }

        $body = $request->get_json_params() ?: array();

        // Allow updating the term name (company name)
        if ( ! empty( $body['name'] ) ) {
            $new_name = sanitize_text_field( $body['name'] );
            $existing = get_term_by( 'name', $new_name, 'bpu_employer' );
            if ( $existing && (int) $existing->term_id !== $term_id ) {
                return new WP_Error( 'bpu_duplicate', __( 'Another employer already uses that company name.', 'bpu' ), array( 'status' => 409 ) );
            }
            wp_update_term( $term_id, 'bpu_employer', array( 'name' => $new_name ) );
            update_user_meta( $user_id, '_bpu_company_name', $new_name );
        }

        $allowed_meta = array( 'tagline', 'website', 'twitter', 'video' );
        foreach ( $allowed_meta as $key ) {
            if ( array_key_exists( $key, $body ) ) {
                update_term_meta( $term_id, $key, sanitize_text_field( $body[ $key ] ) );
            }
        }
        // Description lives in the built-in wp_term_taxonomy.description column
        if ( array_key_exists( 'description', $body ) ) {
            wp_update_term( $term_id, 'bpu_employer', array(
                'description' => wp_kses_post( $body['description'] ),
            ) );
        }

        // Re-tag any BPU jobs whose _bpu_company matches this employer name
        // so they all resolve to the correct term (fixes stale/missing taxonomy links)
        $term = get_term( $term_id, 'bpu_employer' );
        if ( $term && ! is_wp_error( $term ) ) {
            $matching_jobs = get_posts( array(
                'post_type'      => 'bpu_job',
                'post_status'    => array( 'publish', 'pending', 'draft' ),
                'posts_per_page' => -1,
                'fields'         => 'ids',
                'meta_query'     => array( array(
                    'key'   => '_bpu_company',
                    'value' => $term->name,
                ) ),
            ) );
            foreach ( $matching_jobs as $job_id ) {
                wp_set_post_terms( $job_id, array( $term_id ), 'bpu_employer' );
            }
        }

        $profile = $this->get_employer_data( $term_id );
        return new WP_REST_Response( array( 'success' => true, 'profile' => $profile ), 200 );
    }

    /** Handles company logo upload — stores as WP attachment and updates employer term meta. */
    public function upload_employer_logo( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload ) {
            return new WP_Error( 'bpu_unauthorized', __( 'Authentication required.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] ?? 0 );
        $user    = get_userdata( $user_id );
        if ( ! $user ) {
            return new WP_Error( 'bpu_not_found', __( 'User not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $is_employer = in_array( 'bpu_employer', (array) $user->roles, true );
        $is_admin    = in_array( 'administrator', (array) $user->roles, true );
        if ( ! $is_employer && ! $is_admin ) {
            return new WP_Error( 'bpu_forbidden', __( 'Employer account required.', 'bpu' ), array( 'status' => 403 ) );
        }

        $term_id = intval( get_user_meta( $user_id, '_bpu_employer_term_id', true ) );
        if ( ! $term_id ) {
            return new WP_Error( 'bpu_no_profile', __( 'No employer profile found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $files = $request->get_file_params();
        if ( empty( $files['logo'] ) ) {
            return new WP_Error( 'bpu_no_file', __( 'No file uploaded.', 'bpu' ), array( 'status' => 400 ) );
        }

        $file = $files['logo'];
        $allowed_types = array( 'image/jpeg', 'image/png', 'image/svg+xml', 'image/webp' );
        if ( ! in_array( $file['type'], $allowed_types, true ) ) {
            return new WP_Error( 'bpu_invalid_type', __( 'Logo must be a JPEG, PNG, SVG, or WebP image.', 'bpu' ), array( 'status' => 400 ) );
        }
        if ( $file['size'] > 2 * 1024 * 1024 ) {
            return new WP_Error( 'bpu_too_large', __( 'Logo must be under 2 MB.', 'bpu' ), array( 'status' => 400 ) );
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        // Temporarily override current user for attachment attribution
        wp_set_current_user( $user_id );

        $attachment_id = media_handle_sideload( array(
            'name'     => $file['name'],
            'type'     => $file['type'],
            'tmp_name' => $file['tmp_name'],
            'error'    => $file['error'],
            'size'     => $file['size'],
        ), 0 );

        if ( is_wp_error( $attachment_id ) ) {
            return $attachment_id;
        }

        $logo_url = wp_get_attachment_url( $attachment_id );
        update_term_meta( $term_id, 'logo_url', $logo_url );
        update_term_meta( $term_id, 'logo_attachment_id', $attachment_id );

        return new WP_REST_Response( array(
            'success'  => true,
            'logo_url' => $logo_url,
        ), 200 );
    }

    // ── Mentor application ────────────────────────────────────────────

    public function submit_mentor_application( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload ) {
            return new WP_Error( 'bpu_unauthorized', __( 'Authentication required.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $body    = $request->get_json_params();

        $required = array( 'job_title', 'employer', 'years_exp', 'expertise', 'availability', 'has_mentored', 'motivation' );
        foreach ( $required as $field ) {
            if ( empty( $body[ $field ] ) ) {
                return new WP_Error( 'bpu_missing', sprintf( __( '%s is required.', 'bpu' ), $field ), array( 'status' => 400 ) );
            }
        }

        // Prevent duplicate applications
        $existing = get_user_meta( $user_id, 'bpu_mentor_application_status', true );
        if ( $existing && $existing !== 'rejected' ) {
            return new WP_Error( 'bpu_duplicate', __( 'You already have a pending or approved mentor application.', 'bpu' ), array( 'status' => 409 ) );
        }

        $application = array(
            'job_title'        => sanitize_text_field( $body['job_title'] ),
            'employer'         => sanitize_text_field( $body['employer'] ),
            'years_exp'        => sanitize_text_field( $body['years_exp'] ),
            'expertise'        => sanitize_text_field( $body['expertise'] ),
            'mentorship_style' => is_array( $body['mentorship_style'] ?? null )
                ? array_map( 'sanitize_text_field', $body['mentorship_style'] )
                : array(),
            'availability'     => sanitize_text_field( $body['availability'] ),
            'has_mentored'     => sanitize_text_field( $body['has_mentored'] ),
            'linkedin_url'     => esc_url_raw( $body['linkedin_url'] ?? '' ),
            'motivation'       => sanitize_textarea_field( $body['motivation'] ),
            'applied_at'       => current_time( 'mysql' ),
        );

        update_user_meta( $user_id, 'bpu_mentor_application',        $application );
        update_user_meta( $user_id, 'bpu_mentor_application_status', 'pending' );

        // Notify admin
        $user       = get_userdata( $user_id );
        $admin_mail = get_option( '_bpu_mentor_notification_email' ) ?: get_option( '_bpu_form_notification_email' ) ?: get_option( 'admin_email' );
        wp_mail(
            $admin_mail,
            '[BPU PAIRED] New mentor application: ' . $application['job_title'] . ' at ' . $application['employer'],
            "A new mentor application has been submitted.\n\n" .
            'Name: '       . ( $user ? $user->display_name : "User #$user_id" ) . "\n" .
            'Email: '      . ( $user ? $user->user_email : '' ) . "\n" .
            'Role: '       . $application['job_title'] . ' at ' . $application['employer'] . "\n" .
            'Expertise: '  . $application['expertise'] . "\n" .
            'Motivation: ' . $application['motivation'] . "\n\n" .
            'Review in WordPress admin: ' . admin_url( "user-edit.php?user_id=$user_id" )
        );

        return new WP_REST_Response( array( 'success' => true, 'status' => 'pending' ), 201 );
    }

    public function approve_mentor_application( WP_REST_Request $request ) {
        $user_id = intval( $request->get_param( 'user_id' ) );
        $user    = get_userdata( $user_id );

        if ( ! $user ) {
            return new WP_Error( 'bpu_not_found', __( 'User not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $status = get_user_meta( $user_id, 'bpu_mentor_application_status', true );
        if ( $status !== 'pending' ) {
            return new WP_Error( 'bpu_invalid_status', __( 'No pending application for this user.', 'bpu' ), array( 'status' => 400 ) );
        }

        update_user_meta( $user_id, 'bpu_mentor_application_status', 'approved' );
        $user->set_role( 'mentor' );

        $approve_html = $this->build_email_html(
            'You&rsquo;re in! Application approved',
            '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#555;">Hi ' . esc_html( $user->display_name ) . ',</p>'
            . '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#555;">Great news &mdash; your mentor application has been <strong style="color:#16a34a;">approved</strong>! Your profile is now live in the PAIRED mentor directory.</p>'
            . '<p style="margin:24px 0;text-align:center;">'
            . '<a href="https://pairedbybpu.uk/mentors" style="display:inline-block;padding:12px 32px;background:#7c3aed;color:#ffffff;text-decoration:none;border-radius:8px;font-size:15px;font-weight:600;">View the directory</a>'
            . '</p>'
            . '<p style="margin:0;font-size:15px;line-height:1.6;color:#555;">Thank you for joining our mentorship community!</p>'
        );
        wp_mail(
            $user->user_email,
            '[BPU PAIRED] Your mentor application has been approved!',
            $approve_html,
            array( 'Content-Type: text/html; charset=UTF-8' )
        );

        return new WP_REST_Response( array( 'success' => true, 'status' => 'approved' ), 200 );
    }

    public function reject_mentor_application( WP_REST_Request $request ) {
        $user_id = intval( $request->get_param( 'user_id' ) );
        $user    = get_userdata( $user_id );

        if ( ! $user ) {
            return new WP_Error( 'bpu_not_found', __( 'User not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $status = get_user_meta( $user_id, 'bpu_mentor_application_status', true );
        if ( $status !== 'pending' ) {
            return new WP_Error( 'bpu_invalid_status', __( 'No pending application for this user.', 'bpu' ), array( 'status' => 400 ) );
        }

        update_user_meta( $user_id, 'bpu_mentor_application_status', 'rejected' );

        $reason = sanitize_textarea_field( $request->get_param( 'reason' ) ?? '' );

        $reason_block = ! empty( $reason )
            ? '<p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#555;padding:12px 16px;background:#fafafa;border-left:3px solid #C8102E;border-radius:4px;"><strong>Reason:</strong> ' . esc_html( $reason ) . '</p>'
            : '';
        $reject_html = $this->build_email_html(
            'Mentor application update',
            '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#555;">Hi ' . esc_html( $user->display_name ) . ',</p>'
            . '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#555;">Thank you for your interest in becoming a PAIRED mentor. Unfortunately, your application was not approved at this time.</p>'
            . $reason_block
            . '<p style="margin:0;font-size:15px;line-height:1.6;color:#555;">You are welcome to apply again in the future. We appreciate your commitment to the community.</p>'
        );
        wp_mail(
            $user->user_email,
            '[BPU PAIRED] Mentor application update',
            $reject_html,
            array( 'Content-Type: text/html; charset=UTF-8' )
        );

        return new WP_REST_Response( array( 'success' => true, 'status' => 'rejected' ), 200 );
    }

    public function list_mentor_applications( WP_REST_Request $request ) {
        $status_filter = sanitize_text_field( $request->get_param( 'status' ) ?: 'pending' );

        $user_query = new WP_User_Query( array(
            'meta_key'   => 'bpu_mentor_application_status',
            'meta_value' => $status_filter,
            'orderby'    => 'registered',
            'order'      => 'DESC',
            'number'     => 100,
        ) );

        $applications = array();
        foreach ( $user_query->get_results() as $user ) {
            $app = get_user_meta( $user->ID, 'bpu_mentor_application', true );
            $applications[] = array(
                'user_id'      => $user->ID,
                'display_name' => $user->display_name,
                'email'        => $user->user_email,
                'avatar_url'   => get_avatar_url( $user->ID, array( 'size' => 96 ) ),
                'registered'   => $user->user_registered,
                'status'       => $status_filter,
                'application'  => is_array( $app ) ? $app : array(),
            );
        }

        return new WP_REST_Response( array(
            'success'      => true,
            'applications' => $applications,
            'total'        => $user_query->get_total(),
        ), 200 );
    }

    // ── BPU Settings ──────────────────────────────────────────────

    public function register_bpu_settings_admin_page() {
        add_menu_page(
            'BPU Settings',
            'BPU Settings',
            'manage_options',
            'bpu-settings',
            array( $this, 'render_bpu_settings_page' ),
            'dashicons-admin-settings',
            58
        );
    }

    public function handle_bpu_save_settings() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Not allowed.' );
        check_admin_referer( 'bpu_save_settings' );

        $email_options = array(
            '_bpu_job_admin_notification_email',
            '_bpu_form_notification_email',
            '_bpu_contact_notification_email',
            '_bpu_safe_space_notification_email',
            '_bpu_partnership_notification_email',
            '_bpu_programme_notification_email',
            '_bpu_cv_review_notification_email',
            '_bpu_mentor_notification_email',
            '_bpu_support_ticket_notification_email',
            '_bpu_interview_prep_notification_email',
            '_bpu_ambassadorship_notification_email',
            '_bpu_work_placement_notification_email',
        );

        foreach ( $email_options as $opt ) {
            $key = ltrim( $opt, '_' );
            if ( isset( $_POST[ $key ] ) ) {
                update_option( $opt, sanitize_email( wp_unslash( $_POST[ $key ] ) ) );
            }
        }

        // Gemini API key — only update if a non-masked value was submitted.
        if ( isset( $_POST['bpu_gemini_api_key'] ) ) {
            $submitted = sanitize_text_field( wp_unslash( $_POST['bpu_gemini_api_key'] ) );
            if ( $submitted !== '' && strpos( $submitted, '•' ) === false ) {
                update_option( 'bpu_gemini_api_key', $submitted );
            }
        }

        wp_redirect( admin_url( 'admin.php?page=bpu-settings&saved=1' ) );
        exit;
    }

    public function render_bpu_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Not allowed.' );

        $saved = isset( $_GET['saved'] ) && $_GET['saved'] === '1';

        $email_fields = array(
            '_bpu_job_admin_notification_email'        => 'Job posting notifications',
            '_bpu_form_notification_email'             => 'General form submissions (fallback)',
            '_bpu_contact_notification_email'          => 'Contact form',
            '_bpu_safe_space_notification_email'       => 'Safe space reports',
            '_bpu_partnership_notification_email'      => 'Partnership enquiries',
            '_bpu_programme_notification_email'        => 'Programme applications',
            '_bpu_cv_review_notification_email'        => 'CV review requests',
            '_bpu_mentor_notification_email'           => 'Mentor applications',
            '_bpu_support_ticket_notification_email'   => 'Support tickets',
            '_bpu_interview_prep_notification_email'   => 'Interview prep requests',
            '_bpu_ambassadorship_notification_email'   => 'Ambassadorship applications',
            '_bpu_work_placement_notification_email'   => 'Work placement requests',
        );

        $gemini_via_config = defined( 'GEMINI_API_KEY' );
        $gemini_in_db      = (bool) get_option( 'bpu_gemini_api_key', '' );
        ?>
        <div class="wrap">
            <h1>BPU Settings</h1>
            <?php if ( $saved ) : ?>
                <div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="bpu_save_settings">
                <?php wp_nonce_field( 'bpu_save_settings' ); ?>

                <h2 class="title">AI — Gemini API Key</h2>
                <p>Used for CV parsing and interview question generation. Get a key from <a href="https://aistudio.google.com/app/apikey" target="_blank">Google AI Studio</a>.</p>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="bpu_gemini_api_key">Gemini API Key</label></th>
                        <td>
                            <?php if ( $gemini_via_config ) : ?>
                                <input type="password" class="regular-text" value="••••••••" disabled />
                                <p class="description" style="color:#2ea84f;">&#10003; Key is set via <code>GEMINI_API_KEY</code> in <code>wp-config.php</code> and is active. To manage it here instead, remove that constant from <code>wp-config.php</code>.</p>
                            <?php else : ?>
                                <input
                                    type="password"
                                    id="bpu_gemini_api_key"
                                    name="bpu_gemini_api_key"
                                    class="regular-text"
                                    value=""
                                    placeholder="<?php echo $gemini_in_db ? 'Already saved — paste a new key to replace' : 'Paste your API key here'; ?>"
                                    autocomplete="off"
                                />
                                <?php if ( $gemini_in_db ) : ?>
                                    <p class="description" style="color:#2ea84f;">&#10003; A key is saved in the database.</p>
                                <?php else : ?>
                                    <p class="description" style="color:#d63638;">&#9888; No key saved — CV parsing and interview question generation will not work.</p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>

                <h2 class="title">Notification Emails</h2>
                <p>Where admin notification emails are sent for each form type. Leave blank to disable notifications for that form.</p>
                <table class="form-table" role="presentation">
                    <?php foreach ( $email_fields as $opt => $label ) :
                        $key = ltrim( $opt, '_' );
                        $val = get_option( $opt, '' );
                    ?>
                    <tr>
                        <th scope="row"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
                        <td>
                            <input
                                type="email"
                                id="<?php echo esc_attr( $key ); ?>"
                                name="<?php echo esc_attr( $key ); ?>"
                                class="regular-text"
                                value="<?php echo esc_attr( $val ); ?>"
                                placeholder="admin@example.com"
                            />
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>

                <?php submit_button( 'Save Settings' ); ?>
            </form>
        </div>
        <?php
    }

    // ── Spam User Cleanup ─────────────────────────────────────────

    public function register_spam_cleanup_admin_page() {
        add_menu_page(
            'Spam User Cleanup',
            'Spam Cleanup',
            'manage_options',
            'bpu-spam-cleanup',
            array( $this, 'render_spam_cleanup_page' ),
            'dashicons-shield-alt',
            99
        );
    }

    /**
     * Shared spam-signal detector, used by both the Spam Cleanup admin page
     * (against live accounts) and the legacy member importer (against CSV
     * rows, before any account is created). Returns a list of human-readable
     * reasons; empty means "no signal found".
     */
    private function detect_spam_signup_reasons( string $login, string $email ): array {
        static $url_pattern    = '/\.(com|uk|net|org|io|in|co|info|biz|xyz|top|site|online|store|shop|blogspot|wordpress|ru|cn|cc)\b/i';
        static $crypto_pattern = '/\b(bitcoin|coinbase|binance|crypto|nft|token|invest|forex|trading|wallet|usdt|btc|eth)\b/i';

        $reasons = array();
        // Many accounts here legitimately have their email address as their
        // username — that alone shouldn't trip the "URL-like" TLD check.
        $login_is_own_email = 0 === strcasecmp( $login, $email );
        if ( ! $login_is_own_email && preg_match( $url_pattern, $login ) ) $reasons[] = 'URL as username';
        if ( preg_match( '#https?://#i', $login ) )            $reasons[] = 'URL as username';
        if ( str_starts_with( strtolower( $login ), 'www.' ) )  $reasons[] = 'URL as username';
        if ( preg_match( $crypto_pattern, $login ) )            $reasons[] = 'Crypto/spam keyword';
        if ( preg_match( $crypto_pattern, $email ) )            $reasons[] = 'Crypto/spam keyword in email';
        if ( strlen( $login ) > 40 )                            $reasons[] = 'Unusually long username';
        // Username looks like random chars (8+ consonants in a row)
        if ( preg_match( '/[bcdfghjklmnpqrstvwxyz]{8,}/i', $login ) ) $reasons[] = 'Random-looking username';

        // Gmail (and Google Workspace aliases) ignore dots in the local part,
        // so "p.ol.ly.lu9.3@gmail.com" and "polly.lu93@gmail.com" are the
        // same inbox. Heavily-dotted addresses are a common bot pattern for
        // registering many "unique" accounts that all land in one mailbox.
        $local  = strstr( $email, '@', true );
        $domain = strtolower( (string) substr( strrchr( $email, '@' ), 1 ) );
        if ( in_array( $domain, array( 'gmail.com', 'googlemail.com' ), true ) && false !== $local && substr_count( $local, '.' ) >= 4 ) {
            $reasons[] = 'Heavily-dotted Gmail address (bot pattern)';
        }

        return $reasons;
    }

    /** Identify likely spam users based on common patterns. */
    private function get_spam_candidates(): array {
        $users = get_users( array(
            'number'  => -1,
            'fields'  => array( 'ID', 'user_login', 'user_email', 'user_registered' ),
            'role__not_in' => array( 'administrator', 'editor', 'bpu_employer' ),
        ) );

        $spam = array();
        foreach ( $users as $u ) {
            $reasons = $this->detect_spam_signup_reasons( $u->user_login, $u->user_email );
            if ( $reasons ) {
                $spam[] = array(
                    'id'         => $u->ID,
                    'login'      => $u->user_login,
                    'email'      => $u->user_email,
                    'registered' => $u->user_registered,
                    'reasons'    => implode( ', ', $reasons ),
                );
            }
        }

        usort( $spam, fn( $a, $b ) => strcmp( $b['registered'], $a['registered'] ) );
        return $spam;
    }

    public function render_spam_cleanup_page() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Not allowed.' );

        $candidates = $this->get_spam_candidates();
        $nonce      = wp_create_nonce( 'bpu_delete_spam_users' );
        $count      = count( $candidates );
        ?>
        <div class="wrap">
            <h1>🛡️ Spam User Cleanup</h1>
            <p>The scanner checks for URL-as-username, crypto/investment keywords, and random-character patterns — common in registration spam. It excludes admins and employer accounts.</p>

            <?php if ( $count === 0 ) : ?>
                <div class="notice notice-success"><p><strong>No spam users detected.</strong> Your user database looks clean.</p></div>
            <?php else : ?>
                <div class="notice notice-warning"><p><strong><?php echo $count; ?> suspected spam user<?php echo $count !== 1 ? 's' : ''; ?> found.</strong> Review below, then delete all or select specific ones.</p></div>

                <div style="margin:16px 0;display:flex;gap:12px;align-items:center;">
                    <button id="bpu-delete-all" class="button button-primary" style="background:#d63638;border-color:#d63638;">
                        Delete all <?php echo $count; ?> spam users
                    </button>
                    <button id="bpu-delete-selected" class="button">Delete selected</button>
                    <span id="bpu-result" style="margin-left:8px;font-weight:600;"></span>
                </div>

                <table class="widefat striped" style="max-width:900px;">
                    <thead>
                        <tr>
                            <th style="width:32px;"><input type="checkbox" id="bpu-check-all" /></th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Registered</th>
                            <th>Flagged for</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $candidates as $u ) : ?>
                        <tr>
                            <td><input type="checkbox" class="bpu-spam-cb" value="<?php echo esc_attr( $u['id'] ); ?>" /></td>
                            <td><code><?php echo esc_html( $u['login'] ); ?></code></td>
                            <td><?php echo esc_html( $u['email'] ); ?></td>
                            <td><?php echo esc_html( date( 'd M Y', strtotime( $u['registered'] ) ) ); ?></td>
                            <td style="color:#d63638;"><?php echo esc_html( $u['reasons'] ); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <script>
                (function() {
                    const allIds = <?php echo wp_json_encode( array_column( $candidates, 'id' ) ); ?>;
                    const nonce  = <?php echo wp_json_encode( $nonce ); ?>;
                    const result = document.getElementById('bpu-result');

                    document.getElementById('bpu-check-all').addEventListener('change', function() {
                        document.querySelectorAll('.bpu-spam-cb').forEach(cb => cb.checked = this.checked);
                    });

                    async function doDelete(ids) {
                        if ( ! ids.length ) { result.textContent = 'No users selected.'; return; }
                        if ( ! confirm(`Delete ${ids.length} user(s)? This cannot be undone.`) ) return;
                        result.textContent = 'Deleting…';
                        const fd = new FormData();
                        fd.append('action', 'bpu_delete_spam_users');
                        fd.append('nonce', nonce);
                        fd.append('ids', JSON.stringify(ids));
                        const r = await fetch(ajaxurl, { method: 'POST', body: fd });
                        const d = await r.json();
                        if (d.success) {
                            result.style.color = 'green';
                            result.textContent = `✓ Deleted ${d.data.deleted} user(s).`;
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            result.style.color = 'red';
                            result.textContent = 'Error: ' + (d.data || 'unknown');
                        }
                    }

                    document.getElementById('bpu-delete-all').addEventListener('click', () => doDelete(allIds));
                    document.getElementById('bpu-delete-selected').addEventListener('click', () => {
                        const ids = [...document.querySelectorAll('.bpu-spam-cb:checked')].map(cb => parseInt(cb.value));
                        doDelete(ids);
                    });
                })();
                </script>
            <?php endif; ?>
        </div>
        <?php
    }

    public function ajax_delete_spam_users() {
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Not allowed.', 403 );
        if ( ! check_ajax_referer( 'bpu_delete_spam_users', 'nonce', false ) ) wp_send_json_error( 'Bad nonce.', 403 );

        $ids = json_decode( stripslashes( $_POST['ids'] ?? '[]' ), true );
        if ( ! is_array( $ids ) ) wp_send_json_error( 'Invalid payload.' );

        $current = get_current_user_id();
        $deleted = 0;
        require_once ABSPATH . 'wp-admin/includes/user.php';

        foreach ( $ids as $id ) {
            $id = intval( $id );
            if ( ! $id || $id === $current ) continue;
            // Double-check: never delete admins
            $user = get_userdata( $id );
            if ( ! $user ) continue;
            if ( in_array( 'administrator', (array) $user->roles, true ) ) continue;

            wp_delete_user( $id );
            $deleted++;
        }

        wp_send_json_success( array( 'deleted' => $deleted ) );
    }

    // ══════════════════════════════════════════════════════════════
    //  LEGACY MEMBER IMPORT (WP All Export "Users" CSV)
    // ══════════════════════════════════════════════════════════════

    /** ACF profile fields imported from the export, keyed by the CSV column name (they match 1:1). */
    private function import_members_acf_fields(): array {
        return array(
            'age_range',
            'birthday',
            'country_location',
            'current_employment_status',
            'do_you_have_any_disabilities_or_accessibility_needs_we_should_be_aware_of',
            'expertise_not_listed',
            'first-generation_immigrant',
            'how_would_you_best_describe_your_ethnicity',
            'industry',
            'industryfield_of_expertise',
            'level_of_education',
            'location_city',
            'other_disability',
            'phone_number',
            'skills_separate',
            'user_bio',
            'what_is_your_gender',
            'where_in_the_uk',
            'years_of_experience',
            'your_sexuality',
        );
    }

    /** Directory the cleaned import files live in, created with access blocked from the web. */
    private function import_members_dir(): string {
        $upload_dir = wp_upload_dir();
        $dir = trailingslashit( $upload_dir['basedir'] ) . 'bpu-imports';
        if ( ! file_exists( $dir ) ) {
            wp_mkdir_p( $dir );
        }
        if ( ! file_exists( $dir . '/.htaccess' ) ) {
            file_put_contents( $dir . '/.htaccess', "Deny from all\n" );
        }
        if ( ! file_exists( $dir . '/index.php' ) ) {
            file_put_contents( $dir . '/index.php', "<?php // Silence is golden.\n" );
        }
        return $dir;
    }

    public function register_import_members_admin_page() {
        add_menu_page(
            'Import Members',
            'Import Members',
            'manage_options',
            'bpu-import-members',
            array( $this, 'render_import_members_page' ),
            'dashicons-database-import',
            100
        );
    }

    public function render_import_members_page() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Not allowed.' );

        $upload_nonce  = wp_create_nonce( 'bpu_import_members_upload' );
        $process_nonce = wp_create_nonce( 'bpu_import_members_process' );
        $cleanup_nonce = wp_create_nonce( 'bpu_import_members_cleanup' );
        ?>
        <div class="wrap">
            <h1>📥 Import Members (Legacy Export)</h1>
            <p>Upload a WP All Export "Users" CSV. Rows are matched to existing accounts by email:</p>
            <ul style="list-style:disc;margin-left:24px;">
                <li><strong>New accounts</strong> are created with the original password (so members can sign in unchanged), the role from the export, and every profile field from the file.</li>
                <li><strong>Existing accounts</strong> only get profile fields <em>filled in where currently blank</em> — nothing already saved on this site is overwritten, and passwords/roles are never touched.</li>
                <li>Corrupted rows (broken CSV escaping), rows with an invalid email, duplicate emails within the file, and likely-spam signups (scam/crypto usernames, heavily-dotted Gmail addresses, etc.) are skipped and listed in a report — nothing unvalidated or spammy is written.</li>
            </ul>

            <div class="card" style="max-width:640px;padding:16px;margin-top:16px;">
                <p><input type="file" id="bpu-import-file" accept=".csv" /></p>
                <p>
                    <label>
                        <input type="checkbox" id="bpu-import-dryrun" checked />
                        Dry run — preview only, don't write anything yet
                    </label>
                </p>
                <p><button id="bpu-import-upload-btn" class="button button-primary">Upload &amp; validate</button></p>
                <div id="bpu-import-upload-result"></div>
            </div>

            <div id="bpu-import-run-panel" style="display:none;max-width:640px;margin-top:16px;">
                <div class="card" style="padding:16px;">
                    <p id="bpu-import-run-summary"></p>
                    <progress id="bpu-import-progress" value="0" max="100" style="width:100%;"></progress>
                    <p id="bpu-import-progress-text"></p>
                    <p>
                        <button id="bpu-import-start-btn" class="button button-primary">Start import</button>
                        <span id="bpu-import-final-result" style="margin-left:8px;font-weight:600;"></span>
                    </p>
                </div>
            </div>

            <script>
            (function() {
                const uploadNonce  = <?php echo wp_json_encode( $upload_nonce ); ?>;
                const processNonce = <?php echo wp_json_encode( $process_nonce ); ?>;
                const cleanupNonce = <?php echo wp_json_encode( $cleanup_nonce ); ?>;
                const BATCH_SIZE = 25;

                let token = null;
                let total = 0;
                let dryRun = true;
                let problems = [];
                let totals = { created: 0, updated: 0, unchanged: 0, errors: 0 };

                const fileInput   = document.getElementById('bpu-import-file');
                const dryRunBox   = document.getElementById('bpu-import-dryrun');
                const uploadBtn   = document.getElementById('bpu-import-upload-btn');
                const uploadResult = document.getElementById('bpu-import-upload-result');
                const runPanel    = document.getElementById('bpu-import-run-panel');
                const runSummary  = document.getElementById('bpu-import-run-summary');
                const progressBar = document.getElementById('bpu-import-progress');
                const progressText = document.getElementById('bpu-import-progress-text');
                const startBtn    = document.getElementById('bpu-import-start-btn');
                const finalResult = document.getElementById('bpu-import-final-result');

                function downloadCsv(filename, rows) {
                    const csv = rows.map(r => r.map(c => '"' + String(c ?? '').replace(/"/g, '""') + '"').join(',')).join('\r\n');
                    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                    const url = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = filename;
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    URL.revokeObjectURL(url);
                }

                uploadBtn.addEventListener('click', async () => {
                    if (!fileInput.files.length) { uploadResult.textContent = 'Choose a CSV file first.'; return; }
                    uploadBtn.disabled = true;
                    uploadResult.textContent = 'Uploading and validating…';

                    const fd = new FormData();
                    fd.append('action', 'bpu_import_members_upload');
                    fd.append('nonce', uploadNonce);
                    fd.append('file', fileInput.files[0]);

                    try {
                        const res = await fetch(ajaxurl, { method: 'POST', body: fd });
                        const data = await res.json();
                        if (!data.success) {
                            uploadResult.style.color = 'red';
                            uploadResult.textContent = 'Error: ' + (data.data || 'unknown');
                            uploadBtn.disabled = false;
                            return;
                        }
                        token = data.data.token;
                        total = data.data.total;
                        problems = data.data.problems || [];
                        dryRun = dryRunBox.checked;

                        let html = `<p><strong>${total}</strong> valid row(s) ready to import.</p>`;
                        if (problems.length) {
                            html += `<p style="color:#b32d2e;">${problems.length} row(s) skipped (corrupted / invalid email / duplicate). <button id="bpu-import-download-problems" class="button button-small">Download report</button></p>`;
                        }
                        uploadResult.innerHTML = html;
                        if (problems.length) {
                            document.getElementById('bpu-import-download-problems').addEventListener('click', () => {
                                downloadCsv('import-problems.csv', [['Row', 'Reason', 'ID', 'Login', 'Email'], ...problems.map(p => [p.row, p.reasons, p.id, p.login, p.email])]);
                            });
                        }

                        if (total > 0) {
                            runPanel.style.display = 'block';
                            runSummary.textContent = `${total} row(s) — ${dryRun ? 'DRY RUN (nothing will be written)' : 'LIVE — this will create/update accounts'}.`;
                        }
                        uploadBtn.disabled = false;
                    } catch (e) {
                        uploadResult.style.color = 'red';
                        uploadResult.textContent = 'Upload failed: ' + e.message;
                        uploadBtn.disabled = false;
                    }
                });

                startBtn.addEventListener('click', async () => {
                    if (!token) return;
                    if (!dryRun && !confirm(`This will create/update ${total} account(s) on the live site. Continue?`)) return;

                    startBtn.disabled = true;
                    totals = { created: 0, updated: 0, unchanged: 0, errors: 0 };
                    let offset = 0;
                    let rowProblems = [];

                    while (offset < total) {
                        const fd = new FormData();
                        fd.append('action', 'bpu_import_members_process');
                        fd.append('nonce', processNonce);
                        fd.append('token', token);
                        fd.append('offset', offset);
                        fd.append('limit', BATCH_SIZE);
                        fd.append('dry_run', dryRun ? '1' : '0');

                        const res = await fetch(ajaxurl, { method: 'POST', body: fd });
                        const data = await res.json();
                        if (!data.success) {
                            finalResult.style.color = 'red';
                            finalResult.textContent = 'Error: ' + (data.data || 'unknown');
                            startBtn.disabled = false;
                            return;
                        }

                        totals.created   += data.data.created;
                        totals.updated   += data.data.updated;
                        totals.unchanged += data.data.unchanged;
                        totals.errors    += data.data.errors;
                        rowProblems = rowProblems.concat(data.data.error_rows || []);

                        offset += data.data.processed;
                        const pct = Math.round((offset / total) * 100);
                        progressBar.value = pct;
                        progressText.textContent = `${offset} / ${total} processed — created ${totals.created}, updated ${totals.updated}, unchanged ${totals.unchanged}, errors ${totals.errors}`;
                    }

                    finalResult.style.color = 'green';
                    finalResult.textContent = dryRun ? 'Dry run complete — nothing was written.' : 'Import complete.';
                    if (rowProblems.length) {
                        finalResult.textContent += ` ${rowProblems.length} row error(s) — see downloaded report.`;
                        downloadCsv('import-errors.csv', [['Row', 'Email', 'Error'], ...rowProblems.map(p => [p.row, p.email, p.error])]);
                    }

                    const cfd = new FormData();
                    cfd.append('action', 'bpu_import_members_cleanup');
                    cfd.append('nonce', cleanupNonce);
                    cfd.append('token', token);
                    fetch(ajaxurl, { method: 'POST', body: cfd });

                    startBtn.disabled = false;
                });
            })();
            </script>
        </div>
        <?php
    }

    /**
     * Parse + validate the uploaded CSV, write a cleaned copy to disk (never
     * the raw upload), and return a token the process step reads batches from.
     * Read-only against the DB — no accounts are touched at this step.
     */
    public function ajax_import_members_upload() {
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Not allowed.', 403 );
        if ( ! check_ajax_referer( 'bpu_import_members_upload', 'nonce', false ) ) wp_send_json_error( 'Bad nonce.', 403 );

        if ( empty( $_FILES['file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['file']['tmp_name'] ) ) {
            wp_send_json_error( 'No file uploaded.' );
        }
        if ( $_FILES['file']['size'] > 50 * 1024 * 1024 ) {
            wp_send_json_error( 'File too large (50MB max).' );
        }

        $handle = fopen( $_FILES['file']['tmp_name'], 'r' );
        if ( ! $handle ) {
            wp_send_json_error( 'Could not read the uploaded file.' );
        }

        $header = fgetcsv( $handle );
        if ( ! $header ) {
            fclose( $handle );
            wp_send_json_error( 'Empty or unreadable CSV.' );
        }
        $col = array_flip( $header );

        $required = array( 'ID', 'User Login', 'User Email' );
        foreach ( $required as $r ) {
            if ( ! isset( $col[ $r ] ) ) {
                fclose( $handle );
                wp_send_json_error( "Missing expected column: {$r}" );
            }
        }

        $acf_fields = $this->import_members_acf_fields();
        $seen_emails = array();
        $clean_rows  = array();
        $problems    = array();
        $row_num     = 1; // header was row 1

        $get = function ( $row, $name ) use ( $col ) {
            return isset( $col[ $name ], $row[ $col[ $name ] ] ) ? trim( (string) $row[ $col[ $name ] ] ) : '';
        };

        while ( ( $row = fgetcsv( $handle ) ) !== false ) {
            $row_num++;

            $id_raw = $get( $row, 'ID' );
            $login  = $get( $row, 'User Login' );
            $email  = $get( $row, 'User Email' );

            $reasons = array();
            if ( ! ctype_digit( $id_raw ) )                              $reasons[] = 'Non-numeric ID (likely a corrupted row)';
            if ( '' === $email || ! is_email( $email ) )                 $reasons[] = 'Invalid email';
            if ( '' === $login || strlen( $login ) > 60 || preg_match( '/[\r\n]/', $login ) ) $reasons[] = 'Invalid username';

            if ( empty( $reasons ) ) {
                $email_lc = strtolower( $email );
                if ( isset( $seen_emails[ $email_lc ] ) ) {
                    $reasons[] = 'Duplicate email in file (first seen on row ' . $seen_emails[ $email_lc ] . ')';
                } else {
                    $seen_emails[ $email_lc ] = $row_num;
                }
            }

            if ( empty( $reasons ) ) {
                $spam_reasons = $this->detect_spam_signup_reasons( $login, $email );
                if ( $spam_reasons ) {
                    $reasons[] = 'Likely spam: ' . implode( ', ', $spam_reasons );
                }
            }

            if ( ! empty( $reasons ) ) {
                $problems[] = array(
                    'row'     => $row_num,
                    'reasons' => implode( '; ', $reasons ),
                    'id'      => $id_raw,
                    'login'   => $login,
                    'email'   => $email,
                );
                continue;
            }

            $clean = array(
                'user_login'      => $login,
                'user_email'      => $email,
                'first_name'      => sanitize_text_field( html_entity_decode( $get( $row, 'First Name' ), ENT_QUOTES, 'UTF-8' ) ),
                'last_name'       => sanitize_text_field( html_entity_decode( $get( $row, 'Last Name' ), ENT_QUOTES, 'UTF-8' ) ),
                'display_name'    => sanitize_text_field( html_entity_decode( $get( $row, 'Display Name' ), ENT_QUOTES, 'UTF-8' ) ),
                'user_registered' => $get( $row, 'User Registered' ),
                'role'            => sanitize_key( $get( $row, 'User Role' ) ),
                'user_pass'       => $get( $row, 'User Pass' ),
            );
            foreach ( $acf_fields as $f ) {
                $clean[ $f ] = sanitize_textarea_field( html_entity_decode( $get( $row, $f ), ENT_QUOTES, 'UTF-8' ) );
            }

            $clean_rows[] = $clean;
        }
        fclose( $handle );

        $dir   = $this->import_members_dir();
        $token = wp_generate_password( 24, false, false );
        $file  = $dir . '/' . $token . '.json';
        file_put_contents( $file, wp_json_encode( $clean_rows ) );

        wp_send_json_success( array(
            'token'    => $token,
            'total'    => count( $clean_rows ),
            'problems' => $problems,
        ) );
    }

    /** Process one batch of previously-validated rows: match by email, create or fill-blanks-update. */
    public function ajax_import_members_process() {
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Not allowed.', 403 );
        if ( ! check_ajax_referer( 'bpu_import_members_process', 'nonce', false ) ) wp_send_json_error( 'Bad nonce.', 403 );

        $token   = sanitize_file_name( $_POST['token'] ?? '' );
        $offset  = max( 0, intval( $_POST['offset'] ?? 0 ) );
        $limit   = min( 100, max( 1, intval( $_POST['limit'] ?? 25 ) ) );
        $dry_run = ! empty( $_POST['dry_run'] ) && '1' === $_POST['dry_run'];

        $file = $this->import_members_dir() . '/' . $token . '.json';
        if ( ! $token || ! file_exists( $file ) ) {
            wp_send_json_error( 'Import batch not found or expired. Please re-upload.' );
        }

        $all  = json_decode( file_get_contents( $file ), true );
        if ( ! is_array( $all ) ) {
            wp_send_json_error( 'Corrupted import batch. Please re-upload.' );
        }

        $batch      = array_slice( $all, $offset, $limit );
        $acf_fields = $this->import_members_acf_fields();
        $valid_roles = array_keys( wp_roles()->roles );

        $created = 0; $updated = 0; $unchanged = 0; $errors = 0;
        $error_rows = array();

        require_once ABSPATH . 'wp-admin/includes/user.php';
        global $wpdb;

        foreach ( $batch as $i => $row ) {
            $row_number = $offset + $i;
            $existing = get_user_by( 'email', $row['user_email'] );

            if ( $existing ) {
                $filled = array();
                foreach ( $acf_fields as $f ) {
                    if ( '' === $row[ $f ] ) continue;
                    $current = function_exists( 'get_field' ) ? get_field( $f, 'user_' . $existing->ID ) : get_user_meta( $existing->ID, $f, true );
                    if ( $this->is_profile_field_empty( $current ) ) {
                        $filled[] = $f;
                        if ( ! $dry_run ) {
                            update_field( $f, $row[ $f ], 'user_' . $existing->ID );
                        }
                    }
                }
                if ( $filled ) { $updated++; } else { $unchanged++; }
                continue;
            }

            if ( $dry_run ) {
                $created++;
                continue;
            }

            $login = $row['user_login'];
            if ( username_exists( $login ) ) {
                $login = $login . '-legacy-' . substr( md5( $row['user_email'] ), 0, 6 );
            }

            $role = in_array( $row['role'], $valid_roles, true ) ? $row['role'] : 'subscriber';

            $new_id = wp_insert_user( array(
                'user_login'      => $login,
                'user_email'      => $row['user_email'],
                'user_pass'       => wp_generate_password( 32 ), // placeholder; overwritten below with the original hash
                'first_name'      => $row['first_name'],
                'last_name'       => $row['last_name'],
                'display_name'    => $row['display_name'] ?: trim( $row['first_name'] . ' ' . $row['last_name'] ) ?: $login,
                'role'            => $role,
                'user_registered' => $row['user_registered'] ?: current_time( 'mysql' ),
            ) );

            if ( is_wp_error( $new_id ) ) {
                $errors++;
                $error_rows[] = array( 'row' => $row_number, 'email' => $row['user_email'], 'error' => $new_id->get_error_message() );
                continue;
            }

            // Preserve the original password hash directly — wp_insert_user() would
            // otherwise re-hash our random placeholder, which is what we want to avoid.
            if ( $row['user_pass'] ) {
                $wpdb->update( $wpdb->users, array( 'user_pass' => $row['user_pass'] ), array( 'ID' => $new_id ) );
            }

            foreach ( $acf_fields as $f ) {
                if ( '' !== $row[ $f ] ) {
                    update_field( $f, $row[ $f ], 'user_' . $new_id );
                }
            }

            $created++;
        }

        wp_send_json_success( array(
            'processed'  => count( $batch ),
            'created'    => $created,
            'updated'    => $updated,
            'unchanged'  => $unchanged,
            'errors'     => $errors,
            'error_rows' => $error_rows,
        ) );
    }

    /** Deletes the cleaned batch file once the client is done with it (or has abandoned the run). */
    public function ajax_import_members_cleanup() {
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Not allowed.', 403 );
        if ( ! check_ajax_referer( 'bpu_import_members_cleanup', 'nonce', false ) ) wp_send_json_error( 'Bad nonce.', 403 );

        $token = sanitize_file_name( $_POST['token'] ?? '' );
        $file  = $this->import_members_dir() . '/' . $token . '.json';
        if ( $token && file_exists( $file ) ) {
            unlink( $file );
        }
        wp_send_json_success();
    }

    // ══════════════════════════════════════════════════════════════
    //  PHASE 2: HELPER — CREATE NOTIFICATION
    // ══════════════════════════════════════════════════════════════

    /**
     * Create a paired_notification post for a user.
     *
     * @param int    $user_id  The user to notify.
     * @param string $type     One of: new_booking, booking_status, new_message, new_review.
     * @param string $title    Short notification title.
     * @param string $message  Notification body.
     * @param string $link     Optional frontend link.
     * @return int|WP_Error    The notification post ID or WP_Error on failure.
     */
    private function create_notification( $user_id, $type, $title, $message, $link = '' ) {
        $allowed_types = array( 'new_booking', 'booking_status', 'new_message', 'new_review', 'payment', 'referral', 'kyc', 'onboarding' );
        if ( ! in_array( $type, $allowed_types, true ) ) {
            $type = 'new_booking';
        }

        $post_id = wp_insert_post( array(
            'post_type'   => 'paired_notification',
            'post_title'  => sanitize_text_field( $title ),
            'post_status' => 'publish',
            'post_author' => $user_id,
        ), true );

        if ( is_wp_error( $post_id ) ) {
            return $post_id;
        }

        update_post_meta( $post_id, '_notif_user_id', $user_id );
        update_post_meta( $post_id, '_notif_type', $type );
        update_post_meta( $post_id, '_notif_title', sanitize_text_field( $title ) );
        update_post_meta( $post_id, '_notif_message', sanitize_textarea_field( $message ) );
        update_post_meta( $post_id, '_notif_link', esc_url_raw( $link ) );
        update_post_meta( $post_id, '_notif_created_at', current_time( 'mysql' ) );

        return $post_id;
    }

    // ══════════════════════════════════════════════════════════════
    //  PHASE 2: REVIEWS & RATINGS
    // ══════════════════════════════════════════════════════════════

    /**
     * POST /paired/reviews — Mentee submits a review after a completed booking.
     */
    public function submit_mentor_review( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $user_id = intval( $payload['user_id'] );

        $body       = $request->get_json_params();
        $booking_id = isset( $body['booking_id'] ) ? absint( $body['booking_id'] ) : 0;
        $rating     = isset( $body['rating'] ) ? intval( $body['rating'] ) : 0;
        $feedback   = isset( $body['feedback'] ) ? sanitize_textarea_field( $body['feedback'] ) : '';

        // Validate rating range.
        if ( $rating < 1 || $rating > 5 ) {
            return new WP_Error( 'invalid_rating', __( 'Rating must be between 1 and 5.', 'bpu' ), array( 'status' => 400 ) );
        }

        // Validate booking exists and is the right post type.
        $booking = get_post( $booking_id );
        if ( ! $booking || 'mentorship_booking' !== $booking->post_type ) {
            return new WP_Error( 'booking_not_found', __( 'Booking not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        // Validate the booking is completed.
        $status = get_post_meta( $booking_id, '_bpu_booking_status', true );
        if ( 'completed' !== $status ) {
            return new WP_Error( 'booking_not_completed', __( 'You can only review completed bookings.', 'bpu' ), array( 'status' => 400 ) );
        }

        // Validate the current user is the mentee on this booking.
        $mentee_id = (int) get_post_meta( $booking_id, '_bpu_booking_mentee_id', true );
        if ( $user_id !== $mentee_id ) {
            return new WP_Error( 'not_your_booking', __( 'You can only review your own bookings.', 'bpu' ), array( 'status' => 403 ) );
        }

        $mentor_id = (int) get_post_meta( $booking_id, '_bpu_booking_mentor_id', true );

        // Check for duplicate review on the same booking.
        $existing = new WP_Query( array(
            'post_type'      => 'mentor_review',
            'post_status'    => 'any',
            'posts_per_page' => 1,
            'meta_query'     => array(
                array( 'key' => '_review_booking_id', 'value' => $booking_id, 'compare' => '=' ),
            ),
        ) );

        if ( $existing->have_posts() ) {
            return new WP_Error( 'duplicate_review', __( 'You have already reviewed this booking.', 'bpu' ), array( 'status' => 409 ) );
        }

        // Create the review.
        $mentee = get_userdata( $user_id );
        $mentor = get_userdata( $mentor_id );
        $title  = sprintf( 'Review by %s for %s', $mentee ? $mentee->display_name : $user_id, $mentor ? $mentor->display_name : $mentor_id );

        $post_id = wp_insert_post( array(
            'post_type'   => 'mentor_review',
            'post_title'  => sanitize_text_field( $title ),
            'post_status' => 'publish',
            'post_author' => $user_id,
        ), true );

        if ( is_wp_error( $post_id ) ) {
            return $post_id;
        }

        update_post_meta( $post_id, '_review_mentor_id', $mentor_id );
        update_post_meta( $post_id, '_review_mentee_id', $user_id );
        update_post_meta( $post_id, '_review_booking_id', $booking_id );
        update_post_meta( $post_id, '_review_rating', $rating );
        update_post_meta( $post_id, '_review_feedback', $feedback );
        update_post_meta( $post_id, '_review_created_at', current_time( 'mysql' ) );

        // Create a notification for the mentor.
        $this->create_notification(
            $mentor_id,
            'new_review',
            __( 'New Review Received', 'bpu' ),
            sprintf( '%s left you a %d-star review.', $mentee ? $mentee->display_name : 'A mentee', $rating ),
            '/dashboard/reviews'
        );

        return new WP_REST_Response( array(
            'success' => true,
            'review'  => array(
                'id'         => $post_id,
                'mentor_id'  => $mentor_id,
                'mentee_id'  => $user_id,
                'booking_id' => $booking_id,
                'rating'     => $rating,
                'feedback'   => $feedback,
                'created_at' => current_time( 'mysql' ),
            ),
        ), 201 );
    }

    /**
     * GET /paired/mentors/{id}/reviews — Public endpoint to list a mentor's reviews.
     */
    public function get_mentor_reviews( WP_REST_Request $request ) {
        $mentor_id = absint( $request->get_param( 'id' ) );

        $mentor = get_userdata( $mentor_id );
        if ( ! $mentor || ! in_array( 'mentor', (array) $mentor->roles, true ) ) {
            return new WP_Error( 'mentor_not_found', __( 'Mentor not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $query = new WP_Query( array(
            'post_type'      => 'mentor_review',
            'post_status'    => 'publish',
            'posts_per_page' => 100,
            'meta_query'     => array(
                array( 'key' => '_review_mentor_id', 'value' => $mentor_id, 'compare' => '=' ),
            ),
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        $reviews      = array();
        $total_rating = 0;

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $pid       = get_the_ID();
                $mentee_id = (int) get_post_meta( $pid, '_review_mentee_id', true );
                $mentee    = get_userdata( $mentee_id );
                $rating    = (int) get_post_meta( $pid, '_review_rating', true );
                $total_rating += $rating;

                $reviews[] = array(
                    'id'           => $pid,
                    'mentee_name'  => $mentee ? $mentee->display_name : __( 'Anonymous', 'bpu' ),
                    'mentee_avatar'=> $mentee ? get_avatar_url( $mentee->ID, array( 'size' => 96 ) ) : '',
                    'rating'       => $rating,
                    'feedback'     => get_post_meta( $pid, '_review_feedback', true ),
                    'created_at'   => get_post_meta( $pid, '_review_created_at', true ),
                );
            }
            wp_reset_postdata();
        }

        $review_count   = count( $reviews );
        $average_rating = $review_count > 0 ? round( $total_rating / $review_count, 2 ) : 0;

        return new WP_REST_Response( array(
            'success'        => true,
            'reviews'        => $reviews,
            'review_count'   => $review_count,
            'average_rating' => $average_rating,
        ), 200 );
    }

    // ══════════════════════════════════════════════════════════════
    //  PHASE 2: IN-APP MESSAGING
    // ══════════════════════════════════════════════════════════════

    /**
     * GET /paired/messages — List conversations for the current user.
     */
    public function get_message_conversations( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $user_id = intval( $payload['user_id'] );

        // Fetch all messages where user is sender or recipient.
        $query = new WP_Query( array(
            'post_type'      => 'paired_message',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'meta_query'     => array(
                'relation' => 'OR',
                array( 'key' => '_msg_from_user_id', 'value' => $user_id, 'compare' => '=' ),
                array( 'key' => '_msg_to_user_id', 'value' => $user_id, 'compare' => '=' ),
            ),
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        // Group by "other user" and collect last message + unread count.
        $conversations = array();

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $pid     = get_the_ID();
                $from_id = (int) get_post_meta( $pid, '_msg_from_user_id', true );
                $to_id   = (int) get_post_meta( $pid, '_msg_to_user_id', true );

                $other_id = ( $from_id === $user_id ) ? $to_id : $from_id;

                if ( ! isset( $conversations[ $other_id ] ) ) {
                    $other_user = get_userdata( $other_id );
                    $conversations[ $other_id ] = array(
                        'user_id'         => $other_id,
                        'display_name'    => $other_user ? $other_user->display_name : __( 'Unknown User', 'bpu' ),
                        'avatar_url'      => $other_user ? get_avatar_url( $other_id, array( 'size' => 96 ) ) : '',
                        'last_message'    => get_post_meta( $pid, '_msg_message', true ),
                        'last_message_at' => get_post_meta( $pid, '_msg_created_at', true ),
                        'unread_count'    => 0,
                    );
                }

                // Count unread messages FROM the other user (not yet read by current user).
                if ( $from_id === $other_id ) {
                    $read_at = get_post_meta( $pid, '_msg_read_at', true );
                    if ( empty( $read_at ) ) {
                        $conversations[ $other_id ]['unread_count']++;
                    }
                }
            }
            wp_reset_postdata();
        }

        return new WP_REST_Response( array(
            'success'       => true,
            'conversations' => array_values( $conversations ),
        ), 200 );
    }

    /**
     * GET /paired/messages/{user_id} — Get message thread with a specific user.
     */
    public function get_message_thread( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $current_user_id = intval( $payload['user_id'] );
        $other_user_id   = absint( $request->get_param( 'user_id' ) );

        $other_user = get_userdata( $other_user_id );
        if ( ! $other_user ) {
            return new WP_Error( 'user_not_found', __( 'User not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        // Fetch messages between these two users.
        $query = new WP_Query( array(
            'post_type'      => 'paired_message',
            'post_status'    => 'publish',
            'posts_per_page' => 200,
            'meta_query'     => array(
                'relation' => 'OR',
                array(
                    'relation' => 'AND',
                    array( 'key' => '_msg_from_user_id', 'value' => $current_user_id, 'compare' => '=' ),
                    array( 'key' => '_msg_to_user_id', 'value' => $other_user_id, 'compare' => '=' ),
                ),
                array(
                    'relation' => 'AND',
                    array( 'key' => '_msg_from_user_id', 'value' => $other_user_id, 'compare' => '=' ),
                    array( 'key' => '_msg_to_user_id', 'value' => $current_user_id, 'compare' => '=' ),
                ),
            ),
            'orderby'        => 'date',
            'order'          => 'ASC',
        ) );

        $messages = array();
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $pid     = get_the_ID();
                $from_id = (int) get_post_meta( $pid, '_msg_from_user_id', true );

                // Mark unread messages from the other user as read.
                if ( $from_id === $other_user_id ) {
                    $read_at = get_post_meta( $pid, '_msg_read_at', true );
                    if ( empty( $read_at ) ) {
                        update_post_meta( $pid, '_msg_read_at', current_time( 'mysql' ) );
                    }
                }

                $messages[] = array(
                    'id'         => $pid,
                    'from_user_id' => $from_id,
                    'to_user_id'   => (int) get_post_meta( $pid, '_msg_to_user_id', true ),
                    'message'    => get_post_meta( $pid, '_msg_message', true ),
                    'created_at' => get_post_meta( $pid, '_msg_created_at', true ),
                    'read_at'    => get_post_meta( $pid, '_msg_read_at', true ),
                );
            }
            wp_reset_postdata();
        }

        return new WP_REST_Response( array(
            'success'  => true,
            'messages' => $messages,
            'contact'  => array(
                'user_id'      => $other_user_id,
                'display_name' => $other_user->display_name,
                'avatar_url'   => get_avatar_url( $other_user_id, array( 'size' => 96 ) ),
            ),
        ), 200 );
    }

    /**
     * POST /paired/messages — Send a message to another user.
     */
    public function send_message( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $from_user_id = intval( $payload['user_id'] );

        $body       = $request->get_json_params();
        $to_user_id = isset( $body['to_user_id'] ) ? absint( $body['to_user_id'] ) : 0;
        $message    = isset( $body['message'] ) ? sanitize_textarea_field( $body['message'] ) : '';

        if ( empty( $to_user_id ) ) {
            return new WP_Error( 'missing_recipient', __( 'Recipient user ID is required.', 'bpu' ), array( 'status' => 400 ) );
        }

        if ( empty( $message ) ) {
            return new WP_Error( 'missing_message', __( 'Message text is required.', 'bpu' ), array( 'status' => 400 ) );
        }

        if ( $from_user_id === $to_user_id ) {
            return new WP_Error( 'self_message', __( 'You cannot send a message to yourself.', 'bpu' ), array( 'status' => 400 ) );
        }

        $to_user = get_userdata( $to_user_id );
        if ( ! $to_user ) {
            return new WP_Error( 'user_not_found', __( 'Recipient user not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        // Validate booking relationship: must have at least one booking where these two are mentor/mentee.
        $relationship = new WP_Query( array(
            'post_type'      => 'mentorship_booking',
            'post_status'    => array( 'publish', 'pending', 'draft' ),
            'posts_per_page' => 1,
            'meta_query'     => array(
                'relation' => 'OR',
                array(
                    'relation' => 'AND',
                    array( 'key' => '_bpu_booking_mentee_id', 'value' => $from_user_id, 'compare' => '=' ),
                    array( 'key' => '_bpu_booking_mentor_id', 'value' => $to_user_id, 'compare' => '=' ),
                ),
                array(
                    'relation' => 'AND',
                    array( 'key' => '_bpu_booking_mentee_id', 'value' => $to_user_id, 'compare' => '=' ),
                    array( 'key' => '_bpu_booking_mentor_id', 'value' => $from_user_id, 'compare' => '=' ),
                ),
            ),
        ) );

        if ( ! $relationship->have_posts() ) {
            return new WP_Error( 'no_booking_relationship', __( 'You can only message users with whom you have a booking relationship.', 'bpu' ), array( 'status' => 403 ) );
        }

        $from_user = get_userdata( $from_user_id );
        $title     = sprintf( 'Message from %s to %s', $from_user ? $from_user->display_name : $from_user_id, $to_user->display_name );

        $post_id = wp_insert_post( array(
            'post_type'   => 'paired_message',
            'post_title'  => sanitize_text_field( $title ),
            'post_status' => 'publish',
            'post_author' => $from_user_id,
        ), true );

        if ( is_wp_error( $post_id ) ) {
            return $post_id;
        }

        $now = current_time( 'mysql' );
        update_post_meta( $post_id, '_msg_from_user_id', $from_user_id );
        update_post_meta( $post_id, '_msg_to_user_id', $to_user_id );
        update_post_meta( $post_id, '_msg_message', $message );
        update_post_meta( $post_id, '_msg_created_at', $now );

        // Create notification for the recipient.
        $this->create_notification(
            $to_user_id,
            'new_message',
            __( 'New Message', 'bpu' ),
            sprintf( '%s sent you a message.', $from_user ? $from_user->display_name : 'Someone' ),
            '/dashboard/messages/' . $from_user_id
        );

        // Send email notification to the recipient
        $sender_name   = $from_user ? $from_user->display_name : 'Someone';
        $email_heading = 'New message from ' . $sender_name;
        $email_body    = '<p style="color:#333;font-size:15px;line-height:1.6;"><strong>' . esc_html( $sender_name ) . '</strong> sent you a message on PAIRED.</p>';
        $email_body   .= '<p style="margin-top:24px;"><a href="https://pairedbybpu.uk/paired/messages" style="display:inline-block;background:#7c3aed;color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:600;">Read message</a></p>';

        wp_mail(
            $to_user->user_email,
            sprintf( 'New message from %s — PAIRED by BPU', $sender_name ),
            $this->build_email_html( $email_heading, $email_body ),
            array( 'Content-Type: text/html; charset=UTF-8' )
        );

        return new WP_REST_Response( array(
            'success' => true,
            'message' => array(
                'id'           => $post_id,
                'from_user_id' => $from_user_id,
                'to_user_id'   => $to_user_id,
                'message'      => $message,
                'created_at'   => $now,
                'read_at'      => null,
            ),
        ), 201 );
    }

    // ══════════════════════════════════════════════════════════════
    //  PHASE 2: IN-APP NOTIFICATIONS
    // ══════════════════════════════════════════════════════════════

    /**
     * GET /paired/notifications — List notifications for the current user.
     */
    public function get_notifications( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $user_id  = intval( $payload['user_id'] );
        $per_page = min( 100, max( 1, absint( $request->get_param( 'per_page' ) ?: 20 ) ) );

        $query = new WP_Query( array(
            'post_type'      => 'paired_notification',
            'post_status'    => 'publish',
            'posts_per_page' => $per_page,
            'meta_query'     => array(
                array( 'key' => '_notif_user_id', 'value' => $user_id, 'compare' => '=' ),
            ),
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        $notifications = array();
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $pid = get_the_ID();
                $notifications[] = array(
                    'id'         => $pid,
                    'type'       => get_post_meta( $pid, '_notif_type', true ),
                    'title'      => get_post_meta( $pid, '_notif_title', true ),
                    'message'    => get_post_meta( $pid, '_notif_message', true ),
                    'link'       => get_post_meta( $pid, '_notif_link', true ),
                    'read_at'    => get_post_meta( $pid, '_notif_read_at', true ) ?: null,
                    'created_at' => get_post_meta( $pid, '_notif_created_at', true ),
                );
            }
            wp_reset_postdata();
        }

        // Count total unread notifications.
        $unread_query = new WP_Query( array(
            'post_type'      => 'paired_notification',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_query'     => array(
                'relation' => 'AND',
                array( 'key' => '_notif_user_id', 'value' => $user_id, 'compare' => '=' ),
                array(
                    'relation' => 'OR',
                    array( 'key' => '_notif_read_at', 'compare' => 'NOT EXISTS' ),
                    array( 'key' => '_notif_read_at', 'value' => '', 'compare' => '=' ),
                ),
            ),
        ) );

        return new WP_REST_Response( array(
            'success'       => true,
            'notifications' => $notifications,
            'unread_count'  => $unread_query->found_posts,
        ), 200 );
    }

    /**
     * PUT /paired/notifications/{id}/read — Mark a single notification as read.
     */
    public function mark_notification_read( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $user_id         = intval( $payload['user_id'] );
        $notification_id = absint( $request->get_param( 'id' ) );

        $post = get_post( $notification_id );
        if ( ! $post || 'paired_notification' !== $post->post_type ) {
            return new WP_Error( 'notification_not_found', __( 'Notification not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        // Ensure the notification belongs to the current user.
        $notif_user_id = (int) get_post_meta( $notification_id, '_notif_user_id', true );
        if ( $notif_user_id !== $user_id ) {
            return new WP_Error( 'not_your_notification', __( 'You do not have permission to modify this notification.', 'bpu' ), array( 'status' => 403 ) );
        }

        update_post_meta( $notification_id, '_notif_read_at', current_time( 'mysql' ) );

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    /**
     * POST /paired/notifications/read-all — Mark all notifications as read for the current user.
     */
    public function mark_all_notifications_read( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $user_id = intval( $payload['user_id'] );

        $query = new WP_Query( array(
            'post_type'      => 'paired_notification',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_query'     => array(
                'relation' => 'AND',
                array( 'key' => '_notif_user_id', 'value' => $user_id, 'compare' => '=' ),
                array(
                    'relation' => 'OR',
                    array( 'key' => '_notif_read_at', 'compare' => 'NOT EXISTS' ),
                    array( 'key' => '_notif_read_at', 'value' => '', 'compare' => '=' ),
                ),
            ),
        ) );

        $now   = current_time( 'mysql' );
        $count = 0;
        if ( $query->have_posts() ) {
            foreach ( $query->posts as $pid ) {
                update_post_meta( $pid, '_notif_read_at', $now );
                $count++;
            }
        }

        return new WP_REST_Response( array( 'success' => true, 'marked_read' => $count ), 200 );
    }

    // ══════════════════════════════════════════════════════════════
    //  PHASE 2: FAVOURITE MENTORS
    // ══════════════════════════════════════════════════════════════

    /**
     * GET /paired/favourites — List the current user's favourite mentor IDs.
     */
    public function get_favourites( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $user_id = intval( $payload['user_id'] );

        $favourites = get_user_meta( $user_id, '_paired_favourites', true );
        if ( ! is_array( $favourites ) ) {
            $favourites = array();
        }

        // Return enriched data: mentor IDs with basic info.
        $mentors = array();
        foreach ( $favourites as $mentor_id ) {
            $mentor = get_userdata( $mentor_id );
            if ( $mentor && in_array( 'mentor', (array) $mentor->roles, true ) ) {
                $photo_url = get_user_meta( $mentor->ID, '_paired_photo_url', true );
                $mentors[] = array(
                    'id'           => $mentor->ID,
                    'mentor_id'    => $mentor->ID,
                    'display_name' => $mentor->display_name,
                    'avatar_url'   => $photo_url ?: get_avatar_url( $mentor->ID, array( 'size' => 200 ) ),
                    'job_title'    => get_user_meta( $mentor->ID, 'current_role', true ),
                    'company'      => get_user_meta( $mentor->ID, 'company', true ),
                    'industry'     => get_user_meta( $mentor->ID, 'industry', true ),
                );
            }
        }

        return new WP_REST_Response( array(
            'success'    => true,
            'favourites' => $mentors,
        ), 200 );
    }

    /**
     * POST /paired/favourites — Add a mentor to favourites.
     */
    public function add_favourite( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $user_id = intval( $payload['user_id'] );

        $body      = $request->get_json_params();
        $mentor_id = isset( $body['mentor_id'] ) ? absint( $body['mentor_id'] ) : 0;

        if ( empty( $mentor_id ) ) {
            return new WP_Error( 'missing_mentor_id', __( 'Mentor ID is required.', 'bpu' ), array( 'status' => 400 ) );
        }

        $mentor = get_userdata( $mentor_id );
        if ( ! $mentor || ! in_array( 'mentor', (array) $mentor->roles, true ) ) {
            return new WP_Error( 'mentor_not_found', __( 'Mentor not found or user is not a mentor.', 'bpu' ), array( 'status' => 404 ) );
        }

        $favourites = get_user_meta( $user_id, '_paired_favourites', true );
        if ( ! is_array( $favourites ) ) {
            $favourites = array();
        }

        if ( in_array( $mentor_id, $favourites, true ) ) {
            return new WP_REST_Response( array( 'success' => true, 'message' => __( 'Mentor is already in your favourites.', 'bpu' ) ), 200 );
        }

        $favourites[] = $mentor_id;
        update_user_meta( $user_id, '_paired_favourites', $favourites );

        return new WP_REST_Response( array( 'success' => true, 'favourites' => $favourites ), 201 );
    }

    /**
     * DELETE /paired/favourites/{mentor_id} — Remove a mentor from favourites.
     */
    public function remove_favourite( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $user_id   = intval( $payload['user_id'] );
        $mentor_id = absint( $request->get_param( 'mentor_id' ) );

        $favourites = get_user_meta( $user_id, '_paired_favourites', true );
        if ( ! is_array( $favourites ) ) {
            $favourites = array();
        }

        $key = array_search( $mentor_id, $favourites, true );
        if ( false === $key ) {
            return new WP_Error( 'not_in_favourites', __( 'Mentor is not in your favourites.', 'bpu' ), array( 'status' => 404 ) );
        }

        array_splice( $favourites, $key, 1 );
        update_user_meta( $user_id, '_paired_favourites', $favourites );

        return new WP_REST_Response( array( 'success' => true, 'favourites' => $favourites ), 200 );
    }

    // ══════════════════════════════════════════════════════════════
    //  PHASE 2: MENTEE PROFILE
    // ══════════════════════════════════════════════════════════════

    /**
     * GET /paired/mentee/profile — Get the current user's mentee profile.
     */
    public function get_mentee_profile( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $user_id = intval( $payload['user_id'] );
        $user    = get_userdata( $user_id );

        if ( ! $user ) {
            return new WP_Error( 'user_not_found', __( 'User not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $skills = get_user_meta( $user_id, '_paired_skills_to_develop', true );
        if ( ! is_array( $skills ) ) {
            $skills = array();
        }

        return new WP_REST_Response( array(
            'success' => true,
            'profile' => array(
                'user_id'                 => $user_id,
                'display_name'            => $user->display_name,
                'email'                   => $user->user_email,
                'first_name'              => $user->first_name ?: get_user_meta( $user_id, 'first_name', true ) ?: '',
                'last_name'               => $user->last_name ?: get_user_meta( $user_id, 'last_name', true ) ?: '',
                'phone_number'            => get_user_meta( $user_id, 'phone_number', true ) ?: '',
                'gender'                  => get_user_meta( $user_id, 'what_is_your_gender', true ) ?: get_user_meta( $user_id, 'gender', true ) ?: '',
                'country'                 => get_user_meta( $user_id, 'country_location', true ) ?: '',
                'city'                    => get_user_meta( $user_id, 'location_city', true ) ?: '',
                'employment_status'       => get_user_meta( $user_id, 'current_employment_status', true ) ?: get_user_meta( $user_id, 'employment_status', true ) ?: '',
                'linkedin_profile'        => get_user_meta( $user_id, 'linkedin_profile', true ) ?: '',
                'years_of_experience'     => get_user_meta( $user_id, 'years_of_experience', true ) ?: '',
                'mentorship_availability' => get_user_meta( $user_id, 'mentorship_availability', true ) ?: '',
                'bp_network'              => get_user_meta( $user_id, 'bp_network', true ) ?: '',
                'avatar_url'              => get_user_meta( $user_id, '_paired_photo_url', true ) ?: get_avatar_url( $user_id, array( 'size' => 128 ) ),
                'career_goals'            => get_user_meta( $user_id, '_paired_career_goals', true ) ?: '',
                'skills_to_develop'       => $skills,
                'industry'                => get_user_meta( $user_id, '_paired_industry', true ) ?: '',
                'bio'                     => get_user_meta( $user_id, '_paired_bio', true ) ?: '',
            ),
        ), 200 );
    }

    /**
     * PUT /paired/mentee/profile — Update the current user's mentee profile.
     */
    public function update_mentee_profile( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }
        $user_id = intval( $payload['user_id'] );

        $body = $request->get_json_params();

        // Simple string fields mapped to their meta keys.
        $simple_fields = array(
            'phone_number'            => 'phone_number',
            'gender'                  => 'what_is_your_gender',
            'country'                 => 'country_location',
            'city'                    => 'location_city',
            'employment_status'       => 'current_employment_status',
            'linkedin_profile'        => 'linkedin_profile',
            'years_of_experience'     => 'years_of_experience',
            'mentorship_availability' => 'mentorship_availability',
            'bp_network'              => 'bp_network',
            'industry'                => '_paired_industry',
        );
        foreach ( $simple_fields as $body_key => $meta_key ) {
            if ( array_key_exists( $body_key, $body ) ) {
                update_user_meta( $user_id, $meta_key, sanitize_text_field( (string) $body[ $body_key ] ) );
            }
        }

        // Name fields — update WP core fields and display_name.
        $first = isset( $body['first_name'] ) ? sanitize_text_field( (string) $body['first_name'] ) : null;
        $last  = isset( $body['last_name'] )  ? sanitize_text_field( (string) $body['last_name'] )  : null;
        if ( $first !== null || $last !== null ) {
            $user_obj  = get_userdata( $user_id );
            $new_first = $first ?? $user_obj->first_name;
            $new_last  = $last  ?? $user_obj->last_name;
            wp_update_user( array(
                'ID'           => $user_id,
                'first_name'   => $new_first,
                'last_name'    => $new_last,
                'display_name' => trim( "$new_first $new_last" ) ?: $user_obj->user_login,
            ) );
        }

        if ( isset( $body['career_goals'] ) ) {
            update_user_meta( $user_id, '_paired_career_goals', sanitize_textarea_field( $body['career_goals'] ) );
        }

        if ( isset( $body['bio'] ) ) {
            update_user_meta( $user_id, '_paired_bio', sanitize_textarea_field( $body['bio'] ) );
        }

        if ( isset( $body['skills_to_develop'] ) ) {
            $skills = array();
            if ( is_array( $body['skills_to_develop'] ) ) {
                foreach ( $body['skills_to_develop'] as $skill ) {
                    $skills[] = sanitize_text_field( $skill );
                }
            }
            update_user_meta( $user_id, '_paired_skills_to_develop', $skills );
        }

        // Return the updated profile (re-read from DB).
        $updated_skills = get_user_meta( $user_id, '_paired_skills_to_develop', true );
        if ( ! is_array( $updated_skills ) ) {
            $updated_skills = array();
        }
        $updated_user = get_userdata( $user_id );

        return new WP_REST_Response( array(
            'success' => true,
            'profile' => array(
                'user_id'                 => $user_id,
                'display_name'            => $updated_user ? $updated_user->display_name : '',
                'email'                   => $updated_user ? $updated_user->user_email : '',
                'first_name'              => $updated_user ? $updated_user->first_name : '',
                'last_name'               => $updated_user ? $updated_user->last_name : '',
                'phone_number'            => get_user_meta( $user_id, 'phone_number', true ) ?: '',
                'gender'                  => get_user_meta( $user_id, 'what_is_your_gender', true ) ?: get_user_meta( $user_id, 'gender', true ) ?: '',
                'country'                 => get_user_meta( $user_id, 'country_location', true ) ?: '',
                'city'                    => get_user_meta( $user_id, 'location_city', true ) ?: '',
                'employment_status'       => get_user_meta( $user_id, 'current_employment_status', true ) ?: get_user_meta( $user_id, 'employment_status', true ) ?: '',
                'linkedin_profile'        => get_user_meta( $user_id, 'linkedin_profile', true ) ?: '',
                'years_of_experience'     => get_user_meta( $user_id, 'years_of_experience', true ) ?: '',
                'mentorship_availability' => get_user_meta( $user_id, 'mentorship_availability', true ) ?: '',
                'bp_network'              => get_user_meta( $user_id, 'bp_network', true ) ?: '',
                'avatar_url'              => get_user_meta( $user_id, '_paired_photo_url', true ) ?: get_avatar_url( $user_id, array( 'size' => 128 ) ),
                'career_goals'            => get_user_meta( $user_id, '_paired_career_goals', true ) ?: '',
                'skills_to_develop'       => $updated_skills,
                'industry'                => get_user_meta( $user_id, '_paired_industry', true ) ?: '',
                'bio'                     => get_user_meta( $user_id, '_paired_bio', true ) ?: '',
            ),
        ), 200 );
    }

    /**
     * POST /paired/account/change-password — Change the authenticated user's password.
     */
    public function change_password( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );
        $user    = get_userdata( $user_id );
        if ( ! $user ) {
            return new WP_Error( 'user_not_found', __( 'User not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) {
            $body = array();
        }
        $current_password = $body['current_password'] ?? '';
        $new_password     = $body['new_password'] ?? '';

        if ( empty( $current_password ) || empty( $new_password ) ) {
            return new WP_Error( 'missing_fields', __( 'Both current and new password are required.', 'bpu' ), array( 'status' => 400 ) );
        }

        if ( strlen( $new_password ) < 8 ) {
            return new WP_Error( 'password_too_short', __( 'New password must be at least 8 characters.', 'bpu' ), array( 'status' => 400 ) );
        }

        if ( ! wp_check_password( $current_password, $user->user_pass, $user_id ) ) {
            return new WP_Error( 'wrong_password', __( 'Current password is incorrect.', 'bpu' ), array( 'status' => 403 ) );
        }

        wp_set_password( $new_password, $user_id );

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    // ══════════════════════════════════════════════════════════════
    //  PHASE 2: ADMIN MENTOR MANAGEMENT
    // ══════════════════════════════════════════════════════════════

    /**
     * GET /paired/admin/mentors — List all mentors with stats. Admin only.
     */
    public function admin_list_mentors( WP_REST_Request $request ) {
        $search   = sanitize_text_field( $request->get_param( 'search' ) ?: '' );
        $page     = max( 1, absint( $request->get_param( 'page' ) ?: 1 ) );
        $per_page = min( 100, max( 1, absint( $request->get_param( 'per_page' ) ?: 20 ) ) );

        $user_args = array(
            'role'   => 'mentor',
            'number' => $per_page,
            'paged'  => $page,
            'orderby'=> 'registered',
            'order'  => 'DESC',
        );

        if ( ! empty( $search ) ) {
            $user_args['search']         = '*' . $search . '*';
            $user_args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
        }

        $user_query = new WP_User_Query( $user_args );
        $mentors    = array();

        foreach ( $user_query->get_results() as $user ) {
            // Booking count.
            $bookings_query = new WP_Query( array(
                'post_type'      => 'mentorship_booking',
                'post_status'    => array( 'publish', 'pending', 'draft' ),
                'posts_per_page' => -1,
                'fields'         => 'ids',
                'meta_query'     => array(
                    array( 'key' => '_bpu_booking_mentor_id', 'value' => $user->ID, 'compare' => '=' ),
                ),
            ) );
            $booking_count = $bookings_query->found_posts;

            // Unique mentee count.
            $mentee_ids = array();
            if ( $bookings_query->have_posts() ) {
                foreach ( $bookings_query->posts as $bid ) {
                    $mid = (int) get_post_meta( $bid, '_bpu_booking_mentee_id', true );
                    if ( $mid ) {
                        $mentee_ids[ $mid ] = true;
                    }
                }
            }

            // Average rating.
            $reviews_query = new WP_Query( array(
                'post_type'      => 'mentor_review',
                'post_status'    => 'publish',
                'posts_per_page' => -1,
                'fields'         => 'ids',
                'meta_query'     => array(
                    array( 'key' => '_review_mentor_id', 'value' => $user->ID, 'compare' => '=' ),
                ),
            ) );
            $total_rating  = 0;
            $review_count  = 0;
            if ( $reviews_query->have_posts() ) {
                foreach ( $reviews_query->posts as $rid ) {
                    $total_rating += (int) get_post_meta( $rid, '_review_rating', true );
                    $review_count++;
                }
            }
            $avg_rating = $review_count > 0 ? round( $total_rating / $review_count, 2 ) : 0;

            $mentors[] = array(
                'user_id'        => $user->ID,
                'display_name'   => $user->display_name,
                'email'          => $user->user_email,
                'avatar_url'     => get_avatar_url( $user->ID, array( 'size' => 96 ) ),
                'registered'     => $user->user_registered,
                'booking_count'  => $booking_count,
                'mentee_count'   => count( $mentee_ids ),
                'average_rating' => $avg_rating,
                'review_count'   => $review_count,
            );
        }

        return new WP_REST_Response( array(
            'success' => true,
            'mentors' => $mentors,
            'total'   => $user_query->get_total(),
            'page'    => $page,
            'per_page'=> $per_page,
        ), 200 );
    }

    /**
     * PUT /paired/admin/mentors/{id} — Admin updates a mentor's profile.
     */
    public function admin_update_mentor( WP_REST_Request $request ) {
        $mentor_id = absint( $request->get_param( 'id' ) );
        $mentor    = get_userdata( $mentor_id );

        if ( ! $mentor || ! in_array( 'mentor', (array) $mentor->roles, true ) ) {
            return new WP_Error( 'mentor_not_found', __( 'Mentor not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $body = $request->get_json_params();

        // Update display name.
        if ( isset( $body['display_name'] ) ) {
            wp_update_user( array(
                'ID'           => $mentor_id,
                'display_name' => sanitize_text_field( $body['display_name'] ),
            ) );
        }

        // Update common mentor meta fields.
        $meta_fields = array(
            'first_name'       => 'first_name',
            'last_name'        => 'last_name',
            'user_bio'         => 'user_bio',
            'industry'         => 'industry',
            'linkedin_profile' => 'linkedin_profile',
            'phone_number'     => 'phone_number',
        );

        foreach ( $meta_fields as $param_key => $meta_key ) {
            if ( isset( $body[ $param_key ] ) ) {
                update_user_meta( $mentor_id, $meta_key, sanitize_text_field( $body[ $param_key ] ) );
            }
        }

        // Update paired-specific meta.
        $paired_fields = array(
            'headline'         => '_paired_headline',
            'bio'              => '_paired_bio',
            'years_experience' => '_paired_years_experience',
            'photo_url'        => '_paired_photo_url',
        );

        foreach ( $paired_fields as $param_key => $meta_key ) {
            if ( isset( $body[ $param_key ] ) ) {
                if ( $param_key === 'photo_url' ) {
                    update_user_meta( $mentor_id, $meta_key, esc_url_raw( $body[ $param_key ] ) );
                } else {
                    update_user_meta( $mentor_id, $meta_key, sanitize_text_field( $body[ $param_key ] ) );
                }
            }
        }

        if ( isset( $body['skills'] ) && is_array( $body['skills'] ) ) {
            $skills = array_map( 'sanitize_text_field', $body['skills'] );
            update_user_meta( $mentor_id, '_paired_skills', $skills );
        }

        $updated_mentor = get_userdata( $mentor_id );

        return new WP_REST_Response( array(
            'success' => true,
            'mentor'  => array(
                'user_id'      => $mentor_id,
                'display_name' => $updated_mentor->display_name,
                'email'        => $updated_mentor->user_email,
                'avatar_url'   => get_avatar_url( $mentor_id, array( 'size' => 96 ) ),
            ),
        ), 200 );
    }

    /**
     * POST /paired/admin/mentors/{id}/deactivate — Remove mentor role. Admin only.
     */
    public function admin_deactivate_mentor( WP_REST_Request $request ) {
        $mentor_id = absint( $request->get_param( 'id' ) );
        $user      = get_userdata( $mentor_id );

        if ( ! $user ) {
            return new WP_Error( 'user_not_found', __( 'User not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        if ( ! in_array( 'mentor', (array) $user->roles, true ) ) {
            return new WP_Error( 'not_a_mentor', __( 'This user does not have the mentor role.', 'bpu' ), array( 'status' => 400 ) );
        }

        $user->remove_role( 'mentor' );

        // Ensure the user still has at least the subscriber role.
        if ( empty( $user->roles ) ) {
            $user->add_role( 'subscriber' );
        }

        return new WP_REST_Response( array(
            'success' => true,
            'message' => sprintf( __( 'Mentor role removed from user %d.', 'bpu' ), $mentor_id ),
            'roles'   => (array) $user->roles,
        ), 200 );
    }

    /**
     * POST /paired/admin/mentors/{id}/activate — Add mentor role back. Admin only.
     */
    public function admin_activate_mentor( WP_REST_Request $request ) {
        $mentor_id = absint( $request->get_param( 'id' ) );
        $user      = get_userdata( $mentor_id );

        if ( ! $user ) {
            return new WP_Error( 'user_not_found', __( 'User not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        if ( in_array( 'mentor', (array) $user->roles, true ) ) {
            return new WP_REST_Response( array(
                'success' => true,
                'message' => __( 'User already has the mentor role.', 'bpu' ),
                'roles'   => (array) $user->roles,
            ), 200 );
        }

        $user->add_role( 'mentor' );

        return new WP_REST_Response( array(
            'success' => true,
            'message' => sprintf( __( 'Mentor role added to user %d.', 'bpu' ), $mentor_id ),
            'roles'   => (array) $user->roles,
        ), 200 );
    }

    // ══════════════════════════════════════════════════════════════
    //  PHASE 2: ADMIN PLATFORM ANALYTICS
    // ══════════════════════════════════════════════════════════════

    /**
     * GET /paired/admin/stats — Return platform-wide analytics. Admin only.
     */
    public function admin_get_platform_stats( WP_REST_Request $request ) {
        // Total mentors.
        $mentor_query  = new WP_User_Query( array( 'role' => 'mentor', 'count_total' => true, 'number' => 0 ) );
        $total_mentors = $mentor_query->get_total();

        // Total mentees (users who have at least one booking as mentee).
        global $wpdb;
        $total_mentees = (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT meta_value) FROM {$wpdb->postmeta}
             WHERE meta_key = '_bpu_booking_mentee_id'"
        );

        // Total bookings.
        $all_bookings = new WP_Query( array(
            'post_type'      => 'mentorship_booking',
            'post_status'    => array( 'publish', 'pending', 'draft' ),
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ) );
        $total_bookings = $all_bookings->found_posts;

        // Bookings by status.
        $status_counts = array(
            'pending'   => 0,
            'confirmed' => 0,
            'completed' => 0,
            'cancelled' => 0,
        );

        if ( $all_bookings->have_posts() ) {
            foreach ( $all_bookings->posts as $bid ) {
                $s = get_post_meta( $bid, '_bpu_booking_status', true ) ?: 'pending';
                if ( isset( $status_counts[ $s ] ) ) {
                    $status_counts[ $s ]++;
                }
            }
        }

        // Completion rate.
        $completion_rate = $total_bookings > 0
            ? round( ( $status_counts['completed'] / $total_bookings ) * 100, 1 )
            : 0;

        // Bookings this month.
        $first_of_month = gmdate( 'Y-m-01' );
        $bookings_month = new WP_Query( array(
            'post_type'      => 'mentorship_booking',
            'post_status'    => array( 'publish', 'pending', 'draft' ),
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'date_query'     => array(
                array( 'after' => $first_of_month, 'inclusive' => true ),
            ),
        ) );
        $bookings_this_month = $bookings_month->found_posts;

        // New mentors this month.
        $new_mentors_query = new WP_User_Query( array(
            'role'       => 'mentor',
            'count_total'=> true,
            'number'     => 0,
            'date_query' => array(
                array( 'after' => $first_of_month, 'inclusive' => true ),
            ),
        ) );
        $new_mentors_this_month = $new_mentors_query->get_total();

        // Top mentors by booking count (top 10).
        $mentor_booking_counts = array();
        if ( $all_bookings->have_posts() ) {
            foreach ( $all_bookings->posts as $bid ) {
                $mid = (int) get_post_meta( $bid, '_bpu_booking_mentor_id', true );
                if ( $mid ) {
                    if ( ! isset( $mentor_booking_counts[ $mid ] ) ) {
                        $mentor_booking_counts[ $mid ] = 0;
                    }
                    $mentor_booking_counts[ $mid ]++;
                }
            }
        }
        arsort( $mentor_booking_counts );
        $top_mentor_ids = array_slice( $mentor_booking_counts, 0, 10, true );

        $top_mentors = array();
        foreach ( $top_mentor_ids as $mid => $count ) {
            $m = get_userdata( $mid );
            $top_mentors[] = array(
                'user_id'       => $mid,
                'display_name'  => $m ? $m->display_name : 'Unknown',
                'avatar_url'    => get_avatar_url( $mid, array( 'size' => 96 ) ),
                'booking_count' => $count,
            );
        }

        // Average platform rating.
        $all_reviews = new WP_Query( array(
            'post_type'      => 'mentor_review',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ) );
        $platform_total_rating = 0;
        $platform_review_count = 0;
        if ( $all_reviews->have_posts() ) {
            foreach ( $all_reviews->posts as $rid ) {
                $platform_total_rating += (int) get_post_meta( $rid, '_review_rating', true );
                $platform_review_count++;
            }
        }
        $average_rating_platform = $platform_review_count > 0
            ? round( $platform_total_rating / $platform_review_count, 2 )
            : 0;

        return new WP_REST_Response( array(
            'success'                 => true,
            'total_mentors'           => $total_mentors,
            'total_mentees'           => $total_mentees,
            'total_bookings'          => $total_bookings,
            'bookings_by_status'      => $status_counts,
            'completion_rate'         => $completion_rate,
            'bookings_this_month'     => $bookings_this_month,
            'new_mentors_this_month'  => $new_mentors_this_month,
            'top_mentors'             => $top_mentors,
            'average_rating_platform' => $average_rating_platform,
        ), 200 );
    }

    // ═══════════════════════════════════════════════════════════════
    //  PHASE 3: STRIPE PAID SESSIONS
    // ═══════════════════════════════════════════════════════════════

    private function get_stripe_secret_key() {
        if ( defined( 'PAIRED_STRIPE_SECRET_KEY' ) ) {
            return PAIRED_STRIPE_SECRET_KEY;
        }
        return get_option( '_paired_stripe_secret_key', '' );
    }

    private function get_stripe_webhook_secret() {
        if ( defined( 'PAIRED_STRIPE_WEBHOOK_SECRET' ) ) {
            return PAIRED_STRIPE_WEBHOOK_SECRET;
        }
        return get_option( '_paired_stripe_webhook_secret', '' );
    }

    private function stripe_api( $endpoint, $body = array(), $method = 'POST' ) {
        $secret_key = $this->get_stripe_secret_key();
        if ( empty( $secret_key ) ) {
            return new WP_Error( 'stripe_not_configured', 'Stripe is not configured.', array( 'status' => 503 ) );
        }

        $args = array(
            'method'  => $method,
            'headers' => array(
                'Authorization' => 'Bearer ' . $secret_key,
                'Content-Type'  => 'application/x-www-form-urlencoded',
            ),
            'timeout' => 30,
        );

        if ( ! empty( $body ) && in_array( $method, array( 'POST', 'PUT' ), true ) ) {
            $args['body'] = $body;
        }

        $response = wp_remote_request( 'https://api.stripe.com/v1/' . $endpoint, $args );
        if ( is_wp_error( $response ) ) {
            return $response;
        }

        return json_decode( wp_remote_retrieve_body( $response ), true );
    }

    public function stripe_create_checkout( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', 'Invalid or missing token.', array( 'status' => 401 ) );
        }

        $user_id    = intval( $payload['user_id'] );
        $booking_id = absint( $request->get_param( 'booking_id' ) );

        $post = get_post( $booking_id );
        if ( ! $post || 'mentorship_booking' !== $post->post_type ) {
            return new WP_Error( 'booking_not_found', 'Booking not found.', array( 'status' => 404 ) );
        }

        $mentee_id = (int) get_post_meta( $booking_id, '_bpu_booking_mentee_id', true );
        if ( $user_id !== $mentee_id ) {
            return new WP_Error( 'forbidden', 'Only the mentee can pay for this booking.', array( 'status' => 403 ) );
        }

        $session_id = (int) get_post_meta( $booking_id, '_bpu_booking_session_id', true );
        $price = 0;
        if ( $session_id ) {
            $price = (float) get_post_meta( $session_id, '_session_price', true );
        }

        if ( $price <= 0 ) {
            return new WP_Error( 'free_session', 'This session is free — no payment required.', array( 'status' => 400 ) );
        }

        $already_paid = get_post_meta( $booking_id, '_bpu_booking_payment_status', true );
        if ( 'paid' === $already_paid ) {
            return new WP_Error( 'already_paid', 'This booking has already been paid.', array( 'status' => 400 ) );
        }

        $mentor_id   = (int) get_post_meta( $booking_id, '_bpu_booking_mentor_id', true );
        $mentor      = get_userdata( $mentor_id );
        $session_name = $session_id ? get_post_meta( $session_id, '_session_name', true ) : 'Mentorship Session';
        $mentor_name  = $mentor ? $mentor->display_name : 'Mentor';

        $site_url     = 'https://pairedbybpu.uk';
        $success_url  = $site_url . '/paired/dashboard?payment=success&booking=' . $booking_id;
        $cancel_url   = $site_url . '/paired/dashboard?payment=cancelled&booking=' . $booking_id;

        $checkout_params = array(
            'mode'                       => 'payment',
            'currency'                   => 'gbp',
            'line_items[0][price_data][currency]'    => 'gbp',
            'line_items[0][price_data][unit_amount]'  => intval( $price * 100 ),
            'line_items[0][price_data][product_data][name]' => sanitize_text_field( $session_name . ' with ' . $mentor_name ),
            'line_items[0][quantity]'     => 1,
            'success_url'                => $success_url,
            'cancel_url'                 => $cancel_url,
            'metadata[booking_id]'       => $booking_id,
            'metadata[mentee_id]'        => $user_id,
            'metadata[mentor_id]'        => $mentor_id,
        );

        $mentor_stripe_id = get_user_meta( $mentor_id, '_paired_stripe_account_id', true );
        if ( $mentor_stripe_id ) {
            $platform_fee = intval( $price * 100 * 0.10 );
            $checkout_params['payment_intent_data[transfer_data][destination]'] = $mentor_stripe_id;
            $checkout_params['payment_intent_data[application_fee_amount]']     = $platform_fee;
        }

        $result = $this->stripe_api( 'checkout/sessions', $checkout_params );
        if ( is_wp_error( $result ) ) {
            return $result;
        }

        if ( ! empty( $result['error'] ) ) {
            return new WP_Error( 'stripe_error', $result['error']['message'] ?? 'Stripe error.', array( 'status' => 400 ) );
        }

        update_post_meta( $booking_id, '_bpu_booking_stripe_session_id', $result['id'] );
        update_post_meta( $booking_id, '_bpu_booking_payment_status', 'pending' );

        return new WP_REST_Response( array(
            'success'      => true,
            'checkout_url'  => $result['url'],
            'session_id'   => $result['id'],
        ), 200 );
    }

    public function stripe_webhook( WP_REST_Request $request ) {
        $payload   = $request->get_body();
        $sig_header = isset( $_SERVER['HTTP_STRIPE_SIGNATURE'] ) ? $_SERVER['HTTP_STRIPE_SIGNATURE'] : '';
        $secret    = $this->get_stripe_webhook_secret();

        if ( $secret && $sig_header ) {
            $elements = array();
            foreach ( explode( ',', $sig_header ) as $part ) {
                list( $key, $val ) = explode( '=', $part, 2 );
                $elements[ trim( $key ) ] = trim( $val );
            }
            $timestamp     = isset( $elements['t'] ) ? $elements['t'] : '';
            $signature     = isset( $elements['v1'] ) ? $elements['v1'] : '';
            $signed_payload = $timestamp . '.' . $payload;
            $expected       = hash_hmac( 'sha256', $signed_payload, $secret );

            if ( ! hash_equals( $expected, $signature ) ) {
                return new WP_REST_Response( array( 'error' => 'Invalid signature' ), 400 );
            }
        }

        $event = json_decode( $payload, true );
        if ( ! $event || empty( $event['type'] ) ) {
            return new WP_REST_Response( array( 'error' => 'Invalid payload' ), 400 );
        }

        $type = $event['type'];
        $data = $event['data']['object'] ?? array();

        if ( 'checkout.session.completed' === $type ) {
            $booking_id = isset( $data['metadata']['booking_id'] ) ? absint( $data['metadata']['booking_id'] ) : 0;
            if ( $booking_id ) {
                update_post_meta( $booking_id, '_bpu_booking_payment_status', 'paid' );
                update_post_meta( $booking_id, '_bpu_booking_payment_amount', ( $data['amount_total'] ?? 0 ) / 100 );
                update_post_meta( $booking_id, '_bpu_booking_stripe_payment_id', $data['payment_intent'] ?? '' );

                $mentee_id = (int) get_post_meta( $booking_id, '_bpu_booking_mentee_id', true );
                $mentor_id = (int) get_post_meta( $booking_id, '_bpu_booking_mentor_id', true );
                $this->create_notification( $mentor_id, 'payment', 'Payment Received', 'Payment received for your upcoming session.', '/paired/mentor/bookings' );
                $this->create_notification( $mentee_id, 'payment', 'Payment Confirmed', 'Your payment has been confirmed.', '/paired/dashboard' );
            }
        } elseif ( 'charge.refunded' === $type ) {
            $payment_intent = $data['payment_intent'] ?? '';
            if ( $payment_intent ) {
                $query = new WP_Query( array(
                    'post_type'      => 'mentorship_booking',
                    'post_status'    => 'any',
                    'posts_per_page' => 1,
                    'meta_query'     => array(
                        array( 'key' => '_bpu_booking_stripe_payment_id', 'value' => $payment_intent ),
                    ),
                ) );
                if ( $query->have_posts() ) {
                    $booking_id = $query->posts[0]->ID;
                    update_post_meta( $booking_id, '_bpu_booking_payment_status', 'refunded' );
                }
                wp_reset_postdata();
            }
        }

        return new WP_REST_Response( array( 'received' => true ), 200 );
    }

    public function get_payout_settings( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $stripe_account_id = get_user_meta( $user_id, '_paired_stripe_account_id', true );
        $payout_enabled    = false;

        if ( $stripe_account_id ) {
            $account = $this->stripe_api( 'accounts/' . $stripe_account_id, array(), 'GET' );
            if ( ! is_wp_error( $account ) && ! empty( $account['payouts_enabled'] ) ) {
                $payout_enabled = true;
            }
        }

        return new WP_REST_Response( array(
            'success'          => true,
            'stripe_account_id' => $stripe_account_id ?: null,
            'payout_enabled'    => $payout_enabled,
            'onboarding_complete' => $payout_enabled,
        ), 200 );
    }

    public function update_payout_settings( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $user = get_userdata( $user_id );
        $stripe_account_id = get_user_meta( $user_id, '_paired_stripe_account_id', true );

        if ( ! $stripe_account_id ) {
            $result = $this->stripe_api( 'accounts', array(
                'type'                   => 'express',
                'country'                => 'GB',
                'email'                  => $user->user_email,
                'capabilities[card_payments][requested]'  => 'true',
                'capabilities[transfers][requested]'      => 'true',
                'metadata[user_id]'      => $user_id,
            ) );
            if ( is_wp_error( $result ) ) return $result;
            if ( ! empty( $result['error'] ) ) {
                return new WP_Error( 'stripe_error', $result['error']['message'] ?? 'Could not create Stripe account.', array( 'status' => 400 ) );
            }
            $stripe_account_id = $result['id'];
            update_user_meta( $user_id, '_paired_stripe_account_id', $stripe_account_id );
        }

        $link_result = $this->stripe_api( 'account_links', array(
            'account'     => $stripe_account_id,
            'refresh_url' => 'https://pairedbybpu.uk/paired/mentor/payout-settings?refresh=1',
            'return_url'  => 'https://pairedbybpu.uk/paired/mentor/payout-settings?onboarding=complete',
            'type'        => 'account_onboarding',
        ) );

        if ( is_wp_error( $link_result ) ) return $link_result;
        if ( ! empty( $link_result['error'] ) ) {
            return new WP_Error( 'stripe_error', $link_result['error']['message'] ?? 'Could not create onboarding link.', array( 'status' => 400 ) );
        }

        return new WP_REST_Response( array(
            'success'       => true,
            'onboarding_url' => $link_result['url'],
        ), 200 );
    }

    public function admin_get_payouts( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', 'Invalid or missing token.', array( 'status' => 401 ) );
        }

        $query = new WP_Query( array(
            'post_type'      => 'mentorship_booking',
            'post_status'    => 'any',
            'posts_per_page' => 100,
            'meta_query'     => array(
                array( 'key' => '_bpu_booking_payment_status', 'value' => 'paid' ),
            ),
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        $payouts = array();
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $pid       = get_the_ID();
                $mentor_id = (int) get_post_meta( $pid, '_bpu_booking_mentor_id', true );
                $mentor    = get_userdata( $mentor_id );
                $payouts[] = array(
                    'booking_id'     => $pid,
                    'mentor_id'      => $mentor_id,
                    'mentor_name'    => $mentor ? $mentor->display_name : 'Unknown',
                    'amount'         => (float) get_post_meta( $pid, '_bpu_booking_payment_amount', true ),
                    'payment_status' => get_post_meta( $pid, '_bpu_booking_payment_status', true ),
                    'date'           => get_post_meta( $pid, '_bpu_booking_date', true ),
                    'stripe_account' => $mentor ? get_user_meta( $mentor_id, '_paired_stripe_account_id', true ) : '',
                );
            }
        }
        wp_reset_postdata();

        return new WP_REST_Response( array( 'success' => true, 'payouts' => $payouts ), 200 );
    }

    public function admin_list_bookings( WP_REST_Request $request ) {
        $status   = sanitize_text_field( $request->get_param( 'status' ) ?: 'all' );
        $search   = sanitize_text_field( $request->get_param( 'search' ) ?: '' );
        $page     = max( 1, (int) $request->get_param( 'page' ) ?: 1 );
        $per_page = 20;

        $args = array(
            'post_type'      => 'bpu_booking',
            'post_status'    => 'publish',
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => array(),
        );

        if ( $status !== 'all' ) {
            $args['meta_query'][] = array(
                'key'   => '_bpu_booking_status',
                'value' => $status,
            );
        }

        $query  = new WP_Query( $args );
        $total  = $query->found_posts;
        $result = array();

        foreach ( $query->posts as $post ) {
            $pid        = $post->ID;
            $mentor_id  = (int) get_post_meta( $pid, '_bpu_booking_mentor_id', true );
            $mentee_id  = (int) get_post_meta( $pid, '_bpu_booking_mentee_id', true );
            $mentor     = $mentor_id ? get_user_by( 'id', $mentor_id ) : null;
            $mentee     = $mentee_id ? get_user_by( 'id', $mentee_id ) : null;
            $bk_status  = get_post_meta( $pid, '_bpu_booking_status', true ) ?: 'pending';
            $date       = get_post_meta( $pid, '_bpu_booking_date', true );
            $time_slot  = get_post_meta( $pid, '_bpu_booking_time_slot', true );

            // Search filter
            if ( $search ) {
                $mentor_name = $mentor ? $mentor->display_name : '';
                $mentee_name = $mentee ? $mentee->display_name : '';
                $mentee_email = $mentee ? $mentee->user_email : '';
                $haystack = strtolower( $mentor_name . ' ' . $mentee_name . ' ' . $mentee_email );
                if ( strpos( $haystack, strtolower( $search ) ) === false ) {
                    continue;
                }
            }

            $result[] = array(
                'id'           => $pid,
                'status'       => $bk_status,
                'date'         => $date,
                'time_slot'    => $time_slot,
                'notes'        => get_post_meta( $pid, '_bpu_booking_notes', true ) ?: '',
                'created_at'   => get_the_date( 'c', $post ),
                'payment_amount' => (float) get_post_meta( $pid, '_bpu_booking_payment_amount', true ),
                'payment_status' => get_post_meta( $pid, '_bpu_booking_payment_status', true ) ?: '',
                'mentor'       => $mentor ? array(
                    'id'           => $mentor_id,
                    'display_name' => $mentor->display_name,
                    'email'        => $mentor->user_email,
                    'avatar_url'   => get_user_meta( $mentor_id, '_paired_photo_url', true ) ?: get_avatar_url( $mentor_id, array( 'size' => 64 ) ),
                ) : null,
                'mentee'       => $mentee ? array(
                    'id'           => $mentee_id,
                    'display_name' => $mentee->display_name,
                    'email'        => $mentee->user_email,
                    'avatar_url'   => get_avatar_url( $mentee_id, array( 'size' => 64 ) ),
                ) : null,
            );
        }

        wp_reset_postdata();

        return new WP_REST_Response( array(
            'success'    => true,
            'bookings'   => $result,
            'total'      => $total,
            'page'       => $page,
            'per_page'   => $per_page,
            'pages'      => ceil( $total / $per_page ),
        ), 200 );
    }

    public function admin_update_booking_status( WP_REST_Request $request ) {
        $booking_id = (int) $request->get_param( 'id' );
        $body       = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();
        $new_status = sanitize_text_field( $body['status'] ?? '' );

        $allowed = array( 'confirmed', 'completed', 'cancelled', 'pending' );
        if ( ! in_array( $new_status, $allowed, true ) ) {
            return new WP_Error( 'invalid_status', 'Invalid status.', array( 'status' => 400 ) );
        }

        $post = get_post( $booking_id );
        if ( ! $post || $post->post_type !== 'bpu_booking' ) {
            return new WP_Error( 'not_found', 'Booking not found.', array( 'status' => 404 ) );
        }

        update_post_meta( $booking_id, '_bpu_booking_status', $new_status );

        return new WP_REST_Response( array( 'success' => true, 'status' => $new_status ), 200 );
    }

    public function admin_list_mentees( WP_REST_Request $request ) {
        $search   = sanitize_text_field( $request->get_param( 'search' ) ?: '' );
        $page     = max( 1, (int) $request->get_param( 'page' ) ?: 1 );
        $per_page = 20;

        $args = array(
            'number'  => $per_page,
            'offset'  => ( $page - 1 ) * $per_page,
            'orderby' => 'registered',
            'order'   => 'DESC',
            'fields'  => 'all',
            // Exclude mentors and admins — show users who have booked as mentees
            'role__not_in' => array( 'administrator' ),
        );

        if ( $search ) {
            $args['search']         = '*' . $search . '*';
            $args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
        }

        $user_query = new WP_User_Query( $args );
        $users      = $user_query->get_results();
        $total      = $user_query->get_total();
        $result     = array();

        foreach ( $users as $user ) {
            $uid = $user->ID;

            // Booking count as mentee
            $bookings = get_posts( array(
                'post_type'   => 'bpu_booking',
                'post_status' => 'publish',
                'numberposts' => -1,
                'meta_query'  => array(
                    array( 'key' => '_bpu_booking_mentee_id', 'value' => $uid, 'type' => 'NUMERIC' ),
                ),
                'fields' => 'ids',
            ) );
            $booking_count = count( $bookings );

            // Last booking date
            $last_booking = '';
            if ( $booking_count > 0 ) {
                $latest = get_posts( array(
                    'post_type'      => 'bpu_booking',
                    'post_status'    => 'publish',
                    'numberposts'    => 1,
                    'orderby'        => 'date',
                    'order'          => 'DESC',
                    'meta_query'     => array(
                        array( 'key' => '_bpu_booking_mentee_id', 'value' => $uid, 'type' => 'NUMERIC' ),
                    ),
                ) );
                $last_booking = $latest ? get_the_date( 'c', $latest[0] ) : '';
            }

            $is_active = ! get_user_meta( $uid, '_paired_deactivated', true );

            $result[] = array(
                'id'            => $uid,
                'display_name'  => $user->display_name,
                'email'         => $user->user_email,
                'avatar_url'    => get_avatar_url( $uid, array( 'size' => 64 ) ),
                'registered'    => $user->user_registered,
                'booking_count' => $booking_count,
                'last_booking'  => $last_booking,
                'is_active'     => $is_active,
                'roles'         => $user->roles,
            );
        }

        return new WP_REST_Response( array(
            'success'  => true,
            'mentees'  => $result,
            'total'    => $total,
            'page'     => $page,
            'per_page' => $per_page,
            'pages'    => ceil( $total / $per_page ),
        ), 200 );
    }

    public function admin_deactivate_mentee( WP_REST_Request $request ) {
        $user_id = (int) $request->get_param( 'id' );
        $user    = get_user_by( 'id', $user_id );
        if ( ! $user ) {
            return new WP_Error( 'not_found', 'User not found.', array( 'status' => 404 ) );
        }
        update_user_meta( $user_id, '_paired_deactivated', '1' );
        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    public function admin_activate_mentee( WP_REST_Request $request ) {
        $user_id = (int) $request->get_param( 'id' );
        $user    = get_user_by( 'id', $user_id );
        if ( ! $user ) {
            return new WP_Error( 'not_found', 'User not found.', array( 'status' => 404 ) );
        }
        delete_user_meta( $user_id, '_paired_deactivated' );
        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    // ═══════════════════════════════════════════════════════════════
    //  TIER 2: TRANSACTION HISTORY, REPORTS, COUPONS, SETTINGS
    // ═══════════════════════════════════════════════════════════════

    /**
     * Admin: Transaction History — bookings with payment data.
     */
    public function admin_list_transactions( WP_REST_Request $request ) {
        $search    = sanitize_text_field( $request->get_param( 'search' ) ?: '' );
        $page      = max( 1, (int) $request->get_param( 'page' ) ?: 1 );
        $per_page  = 20;
        $date_from = sanitize_text_field( $request->get_param( 'date_from' ) ?: '' );
        $date_to   = sanitize_text_field( $request->get_param( 'date_to' ) ?: '' );
        $payment_status = sanitize_text_field( $request->get_param( 'payment_status' ) ?: '' );

        $args = array(
            'post_type'      => 'bpu_booking',
            'post_status'    => 'publish',
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => array(
                array(
                    'key'     => '_bpu_booking_payment_status',
                    'compare' => 'EXISTS',
                ),
            ),
        );

        if ( $payment_status ) {
            $args['meta_query'][] = array(
                'key'   => '_bpu_booking_payment_status',
                'value' => $payment_status,
            );
        }

        if ( $date_from || $date_to ) {
            $date_meta = array( 'key' => '_bpu_booking_date' );
            if ( $date_from && $date_to ) {
                $date_meta['value']   = array( $date_from, $date_to );
                $date_meta['compare'] = 'BETWEEN';
                $date_meta['type']    = 'DATE';
            } elseif ( $date_from ) {
                $date_meta['value']   = $date_from;
                $date_meta['compare'] = '>=';
                $date_meta['type']    = 'DATE';
            } else {
                $date_meta['value']   = $date_to;
                $date_meta['compare'] = '<=';
                $date_meta['type']    = 'DATE';
            }
            $args['meta_query'][] = $date_meta;
        }

        $query  = new WP_Query( $args );
        $total  = $query->found_posts;
        $result = array();

        foreach ( $query->posts as $post ) {
            $pid        = $post->ID;
            $mentor_id  = (int) get_post_meta( $pid, '_bpu_booking_mentor_id', true );
            $mentee_id  = (int) get_post_meta( $pid, '_bpu_booking_mentee_id', true );
            $mentor     = $mentor_id ? get_user_by( 'id', $mentor_id ) : null;
            $mentee     = $mentee_id ? get_user_by( 'id', $mentee_id ) : null;

            // Search filter
            if ( $search ) {
                $mentor_name  = $mentor ? $mentor->display_name : '';
                $mentee_name  = $mentee ? $mentee->display_name : '';
                $mentee_email = $mentee ? $mentee->user_email : '';
                $haystack = strtolower( $mentor_name . ' ' . $mentee_name . ' ' . $mentee_email );
                if ( strpos( $haystack, strtolower( $search ) ) === false ) {
                    continue;
                }
            }

            $result[] = array(
                'id'                  => $pid,
                'booking_date'        => get_post_meta( $pid, '_bpu_booking_date', true ),
                'booking_status'      => get_post_meta( $pid, '_bpu_booking_status', true ) ?: 'pending',
                'payment_status'      => get_post_meta( $pid, '_bpu_booking_payment_status', true ),
                'payment_amount'      => (float) get_post_meta( $pid, '_bpu_booking_payment_amount', true ),
                'stripe_payment_id'   => get_post_meta( $pid, '_bpu_booking_stripe_payment_id', true ) ?: '',
                'stripe_session_id'   => get_post_meta( $pid, '_bpu_booking_stripe_session_id', true ) ?: '',
                'created_at'          => get_the_date( 'c', $post ),
                'mentor'              => $mentor ? array(
                    'id'           => $mentor_id,
                    'display_name' => $mentor->display_name,
                    'email'        => $mentor->user_email,
                    'avatar_url'   => get_user_meta( $mentor_id, '_paired_photo_url', true ) ?: get_avatar_url( $mentor_id, array( 'size' => 64 ) ),
                ) : null,
                'mentee'              => $mentee ? array(
                    'id'           => $mentee_id,
                    'display_name' => $mentee->display_name,
                    'email'        => $mentee->user_email,
                    'avatar_url'   => get_avatar_url( $mentee_id, array( 'size' => 64 ) ),
                ) : null,
            );
        }

        wp_reset_postdata();

        return new WP_REST_Response( array(
            'success'      => true,
            'transactions' => $result,
            'total'        => $total,
            'page'         => $page,
            'per_page'     => $per_page,
            'pages'        => ceil( $total / $per_page ),
        ), 200 );
    }

    /**
     * Admin: Financial Reports — aggregated stats.
     */
    public function admin_financial_reports( WP_REST_Request $request ) {
        // Fetch all bookings with payment data
        $args = array(
            'post_type'      => 'bpu_booking',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'meta_query'     => array(
                array(
                    'key'     => '_bpu_booking_payment_status',
                    'value'   => 'paid',
                ),
            ),
        );

        $query = new WP_Query( $args );
        $total_revenue     = 0.0;
        $revenue_by_month  = array();
        $revenue_by_mentor = array();
        $booking_count     = 0;

        foreach ( $query->posts as $post ) {
            $pid    = $post->ID;
            $amount = (float) get_post_meta( $pid, '_bpu_booking_payment_amount', true );
            $date   = get_post_meta( $pid, '_bpu_booking_date', true );
            $mentor_id = (int) get_post_meta( $pid, '_bpu_booking_mentor_id', true );

            $total_revenue += $amount;
            $booking_count++;

            // Revenue by month
            if ( $date ) {
                $month_key = substr( $date, 0, 7 ); // YYYY-MM
                if ( ! isset( $revenue_by_month[ $month_key ] ) ) {
                    $revenue_by_month[ $month_key ] = array( 'month' => $month_key, 'revenue' => 0.0, 'count' => 0 );
                }
                $revenue_by_month[ $month_key ]['revenue'] += $amount;
                $revenue_by_month[ $month_key ]['count']++;
            }

            // Revenue by mentor
            if ( $mentor_id ) {
                $mk = (string) $mentor_id;
                if ( ! isset( $revenue_by_mentor[ $mk ] ) ) {
                    $mentor = get_user_by( 'id', $mentor_id );
                    $revenue_by_mentor[ $mk ] = array(
                        'mentor_id'    => $mentor_id,
                        'display_name' => $mentor ? $mentor->display_name : 'Unknown',
                        'revenue'      => 0.0,
                        'count'        => 0,
                    );
                }
                $revenue_by_mentor[ $mk ]['revenue'] += $amount;
                $revenue_by_mentor[ $mk ]['count']++;
            }
        }

        wp_reset_postdata();

        // Sort months descending
        krsort( $revenue_by_month );

        // Sort mentors by revenue descending
        usort( $revenue_by_mentor, function( $a, $b ) {
            return $b['revenue'] <=> $a['revenue'];
        } );

        $average_booking_value = $booking_count > 0 ? round( $total_revenue / $booking_count, 2 ) : 0;

        return new WP_REST_Response( array(
            'success'               => true,
            'total_revenue'         => round( $total_revenue, 2 ),
            'total_paid_bookings'   => $booking_count,
            'average_booking_value' => $average_booking_value,
            'revenue_by_month'      => array_values( $revenue_by_month ),
            'revenue_by_mentor'     => array_values( $revenue_by_mentor ),
        ), 200 );
    }

    /**
     * Admin: List Coupons.
     */
    public function admin_list_coupons( WP_REST_Request $request ) {
        $page     = max( 1, (int) $request->get_param( 'page' ) ?: 1 );
        $per_page = 20;
        $search   = sanitize_text_field( $request->get_param( 'search' ) ?: '' );

        $args = array(
            'post_type'      => 'bpu_coupon',
            'post_status'    => 'publish',
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'orderby'        => 'date',
            'order'          => 'DESC',
        );

        if ( $search ) {
            $args['meta_query'] = array(
                array(
                    'key'     => '_bpu_coupon_code',
                    'value'   => $search,
                    'compare' => 'LIKE',
                ),
            );
        }

        $query  = new WP_Query( $args );
        $total  = $query->found_posts;
        $result = array();

        foreach ( $query->posts as $post ) {
            $pid = $post->ID;
            $result[] = array(
                'id'             => $pid,
                'code'           => get_post_meta( $pid, '_bpu_coupon_code', true ),
                'discount_type'  => get_post_meta( $pid, '_bpu_coupon_discount_type', true ),
                'discount_value' => (float) get_post_meta( $pid, '_bpu_coupon_discount_value', true ),
                'expiry_date'    => get_post_meta( $pid, '_bpu_coupon_expiry_date', true ),
                'max_uses'       => (int) get_post_meta( $pid, '_bpu_coupon_max_uses', true ),
                'current_uses'   => (int) get_post_meta( $pid, '_bpu_coupon_current_uses', true ),
                'is_active'      => (bool) get_post_meta( $pid, '_bpu_coupon_is_active', true ),
                'created_at'     => get_the_date( 'c', $post ),
            );
        }

        wp_reset_postdata();

        return new WP_REST_Response( array(
            'success'  => true,
            'coupons'  => $result,
            'total'    => $total,
            'page'     => $page,
            'per_page' => $per_page,
            'pages'    => ceil( $total / $per_page ),
        ), 200 );
    }

    /**
     * Admin: Create Coupon.
     */
    public function admin_create_coupon( WP_REST_Request $request ) {
        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();

        $code = sanitize_text_field( $body['code'] ?? '' );
        if ( ! $code ) {
            return new WP_Error( 'missing_code', 'Coupon code is required.', array( 'status' => 400 ) );
        }

        $discount_type = sanitize_text_field( $body['discount_type'] ?? 'percentage' );
        if ( ! in_array( $discount_type, array( 'percentage', 'fixed' ), true ) ) {
            return new WP_Error( 'invalid_discount_type', 'Discount type must be percentage or fixed.', array( 'status' => 400 ) );
        }

        $discount_value = (float) ( $body['discount_value'] ?? 0 );
        $expiry_date    = sanitize_text_field( $body['expiry_date'] ?? '' );
        $max_uses       = (int) ( $body['max_uses'] ?? 0 );
        $is_active      = isset( $body['is_active'] ) ? ( (int) $body['is_active'] ) : 1;

        // Check for duplicate coupon code
        $existing = get_posts( array(
            'post_type'   => 'bpu_coupon',
            'post_status' => 'publish',
            'numberposts' => 1,
            'meta_query'  => array(
                array( 'key' => '_bpu_coupon_code', 'value' => strtoupper( $code ) ),
            ),
        ) );
        if ( ! empty( $existing ) ) {
            return new WP_Error( 'duplicate_code', 'A coupon with this code already exists.', array( 'status' => 409 ) );
        }

        $post_id = wp_insert_post( array(
            'post_type'   => 'bpu_coupon',
            'post_status' => 'publish',
            'post_title'  => strtoupper( $code ),
        ) );

        if ( is_wp_error( $post_id ) ) {
            return new WP_Error( 'create_failed', 'Failed to create coupon.', array( 'status' => 500 ) );
        }

        update_post_meta( $post_id, '_bpu_coupon_code', strtoupper( $code ) );
        update_post_meta( $post_id, '_bpu_coupon_discount_type', $discount_type );
        update_post_meta( $post_id, '_bpu_coupon_discount_value', $discount_value );
        update_post_meta( $post_id, '_bpu_coupon_expiry_date', $expiry_date );
        update_post_meta( $post_id, '_bpu_coupon_max_uses', $max_uses );
        update_post_meta( $post_id, '_bpu_coupon_current_uses', 0 );
        update_post_meta( $post_id, '_bpu_coupon_is_active', $is_active );

        return new WP_REST_Response( array(
            'success' => true,
            'coupon'  => array(
                'id'             => $post_id,
                'code'           => strtoupper( $code ),
                'discount_type'  => $discount_type,
                'discount_value' => $discount_value,
                'expiry_date'    => $expiry_date,
                'max_uses'       => $max_uses,
                'current_uses'   => 0,
                'is_active'      => (bool) $is_active,
            ),
        ), 201 );
    }

    /**
     * Admin: Update Coupon.
     */
    public function admin_update_coupon( WP_REST_Request $request ) {
        $coupon_id = (int) $request->get_param( 'id' );
        $post      = get_post( $coupon_id );

        if ( ! $post || $post->post_type !== 'bpu_coupon' ) {
            return new WP_Error( 'not_found', 'Coupon not found.', array( 'status' => 404 ) );
        }

        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();

        $updatable_fields = array(
            'code'           => '_bpu_coupon_code',
            'discount_type'  => '_bpu_coupon_discount_type',
            'discount_value' => '_bpu_coupon_discount_value',
            'expiry_date'    => '_bpu_coupon_expiry_date',
            'max_uses'       => '_bpu_coupon_max_uses',
            'is_active'      => '_bpu_coupon_is_active',
        );

        foreach ( $updatable_fields as $field => $meta_key ) {
            if ( ! isset( $body[ $field ] ) ) continue;

            $value = $body[ $field ];

            if ( $field === 'code' ) {
                $value = strtoupper( sanitize_text_field( $value ) );
                wp_update_post( array( 'ID' => $coupon_id, 'post_title' => $value ) );
            } elseif ( $field === 'discount_type' ) {
                if ( ! in_array( $value, array( 'percentage', 'fixed' ), true ) ) continue;
                $value = sanitize_text_field( $value );
            } elseif ( $field === 'discount_value' ) {
                $value = (float) $value;
            } elseif ( $field === 'max_uses' ) {
                $value = (int) $value;
            } elseif ( $field === 'is_active' ) {
                $value = (int) $value;
            } else {
                $value = sanitize_text_field( $value );
            }

            update_post_meta( $coupon_id, $meta_key, $value );
        }

        return new WP_REST_Response( array(
            'success' => true,
            'coupon'  => array(
                'id'             => $coupon_id,
                'code'           => get_post_meta( $coupon_id, '_bpu_coupon_code', true ),
                'discount_type'  => get_post_meta( $coupon_id, '_bpu_coupon_discount_type', true ),
                'discount_value' => (float) get_post_meta( $coupon_id, '_bpu_coupon_discount_value', true ),
                'expiry_date'    => get_post_meta( $coupon_id, '_bpu_coupon_expiry_date', true ),
                'max_uses'       => (int) get_post_meta( $coupon_id, '_bpu_coupon_max_uses', true ),
                'current_uses'   => (int) get_post_meta( $coupon_id, '_bpu_coupon_current_uses', true ),
                'is_active'      => (bool) get_post_meta( $coupon_id, '_bpu_coupon_is_active', true ),
            ),
        ), 200 );
    }

    /**
     * Admin: Delete Coupon.
     */
    public function admin_delete_coupon( WP_REST_Request $request ) {
        $coupon_id = (int) $request->get_param( 'id' );
        $post      = get_post( $coupon_id );

        if ( ! $post || $post->post_type !== 'bpu_coupon' ) {
            return new WP_Error( 'not_found', 'Coupon not found.', array( 'status' => 404 ) );
        }

        wp_delete_post( $coupon_id, true );

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    /**
     * Admin: Get Platform Settings.
     */
    public function admin_get_settings( WP_REST_Request $request ) {
        return new WP_REST_Response( array(
            'success'  => true,
            'settings' => array(
                'commission_rate'              => (float) get_option( '_paired_platform_commission_rate', 0 ),
                'currency'                     => get_option( '_paired_platform_currency', 'GBP' ),
                'booking_buffer_hours'         => (int) get_option( '_paired_platform_booking_buffer_hours', 24 ),
                'max_bookings_per_day'         => (int) get_option( '_paired_platform_max_bookings_per_day', 10 ),
                'job_admin_notification_email' => get_option( '_bpu_job_admin_notification_email', '' ),
                'form_notification_email'             => get_option( '_bpu_form_notification_email', '' ),
                'contact_notification_email'          => get_option( '_bpu_contact_notification_email', '' ),
                'safe_space_notification_email'       => get_option( '_bpu_safe_space_notification_email', '' ),
                'partnership_notification_email'      => get_option( '_bpu_partnership_notification_email', '' ),
                'programme_notification_email'        => get_option( '_bpu_programme_notification_email', '' ),
                'cv_review_notification_email'        => get_option( '_bpu_cv_review_notification_email', '' ),
                'mentor_notification_email'           => get_option( '_bpu_mentor_notification_email', '' ),
                'gemini_api_key'                      => defined( 'GEMINI_API_KEY' ) ? '••••••••' : ( get_option( 'bpu_gemini_api_key', '' ) ? '••••••••' : '' ),
                'gemini_api_key_source'               => defined( 'GEMINI_API_KEY' ) ? 'wp-config' : 'database',
                'support_ticket_notification_email'   => get_option( '_bpu_support_ticket_notification_email', '' ),
                'interview_prep_notification_email'   => get_option( '_bpu_interview_prep_notification_email', '' ),
                'ambassadorship_notification_email'   => get_option( '_bpu_ambassadorship_notification_email', '' ),
                'work_placement_notification_email'   => get_option( '_bpu_work_placement_notification_email', '' ),
            ),
        ), 200 );
    }

    /**
     * Admin: Update Platform Settings.
     */
    public function admin_update_settings( WP_REST_Request $request ) {
        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();

        $allowed = array(
            'commission_rate'                     => '_paired_platform_commission_rate',
            'currency'                            => '_paired_platform_currency',
            'booking_buffer_hours'                => '_paired_platform_booking_buffer_hours',
            'max_bookings_per_day'                => '_paired_platform_max_bookings_per_day',
            'job_admin_notification_email'        => '_bpu_job_admin_notification_email',
            'form_notification_email'             => '_bpu_form_notification_email',
            'contact_notification_email'          => '_bpu_contact_notification_email',
            'safe_space_notification_email'       => '_bpu_safe_space_notification_email',
            'partnership_notification_email'      => '_bpu_partnership_notification_email',
            'programme_notification_email'        => '_bpu_programme_notification_email',
            'cv_review_notification_email'        => '_bpu_cv_review_notification_email',
            'mentor_notification_email'           => '_bpu_mentor_notification_email',
            'support_ticket_notification_email'   => '_bpu_support_ticket_notification_email',
            'interview_prep_notification_email'   => '_bpu_interview_prep_notification_email',
            'ambassadorship_notification_email'   => '_bpu_ambassadorship_notification_email',
            'work_placement_notification_email'   => '_bpu_work_placement_notification_email',
            'gemini_api_key'                      => 'bpu_gemini_api_key',
        );

        $email_fields = array(
            'job_admin_notification_email',
            'form_notification_email',
            'contact_notification_email',
            'safe_space_notification_email',
            'partnership_notification_email',
            'programme_notification_email',
            'cv_review_notification_email',
            'mentor_notification_email',
            'support_ticket_notification_email',
            'interview_prep_notification_email',
            'ambassadorship_notification_email',
            'work_placement_notification_email',
        );

        foreach ( $allowed as $field => $option_key ) {
            if ( ! isset( $body[ $field ] ) ) continue;

            $value = $body[ $field ];

            if ( $field === 'commission_rate' ) {
                $value = max( 0, min( 100, (float) $value ) );
            } elseif ( $field === 'currency' ) {
                $value = strtoupper( sanitize_text_field( $value ) );
            } elseif ( $field === 'booking_buffer_hours' ) {
                $value = max( 0, (int) $value );
            } elseif ( $field === 'max_bookings_per_day' ) {
                $value = max( 1, (int) $value );
            } elseif ( $field === 'gemini_api_key' ) {
                // Constant in wp-config takes precedence — refuse DB write.
                if ( defined( 'GEMINI_API_KEY' ) ) continue;
                // Sentinel value means "keep existing key".
                if ( $value === '••••••••' || $value === '' ) continue;
                $value = sanitize_text_field( $value );
            } elseif ( in_array( $field, $email_fields, true ) ) {
                $value = sanitize_email( $value );
                if ( '' !== $value && ! is_email( $value ) ) {
                    return new WP_Error( 'bpu_invalid_email', __( 'Invalid email address.', 'bpu' ), array( 'status' => 400 ) );
                }
            }

            update_option( $option_key, $value );
        }

        return new WP_REST_Response( array(
            'success'  => true,
            'settings' => array(
                'commission_rate'                     => (float) get_option( '_paired_platform_commission_rate', 0 ),
                'currency'                            => get_option( '_paired_platform_currency', 'GBP' ),
                'booking_buffer_hours'                => (int) get_option( '_paired_platform_booking_buffer_hours', 24 ),
                'max_bookings_per_day'                => (int) get_option( '_paired_platform_max_bookings_per_day', 10 ),
                'job_admin_notification_email'        => get_option( '_bpu_job_admin_notification_email', '' ),
                'form_notification_email'             => get_option( '_bpu_form_notification_email', '' ),
                'contact_notification_email'          => get_option( '_bpu_contact_notification_email', '' ),
                'safe_space_notification_email'       => get_option( '_bpu_safe_space_notification_email', '' ),
                'partnership_notification_email'      => get_option( '_bpu_partnership_notification_email', '' ),
                'programme_notification_email'        => get_option( '_bpu_programme_notification_email', '' ),
                'cv_review_notification_email'        => get_option( '_bpu_cv_review_notification_email', '' ),
                'mentor_notification_email'           => get_option( '_bpu_mentor_notification_email', '' ),
                'support_ticket_notification_email'   => get_option( '_bpu_support_ticket_notification_email', '' ),
                'interview_prep_notification_email'   => get_option( '_bpu_interview_prep_notification_email', '' ),
                'ambassadorship_notification_email'   => get_option( '_bpu_ambassadorship_notification_email', '' ),
                'work_placement_notification_email'   => get_option( '_bpu_work_placement_notification_email', '' ),
                'gemini_api_key'                      => defined( 'GEMINI_API_KEY' ) ? '••••••••' : ( get_option( 'bpu_gemini_api_key', '' ) ? '••••••••' : '' ),
                'gemini_api_key_source'               => defined( 'GEMINI_API_KEY' ) ? 'wp-config' : 'database',
            ),
        ), 200 );
    }

    // ═══════════════════════════════════════════════════════════════
    //  TIER 3: EMAIL TEMPLATES
    // ═══════════════════════════════════════════════════════════════

    /**
     * Return the default email template definitions.
     */
    private function get_email_template_definitions() {
        return array(
            'welcome' => array(
                'label'           => 'Welcome email',
                'default_subject' => 'Welcome to Black Professionals United!',
                'default_body'    => "Hi {{first_name}},\r\n\r\nWelcome to the Black Professionals United community — we are thrilled to have you.\r\n\r\nHere is what you can do next:\r\n• Complete your profile so we can match you with the right jobs and mentors\r\n• Upload your CV to our AI-powered CV Clinic for personalised feedback\r\n• Browse PAIRED — our free 1-on-1 mentorship platform\r\n\r\nYour member portal: https://app.blackprofessionals.uk\r\nFind a mentor: https://pairedbybpu.uk/mentors\r\n\r\nTo your career success,\r\nThe BPU Team",
                'variables'       => array( '{{name}}', '{{first_name}}', '{{last_name}}', '{{email}}', '{{phone}}', '{{username}}' ),
            ),
            'booking_mentee' => array(
                'label'           => 'Booking confirmation to mentee',
                'default_subject' => 'Booking requested with {{mentor_name}} — PAIRED by BPU',
                'default_body'    => "Hi {{first_name}},\r\n\r\nYour session request with {{mentor_name}} has been sent. They will confirm shortly.\r\n\r\nDate: {{date}}\r\nTime: {{time}}\r\n\r\nView your sessions: https://pairedbybpu.uk/dashboard\r\n\r\nThe PAIRED Team",
                'variables'       => array( '{{name}}', '{{first_name}}', '{{last_name}}', '{{email}}', '{{phone}}', '{{mentor_name}}', '{{date}}', '{{time}}', '{{notes}}' ),
            ),
            'booking_mentor' => array(
                'label'           => 'New booking notification to mentor',
                'default_subject' => 'New session request from {{mentee_name}} — PAIRED by BPU',
                'default_body'    => "Hi {{first_name}},\r\n\r\n{{mentee_name}} has requested a 1-on-1 session with you.\r\n\r\nDate: {{date}}\r\nTime: {{time}}\r\n\r\nLog in to confirm or reschedule: https://pairedbybpu.uk/dashboard\r\n\r\nThe PAIRED Team",
                'variables'       => array( '{{name}}', '{{first_name}}', '{{last_name}}', '{{email}}', '{{phone}}', '{{mentee_name}}', '{{date}}', '{{time}}', '{{notes}}' ),
            ),
            'booking_confirmed' => array(
                'label'           => 'Booking confirmed notification',
                'default_subject' => 'Session confirmed — PAIRED by BPU',
                'default_body'    => "Hi {{first_name}},\r\n\r\nYour session with {{other_name}} has been confirmed.\r\n\r\nDate: {{date}}\r\nTime: {{time}}\r\n\r\n{{meet_link}}\r\n\r\nView your sessions: https://pairedbybpu.uk/dashboard\r\n\r\nThe PAIRED Team",
                'variables'       => array( '{{name}}', '{{first_name}}', '{{last_name}}', '{{email}}', '{{phone}}', '{{other_name}}', '{{date}}', '{{time}}', '{{meet_link}}' ),
            ),
            'booking_cancelled' => array(
                'label'           => 'Booking cancelled notification',
                'default_subject' => 'Session cancelled — PAIRED by BPU',
                'default_body'    => "Hi {{first_name}},\r\n\r\nYour session with {{other_name}} on {{date}} at {{time}} has been cancelled.\r\n\r\nView your sessions: https://pairedbybpu.uk/dashboard\r\n\r\nThe PAIRED Team",
                'variables'       => array( '{{name}}', '{{first_name}}', '{{last_name}}', '{{email}}', '{{phone}}', '{{other_name}}', '{{date}}', '{{time}}' ),
            ),
            'booking_completed' => array(
                'label'           => 'Session completed notification',
                'default_subject' => 'Session completed — PAIRED by BPU',
                'default_body'    => "Hi {{first_name}},\r\n\r\nYour session with {{other_name}} has been marked as completed. We hope it was valuable!\r\n\r\nLeave a review: {{review_link}}\r\n\r\nBrowse more mentors: https://pairedbybpu.uk/mentors\r\n\r\nThe PAIRED Team",
                'variables'       => array( '{{name}}', '{{first_name}}', '{{last_name}}', '{{email}}', '{{phone}}', '{{other_name}}', '{{review_link}}' ),
            ),
            'password_reset' => array(
                'label'           => 'Password reset email',
                'default_subject' => 'Reset your password — Black Professionals United',
                'default_body'    => "Hi {{first_name}},\r\n\r\nWe received a request to reset your password. Click the link below to choose a new one:\r\n\r\n{{reset_link}}\r\n\r\nThis link will expire in 1 hour. If you did not request a password reset, please ignore this email.\r\n\r\nThe BPU Team",
                'variables'       => array( '{{name}}', '{{first_name}}', '{{last_name}}', '{{email}}', '{{phone}}', '{{username}}', '{{reset_link}}' ),
            ),
            'job_application_employer' => array(
                'label'           => 'New job application (to employer)',
                'default_subject' => 'New application: {{job_title}}',
                'default_body'    => "Hello,\r\n\r\nA new application has been received for {{job_title}} from {{applicant_name}} ({{applicant_email}}).\r\n\r\nLog in to your employer dashboard to review it.\r\n\r\n{{dashboard_link}}\r\n\r\nBPU Team",
                'variables'       => array( '{{job_title}}', '{{applicant_name}}', '{{applicant_email}}', '{{dashboard_link}}' ),
            ),
            'job_application_applicant' => array(
                'label'           => 'Application submitted (to applicant)',
                'default_subject' => 'Application submitted: {{job_title}} at {{company}}',
                'default_body'    => "Hi {{first_name}},\r\n\r\nYour application for {{job_title}} at {{company}} has been submitted.\r\n\r\nWe'll be in touch if you're shortlisted. Good luck!\r\n\r\nBPU Team",
                'variables'       => array( '{{name}}', '{{first_name}}', '{{last_name}}', '{{email}}', '{{phone}}', '{{job_title}}', '{{company}}' ),
            ),
            'job_pending_review' => array(
                'label'           => 'New job awaiting review (to admin)',
                'default_subject' => 'New job awaiting review: {{job_title}}',
                'default_body'    => "Hi,\r\n\r\nA new job listing has been submitted and is awaiting approval before it appears on the job board.\r\n\r\nTitle: {{job_title}}\r\nCompany: {{company}}\r\nSubmitted by: {{employer}}\r\n\r\nReview and publish it here:\r\n{{review_link}}\r\n\r\nBPU Team",
                'variables'       => array( '{{job_title}}', '{{company}}', '{{employer}}', '{{review_link}}' ),
            ),
            'birthday' => array(
                'label'           => 'Birthday reminder email',
                'default_subject' => 'Happy Birthday from BPU!',
                'default_body'    => "Hi {{first_name}},\r\n\r\nThe whole team at Black Professionals United wants to wish you a very happy birthday!\r\n\r\nWe hope you have a wonderful day. Thank you for being part of our community — here's to another great year ahead in your career and beyond.\r\n\r\nVisit your member portal: https://app.blackprofessionals.uk\r\n\r\nWarmly,\r\nThe BPU Team",
                'variables'       => array( '{{name}}', '{{first_name}}', '{{last_name}}', '{{email}}', '{{phone}}' ),
            ),
            'contact_enquiry' => array(
                'label'           => 'Contact form enquiry (to admin)',
                'default_subject' => '[BPU Contact] {{subject}} — from {{name}}',
                'default_body'    => "A new contact enquiry has been submitted via blackprofessionals.uk.\r\n\r\nName: {{name}}\r\nEmail: {{email}}\r\nSubject: {{subject}}\r\n\r\nMessage:\r\n{{message}}\r\n\r\n---\r\nReply directly to this email to respond to {{name}}.",
                'variables'       => array( '{{name}}', '{{email}}', '{{subject}}', '{{message}}' ),
            ),
            'safe_space_request' => array(
                'label'           => 'Safe Space request (to admin)',
                'default_subject' => '[Safe Space] New Request — {{name}}',
                'default_body'    => "A new Safe Space request has been submitted via blackprofessionals.uk.\r\n\r\nName: {{name}}\r\nEmail: {{email}}\r\nPhone: {{phone}}\r\n\r\nLooking for: {{intent}}\r\nSupport type: {{support_type}}\r\n\r\nExperience:\r\n{{experience}}\r\n\r\nMindfulness notes:\r\n{{mindful}}\r\n\r\n---\r\nAll submissions are confidential. Reply directly to {{email}} to respond.",
                'variables'       => array( '{{name}}', '{{email}}', '{{phone}}', '{{intent}}', '{{support_type}}', '{{experience}}', '{{mindful}}' ),
            ),
            'partnership_enquiry' => array(
                'label'           => 'Partnership enquiry (to admin)',
                'default_subject' => 'New Partnership Enquiry: {{org_name}}',
                'default_body'    => "A new partnership enquiry has been submitted via blackprofessionals.uk.\r\n\r\nOrganisation: {{org_name}}\r\nContact: {{contact_name}}\r\nEmail: {{email}}\r\nPhone: {{phone}}\r\nWebsite: {{website}}\r\nOrg Type: {{org_type}}\r\nInterests: {{interests}}\r\n\r\nMessage:\r\n{{message}}\r\n\r\nView in admin: {{admin_url}}",
                'variables'       => array( '{{org_name}}', '{{contact_name}}', '{{email}}', '{{phone}}', '{{website}}', '{{org_type}}', '{{interests}}', '{{message}}', '{{admin_url}}' ),
            ),
            'programme_application_submitted' => array(
                'label'           => 'Programme application received (to admin)',
                'default_subject' => '[BPU] New {{programme}} Application — {{name}}',
                'default_body'    => "A new programme application has been submitted.\r\n\r\nProgramme: {{programme}}\r\nApplicant: {{name}}\r\nEmail: {{email}}\r\n\r\nReview the application:\r\n{{admin_url}}",
                'variables'       => array( '{{programme}}', '{{name}}', '{{email}}', '{{admin_url}}' ),
            ),
            'programme_application_status' => array(
                'label'           => 'Programme application status update (to member)',
                'default_subject' => 'Update on your {{programme}} application',
                'default_body'    => "Hi {{first_name}},\r\n\r\nYour {{programme}} application status has been updated to: {{status}}.\r\n\r\nLog in to your member portal for more details and next steps.\r\n\r\n{{portal_url}}\r\n\r\nBPU Team",
                'variables'       => array( '{{name}}', '{{first_name}}', '{{last_name}}', '{{email}}', '{{phone}}', '{{programme}}', '{{status}}', '{{portal_url}}' ),
            ),
            'talent_pool_opted_in' => array(
                'label'           => 'Talent Pool opt-in confirmation (to member)',
                'default_subject' => "You're now in the BPU Talent Pool!",
                'default_body'    => "Hi {{first_name}},\r\n\r\nGreat news — you're now listed in the BPU Talent Pool. Employers and partners on the BPU platform can now discover your anonymised profile and reach out with opportunities.\r\n\r\nYou can update your preferences or opt out at any time from your member portal:\r\nhttps://app.blackprofessionals.uk/talent-pool\r\n\r\nBPU Team",
                'variables'       => array( '{{name}}', '{{first_name}}', '{{last_name}}', '{{email}}', '{{phone}}' ),
            ),
        );
    }

    /**
     * Render a stored (or default) email template with variables substituted.
     *
     * @param string $key  Template key from get_email_template_definitions().
     * @param array  $vars Map of variable name (without braces) => replacement value.
     * @return array{subject: string, body: string, html: string}|null
     */
    private function render_email_template( $key, array $vars = array() ) {
        $definitions = $this->get_email_template_definitions();
        if ( ! isset( $definitions[ $key ] ) ) {
            return null;
        }
        $def = $definitions[ $key ];

        $subject = get_option( '_paired_email_tpl_' . $key . '_subject', '' );
        $subject = ( is_string( $subject ) && '' !== $subject ) ? $subject : $def['default_subject'];

        $body = get_option( '_paired_email_tpl_' . $key, '' );
        $body = ( is_string( $body ) && '' !== $body ) ? $body : $def['default_body'];

        $search  = array();
        $replace = array();
        foreach ( $vars as $var_key => $var_value ) {
            $search[]  = '{{' . $var_key . '}}';
            $replace[] = (string) $var_value;
        }

        $subject = str_replace( $search, $replace, $subject );
        $body    = str_replace( $search, $replace, $body );

        return array(
            'subject' => $subject,
            'body'    => $body,
            'html'    => $this->build_email_html( esc_html( $subject ), $this->text_to_html_paragraphs( $body ) ),
        );
    }

    /**
     * Convert plain-text template content into HTML paragraphs/line breaks so
     * blank-line-separated paragraphs and single line breaks survive in the
     * sent email instead of collapsing into one run of text — which is what
     * happens to \r\n/\n line breaks in a plain-text email once some mail
     * clients reflow it (RFC 3676 "format=flowed" handling).
     */
    private function text_to_html_paragraphs( $text ) {
        $text       = str_replace( "\r\n", "\n", (string) $text );
        $paragraphs = preg_split( "/\n{2,}/", trim( $text ) );

        $html = '';
        foreach ( $paragraphs as $paragraph ) {
            $paragraph = trim( $paragraph );
            if ( '' === $paragraph ) {
                continue;
            }
            $html .= '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#333;">'
                . nl2br( esc_html( $paragraph ) )
                . '</p>';
        }
        return $html;
    }

    /**
     * Admin: Get Email Templates.
     */
    public function admin_get_email_templates( WP_REST_Request $request ) {
        $definitions = $this->get_email_template_definitions();
        $templates   = array();

        foreach ( $definitions as $key => $def ) {
            $subject = get_option( '_paired_email_tpl_' . $key . '_subject', '' );
            $body    = get_option( '_paired_email_tpl_' . $key, '' );

            $templates[] = array(
                'key'             => $key,
                'label'           => $def['label'],
                'subject'         => is_string( $subject ) ? $subject : '',
                'body'            => is_string( $body ) ? $body : '',
                'default_subject' => $def['default_subject'],
                'default_body'    => $def['default_body'],
                'variables'       => $def['variables'],
            );
        }

        return new WP_REST_Response( array( 'success' => true, 'templates' => $templates ), 200 );
    }

    /**
     * Admin: Update an Email Template.
     */
    public function admin_update_email_template( WP_REST_Request $request ) {
        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) {
            return new WP_Error( 'invalid_body', 'Invalid request body.', array( 'status' => 400 ) );
        }

        $key     = isset( $body['key'] ) ? sanitize_text_field( $body['key'] ) : '';
        $subject = isset( $body['subject'] ) ? $body['subject'] : null;
        $tpl     = isset( $body['body'] ) ? $body['body'] : null;

        $definitions = $this->get_email_template_definitions();
        if ( ! isset( $definitions[ $key ] ) ) {
            return new WP_Error( 'invalid_key', 'Unknown email template key.', array( 'status' => 400 ) );
        }

        // Subject: empty string deletes (reverts to default), non-empty saves.
        if ( $subject !== null ) {
            $subject = sanitize_text_field( $subject );
            if ( $subject === '' ) {
                delete_option( '_paired_email_tpl_' . $key . '_subject' );
            } else {
                update_option( '_paired_email_tpl_' . $key . '_subject', $subject );
            }
        }

        // Body: empty string deletes (reverts to default), non-empty saves.
        if ( $tpl !== null ) {
            $tpl = wp_kses_post( $tpl );
            if ( $tpl === '' ) {
                delete_option( '_paired_email_tpl_' . $key );
            } else {
                update_option( '_paired_email_tpl_' . $key, $tpl );
            }
        }

        return new WP_REST_Response( array( 'success' => true, 'key' => $key ), 200 );
    }

    // ═══════════════════════════════════════════════════════════════
    //  TIER 3: NEWSLETTER MANAGEMENT & SENDER (SendGrid)
    // ═══════════════════════════════════════════════════════════════

    const NEWSLETTER_DB_VERSION = '2.0';
    const NEWSLETTER_SEND_BATCH_SIZE = 400;

    /** Creates (or upgrades) the newsletter campaigns, lists, and subscribers tables. */
    public function maybe_create_newsletter_tables() {
        if ( get_option( 'bpu_newsletter_db_version' ) === self::NEWSLETTER_DB_VERSION ) {
            return;
        }

        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $campaigns_table = $wpdb->prefix . 'bpu_newsletter_campaigns';
        $sql = "CREATE TABLE {$campaigns_table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            subject VARCHAR(255) NOT NULL DEFAULT '',
            body LONGTEXT NOT NULL,
            audience VARCHAR(30) NOT NULL DEFAULT 'all',
            status VARCHAR(20) NOT NULL DEFAULT 'draft',
            recipient_count INT UNSIGNED NOT NULL DEFAULT 0,
            sent_count INT UNSIGNED NOT NULL DEFAULT 0,
            failed_count INT UNSIGNED NOT NULL DEFAULT 0,
            send_offset INT UNSIGNED NOT NULL DEFAULT 0,
            created_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            sent_at DATETIME NULL,
            PRIMARY KEY  (id),
            KEY status (status)
        ) {$charset_collate};";

        $lists_table = $wpdb->prefix . 'bpu_newsletter_lists';
        $sql .= "CREATE TABLE {$lists_table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(190) NOT NULL DEFAULT '',
            description VARCHAR(500) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id)
        ) {$charset_collate};";

        $subscribers_table = $wpdb->prefix . 'bpu_newsletter_subscribers';
        $sql .= "CREATE TABLE {$subscribers_table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            email VARCHAR(190) NOT NULL,
            first_name VARCHAR(100) NOT NULL DEFAULT '',
            last_name VARCHAR(100) NOT NULL DEFAULT '',
            wp_user_id BIGINT UNSIGNED NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'subscribed',
            source VARCHAR(30) NOT NULL DEFAULT 'manual',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY email (email),
            KEY status (status)
        ) {$charset_collate};";

        $list_subscribers_table = $wpdb->prefix . 'bpu_newsletter_list_subscribers';
        $sql .= "CREATE TABLE {$list_subscribers_table} (
            list_id BIGINT UNSIGNED NOT NULL,
            subscriber_id BIGINT UNSIGNED NOT NULL,
            added_at DATETIME NOT NULL,
            PRIMARY KEY  (list_id, subscriber_id),
            KEY subscriber_id (subscriber_id)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        update_option( 'bpu_newsletter_db_version', self::NEWSLETTER_DB_VERSION );
    }

    /** Segment key => [label, roles[]] used for both counting and querying recipients. */
    private function get_newsletter_audience_segments() {
        return array(
            'all'       => array( 'label' => 'All Members (Free + Pro)', 'roles' => array( 'subscriber', 'bpu_pro' ) ),
            'free'      => array( 'label' => 'Free Members',             'roles' => array( 'subscriber' ) ),
            'pro'       => array( 'label' => 'Pro Members',              'roles' => array( 'bpu_pro' ) ),
            'mentors'   => array( 'label' => 'Mentors',                  'roles' => array( 'mentor' ) ),
            'employers' => array( 'label' => 'Employers',                'roles' => array( 'bpu_employer' ) ),
            'everyone'  => array( 'label' => 'Everyone',                 'roles' => array( 'subscriber', 'bpu_pro', 'mentor', 'bpu_employer' ) ),
        );
    }

    /** Shared WP_User_Query args for a newsletter segment — excludes anyone who has unsubscribed. */
    private function newsletter_audience_query_args( string $segment, int $number = -1, int $offset = 0 ): array {
        $segments = $this->get_newsletter_audience_segments();
        $roles    = isset( $segments[ $segment ] ) ? $segments[ $segment ]['roles'] : $segments['all']['roles'];

        return array(
            'role__in'   => $roles,
            'number'     => $number,
            'offset'     => $offset,
            'orderby'    => 'ID',
            'order'      => 'ASC',
            'meta_query' => array(
                'relation' => 'OR',
                array( 'key' => '_bpu_newsletter_unsubscribed', 'compare' => 'NOT EXISTS' ),
                array( 'key' => '_bpu_newsletter_unsubscribed', 'value' => '1', 'compare' => '!=' ),
            ),
        );
    }

    /** True when an audience key refers to a custom list ("list_<id>") rather than a fixed role segment. */
    private function is_newsletter_list_audience( string $audience ): bool {
        return 1 === preg_match( '/^list_(\d+)$/', $audience );
    }

    private function newsletter_list_id_from_audience( string $audience ): int {
        return preg_match( '/^list_(\d+)$/', $audience, $m ) ? intval( $m[1] ) : 0;
    }

    /** Recipient count for any audience — a fixed role segment or a custom list. */
    private function get_newsletter_recipient_count( string $audience ): int {
        if ( $this->is_newsletter_list_audience( $audience ) ) {
            global $wpdb;
            $list_id = $this->newsletter_list_id_from_audience( $audience );
            return intval( $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}bpu_newsletter_list_subscribers l
                 INNER JOIN {$wpdb->prefix}bpu_newsletter_subscribers s ON s.id = l.subscriber_id
                 WHERE l.list_id = %d AND s.status = 'subscribed'",
                $list_id
            ) ) );
        }

        $query = new WP_User_Query( array_merge(
            $this->newsletter_audience_query_args( $audience ),
            array( 'count_total' => true, 'fields' => 'ID', 'number' => 1 )
        ) );
        return intval( $query->get_total() );
    }

    /**
     * One batch of recipients for any audience type.
     *
     * @return array<int, array{email:string, name:string, user_id:int, subscriber_id:int}>
     */
    private function get_newsletter_recipients_batch( string $audience, int $limit, int $offset ): array {
        if ( $this->is_newsletter_list_audience( $audience ) ) {
            global $wpdb;
            $list_id = $this->newsletter_list_id_from_audience( $audience );
            $rows    = $wpdb->get_results( $wpdb->prepare(
                "SELECT s.* FROM {$wpdb->prefix}bpu_newsletter_list_subscribers l
                 INNER JOIN {$wpdb->prefix}bpu_newsletter_subscribers s ON s.id = l.subscriber_id
                 WHERE l.list_id = %d AND s.status = 'subscribed'
                 ORDER BY s.id ASC LIMIT %d OFFSET %d",
                $list_id, $limit, $offset
            ) );

            $recipients = array();
            foreach ( $rows as $r ) {
                $recipients[] = array(
                    'email'         => $r->email,
                    'name'          => trim( $r->first_name . ' ' . $r->last_name ) ?: $r->email,
                    'user_id'       => $r->wp_user_id ? intval( $r->wp_user_id ) : 0,
                    'subscriber_id' => intval( $r->id ),
                );
            }
            return $recipients;
        }

        $query      = new WP_User_Query( $this->newsletter_audience_query_args( $audience, $limit, $offset ) );
        $recipients = array();
        foreach ( $query->get_results() as $u ) {
            $recipients[] = array( 'email' => $u->user_email, 'name' => $u->display_name, 'user_id' => $u->ID, 'subscriber_id' => 0 );
        }
        return $recipients;
    }

    /**
     * Admin: GET /paired/admin/newsletter/audience-counts — recipient counts per segment
     * and per custom list, so the composer can show "this will reach N people" before sending.
     */
    public function admin_newsletter_audience_counts( WP_REST_Request $request ) {
        $segments = $this->get_newsletter_audience_segments();
        $counts   = array();

        foreach ( $segments as $key => $def ) {
            $counts[] = array( 'key' => $key, 'label' => $def['label'], 'count' => $this->get_newsletter_recipient_count( $key ) );
        }

        global $wpdb;
        $lists = $wpdb->get_results( "SELECT id, name FROM {$wpdb->prefix}bpu_newsletter_lists ORDER BY name ASC" );
        foreach ( $lists as $list ) {
            $audience_key = 'list_' . intval( $list->id );
            $counts[] = array( 'key' => $audience_key, 'label' => 'List: ' . $list->name, 'count' => $this->get_newsletter_recipient_count( $audience_key ) );
        }

        return new WP_REST_Response( array( 'success' => true, 'segments' => $counts ), 200 );
    }

    /** Admin: GET /paired/admin/newsletter/settings — SendGrid config (API key returned masked). */
    public function admin_get_newsletter_settings( WP_REST_Request $request ) {
        $api_key = get_option( '_bpu_sendgrid_api_key', '' );

        return new WP_REST_Response( array(
            'success'          => true,
            'has_api_key'      => '' !== $api_key,
            'api_key_preview'  => $api_key ? ( '••••••••' . substr( $api_key, -4 ) ) : '',
            'from_email'       => get_option( '_bpu_sendgrid_from_email', get_option( 'admin_email' ) ),
            'from_name'        => get_option( '_bpu_sendgrid_from_name', 'Black Professionals United' ),
        ), 200 );
    }

    /** Admin: POST /paired/admin/newsletter/settings — save SendGrid API key + sender identity. */
    public function admin_update_newsletter_settings( WP_REST_Request $request ) {
        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();

        if ( isset( $body['api_key'] ) && '' !== trim( (string) $body['api_key'] ) ) {
            update_option( '_bpu_sendgrid_api_key', sanitize_text_field( $body['api_key'] ) );
        }
        if ( isset( $body['from_email'] ) ) {
            $from_email = sanitize_email( $body['from_email'] );
            if ( '' !== $from_email && ! is_email( $from_email ) ) {
                return new WP_Error( 'bpu_invalid_email', __( 'Invalid sender email.', 'bpu' ), array( 'status' => 400 ) );
            }
            update_option( '_bpu_sendgrid_from_email', $from_email );
        }
        if ( isset( $body['from_name'] ) ) {
            update_option( '_bpu_sendgrid_from_name', sanitize_text_field( $body['from_name'] ) );
        }

        return $this->admin_get_newsletter_settings( $request );
    }

    /** Formats a campaign DB row for API responses. */
    private function format_newsletter_campaign( $row ) {
        $segments = $this->get_newsletter_audience_segments();
        $label    = $segments[ $row->audience ]['label'] ?? null;
        if ( null === $label && $this->is_newsletter_list_audience( $row->audience ) ) {
            global $wpdb;
            $list_id = $this->newsletter_list_id_from_audience( $row->audience );
            $name    = $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$wpdb->prefix}bpu_newsletter_lists WHERE id = %d", $list_id ) );
            $label   = $name ? 'List: ' . $name : null;
        }
        return array(
            'id'               => intval( $row->id ),
            'subject'          => $row->subject,
            'body'             => $row->body,
            'audience'         => $row->audience,
            'audience_label'   => $label ?? $row->audience,
            'status'           => $row->status,
            'recipient_count'  => intval( $row->recipient_count ),
            'sent_count'       => intval( $row->sent_count ),
            'failed_count'     => intval( $row->failed_count ),
            'created_at'       => $row->created_at,
            'updated_at'       => $row->updated_at,
            'sent_at'          => $row->sent_at,
        );
    }

    /** Admin: GET /paired/admin/newsletter/campaigns — paginated list, newest first. */
    public function admin_list_newsletter_campaigns( WP_REST_Request $request ) {
        global $wpdb;
        $table    = $wpdb->prefix . 'bpu_newsletter_campaigns';
        $page     = max( 1, intval( $request->get_param( 'page' ) ?: 1 ) );
        $per_page = max( 1, min( 50, intval( $request->get_param( 'per_page' ) ?: 20 ) ) );
        $offset   = ( $page - 1 ) * $per_page;

        $total = intval( $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) );
        $rows  = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d OFFSET %d",
            $per_page,
            $offset
        ) );

        return new WP_REST_Response( array(
            'success'   => true,
            'campaigns' => array_map( array( $this, 'format_newsletter_campaign' ), $rows ),
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $per_page,
        ), 200 );
    }

    /** Admin: GET /paired/admin/newsletter/campaigns/{id}. */
    public function admin_get_newsletter_campaign( WP_REST_Request $request ) {
        global $wpdb;
        $table = $wpdb->prefix . 'bpu_newsletter_campaigns';
        $row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", intval( $request->get_param( 'id' ) ) ) );

        if ( ! $row ) {
            return new WP_Error( 'bpu_not_found', __( 'Campaign not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        return new WP_REST_Response( array( 'success' => true, 'campaign' => $this->format_newsletter_campaign( $row ) ), 200 );
    }

    /** Validates & sanitizes the subject/body/audience fields shared by create + update. */
    private function sanitize_newsletter_campaign_input( array $body, bool $require_all ) {
        $out    = array();
        $errors = array();

        if ( isset( $body['subject'] ) || $require_all ) {
            $subject = sanitize_text_field( $body['subject'] ?? '' );
            if ( $require_all && '' === $subject ) {
                $errors[] = 'Subject is required.';
            }
            $out['subject'] = $subject;
        }

        if ( isset( $body['body'] ) || $require_all ) {
            $newsletter_body = wp_kses_post( $body['body'] ?? '' );
            if ( $require_all && '' === trim( $newsletter_body ) ) {
                $errors[] = 'Email body is required.';
            }
            $out['body'] = $newsletter_body;
        }

        if ( isset( $body['audience'] ) || $require_all ) {
            $audience = sanitize_key( $body['audience'] ?? 'all' );
            $known    = isset( $this->get_newsletter_audience_segments()[ $audience ] );
            if ( ! $known && $this->is_newsletter_list_audience( $audience ) ) {
                global $wpdb;
                $list_id = $this->newsletter_list_id_from_audience( $audience );
                $known   = (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}bpu_newsletter_lists WHERE id = %d", $list_id ) );
            }
            if ( ! $known ) {
                $errors[] = 'Unknown audience segment.';
            }
            $out['audience'] = $audience;
        }

        return array( $out, $errors );
    }

    /** Admin: POST /paired/admin/newsletter/campaigns — create a draft campaign. */
    public function admin_create_newsletter_campaign( WP_REST_Request $request ) {
        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();

        list( $fields, $errors ) = $this->sanitize_newsletter_campaign_input( $body, true );
        if ( ! empty( $errors ) ) {
            return new WP_Error( 'bpu_invalid_campaign', implode( ' ', $errors ), array( 'status' => 400 ) );
        }

        global $wpdb;
        $table = $wpdb->prefix . 'bpu_newsletter_campaigns';
        $now   = current_time( 'mysql' );

        $wpdb->insert( $table, array(
            'subject'    => $fields['subject'],
            'body'       => $fields['body'],
            'audience'   => $fields['audience'],
            'status'     => 'draft',
            'created_by' => get_current_user_id(),
            'created_at' => $now,
            'updated_at' => $now,
        ) );

        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $wpdb->insert_id ) );

        return new WP_REST_Response( array( 'success' => true, 'campaign' => $this->format_newsletter_campaign( $row ) ), 201 );
    }

    /** Admin: POST /paired/admin/newsletter/campaigns/{id} — update a draft (drafts only). */
    public function admin_update_newsletter_campaign( WP_REST_Request $request ) {
        global $wpdb;
        $table = $wpdb->prefix . 'bpu_newsletter_campaigns';
        $id    = intval( $request->get_param( 'id' ) );
        $row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );

        if ( ! $row ) {
            return new WP_Error( 'bpu_not_found', __( 'Campaign not found.', 'bpu' ), array( 'status' => 404 ) );
        }
        if ( 'draft' !== $row->status ) {
            return new WP_Error( 'bpu_not_editable', __( 'Only draft campaigns can be edited.', 'bpu' ), array( 'status' => 409 ) );
        }

        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();

        list( $fields, $errors ) = $this->sanitize_newsletter_campaign_input( $body, false );
        if ( ! empty( $errors ) ) {
            return new WP_Error( 'bpu_invalid_campaign', implode( ' ', $errors ), array( 'status' => 400 ) );
        }
        if ( empty( $fields ) ) {
            return new WP_REST_Response( array( 'success' => true, 'campaign' => $this->format_newsletter_campaign( $row ) ), 200 );
        }

        $fields['updated_at'] = current_time( 'mysql' );
        $wpdb->update( $table, $fields, array( 'id' => $id ) );

        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
        return new WP_REST_Response( array( 'success' => true, 'campaign' => $this->format_newsletter_campaign( $row ) ), 200 );
    }

    /** Admin: DELETE /paired/admin/newsletter/campaigns/{id} — drafts (or failed sends) only. */
    public function admin_delete_newsletter_campaign( WP_REST_Request $request ) {
        global $wpdb;
        $table = $wpdb->prefix . 'bpu_newsletter_campaigns';
        $id    = intval( $request->get_param( 'id' ) );
        $row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );

        if ( ! $row ) {
            return new WP_Error( 'bpu_not_found', __( 'Campaign not found.', 'bpu' ), array( 'status' => 404 ) );
        }
        if ( ! in_array( $row->status, array( 'draft', 'failed' ), true ) ) {
            return new WP_Error( 'bpu_not_deletable', __( 'Only draft or failed campaigns can be deleted.', 'bpu' ), array( 'status' => 409 ) );
        }

        $wpdb->delete( $table, array( 'id' => $id ) );
        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    /** Builds the signed one-click unsubscribe link for a given user. */
    private function newsletter_unsubscribe_link( int $user_id ): string {
        $secret = defined( 'BPU_JWT_SECRET' ) ? BPU_JWT_SECRET : AUTH_SALT;
        $token  = hash_hmac( 'sha256', 'newsletter-unsub-' . $user_id, $secret );
        return add_query_arg(
            array( 'uid' => $user_id, 'token' => $token ),
            rest_url( $this->namespace . '/newsletter/unsubscribe' )
        );
    }

    /** Builds the signed one-click unsubscribe link for a custom-list subscriber (not necessarily a WP user). */
    private function newsletter_subscriber_unsubscribe_link( int $subscriber_id ): string {
        $secret = defined( 'BPU_JWT_SECRET' ) ? BPU_JWT_SECRET : AUTH_SALT;
        $token  = hash_hmac( 'sha256', 'newsletter-unsub-sub-' . $subscriber_id, $secret );
        return add_query_arg(
            array( 'sid' => $subscriber_id, 'token' => $token ),
            rest_url( $this->namespace . '/newsletter/unsubscribe' )
        );
    }

    /**
     * Renders a campaign's stored body into the branded HTML shell, with a
     * mandatory unsubscribe footer appended (SendGrid substitutes the
     * {{name}} / {{unsubscribe_link}} tokens per-recipient via
     * personalizations[].substitutions — every campaign gets an unsubscribe
     * link regardless of whether the admin's body text mentions one).
     */
    private function render_newsletter_html( string $subject, string $body_with_tokens ): string {
        // The composer's rich-text editor stores sanitized HTML directly (wp_kses_post
        // on save), so unlike other plain-text email templates this is used as-is.
        $content = $body_with_tokens;
        $content .= '<p style="margin:24px 0 0;padding-top:16px;border-top:1px solid #eee;font-size:12px;color:#999;">'
            . 'You are receiving this because you are a member of Black Professionals United. '
            . '<a href="{{unsubscribe_link}}" style="color:#999;">Unsubscribe from newsletter emails</a>.'
            . '</p>';
        return $this->build_email_html( esc_html( $subject ), $content );
    }

    /**
     * Sends one SendGrid API request covering a batch of recipients, using
     * per-personalization substitutions so {{name}} / {{unsubscribe_link}}
     * resolve per-recipient without one HTTP call per person.
     *
     * @param array $recipients Array of [ 'email' => string, 'name' => string, 'user_id' => int ].
     * @return array{sent:int, failed:int, error:string}
     */
    private function send_newsletter_batch_via_sendgrid( string $api_key, string $from_email, string $from_name, string $subject, string $html_with_tokens, array $recipients ): array {
        if ( empty( $recipients ) ) {
            return array( 'sent' => 0, 'failed' => 0, 'error' => '' );
        }

        $personalizations = array();
        foreach ( $recipients as $r ) {
            $personalizations[] = array(
                'to'            => array( array( 'email' => $r['email'], 'name' => $r['name'] ) ),
                'substitutions' => array(
                    '{{name}}'              => $r['name'] ?: 'there',
                    '{{unsubscribe_link}}'  => ! empty( $r['subscriber_id'] )
                        ? $this->newsletter_subscriber_unsubscribe_link( intval( $r['subscriber_id'] ) )
                        : $this->newsletter_unsubscribe_link( intval( $r['user_id'] ) ),
                ),
            );
        }

        $payload = array(
            'personalizations' => $personalizations,
            'from'             => array( 'email' => $from_email, 'name' => $from_name ),
            'subject'          => $subject,
            'content'          => array(
                array( 'type' => 'text/html', 'value' => $html_with_tokens ),
            ),
        );

        $response = wp_remote_post( 'https://api.sendgrid.com/v3/mail/send', array(
            'timeout' => 30,
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ),
            'body'    => wp_json_encode( $payload ),
        ) );

        if ( is_wp_error( $response ) ) {
            return array( 'sent' => 0, 'failed' => count( $recipients ), 'error' => $response->get_error_message() );
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( $code >= 200 && $code < 300 ) {
            return array( 'sent' => count( $recipients ), 'failed' => 0, 'error' => '' );
        }

        return array(
            'sent'   => 0,
            'failed' => count( $recipients ),
            'error'  => 'SendGrid error ' . $code . ': ' . wp_remote_retrieve_body( $response ),
        );
    }

    /** Admin: POST /paired/admin/newsletter/campaigns/{id}/test — send a single preview email. */
    public function admin_send_newsletter_test( WP_REST_Request $request ) {
        global $wpdb;
        $table = $wpdb->prefix . 'bpu_newsletter_campaigns';
        $id    = intval( $request->get_param( 'id' ) );
        $row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );

        if ( ! $row ) {
            return new WP_Error( 'bpu_not_found', __( 'Campaign not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $api_key = get_option( '_bpu_sendgrid_api_key', '' );
        if ( '' === $api_key ) {
            return new WP_Error( 'bpu_no_sendgrid_key', __( 'Add a SendGrid API key in Newsletter Settings before sending.', 'bpu' ), array( 'status' => 400 ) );
        }

        $body      = $request->get_json_params();
        $to_email  = is_array( $body ) && ! empty( $body['email'] ) ? sanitize_email( $body['email'] ) : wp_get_current_user()->user_email;
        if ( ! is_email( $to_email ) ) {
            return new WP_Error( 'bpu_invalid_email', __( 'Invalid test recipient email.', 'bpu' ), array( 'status' => 400 ) );
        }

        $from_email = get_option( '_bpu_sendgrid_from_email', get_option( 'admin_email' ) );
        $from_name  = get_option( '_bpu_sendgrid_from_name', 'Black Professionals United' );
        $html       = $this->render_newsletter_html( $row->subject, $row->body );

        $result = $this->send_newsletter_batch_via_sendgrid(
            $api_key, $from_email, $from_name, '[TEST] ' . $row->subject, $html,
            array( array( 'email' => $to_email, 'name' => 'there', 'user_id' => get_current_user_id() ) )
        );

        if ( $result['sent'] < 1 ) {
            return new WP_Error( 'bpu_sendgrid_failed', $result['error'] ?: 'SendGrid failed to send the test email.', array( 'status' => 502 ) );
        }

        return new WP_REST_Response( array( 'success' => true, 'sent_to' => $to_email ), 200 );
    }

    /** Admin: POST /paired/admin/newsletter/campaigns/{id}/send — kicks off (async, batched) sending to the audience. */
    public function admin_send_newsletter_campaign( WP_REST_Request $request ) {
        global $wpdb;
        $table = $wpdb->prefix . 'bpu_newsletter_campaigns';
        $id    = intval( $request->get_param( 'id' ) );
        $row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );

        if ( ! $row ) {
            return new WP_Error( 'bpu_not_found', __( 'Campaign not found.', 'bpu' ), array( 'status' => 404 ) );
        }
        if ( ! in_array( $row->status, array( 'draft', 'failed' ), true ) ) {
            return new WP_Error( 'bpu_already_sent', __( 'This campaign has already been sent or is currently sending.', 'bpu' ), array( 'status' => 409 ) );
        }
        if ( '' === get_option( '_bpu_sendgrid_api_key', '' ) ) {
            return new WP_Error( 'bpu_no_sendgrid_key', __( 'Add a SendGrid API key in Newsletter Settings before sending.', 'bpu' ), array( 'status' => 400 ) );
        }

        $recipient_count = $this->get_newsletter_recipient_count( $row->audience );

        if ( $recipient_count < 1 ) {
            return new WP_Error( 'bpu_empty_audience', __( 'No recipients in this audience segment.', 'bpu' ), array( 'status' => 400 ) );
        }

        $wpdb->update( $table, array(
            'status'          => 'sending',
            'recipient_count' => $recipient_count,
            'sent_count'      => 0,
            'failed_count'    => 0,
            'send_offset'     => 0,
            'updated_at'      => current_time( 'mysql' ),
        ), array( 'id' => $id ) );

        // Fire the first batch immediately (in-request) so small campaigns finish
        // without waiting on WP-Cron's next trigger, then hand remaining batches to cron.
        $this->process_newsletter_campaign_send( $id );

        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
        return new WP_REST_Response( array( 'success' => true, 'campaign' => $this->format_newsletter_campaign( $row ) ), 200 );
    }

    /**
     * Cron worker (also invoked once synchronously on send) — sends one batch of
     * NEWSLETTER_SEND_BATCH_SIZE recipients and reschedules itself if more remain.
     */
    public function process_newsletter_campaign_send( $campaign_id ) {
        global $wpdb;
        $table = $wpdb->prefix . 'bpu_newsletter_campaigns';
        $id    = intval( $campaign_id );
        $row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );

        if ( ! $row || 'sending' !== $row->status ) {
            return;
        }

        $api_key = get_option( '_bpu_sendgrid_api_key', '' );
        if ( '' === $api_key ) {
            $wpdb->update( $table, array( 'status' => 'failed', 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $id ) );
            return;
        }

        $recipients = $this->get_newsletter_recipients_batch( $row->audience, self::NEWSLETTER_SEND_BATCH_SIZE, intval( $row->send_offset ) );

        if ( empty( $recipients ) ) {
            $wpdb->update( $table, array( 'status' => 'sent', 'sent_at' => current_time( 'mysql' ), 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $id ) );
            return;
        }

        $from_email = get_option( '_bpu_sendgrid_from_email', get_option( 'admin_email' ) );
        $from_name  = get_option( '_bpu_sendgrid_from_name', 'Black Professionals United' );
        $html       = $this->render_newsletter_html( $row->subject, $row->body );

        $result = $this->send_newsletter_batch_via_sendgrid( $api_key, $from_email, $from_name, $row->subject, $html, $recipients );

        $wpdb->update( $table, array(
            'sent_count'   => intval( $row->sent_count ) + $result['sent'],
            'failed_count' => intval( $row->failed_count ) + $result['failed'],
            'send_offset'  => intval( $row->send_offset ) + count( $recipients ),
            'updated_at'   => current_time( 'mysql' ),
        ), array( 'id' => $id ) );

        if ( count( $recipients ) === self::NEWSLETTER_SEND_BATCH_SIZE ) {
            // More recipients left — hand off to cron rather than looping in-request.
            wp_schedule_single_event( time() + 5, 'bpu_send_newsletter_campaign', array( $id ) );
        } else {
            $wpdb->update( $table, array( 'status' => 'sent', 'sent_at' => current_time( 'mysql' ), 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $id ) );
        }
    }

    /** Public: GET /newsletter/unsubscribe?uid=&token= (WP users) or ?sid=&token= (custom-list subscribers). */
    public function newsletter_unsubscribe( WP_REST_Request $request ) {
        $secret = defined( 'BPU_JWT_SECRET' ) ? BPU_JWT_SECRET : AUTH_SALT;
        $token  = (string) $request->get_param( 'token' );

        $subscriber_id = intval( $request->get_param( 'sid' ) );
        if ( $subscriber_id ) {
            $expected = hash_hmac( 'sha256', 'newsletter-unsub-sub-' . $subscriber_id, $secret );
            if ( ! $token || ! hash_equals( $expected, $token ) ) {
                wp_die( esc_html__( 'This unsubscribe link is invalid or has expired.', 'bpu' ), '', array( 'response' => 400 ) );
            }

            global $wpdb;
            $wpdb->update(
                $wpdb->prefix . 'bpu_newsletter_subscribers',
                array( 'status' => 'unsubscribed', 'updated_at' => current_time( 'mysql' ) ),
                array( 'id' => $subscriber_id )
            );

            wp_die(
                esc_html__( "You've been unsubscribed from this mailing list.", 'bpu' ),
                esc_html__( 'Unsubscribed', 'bpu' ),
                array( 'response' => 200 )
            );
        }

        $user_id  = intval( $request->get_param( 'uid' ) );
        $expected = hash_hmac( 'sha256', 'newsletter-unsub-' . $user_id, $secret );

        if ( ! $user_id || ! $token || ! hash_equals( $expected, $token ) ) {
            wp_die( esc_html__( 'This unsubscribe link is invalid or has expired.', 'bpu' ), '', array( 'response' => 400 ) );
        }

        update_user_meta( $user_id, '_bpu_newsletter_unsubscribed', '1' );

        wp_die(
            esc_html__( "You've been unsubscribed from BPU newsletter emails. You'll still receive account and transactional emails.", 'bpu' ),
            esc_html__( 'Unsubscribed', 'bpu' ),
            array( 'response' => 200 )
        );
    }

    /** Formats a custom list row for API responses, including live subscriber count. */
    private function format_newsletter_list( $row ) {
        global $wpdb;
        $count = intval( $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}bpu_newsletter_list_subscribers WHERE list_id = %d",
            $row->id
        ) ) );
        return array(
            'id'               => intval( $row->id ),
            'name'             => $row->name,
            'description'      => $row->description,
            'subscriber_count' => $count,
            'created_at'       => $row->created_at,
            'updated_at'       => $row->updated_at,
        );
    }

    /** Admin: GET /paired/admin/newsletter/lists */
    public function admin_list_newsletter_lists( WP_REST_Request $request ) {
        global $wpdb;
        $rows = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}bpu_newsletter_lists ORDER BY name ASC" );
        return new WP_REST_Response( array( 'success' => true, 'lists' => array_map( array( $this, 'format_newsletter_list' ), $rows ) ), 200 );
    }

    /** Admin: POST /paired/admin/newsletter/lists — create a custom list. */
    public function admin_create_newsletter_list( WP_REST_Request $request ) {
        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();
        $name = sanitize_text_field( $body['name'] ?? '' );
        if ( '' === $name ) {
            return new WP_Error( 'bpu_invalid_list', __( 'List name is required.', 'bpu' ), array( 'status' => 400 ) );
        }

        global $wpdb;
        $table = $wpdb->prefix . 'bpu_newsletter_lists';
        $now   = current_time( 'mysql' );
        $wpdb->insert( $table, array(
            'name'        => $name,
            'description' => sanitize_text_field( $body['description'] ?? '' ),
            'created_at'  => $now,
            'updated_at'  => $now,
        ) );
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $wpdb->insert_id ) );
        return new WP_REST_Response( array( 'success' => true, 'list' => $this->format_newsletter_list( $row ) ), 201 );
    }

    /** Admin: GET /paired/admin/newsletter/lists/{id} */
    public function admin_get_newsletter_list( WP_REST_Request $request ) {
        global $wpdb;
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}bpu_newsletter_lists WHERE id = %d", intval( $request->get_param( 'id' ) ) ) );
        if ( ! $row ) {
            return new WP_Error( 'bpu_not_found', __( 'List not found.', 'bpu' ), array( 'status' => 404 ) );
        }
        return new WP_REST_Response( array( 'success' => true, 'list' => $this->format_newsletter_list( $row ) ), 200 );
    }

    /** Admin: POST /paired/admin/newsletter/lists/{id} — rename/edit a list. */
    public function admin_update_newsletter_list( WP_REST_Request $request ) {
        global $wpdb;
        $table = $wpdb->prefix . 'bpu_newsletter_lists';
        $id    = intval( $request->get_param( 'id' ) );
        $row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
        if ( ! $row ) {
            return new WP_Error( 'bpu_not_found', __( 'List not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();
        $fields = array();
        if ( isset( $body['name'] ) ) {
            $name = sanitize_text_field( $body['name'] );
            if ( '' === $name ) {
                return new WP_Error( 'bpu_invalid_list', __( 'List name is required.', 'bpu' ), array( 'status' => 400 ) );
            }
            $fields['name'] = $name;
        }
        if ( isset( $body['description'] ) ) {
            $fields['description'] = sanitize_text_field( $body['description'] );
        }
        if ( ! empty( $fields ) ) {
            $fields['updated_at'] = current_time( 'mysql' );
            $wpdb->update( $table, $fields, array( 'id' => $id ) );
            $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
        }
        return new WP_REST_Response( array( 'success' => true, 'list' => $this->format_newsletter_list( $row ) ), 200 );
    }

    /** Admin: DELETE /paired/admin/newsletter/lists/{id} */
    public function admin_delete_newsletter_list( WP_REST_Request $request ) {
        global $wpdb;
        $id  = intval( $request->get_param( 'id' ) );
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}bpu_newsletter_lists WHERE id = %d", $id ) );
        if ( ! $row ) {
            return new WP_Error( 'bpu_not_found', __( 'List not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $wpdb->delete( $wpdb->prefix . 'bpu_newsletter_list_subscribers', array( 'list_id' => $id ) );
        $wpdb->delete( $wpdb->prefix . 'bpu_newsletter_lists', array( 'id' => $id ) );
        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    /** Formats a subscriber row for API responses. */
    private function format_newsletter_subscriber( $row ) {
        return array(
            'id'         => intval( $row->id ),
            'email'      => $row->email,
            'first_name' => $row->first_name,
            'last_name'  => $row->last_name,
            'name'       => trim( $row->first_name . ' ' . $row->last_name ),
            'wp_user_id' => $row->wp_user_id ? intval( $row->wp_user_id ) : null,
            'status'     => $row->status,
            'source'     => $row->source,
            'created_at' => $row->created_at,
        );
    }

    /** Finds-or-creates a subscriber row by email (updating name/source if provided). Returns the subscriber id. */
    private function upsert_newsletter_subscriber( string $email, string $first_name = '', string $last_name = '', string $source = 'manual', ?int $wp_user_id = null ): int {
        global $wpdb;
        $table    = $wpdb->prefix . 'bpu_newsletter_subscribers';
        $email    = sanitize_email( $email );
        $existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE email = %s", $email ) );
        $now      = current_time( 'mysql' );

        if ( $existing ) {
            $fields = array( 'updated_at' => $now );
            if ( '' !== $first_name ) $fields['first_name'] = $first_name;
            if ( '' !== $last_name ) $fields['last_name'] = $last_name;
            if ( $wp_user_id ) $fields['wp_user_id'] = $wp_user_id;
            $wpdb->update( $table, $fields, array( 'id' => $existing->id ) );
            return intval( $existing->id );
        }

        $wpdb->insert( $table, array(
            'email'      => $email,
            'first_name' => $first_name,
            'last_name'  => $last_name,
            'wp_user_id' => $wp_user_id,
            'status'     => 'subscribed',
            'source'     => $source,
            'created_at' => $now,
            'updated_at' => $now,
        ) );
        return intval( $wpdb->insert_id );
    }

    /** Admin: GET /paired/admin/newsletter/lists/{id}/subscribers — paginated. */
    public function admin_list_newsletter_list_subscribers( WP_REST_Request $request ) {
        global $wpdb;
        $list_id = intval( $request->get_param( 'id' ) );
        if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}bpu_newsletter_lists WHERE id = %d", $list_id ) ) ) {
            return new WP_Error( 'bpu_not_found', __( 'List not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $page     = max( 1, intval( $request->get_param( 'page' ) ?: 1 ) );
        $per_page = max( 1, min( 100, intval( $request->get_param( 'per_page' ) ?: 50 ) ) );
        $offset   = ( $page - 1 ) * $per_page;

        $total = intval( $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}bpu_newsletter_list_subscribers WHERE list_id = %d", $list_id
        ) ) );
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT s.* FROM {$wpdb->prefix}bpu_newsletter_subscribers s
             INNER JOIN {$wpdb->prefix}bpu_newsletter_list_subscribers l ON l.subscriber_id = s.id
             WHERE l.list_id = %d ORDER BY s.email ASC LIMIT %d OFFSET %d",
            $list_id, $per_page, $offset
        ) );

        return new WP_REST_Response( array(
            'success'     => true,
            'subscribers' => array_map( array( $this, 'format_newsletter_subscriber' ), $rows ),
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $per_page,
        ), 200 );
    }

    /** Admin: POST /paired/admin/newsletter/lists/{id}/subscribers — add one subscriber by email. */
    public function admin_add_newsletter_list_subscriber( WP_REST_Request $request ) {
        global $wpdb;
        $list_id = intval( $request->get_param( 'id' ) );
        if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}bpu_newsletter_lists WHERE id = %d", $list_id ) ) ) {
            return new WP_Error( 'bpu_not_found', __( 'List not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $body  = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();
        $email = sanitize_email( $body['email'] ?? '' );
        if ( ! is_email( $email ) ) {
            return new WP_Error( 'bpu_invalid_email', __( 'A valid email is required.', 'bpu' ), array( 'status' => 400 ) );
        }

        $subscriber_id = $this->upsert_newsletter_subscriber(
            $email,
            sanitize_text_field( $body['first_name'] ?? '' ),
            sanitize_text_field( $body['last_name'] ?? '' ),
            'manual'
        );

        $wpdb->query( $wpdb->prepare(
            "INSERT IGNORE INTO {$wpdb->prefix}bpu_newsletter_list_subscribers (list_id, subscriber_id, added_at) VALUES (%d, %d, %s)",
            $list_id, $subscriber_id, current_time( 'mysql' )
        ) );

        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}bpu_newsletter_subscribers WHERE id = %d", $subscriber_id ) );
        return new WP_REST_Response( array( 'success' => true, 'subscriber' => $this->format_newsletter_subscriber( $row ) ), 201 );
    }

    /** Admin: DELETE /paired/admin/newsletter/lists/{id}/subscribers/{sub_id} — removes from this list only. */
    public function admin_remove_newsletter_list_subscriber( WP_REST_Request $request ) {
        global $wpdb;
        $wpdb->delete( $wpdb->prefix . 'bpu_newsletter_list_subscribers', array(
            'list_id'       => intval( $request->get_param( 'id' ) ),
            'subscriber_id' => intval( $request->get_param( 'sub_id' ) ),
        ) );
        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    /**
     * Admin: POST /paired/admin/newsletter/lists/{id}/import-csv — bulk-adds subscribers from CSV text.
     * Expects { csv: "email,first_name,last_name\n..." }; a header row is auto-detected and skipped.
     */
    public function admin_import_newsletter_list_csv( WP_REST_Request $request ) {
        global $wpdb;
        $list_id = intval( $request->get_param( 'id' ) );
        if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}bpu_newsletter_lists WHERE id = %d", $list_id ) ) ) {
            return new WP_Error( 'bpu_not_found', __( 'List not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $body = $request->get_json_params();
        $csv  = is_array( $body ) ? (string) ( $body['csv'] ?? '' ) : '';
        if ( '' === trim( $csv ) ) {
            return new WP_Error( 'bpu_empty_csv', __( 'No CSV content provided.', 'bpu' ), array( 'status' => 400 ) );
        }

        $lines    = preg_split( "/\r\n|\r|\n/", trim( $csv ) );
        $imported = 0;
        $skipped  = 0;

        foreach ( $lines as $i => $line ) {
            if ( '' === trim( $line ) ) continue;
            $cols  = str_getcsv( $line );
            $email = sanitize_email( trim( $cols[0] ?? '' ) );

            if ( 0 === $i && ! is_email( $email ) ) {
                continue; // header row
            }
            if ( ! is_email( $email ) ) {
                $skipped++;
                continue;
            }

            $subscriber_id = $this->upsert_newsletter_subscriber(
                $email,
                sanitize_text_field( trim( $cols[1] ?? '' ) ),
                sanitize_text_field( trim( $cols[2] ?? '' ) ),
                'csv_import'
            );
            $wpdb->query( $wpdb->prepare(
                "INSERT IGNORE INTO {$wpdb->prefix}bpu_newsletter_list_subscribers (list_id, subscriber_id, added_at) VALUES (%d, %d, %s)",
                $list_id, $subscriber_id, current_time( 'mysql' )
            ) );
            $imported++;
        }

        return new WP_REST_Response( array( 'success' => true, 'imported' => $imported, 'skipped' => $skipped ), 200 );
    }

    /**
     * Admin: GET /paired/admin/newsletter/mailpoet/settings — external MailPoet DB config
     * (used when MailPoet lives in a separate WordPress install / database, e.g. a
     * "/mailer/" subdirectory site, rather than this plugin's own site). Password masked.
     */
    public function admin_get_mailpoet_db_settings( WP_REST_Request $request ) {
        $host = get_option( '_bpu_mailpoet_db_host', '' );
        return new WP_REST_Response( array(
            'success'      => true,
            'configured'   => '' !== $host,
            'db_host'      => $host,
            'db_name'      => get_option( '_bpu_mailpoet_db_name', '' ),
            'db_user'      => get_option( '_bpu_mailpoet_db_user', '' ),
            'has_password' => '' !== get_option( '_bpu_mailpoet_db_pass', '' ),
            'db_prefix'    => get_option( '_bpu_mailpoet_db_prefix', 'wp_' ),
        ), 200 );
    }

    /**
     * Admin: POST /paired/admin/newsletter/mailpoet/settings — save (or clear, by posting an
     * empty db_host) the external MailPoet database connection details.
     */
    public function admin_update_mailpoet_db_settings( WP_REST_Request $request ) {
        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();

        if ( isset( $body['db_host'] ) ) update_option( '_bpu_mailpoet_db_host', sanitize_text_field( $body['db_host'] ) );
        if ( isset( $body['db_name'] ) ) update_option( '_bpu_mailpoet_db_name', sanitize_text_field( $body['db_name'] ) );
        if ( isset( $body['db_user'] ) ) update_option( '_bpu_mailpoet_db_user', sanitize_text_field( $body['db_user'] ) );
        if ( isset( $body['db_password'] ) && '' !== trim( (string) $body['db_password'] ) ) {
            update_option( '_bpu_mailpoet_db_pass', (string) $body['db_password'] );
        }
        if ( isset( $body['db_prefix'] ) ) {
            $prefix = preg_replace( '/[^A-Za-z0-9_]/', '', (string) $body['db_prefix'] );
            update_option( '_bpu_mailpoet_db_prefix', '' !== $prefix ? $prefix : 'wp_' );
        }

        return $this->admin_get_mailpoet_db_settings( $request );
    }

    /**
     * Resolves the database to read MailPoet tables from: the external DB configured in
     * settings when present (connected directly via mysqli, bypassing wpdb's fatal-on-failure
     * bail() behaviour so a bad config degrades to a REST error instead of crashing the
     * request), otherwise this site's own $wpdb. Cached per-request.
     *
     * @return array{external:bool, mysqli:?mysqli, wpdb:?wpdb, prefix:string, error:string}
     */
    private function get_mailpoet_db(): array {
        static $resolved = null;
        if ( null !== $resolved ) {
            return $resolved;
        }

        $host   = trim( (string) get_option( '_bpu_mailpoet_db_host', '' ) );
        $name   = trim( (string) get_option( '_bpu_mailpoet_db_name', '' ) );
        $user   = trim( (string) get_option( '_bpu_mailpoet_db_user', '' ) );
        $pass   = (string) get_option( '_bpu_mailpoet_db_pass', '' );
        $prefix = get_option( '_bpu_mailpoet_db_prefix', 'wp_' ) ?: 'wp_';

        if ( '' === $host || '' === $name || '' === $user ) {
            global $wpdb;
            $resolved = array( 'external' => false, 'mysqli' => null, 'wpdb' => $wpdb, 'prefix' => $wpdb->prefix, 'error' => '' );
            return $resolved;
        }

        $port = 3306;
        if ( false !== strpos( $host, ':' ) ) {
            list( $host, $port_str ) = explode( ':', $host, 2 );
            $port = intval( $port_str ) ?: 3306;
        }

        $mysqli = @mysqli_connect( $host, $user, $pass, $name, $port );
        if ( ! $mysqli ) {
            $resolved = array(
                'external' => true, 'mysqli' => null, 'wpdb' => null, 'prefix' => $prefix,
                'error'    => 'Could not connect to the MailPoet database: ' . mysqli_connect_error(),
            );
            return $resolved;
        }

        $resolved = array( 'external' => true, 'mysqli' => $mysqli, 'wpdb' => null, 'prefix' => $prefix, 'error' => '' );
        return $resolved;
    }

    /** Escapes a value for interpolation into a MailPoet-DB query, whichever connection type is in use. */
    private function mp_esc( array $conn, string $value ): string {
        return $conn['external'] ? mysqli_real_escape_string( $conn['mysqli'], $value ) : esc_sql( $value );
    }

    /** Runs a query against the MailPoet DB and returns a single scalar value (or null). */
    private function mp_get_var( array $conn, string $sql ) {
        if ( $conn['external'] ) {
            $result = mysqli_query( $conn['mysqli'], $sql );
            if ( ! $result ) return null;
            $row = mysqli_fetch_row( $result );
            return $row ? $row[0] : null;
        }
        return $conn['wpdb']->get_var( $sql );
    }

    /** Runs a query against the MailPoet DB and returns all result rows as objects. */
    private function mp_get_results( array $conn, string $sql ): array {
        if ( $conn['external'] ) {
            $result = mysqli_query( $conn['mysqli'], $sql );
            if ( ! $result ) return array();
            $rows = array();
            while ( $row = mysqli_fetch_object( $result ) ) {
                $rows[] = $row;
            }
            return $rows;
        }
        return (array) $conn['wpdb']->get_results( $sql );
    }

    /** True if the given table exists on the MailPoet connection. */
    private function mp_table_exists( array $conn, string $table ): bool {
        return $this->mp_get_var( $conn, "SHOW TABLES LIKE '" . $this->mp_esc( $conn, $table ) . "'" ) === $table;
    }

    /** Admin: GET /paired/admin/newsletter/mailpoet/status — detects MailPoet's tables and reports counts. */
    public function admin_mailpoet_status( WP_REST_Request $request ) {
        $conn = $this->get_mailpoet_db();
        if ( $conn['error'] ) {
            return new WP_Error( 'bpu_mailpoet_db_error', $conn['error'], array( 'status' => 502 ) );
        }

        $prefix             = $conn['prefix'];
        $newsletters_table  = $prefix . 'mailpoet_newsletters';
        $segments_table     = $prefix . 'mailpoet_segments';
        $subscribers_table  = $prefix . 'mailpoet_subscribers';

        // Which physical database/host this connection actually landed on — printed in the
        // UI so a "same numbers as before" report can be told apart from "genuinely still 0".
        $resolved_database = (string) $this->mp_get_var( $conn, 'SELECT DATABASE()' );
        $resolved_host     = (string) $this->mp_get_var( $conn, "SELECT @@hostname" );

        if ( ! $this->mp_table_exists( $conn, $newsletters_table ) ) {
            return new WP_REST_Response( array(
                'success'            => true,
                'available'          => false,
                'using_external_db'  => $conn['external'],
                'resolved_database'  => $resolved_database,
                'resolved_host'      => $resolved_host,
            ), 200 );
        }

        $newsletter_count = intval( $this->mp_get_var( $conn, "SELECT COUNT(*) FROM {$newsletters_table} WHERE type = 'standard' AND deleted_at IS NULL" ) );
        $segment_count    = $this->mp_table_exists( $conn, $segments_table )
            ? intval( $this->mp_get_var( $conn, "SELECT COUNT(*) FROM {$segments_table} WHERE deleted_at IS NULL" ) )
            : 0;
        $subscriber_count = $this->mp_table_exists( $conn, $subscribers_table )
            ? intval( $this->mp_get_var( $conn, "SELECT COUNT(*) FROM {$subscribers_table} WHERE deleted_at IS NULL" ) )
            : 0;

        // Diagnostic: an unfiltered breakdown of the newsletters table, so a "0 found" can be
        // told apart from "found some, but none match type=standard/deleted_at IS NULL".
        $newsletter_total     = intval( $this->mp_get_var( $conn, "SELECT COUNT(*) FROM {$newsletters_table}" ) );
        $newsletter_breakdown = array();
        if ( $newsletter_total > 0 && 0 === $newsletter_count ) {
            $breakdown_rows = $this->mp_get_results( $conn, "
                SELECT type, (deleted_at IS NULL) AS not_deleted, COUNT(*) AS cnt
                FROM {$newsletters_table}
                GROUP BY type, not_deleted
                ORDER BY cnt DESC
            " );
            foreach ( $breakdown_rows as $row ) {
                $newsletter_breakdown[] = array(
                    'type'        => $row->type,
                    'not_deleted' => (bool) intval( $row->not_deleted ),
                    'count'       => intval( $row->cnt ),
                );
            }
        }

        return new WP_REST_Response( array(
            'success'              => true,
            'available'            => true,
            'using_external_db'    => $conn['external'],
            'resolved_database'    => $resolved_database,
            'resolved_host'        => $resolved_host,
            'newsletter_count'     => $newsletter_count,
            'newsletter_total'     => $newsletter_total,
            'newsletter_breakdown' => $newsletter_breakdown,
            'segment_count'        => $segment_count,
            'subscriber_count'     => $subscriber_count,
        ), 200 );
    }

    /**
     * Best-effort text extraction from a MailPoet newsletter's block-JSON body, turned
     * into simple HTML paragraphs. MailPoet doesn't persist a single canonical rendered
     * HTML string for a newsletter, so this recreates readable content for the admin to
     * refine in the rich-text editor rather than attempting pixel-perfect layout recovery.
     */
    private function mailpoet_body_json_to_html( string $body_json ): string {
        $data = json_decode( $body_json, true );
        if ( ! is_array( $data ) ) {
            return $this->text_to_html_paragraphs( $body_json );
        }

        $texts = array();
        $walk  = function ( $node ) use ( &$walk, &$texts ) {
            if ( ! is_array( $node ) ) return;
            if ( isset( $node['type'] ) && 'text' === $node['type'] && ! empty( $node['text'] ) ) {
                $texts[] = wp_kses_post( $node['text'] );
            }
            foreach ( $node as $value ) {
                if ( is_array( $value ) ) $walk( $value );
            }
        };
        $walk( $data );

        if ( empty( $texts ) ) {
            return '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#333;">(No importable content found for this newsletter — MailPoet\'s block layout isn\'t fully supported by this import. Please edit this draft.)</p>';
        }

        $html = '';
        foreach ( $texts as $text ) {
            $html .= '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#333;">' . $text . '</p>';
        }
        return $html;
    }

    /** Admin: POST /paired/admin/newsletter/mailpoet/import-campaigns — imports MailPoet newsletters as drafts. */
    public function admin_mailpoet_import_campaigns( WP_REST_Request $request ) {
        $conn = $this->get_mailpoet_db();
        if ( $conn['error'] ) {
            return new WP_Error( 'bpu_mailpoet_db_error', $conn['error'], array( 'status' => 502 ) );
        }

        $prefix            = $conn['prefix'];
        $newsletters_table = $prefix . 'mailpoet_newsletters';
        if ( ! $this->mp_table_exists( $conn, $newsletters_table ) ) {
            return new WP_Error( 'bpu_mailpoet_unavailable', __( 'MailPoet tables were not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $body            = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();
        $ids             = ! empty( $body['ids'] ) ? array_map( 'intval', (array) $body['ids'] ) : array();
        $types           = ! empty( $body['types'] ) ? array_map( 'sanitize_key', (array) $body['types'] ) : array( 'standard' );
        $include_deleted = ! empty( $body['include_deleted'] );

        $type_list = implode( ',', array_map( function ( $t ) use ( $conn ) {
            return "'" . $this->mp_esc( $conn, $t ) . "'";
        }, $types ) );

        $sql = "SELECT id, subject, body FROM {$newsletters_table} WHERE type IN ({$type_list})";
        if ( ! $include_deleted ) {
            $sql .= ' AND deleted_at IS NULL';
        }
        if ( ! empty( $ids ) ) {
            $sql .= ' AND id IN (' . implode( ',', array_map( 'intval', $ids ) ) . ')';
        }
        $rows = $this->mp_get_results( $conn, $sql );

        global $wpdb;
        $table    = $wpdb->prefix . 'bpu_newsletter_campaigns';
        $now      = current_time( 'mysql' );
        $imported = array();

        foreach ( $rows as $row ) {
            $html_body = $this->mailpoet_body_json_to_html( (string) $row->body );
            $wpdb->insert( $table, array(
                'subject'    => sanitize_text_field( $row->subject ?: '(Imported from MailPoet)' ),
                'body'       => wp_kses_post( $html_body ),
                'audience'   => 'all',
                'status'     => 'draft',
                'created_by' => get_current_user_id(),
                'created_at' => $now,
                'updated_at' => $now,
            ) );
            $imported[] = $wpdb->insert_id;
        }

        return new WP_REST_Response( array( 'success' => true, 'imported_count' => count( $imported ), 'campaign_ids' => $imported ), 200 );
    }

    /**
     * Admin: POST /paired/admin/newsletter/mailpoet/import-lists — imports MailPoet segments
     * (as custom lists) and their subscribed members, matching existing subscribers by email.
     */
    public function admin_mailpoet_import_lists( WP_REST_Request $request ) {
        $conn = $this->get_mailpoet_db();
        if ( $conn['error'] ) {
            return new WP_Error( 'bpu_mailpoet_db_error', $conn['error'], array( 'status' => 502 ) );
        }

        $prefix             = $conn['prefix'];
        $segments_table     = $prefix . 'mailpoet_segments';
        $subscribers_table  = $prefix . 'mailpoet_subscribers';
        $link_table_mp      = $prefix . 'mailpoet_subscriber_segment';

        if ( ! $this->mp_table_exists( $conn, $segments_table ) ) {
            return new WP_Error( 'bpu_mailpoet_unavailable', __( 'MailPoet tables were not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $body = $request->get_json_params();
        $ids  = is_array( $body ) && ! empty( $body['ids'] ) ? array_map( 'intval', (array) $body['ids'] ) : array();

        $sql = "SELECT id, name FROM {$segments_table} WHERE deleted_at IS NULL AND type = 'default'";
        if ( ! empty( $ids ) ) {
            $sql .= ' AND id IN (' . implode( ',', array_map( 'intval', $ids ) ) . ')';
        }
        $mp_segments = $this->mp_get_results( $conn, $sql );

        global $wpdb;
        $lists_table = $wpdb->prefix . 'bpu_newsletter_lists';
        $link_table  = $wpdb->prefix . 'bpu_newsletter_list_subscribers';
        $now         = current_time( 'mysql' );
        $summary     = array();

        foreach ( $mp_segments as $seg ) {
            $existing_list_id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$lists_table} WHERE name = %s", $seg->name ) );
            if ( $existing_list_id ) {
                $list_id = intval( $existing_list_id );
            } else {
                $wpdb->insert( $lists_table, array(
                    'name'        => sanitize_text_field( $seg->name ),
                    'description' => 'Imported from MailPoet',
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ) );
                $list_id = intval( $wpdb->insert_id );
            }

            $seg_id         = intval( $seg->id );
            $mp_subscribers = $this->mp_get_results( $conn, "
                SELECT s.email, s.first_name, s.last_name FROM {$subscribers_table} s
                INNER JOIN {$link_table_mp} ls ON ls.subscriber_id = s.id
                WHERE ls.segment_id = {$seg_id} AND s.status = 'subscribed' AND s.deleted_at IS NULL
            " );

            $count = 0;
            foreach ( $mp_subscribers as $mp_sub ) {
                if ( ! is_email( $mp_sub->email ) ) continue;
                $subscriber_id = $this->upsert_newsletter_subscriber(
                    $mp_sub->email, (string) $mp_sub->first_name, (string) $mp_sub->last_name, 'mailpoet_import'
                );
                $wpdb->query( $wpdb->prepare(
                    "INSERT IGNORE INTO {$link_table} (list_id, subscriber_id, added_at) VALUES (%d, %d, %s)",
                    $list_id, $subscriber_id, $now
                ) );
                $count++;
            }

            $summary[] = array( 'list_id' => $list_id, 'name' => $seg->name, 'subscribers_imported' => $count );
        }

        return new WP_REST_Response( array( 'success' => true, 'lists' => $summary ), 200 );
    }

    // ═══════════════════════════════════════════════════════════════
    //  TIER 3: CATEGORY / SKILL MANAGEMENT
    // ═══════════════════════════════════════════════════════════════

    /**
     * Return the hardcoded default skills array.
     */
    private function get_default_skills() {
        return array(
            'Engineering & Technology' => array(
                'Front-end Development', 'Back-end Development', 'Full Stack Development',
                'Mobile Development (iOS)', 'Mobile Development (Android)', 'DevOps',
                'Cloud Engineering (AWS)', 'Cloud Engineering (Azure)', 'Cloud Engineering (GCP)',
                'Site Reliability Engineering', 'QA & Testing', 'Data Engineering',
                'AI & Machine Learning', 'Cybersecurity', 'Blockchain', 'Embedded Systems',
                'Systems Architecture', 'Database Administration', 'API Development', 'Technical Leadership',
            ),
            'Product & Project Management' => array(
                'Product Management', 'Product Strategy', 'Product Analytics',
                'Program Management', 'Project Management', 'Agile & Scrum',
                'Product Operations', 'Technical Product Management',
            ),
            'Design & Creative' => array(
                'UX Design', 'UI Design', 'Graphic Design', 'Motion Design', 'Brand Design',
                'Industrial Design', 'Design Systems', 'Design Ops', 'UX Research',
                'Interaction Design', 'Service Design', '3D Design', 'Game Design', 'XR/VR Design',
            ),
            'Marketing & Communications' => array(
                'Digital Marketing', 'Content Marketing', 'Social Media Marketing',
                'Brand Strategy', 'Growth Marketing', 'SEO & SEM', 'Email Marketing',
                'PR & Communications', 'Event Marketing', 'Influencer Marketing',
                'Marketing Analytics', 'Community Management', 'Product Marketing', 'Performance Marketing',
            ),
            'Data & Analytics' => array(
                'Data Analysis', 'Data Science', 'Machine Learning', 'Business Intelligence',
                'Statistical Modelling', 'Data Visualisation', 'Natural Language Processing',
                'Computer Vision', 'Big Data', 'A/B Testing & Experimentation',
            ),
            'Finance & Banking' => array(
                'Investment Banking', 'Corporate Finance', 'Financial Planning & Analysis',
                'Accounting', 'Risk Management', 'Compliance & Regulation', 'Wealth Management',
                'Fintech', 'Audit', 'Tax', 'Treasury', 'Private Equity', 'Venture Capital',
                'Insurance', 'Actuarial Science',
            ),
            'Legal' => array(
                'Corporate Law', 'Employment Law', 'Intellectual Property', 'Contract Law',
                'Regulatory Compliance', 'Commercial Law', 'Immigration Law', 'Family Law',
                'Criminal Law', 'Legal Operations',
            ),
            'Healthcare & Life Sciences' => array(
                'Clinical Medicine', 'Nursing', 'Public Health', 'Health Tech',
                'Pharmaceutical', 'Biotech', 'Mental Health', 'Health Policy',
                'Clinical Research', 'Health Informatics',
            ),
            'Education & Training' => array(
                'Teaching', 'Curriculum Development', 'EdTech', 'Corporate Training',
                'Academic Research', 'Higher Education', 'STEM Education',
                'Coaching & Mentoring', 'Special Education', 'Learning Design',
            ),
            'Human Resources' => array(
                'Talent Acquisition', 'HR Business Partnering', 'Learning & Development',
                'Compensation & Benefits', 'Employee Relations', 'DEI Strategy',
                'People Analytics', 'Organisational Development', 'HR Tech', 'Employer Branding',
            ),
            'Sales & Business Development' => array(
                'Enterprise Sales', 'B2B Sales', 'Account Management', 'Business Development',
                'Sales Operations', 'Customer Success', 'Partnership Management',
                'Revenue Operations', 'Sales Engineering',
            ),
            'Operations & Strategy' => array(
                'Management Consulting', 'Business Strategy', 'Operations Management',
                'Supply Chain', 'Procurement', 'Change Management', 'Process Improvement',
                'Lean & Six Sigma', 'Logistics',
            ),
            'Media & Entertainment' => array(
                'Journalism', 'Broadcasting', 'Film Production', 'Music Industry',
                'Publishing', 'Podcasting', 'Photography', 'Content Creation',
                'Streaming & Digital Media',
            ),
            'Property & Construction' => array(
                'Property Development', 'Architecture', 'Surveying', 'Construction Management',
                'Urban Planning', 'Estate Management', 'Facilities Management',
            ),
            'Entrepreneurship' => array(
                'Startup Founding', 'Fundraising', 'Business Planning', 'Bootstrapping',
                'Social Enterprise', 'Franchise', 'E-commerce', 'Scaling & Growth',
            ),
            'Public Sector & Policy' => array(
                'Civil Service', 'Policy Analysis', 'Local Government',
                'International Development', 'Charity & Non-profit', 'Public Affairs',
                'Community Development',
            ),
        );
    }

    /**
     * Admin: Get Skills (custom or default).
     */
    public function admin_get_skills( WP_REST_Request $request ) {
        $custom = get_option( '_paired_custom_skills' );
        $is_custom = ! empty( $custom ) && is_array( $custom );

        return new WP_REST_Response( array(
            'success'   => true,
            'is_custom' => $is_custom,
            'skills'    => $is_custom ? $custom : $this->get_default_skills(),
        ), 200 );
    }

    /**
     * Admin: Update Skills (replace entire structure).
     */
    public function admin_update_skills( WP_REST_Request $request ) {
        $body = $request->get_json_params();
        if ( ! is_array( $body ) || ! isset( $body['skills'] ) || ! is_array( $body['skills'] ) ) {
            return new WP_Error( 'invalid_body', 'Request must include a skills object.', array( 'status' => 400 ) );
        }

        // Sanitize: each category key is a string, each skill is a string.
        $sanitized = array();
        foreach ( $body['skills'] as $category => $skill_list ) {
            $cat_name = sanitize_text_field( $category );
            if ( empty( $cat_name ) || ! is_array( $skill_list ) ) continue;

            $sanitized[ $cat_name ] = array();
            foreach ( $skill_list as $skill ) {
                $s = sanitize_text_field( $skill );
                if ( $s !== '' ) {
                    $sanitized[ $cat_name ][] = $s;
                }
            }
        }

        if ( empty( $sanitized ) ) {
            return new WP_Error( 'empty_skills', 'Skills structure cannot be empty.', array( 'status' => 400 ) );
        }

        update_option( '_paired_custom_skills', $sanitized );

        return new WP_REST_Response( array(
            'success'   => true,
            'is_custom' => true,
            'skills'    => $sanitized,
        ), 200 );
    }

    /**
     * Admin: Reset Skills to hardcoded defaults.
     */
    public function admin_reset_skills( WP_REST_Request $request ) {
        delete_option( '_paired_custom_skills' );

        return new WP_REST_Response( array(
            'success'   => true,
            'is_custom' => false,
            'skills'    => $this->get_default_skills(),
        ), 200 );
    }

    // ═══════════════════════════════════════════════════════════════
    //  TIER 3: REFERRAL SETTINGS
    // ═══════════════════════════════════════════════════════════════

    /**
     * Admin: Get Referral Settings.
     */
    public function admin_get_referral_settings( WP_REST_Request $request ) {
        return new WP_REST_Response( array(
            'success'  => true,
            'settings' => array(
                'points_per_referral'    => (int) get_option( '_paired_referral_points_per_referral', 10 ),
                'referral_bonus_type'    => get_option( '_paired_referral_bonus_type', 'points' ),
                'referral_bonus_value'   => (int) get_option( '_paired_referral_bonus_value', 10 ),
                'referral_enabled'       => get_option( '_paired_referral_enabled', '1' ),
                'max_referrals_per_user' => (int) get_option( '_paired_referral_max_per_user', 0 ),
            ),
        ), 200 );
    }

    /**
     * Admin: Update Referral Settings.
     */
    public function admin_update_referral_settings( WP_REST_Request $request ) {
        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();

        $allowed = array(
            'points_per_referral'    => '_paired_referral_points_per_referral',
            'referral_bonus_type'    => '_paired_referral_bonus_type',
            'referral_bonus_value'   => '_paired_referral_bonus_value',
            'referral_enabled'       => '_paired_referral_enabled',
            'max_referrals_per_user' => '_paired_referral_max_per_user',
        );

        foreach ( $allowed as $field => $option_key ) {
            if ( ! isset( $body[ $field ] ) ) continue;

            $value = $body[ $field ];

            if ( $field === 'points_per_referral' ) {
                $value = max( 0, (int) $value );
            } elseif ( $field === 'referral_bonus_type' ) {
                $value = in_array( $value, array( 'points', 'discount' ), true ) ? $value : 'points';
            } elseif ( $field === 'referral_bonus_value' ) {
                $value = max( 0, (int) $value );
            } elseif ( $field === 'referral_enabled' ) {
                $value = in_array( $value, array( '1', '0', 1, 0, true, false ), true ) ? ( $value ? '1' : '0' ) : '1';
            } elseif ( $field === 'max_referrals_per_user' ) {
                $value = max( 0, (int) $value );
            }

            update_option( $option_key, $value );
        }

        return new WP_REST_Response( array(
            'success'  => true,
            'settings' => array(
                'points_per_referral'    => (int) get_option( '_paired_referral_points_per_referral', 10 ),
                'referral_bonus_type'    => get_option( '_paired_referral_bonus_type', 'points' ),
                'referral_bonus_value'   => (int) get_option( '_paired_referral_bonus_value', 10 ),
                'referral_enabled'       => get_option( '_paired_referral_enabled', '1' ),
                'max_referrals_per_user' => (int) get_option( '_paired_referral_max_per_user', 0 ),
            ),
        ), 200 );
    }

    // ═══════════════════════════════════════════════════════════════
    //  PHASE 3: MEETING SETTINGS & CALENDAR SYNC
    // ═══════════════════════════════════════════════════════════════

    public function get_meeting_settings( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        return new WP_REST_Response( array(
            'success'          => true,
            'meeting_provider' => get_user_meta( $user_id, '_paired_meeting_provider', true ) ?: 'custom',
            'custom_url'       => get_user_meta( $user_id, '_paired_meeting_custom_url', true ) ?: '',
            'calendar_sync'    => (bool) get_user_meta( $user_id, '_paired_calendar_sync_enabled', true ),
            'timezone'         => get_user_meta( $user_id, '_paired_timezone', true ) ?: 'Europe/London',
        ), 200 );
    }

    public function update_meeting_settings( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $provider   = sanitize_text_field( $request->get_param( 'meeting_provider' ) );
        $custom_url = esc_url_raw( $request->get_param( 'custom_url' ) );
        $timezone   = sanitize_text_field( $request->get_param( 'timezone' ) );

        $valid_providers = array( 'google_meet', 'zoom', 'teams', 'custom' );
        if ( $provider && in_array( $provider, $valid_providers, true ) ) {
            update_user_meta( $user_id, '_paired_meeting_provider', $provider );
        }
        if ( $custom_url !== null ) {
            update_user_meta( $user_id, '_paired_meeting_custom_url', $custom_url );
        }
        if ( $timezone ) {
            try {
                new DateTimeZone( $timezone );
                update_user_meta( $user_id, '_paired_timezone', $timezone );
            } catch ( Exception $e ) {
                // Invalid timezone, ignore
            }
        }

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    public function toggle_calendar_sync( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $enabled = (bool) $request->get_param( 'enabled' );
        update_user_meta( $user_id, '_paired_calendar_sync_enabled', $enabled ? 1 : 0 );

        return new WP_REST_Response( array(
            'success'       => true,
            'calendar_sync' => $enabled,
        ), 200 );
    }

    private function get_google_access_token() {
        $creds_json = get_option( '_paired_google_service_account', '' );
        if ( empty( $creds_json ) ) return null;

        $creds = json_decode( $creds_json, true );
        if ( ! $creds || empty( $creds['client_email'] ) || empty( $creds['private_key'] ) ) return null;

        $now   = time();
        $header  = base64_encode( json_encode( array( 'alg' => 'RS256', 'typ' => 'JWT' ) ) );
        $claims  = base64_encode( json_encode( array(
            'iss'   => $creds['client_email'],
            'scope' => 'https://www.googleapis.com/auth/calendar',
            'aud'   => 'https://oauth2.googleapis.com/token',
            'iat'   => $now,
            'exp'   => $now + 3600,
        ) ) );

        $unsigned = $header . '.' . $claims;
        $signature = '';
        $key = openssl_pkey_get_private( $creds['private_key'] );
        if ( ! $key ) return null;
        openssl_sign( $unsigned, $signature, $key, 'sha256WithRSAEncryption' );

        $jwt = $unsigned . '.' . base64_encode( $signature );

        $token_response = wp_remote_post( 'https://oauth2.googleapis.com/token', array(
            'body' => array(
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ),
            'timeout' => 15,
        ) );

        if ( is_wp_error( $token_response ) ) return null;

        $token_data = json_decode( wp_remote_retrieve_body( $token_response ), true );
        return $token_data['access_token'] ?? null;
    }

    private function create_google_calendar_event( $booking_id ) {
        $access_token = $this->get_google_access_token();
        if ( ! $access_token ) return null;

        $mentor_id  = (int) get_post_meta( $booking_id, '_bpu_booking_mentor_id', true );
        $mentee_id  = (int) get_post_meta( $booking_id, '_bpu_booking_mentee_id', true );
        $date       = get_post_meta( $booking_id, '_bpu_booking_date', true );
        $time_slot  = get_post_meta( $booking_id, '_bpu_booking_time_slot', true );
        $session_id = (int) get_post_meta( $booking_id, '_bpu_booking_session_id', true );
        $notes      = get_post_meta( $booking_id, '_bpu_booking_notes', true );

        $mentor = get_userdata( $mentor_id );
        $mentee = get_userdata( $mentee_id );
        $session_name = $session_id ? get_post_meta( $session_id, '_session_name', true ) : 'Mentorship Session';
        $duration     = $session_id ? (int) get_post_meta( $session_id, '_session_duration', true ) : 60;
        $timezone     = get_user_meta( $mentor_id, '_paired_timezone', true ) ?: 'Europe/London';

        $times = explode( '-', $time_slot );
        $start_time = trim( $times[0] ?? '09:00' );
        $start_dt   = $date . 'T' . $start_time . ':00';
        $end_dt_obj = new DateTime( $start_dt, new DateTimeZone( $timezone ) );
        $end_dt_obj->modify( '+' . $duration . ' minutes' );
        $end_dt = $end_dt_obj->format( 'Y-m-d\TH:i:s' );

        $event = array(
            'summary'     => 'PAIRED: ' . $session_name . ' — ' . ( $mentor ? $mentor->display_name : '' ) . ' & ' . ( $mentee ? $mentee->display_name : '' ),
            'description' => ( $notes ? 'Mentee notes: ' . $notes : '' ),
            'start'       => array( 'dateTime' => $start_dt, 'timeZone' => $timezone ),
            'end'         => array( 'dateTime' => $end_dt, 'timeZone' => $timezone ),
            'attendees'   => array_filter( array(
                $mentor ? array( 'email' => $mentor->user_email ) : null,
                $mentee ? array( 'email' => $mentee->user_email ) : null,
            ) ),
            'conferenceData' => array(
                'createRequest' => array(
                    'requestId'             => 'paired-' . $booking_id . '-' . time(),
                    'conferenceSolutionKey' => array( 'type' => 'hangoutsMeet' ),
                ),
            ),
        );

        $response = wp_remote_post(
            'https://www.googleapis.com/calendar/v3/calendars/primary/events?conferenceDataVersion=1&sendUpdates=all',
            array(
                'headers' => array(
                    'Authorization' => 'Bearer ' . $access_token,
                    'Content-Type'  => 'application/json',
                ),
                'body'    => wp_json_encode( $event ),
                'timeout' => 30,
            )
        );

        if ( is_wp_error( $response ) ) return null;

        $result = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( empty( $result['id'] ) ) return null;

        $meet_link = $result['conferenceData']['entryPoints'][0]['uri'] ?? '';

        update_post_meta( $booking_id, '_bpu_booking_calendar_event_id', $result['id'] );
        if ( $meet_link ) {
            update_post_meta( $booking_id, '_bpu_booking_meet_link', $meet_link );
        }

        return $meet_link;
    }

    private function delete_google_calendar_event( $booking_id ) {
        $event_id = get_post_meta( $booking_id, '_bpu_booking_calendar_event_id', true );
        if ( ! $event_id ) return;

        $access_token = $this->get_google_access_token();
        if ( ! $access_token ) return;

        wp_remote_request(
            'https://www.googleapis.com/calendar/v3/calendars/primary/events/' . urlencode( $event_id ) . '?sendUpdates=all',
            array(
                'method'  => 'DELETE',
                'headers' => array( 'Authorization' => 'Bearer ' . $access_token ),
                'timeout' => 15,
            )
        );

        delete_post_meta( $booking_id, '_bpu_booking_calendar_event_id' );
        delete_post_meta( $booking_id, '_bpu_booking_meet_link' );
    }

    private function create_zoom_meeting( $booking_id ) {
        $account_id    = get_option( '_paired_zoom_account_id', '' );
        $client_id     = get_option( '_paired_zoom_client_id', '' );
        $client_secret = get_option( '_paired_zoom_client_secret', '' );

        if ( ! $account_id || ! $client_id || ! $client_secret ) return null;

        $token_response = wp_remote_post( 'https://zoom.us/oauth/token', array(
            'headers' => array(
                'Authorization' => 'Basic ' . base64_encode( $client_id . ':' . $client_secret ),
                'Content-Type'  => 'application/x-www-form-urlencoded',
            ),
            'body' => array(
                'grant_type' => 'account_credentials',
                'account_id' => $account_id,
            ),
            'timeout' => 15,
        ) );

        if ( is_wp_error( $token_response ) ) return null;
        $token_data = json_decode( wp_remote_retrieve_body( $token_response ), true );
        $access_token = $token_data['access_token'] ?? '';
        if ( ! $access_token ) return null;

        $mentor_id  = (int) get_post_meta( $booking_id, '_bpu_booking_mentor_id', true );
        $mentee_id  = (int) get_post_meta( $booking_id, '_bpu_booking_mentee_id', true );
        $date       = get_post_meta( $booking_id, '_bpu_booking_date', true );
        $time_slot  = get_post_meta( $booking_id, '_bpu_booking_time_slot', true );
        $session_id = (int) get_post_meta( $booking_id, '_bpu_booking_session_id', true );
        $mentor     = get_userdata( $mentor_id );
        $mentee     = get_userdata( $mentee_id );
        $session_name = $session_id ? get_post_meta( $session_id, '_session_name', true ) : 'Mentorship Session';
        $duration     = $session_id ? (int) get_post_meta( $session_id, '_session_duration', true ) : 60;
        $timezone     = get_user_meta( $mentor_id, '_paired_timezone', true ) ?: 'Europe/London';

        $times = explode( '-', $time_slot );
        $start_time = trim( $times[0] ?? '09:00' );
        $start_dt   = $date . 'T' . $start_time . ':00';

        $meeting_response = wp_remote_post( 'https://api.zoom.us/v2/users/me/meetings', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $access_token,
                'Content-Type'  => 'application/json',
            ),
            'body' => wp_json_encode( array(
                'topic'      => 'PAIRED: ' . $session_name . ' — ' . ( $mentor ? $mentor->display_name : '' ) . ' & ' . ( $mentee ? $mentee->display_name : '' ),
                'type'       => 2,
                'start_time' => $start_dt,
                'duration'   => $duration,
                'timezone'   => $timezone,
                'settings'   => array(
                    'join_before_host' => true,
                    'waiting_room'     => false,
                ),
            ) ),
            'timeout' => 30,
        ) );

        if ( is_wp_error( $meeting_response ) ) return null;
        $meeting_data = json_decode( wp_remote_retrieve_body( $meeting_response ), true );
        $join_url = $meeting_data['join_url'] ?? '';

        if ( $join_url ) {
            update_post_meta( $booking_id, '_bpu_booking_meet_link', $join_url );
            update_post_meta( $booking_id, '_bpu_booking_zoom_meeting_id', $meeting_data['id'] ?? '' );
        }

        return $join_url;
    }

    private function generate_meeting_link( $booking_id, $mentor_id ) {
        $provider = get_user_meta( $mentor_id, '_paired_meeting_provider', true ) ?: 'custom';

        switch ( $provider ) {
            case 'google_meet':
                $calendar_sync = get_user_meta( $mentor_id, '_paired_calendar_sync_enabled', true );
                if ( $calendar_sync ) {
                    return $this->create_google_calendar_event( $booking_id );
                }
                return null;

            case 'zoom':
                return $this->create_zoom_meeting( $booking_id );

            case 'teams':
            case 'custom':
                $custom_url = get_user_meta( $mentor_id, '_paired_meeting_custom_url', true );
                if ( $custom_url ) {
                    update_post_meta( $booking_id, '_bpu_booking_meet_link', $custom_url );
                    return $custom_url;
                }
                return null;

            default:
                return null;
        }
    }

    // ═══════════════════════════════════════════════════════════════
    //  PHASE 3: MENTOR ONBOARDING CHECKLIST
    // ═══════════════════════════════════════════════════════════════

    public function get_onboarding_status( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $bio       = get_user_meta( $user_id, 'user_bio', true );
        $industry  = get_user_meta( $user_id, 'industry', true );
        $role      = get_user_meta( $user_id, 'current_role', true );
        $photo     = get_user_meta( $user_id, '_paired_photo_url', true ) ?: get_user_meta( $user_id, 'paired_image_path', true );
        $skills    = get_user_meta( $user_id, 'skills_separate', true );
        $schedule  = get_user_meta( $user_id, '_paired_weekly_schedule', true );
        $stripe_id = get_user_meta( $user_id, '_paired_stripe_account_id', true );
        $kyc       = get_user_meta( $user_id, '_paired_kyc_status', true );

        $sessions_query = new WP_Query( array(
            'post_type'      => 'paired_session',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'meta_query'     => array(
                array( 'key' => '_session_mentor_id', 'value' => $user_id ),
            ),
        ) );
        $has_session = $sessions_query->found_posts > 0;
        wp_reset_postdata();

        $skills_arr = is_string( $skills ) ? array_filter( explode( ',', $skills ) ) : ( is_array( $skills ) ? $skills : array() );

        $steps = array(
            array(
                'key'       => 'profile_complete',
                'label'     => 'Complete your profile',
                'completed' => ! empty( $bio ) && ! empty( $industry ) && ! empty( $role ),
                'link'      => '/paired/mentor/settings',
            ),
            array(
                'key'       => 'photo_uploaded',
                'label'     => 'Upload a profile photo',
                'completed' => ! empty( $photo ),
                'link'      => '/paired/mentor/settings',
            ),
            array(
                'key'       => 'session_created',
                'label'     => 'Create a session type',
                'completed' => $has_session,
                'link'      => '/paired/mentor/sessions',
            ),
            array(
                'key'       => 'availability_set',
                'label'     => 'Set your availability',
                'completed' => ! empty( $schedule ),
                'link'      => '/paired/mentor/settings',
            ),
            array(
                'key'       => 'skills_added',
                'label'     => 'Add at least 3 skills',
                'completed' => count( $skills_arr ) >= 3,
                'link'      => '/paired/mentor/settings',
            ),
            array(
                'key'       => 'payout_configured',
                'label'     => 'Connect Stripe for payouts',
                'completed' => ! empty( $stripe_id ),
                'link'      => '/paired/mentor/payout-settings',
                'optional'  => true,
            ),
            array(
                'key'       => 'kyc_verified',
                'label'     => 'Verify your identity (KYC)',
                'completed' => 'approved' === $kyc,
                'link'      => '/paired/mentor/kyc',
                'optional'  => true,
            ),
        );

        $required   = array_filter( $steps, function( $s ) { return empty( $s['optional'] ); } );
        $completed  = count( array_filter( $steps, function( $s ) { return $s['completed']; } ) );
        $total      = count( $steps );
        $req_done   = count( array_filter( $required, function( $s ) { return $s['completed']; } ) );
        $req_total  = count( $required );

        return new WP_REST_Response( array(
            'success'            => true,
            'steps'              => $steps,
            'completed'          => $completed,
            'total'              => $total,
            'percentage'         => $total > 0 ? round( ( $completed / $total ) * 100 ) : 0,
            'required_completed' => $req_done,
            'required_total'     => $req_total,
            'all_required_done'  => $req_done >= $req_total,
        ), 200 );
    }

    public function complete_onboarding_step( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $step = sanitize_text_field( $request->get_param( 'step' ) );
        update_user_meta( $user_id, '_paired_onboarding_' . $step, 1 );

        return new WP_REST_Response( array( 'success' => true, 'step' => $step ), 200 );
    }

    // ═══════════════════════════════════════════════════════════════
    //  PHASE 3: REFERRAL PROGRAMME
    // ═══════════════════════════════════════════════════════════════

    public function get_referral_code( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', 'Invalid or missing token.', array( 'status' => 401 ) );
        }
        $user_id = intval( $payload['user_id'] );

        $code = get_user_meta( $user_id, '_paired_referral_code', true );
        if ( empty( $code ) ) {
            $code = 'BPU-' . $user_id . '-' . strtoupper( substr( wp_generate_password( 4, false ), 0, 4 ) );
            update_user_meta( $user_id, '_paired_referral_code', $code );
        }

        return new WP_REST_Response( array(
            'success' => true,
            'code'    => $code,
            'link'    => 'https://pairedbybpu.uk/register?ref=' . urlencode( $code ),
        ), 200 );
    }

    public function get_referral_stats( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', 'Invalid or missing token.', array( 'status' => 401 ) );
        }
        $user_id = intval( $payload['user_id'] );

        $query = new WP_Query( array(
            'post_type'      => 'paired_referral',
            'post_status'    => 'publish',
            'posts_per_page' => 100,
            'meta_query'     => array(
                array( 'key' => '_referral_referrer_id', 'value' => $user_id ),
            ),
            'orderby' => 'date',
            'order'   => 'DESC',
        ) );

        $referrals = array();
        $mentor_count = 0;
        $mentee_count = 0;

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $rid       = get_the_ID();
                $referee_id = (int) get_post_meta( $rid, '_referral_referee_id', true );
                $referee    = get_userdata( $referee_id );
                $is_mentor  = $referee && in_array( 'mentor', (array) $referee->roles, true );
                if ( $is_mentor ) $mentor_count++;
                else $mentee_count++;

                $referrals[] = array(
                    'id'          => $rid,
                    'referee_id'  => $referee_id,
                    'referee_name' => $referee ? $referee->display_name : 'User',
                    'is_mentor'   => $is_mentor,
                    'created_at'  => get_the_date( 'c' ),
                    'status'      => get_post_meta( $rid, '_referral_status', true ) ?: 'registered',
                );
            }
        }
        wp_reset_postdata();

        $points = (int) get_user_meta( $user_id, '_paired_referral_points', true );

        return new WP_REST_Response( array(
            'success'            => true,
            'total_referrals'    => count( $referrals ),
            'successful_mentors' => $mentor_count,
            'successful_mentees' => $mentee_count,
            'points'             => $points,
            'referrals'          => $referrals,
        ), 200 );
    }

    public function apply_referral_code( WP_REST_Request $request ) {
        $code    = sanitize_text_field( $request->get_param( 'code' ) );
        $user_id = absint( $request->get_param( 'user_id' ) );

        if ( empty( $code ) || empty( $user_id ) ) {
            return new WP_Error( 'missing_params', 'Code and user_id are required.', array( 'status' => 400 ) );
        }

        $users = get_users( array(
            'meta_key'   => '_paired_referral_code',
            'meta_value' => $code,
            'number'     => 1,
        ) );

        if ( empty( $users ) ) {
            return new WP_Error( 'invalid_code', 'Referral code not found.', array( 'status' => 404 ) );
        }

        $referrer_id = $users[0]->ID;
        if ( $referrer_id === $user_id ) {
            return new WP_Error( 'self_referral', 'You cannot refer yourself.', array( 'status' => 400 ) );
        }

        $existing = new WP_Query( array(
            'post_type'      => 'paired_referral',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'meta_query'     => array(
                array( 'key' => '_referral_referee_id', 'value' => $user_id ),
            ),
        ) );
        if ( $existing->found_posts > 0 ) {
            wp_reset_postdata();
            return new WP_Error( 'already_referred', 'This user was already referred.', array( 'status' => 409 ) );
        }
        wp_reset_postdata();

        $referee = get_userdata( $user_id );
        $post_id = wp_insert_post( array(
            'post_type'   => 'paired_referral',
            'post_title'  => sprintf( 'Referral: %s → %s', $users[0]->display_name, $referee ? $referee->display_name : 'User #' . $user_id ),
            'post_status' => 'publish',
            'post_author' => $referrer_id,
        ), true );

        if ( is_wp_error( $post_id ) ) return $post_id;

        update_post_meta( $post_id, '_referral_referrer_id', $referrer_id );
        update_post_meta( $post_id, '_referral_referee_id', $user_id );
        update_post_meta( $post_id, '_referral_code', $code );
        update_post_meta( $post_id, '_referral_status', 'registered' );

        $current_points = (int) get_user_meta( $referrer_id, '_paired_referral_points', true );
        update_user_meta( $referrer_id, '_paired_referral_points', $current_points + 10 );

        update_user_meta( $user_id, '_paired_referred_by', $referrer_id );

        $this->create_notification(
            $referrer_id,
            'referral',
            'New Referral',
            ( $referee ? $referee->display_name : 'Someone' ) . ' signed up using your referral code!',
            '/paired/referral'
        );

        return new WP_REST_Response( array( 'success' => true, 'referral_id' => $post_id ), 200 );
    }

    public function admin_get_referrals( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', 'Invalid or missing token.', array( 'status' => 401 ) );
        }

        $query = new WP_Query( array(
            'post_type'      => 'paired_referral',
            'post_status'    => 'publish',
            'posts_per_page' => 200,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        $referrals = array();
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $rid         = get_the_ID();
                $referrer_id = (int) get_post_meta( $rid, '_referral_referrer_id', true );
                $referee_id  = (int) get_post_meta( $rid, '_referral_referee_id', true );
                $referrer    = get_userdata( $referrer_id );
                $referee     = get_userdata( $referee_id );

                $referrals[] = array(
                    'id'            => $rid,
                    'referrer_id'   => $referrer_id,
                    'referrer_name' => $referrer ? $referrer->display_name : 'Unknown',
                    'referee_id'    => $referee_id,
                    'referee_name'  => $referee ? $referee->display_name : 'Unknown',
                    'code'          => get_post_meta( $rid, '_referral_code', true ),
                    'status'        => get_post_meta( $rid, '_referral_status', true ),
                    'created_at'    => get_the_date( 'c' ),
                );
            }
        }
        wp_reset_postdata();

        return new WP_REST_Response( array(
            'success'   => true,
            'total'     => count( $referrals ),
            'referrals' => $referrals,
        ), 200 );
    }

    // ═══════════════════════════════════════════════════════════════
    //  PHASE 3: KYC VERIFICATION
    // ═══════════════════════════════════════════════════════════════

    public function kyc_submit( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $current_status = get_user_meta( $user_id, '_paired_kyc_status', true );
        if ( 'approved' === $current_status ) {
            return new WP_Error( 'already_approved', 'Your identity has already been verified.', array( 'status' => 400 ) );
        }

        if ( ! function_exists( 'wp_handle_upload' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        $uploaded_files = array();
        $file_keys = array( 'id_front', 'id_back' );

        foreach ( $file_keys as $key ) {
            if ( ! empty( $_FILES[ $key ] ) && $_FILES[ $key ]['error'] === UPLOAD_ERR_OK ) {
                $allowed_types = array( 'image/jpeg', 'image/png', 'image/webp', 'application/pdf' );
                if ( ! in_array( $_FILES[ $key ]['type'], $allowed_types, true ) ) {
                    return new WP_Error( 'invalid_file_type', 'Only JPEG, PNG, WebP, and PDF files are accepted.', array( 'status' => 400 ) );
                }

                if ( $_FILES[ $key ]['size'] > 10 * 1024 * 1024 ) {
                    return new WP_Error( 'file_too_large', 'File must be under 10MB.', array( 'status' => 400 ) );
                }

                $upload = wp_handle_upload( $_FILES[ $key ], array(
                    'test_form' => false,
                    'unique_filename_callback' => function( $dir, $name, $ext ) use ( $user_id, $key ) {
                        return 'kyc-' . $user_id . '-' . $key . '-' . time() . $ext;
                    },
                ) );

                if ( ! empty( $upload['error'] ) ) {
                    return new WP_Error( 'upload_failed', $upload['error'], array( 'status' => 500 ) );
                }

                $uploaded_files[ $key ] = $upload['url'];
            }
        }

        if ( empty( $uploaded_files['id_front'] ) && empty( get_user_meta( $user_id, '_paired_kyc_doc_front', true ) ) ) {
            return new WP_Error( 'missing_document', 'At least the front of your ID document is required.', array( 'status' => 400 ) );
        }

        if ( ! empty( $uploaded_files['id_front'] ) ) {
            update_user_meta( $user_id, '_paired_kyc_doc_front', $uploaded_files['id_front'] );
        }
        if ( ! empty( $uploaded_files['id_back'] ) ) {
            update_user_meta( $user_id, '_paired_kyc_doc_back', $uploaded_files['id_back'] );
        }

        update_user_meta( $user_id, '_paired_kyc_status', 'pending' );
        update_user_meta( $user_id, '_paired_kyc_submitted_at', current_time( 'mysql' ) );

        $admins = get_users( array( 'role' => 'administrator' ) );
        $user   = get_userdata( $user_id );
        foreach ( $admins as $admin ) {
            $this->create_notification(
                $admin->ID,
                'kyc',
                'KYC Review Required',
                ( $user ? $user->display_name : 'A mentor' ) . ' has submitted identity documents for verification.',
                '/paired/admin/kyc'
            );
        }

        return new WP_REST_Response( array(
            'success' => true,
            'status'  => 'pending',
            'message' => 'Documents submitted. We will review within 48 hours.',
        ), 200 );
    }

    public function kyc_get_status( WP_REST_Request $request ) {
        $user_id = $this->verify_mentor( $request );
        if ( is_wp_error( $user_id ) ) return $user_id;

        $status = get_user_meta( $user_id, '_paired_kyc_status', true ) ?: 'not_submitted';

        return new WP_REST_Response( array(
            'success'          => true,
            'status'           => $status,
            'submitted_at'     => get_user_meta( $user_id, '_paired_kyc_submitted_at', true ) ?: null,
            'reviewed_at'      => get_user_meta( $user_id, '_paired_kyc_reviewed_at', true ) ?: null,
            'rejection_reason' => get_user_meta( $user_id, '_paired_kyc_rejection_reason', true ) ?: null,
        ), 200 );
    }

    public function admin_list_kyc( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', 'Invalid or missing token.', array( 'status' => 401 ) );
        }

        $status_filter = sanitize_text_field( $request->get_param( 'status' ) ) ?: 'pending';

        $users = get_users( array(
            'meta_key'   => '_paired_kyc_status',
            'meta_value' => $status_filter,
            'role'       => 'mentor',
            'number'     => 100,
            'orderby'    => 'registered',
            'order'      => 'DESC',
        ) );

        $submissions = array();
        foreach ( $users as $u ) {
            $submissions[] = array(
                'user_id'       => $u->ID,
                'display_name'  => $u->display_name,
                'email'         => $u->user_email,
                'doc_front'     => get_user_meta( $u->ID, '_paired_kyc_doc_front', true ) ?: null,
                'doc_back'      => get_user_meta( $u->ID, '_paired_kyc_doc_back', true ) ?: null,
                'status'        => $status_filter,
                'submitted_at'  => get_user_meta( $u->ID, '_paired_kyc_submitted_at', true ) ?: null,
            );
        }

        return new WP_REST_Response( array(
            'success'     => true,
            'total'       => count( $submissions ),
            'submissions' => $submissions,
        ), 200 );
    }

    public function admin_review_kyc( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'sso_invalid_token', 'Invalid or missing token.', array( 'status' => 401 ) );
        }

        $mentor_id = absint( $request->get_param( 'id' ) );
        $status    = sanitize_text_field( $request->get_param( 'status' ) );
        $reason    = sanitize_textarea_field( $request->get_param( 'rejection_reason' ) );

        if ( ! in_array( $status, array( 'approved', 'rejected' ), true ) ) {
            return new WP_Error( 'invalid_status', 'Status must be approved or rejected.', array( 'status' => 400 ) );
        }

        $mentor = get_userdata( $mentor_id );
        if ( ! $mentor ) {
            return new WP_Error( 'user_not_found', 'Mentor not found.', array( 'status' => 404 ) );
        }

        update_user_meta( $mentor_id, '_paired_kyc_status', $status );
        update_user_meta( $mentor_id, '_paired_kyc_reviewed_at', current_time( 'mysql' ) );

        if ( 'rejected' === $status && $reason ) {
            update_user_meta( $mentor_id, '_paired_kyc_rejection_reason', $reason );
        } else {
            delete_user_meta( $mentor_id, '_paired_kyc_rejection_reason' );
        }

        if ( 'approved' === $status ) {
            $heading   = 'Identity Verified!';
            $body_html = '<p style="color:#333;font-size:15px;line-height:1.6;">Your identity has been verified. Your profile now displays a verification badge.</p>';
            $body_html .= '<p style="margin-top:24px;"><a href="https://pairedbybpu.uk/paired/mentor/settings" style="display:inline-block;background:#7c3aed;color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:600;">View my profile</a></p>';

            $this->create_notification( $mentor_id, 'kyc', 'Identity Verified', 'Your identity has been verified! A badge is now displayed on your profile.', '/paired/mentor/settings' );
        } else {
            $heading   = 'KYC Review Update';
            $body_html = '<p style="color:#333;font-size:15px;line-height:1.6;">Unfortunately, we were unable to verify your identity at this time.</p>';
            if ( $reason ) {
                $body_html .= '<p style="color:#555;font-size:14px;">Reason: ' . esc_html( $reason ) . '</p>';
            }
            $body_html .= '<p style="color:#555;font-size:14px;">You can resubmit your documents for review.</p>';
            $body_html .= '<p style="margin-top:24px;"><a href="https://pairedbybpu.uk/paired/mentor/kyc" style="display:inline-block;background:#C8102E;color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:600;">Resubmit documents</a></p>';

            $this->create_notification( $mentor_id, 'kyc', 'KYC Review', 'Your identity verification was not approved. Please resubmit your documents.', '/paired/mentor/kyc' );
        }

        wp_mail(
            $mentor->user_email,
            $heading . ' — PAIRED by BPU',
            $this->build_email_html( $heading, $body_html ),
            array( 'Content-Type: text/html; charset=UTF-8' )
        );

        return new WP_REST_Response( array( 'success' => true, 'status' => $status ), 200 );
    }

    /**
     * GET /admin/employers — list all employer taxonomy terms for job form.
     */
    public function admin_get_employers( WP_REST_Request $request ) {
        $terms = get_terms( array(
            'taxonomy'   => 'bpu_employer',
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ) );

        if ( is_wp_error( $terms ) ) {
            return new WP_REST_Response( array( 'employers' => array() ), 200 );
        }

        $employers = array();
        foreach ( $terms as $term ) {
            $employers[] = array(
                'id'          => $term->term_id,
                'name'        => $term->name,
                'logo_url'    => get_term_meta( $term->term_id, 'logo_url', true ) ?: '',
                'website'     => get_term_meta( $term->term_id, 'website', true ) ?: '',
                'description' => $term->description,
                'job_count'   => $term->count,
            );
        }

        return new WP_REST_Response( array( 'employers' => $employers ), 200 );
    }

    /**
     * GET /admin/job-reports — job board performance stats with optional filters.
     */
    public function admin_get_job_reports( WP_REST_Request $request ) {
        $filters = array(
            'employer_term_id' => intval( $request->get_param( 'employer_term_id' ) ?: 0 ),
            'job_type'         => sanitize_text_field( $request->get_param( 'job_type' ) ?: '' ),
            'date_from'        => sanitize_text_field( $request->get_param( 'date_from' ) ?: '' ),
            'date_to'          => sanitize_text_field( $request->get_param( 'date_to' ) ?: '' ),
        );

        $rows = $this->get_report_rows( $filters );

        $total_imp = array_sum( array_column( $rows, 'impressions' ) );
        $total_clk = array_sum( array_column( $rows, 'clicks' ) );
        $total_app = array_sum( array_column( $rows, 'applications' ) );
        $avg_ctr   = $total_imp > 0 ? round( $total_clk / $total_imp * 100, 1 ) : 0.0;

        $employers = get_terms( array( 'taxonomy' => 'bpu_employer', 'hide_empty' => false, 'orderby' => 'name' ) );
        if ( is_wp_error( $employers ) ) $employers = array();
        $employer_options = array();
        foreach ( $employers as $term ) {
            $employer_options[] = array( 'id' => $term->term_id, 'name' => $term->name );
        }

        return new WP_REST_Response( array(
            'summary'   => array(
                'impressions'  => $total_imp,
                'clicks'       => $total_clk,
                'applications' => $total_app,
                'avg_ctr'      => $avg_ctr,
            ),
            'rows'      => $rows,
            'employers' => $employer_options,
        ), 200 );
    }

    /**
     * GET /admin/employer-accounts — list all employer taxonomy terms with linked users.
     */
    public function admin_get_employer_accounts( WP_REST_Request $request ) {
        $terms = get_terms( array( 'taxonomy' => 'bpu_employer', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );
        if ( is_wp_error( $terms ) ) $terms = array();

        $accounts = array();
        foreach ( $terms as $term ) {
            $logo_url  = get_term_meta( $term->term_id, '_bpu_employer_logo', true );
            $job_count = $term->count;

            $linked_users_raw = get_users( array(
                'meta_key'   => '_bpu_employer_term_id',
                'meta_value' => $term->term_id,
                'orderby'    => 'display_name',
                'order'      => 'ASC',
            ) );

            $linked_users = array();
            foreach ( $linked_users_raw as $u ) {
                $linked_users[] = array(
                    'id'           => $u->ID,
                    'display_name' => $u->display_name,
                    'email'        => $u->user_email,
                    'avatar_url'   => get_avatar_url( $u->ID, array( 'size' => 48 ) ),
                );
            }

            $accounts[] = array(
                'id'           => $term->term_id,
                'name'         => $term->name,
                'logo_url'     => $logo_url ?: '',
                'job_count'    => intval( $job_count ),
                'linked_users' => $linked_users,
            );
        }

        return new WP_REST_Response( array( 'accounts' => $accounts ), 200 );
    }

    /**
     * POST /admin/employer-accounts/link — link a user to an employer term.
     */
    public function admin_link_employer_account( WP_REST_Request $request ) {
        $body    = $request->get_json_params();
        $term_id = intval( $body['term_id'] ?? 0 );
        $user_id = intval( $body['user_id'] ?? 0 );

        if ( ! $term_id || ! $user_id ) {
            return new WP_Error( 'bpu_missing', __( 'term_id and user_id are required.', 'bpu' ), array( 'status' => 400 ) );
        }
        if ( ! term_exists( $term_id, 'bpu_employer' ) ) {
            return new WP_Error( 'bpu_not_found', __( 'Employer term not found.', 'bpu' ), array( 'status' => 404 ) );
        }
        if ( ! get_userdata( $user_id ) ) {
            return new WP_Error( 'bpu_not_found', __( 'User not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        update_user_meta( $user_id, '_bpu_employer_term_id', $term_id );

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    /**
     * POST /admin/employer-accounts/unlink — unlink a user from their employer term.
     */
    public function admin_unlink_employer_account( WP_REST_Request $request ) {
        $body    = $request->get_json_params();
        $user_id = intval( $body['user_id'] ?? 0 );

        if ( ! $user_id ) {
            return new WP_Error( 'bpu_missing', __( 'user_id is required.', 'bpu' ), array( 'status' => 400 ) );
        }

        delete_user_meta( $user_id, '_bpu_employer_term_id' );

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    /**
     * GET /admin/user-search — search users by display name or email.
     */
    public function admin_search_users( WP_REST_Request $request ) {
        $q    = sanitize_text_field( $request->get_param( 'q' ) ?: '' );
        $role = sanitize_text_field( $request->get_param( 'role' ) ?: '' );

        if ( empty( $q ) ) {
            return new WP_REST_Response( array( 'users' => array() ), 200 );
        }

        $args = array(
            'number'         => 10,
            'search'         => '*' . $q . '*',
            'search_columns' => array( 'display_name', 'user_email' ),
            'orderby'        => 'display_name',
            'order'          => 'ASC',
        );

        if ( $role ) {
            $args['role'] = $role;
        }

        $users = get_users( $args );

        $result = array();
        foreach ( $users as $u ) {
            $result[] = array(
                'id'           => $u->ID,
                'display_name' => $u->display_name,
                'email'        => $u->user_email,
                'avatar_url'   => get_avatar_url( $u->ID, array( 'size' => 48 ) ),
            );
        }

        return new WP_REST_Response( array( 'users' => $result ), 200 );
    }

    /**
     * GET /admin/members — list members (subscribers/bpu_pro) with search and pagination.
     */
    public function admin_list_members( WP_REST_Request $request ) {
        $search   = sanitize_text_field( $request->get_param( 'search' ) ?: '' );
        $page     = max( 1, intval( $request->get_param( 'page' ) ?: 1 ) );
        $per_page = max( 1, min( 50, intval( $request->get_param( 'per_page' ) ?: 20 ) ) );
        $filter   = sanitize_text_field( $request->get_param( 'filter' ) ?: 'all' ); // 'all' | 'pro' | 'free'

        $args = array(
            'role__in' => array( 'subscriber', 'bpu_pro' ),
            'number'   => $per_page,
            'offset'   => ( $page - 1 ) * $per_page,
            'orderby'  => 'registered',
            'order'    => 'DESC',
            'count_total' => true,
        );

        if ( $filter === 'pro' ) {
            $args['role__in'] = array( 'bpu_pro' );
        } elseif ( $filter === 'free' ) {
            $args['role__in'] = array( 'subscriber' );
        }

        if ( $search ) {
            $args['search']         = '*' . $search . '*';
            $args['search_columns'] = array( 'display_name', 'user_email' );
        }

        $query = new WP_User_Query( $args );
        $users = $query->get_results();
        $total = $query->get_total();

        $result = array();
        foreach ( $users as $u ) {
            $roles  = (array) $u->roles;
            $is_pro = in_array( 'bpu_pro', $roles, true );
            $result[] = array(
                'id'           => $u->ID,
                'display_name' => $u->display_name,
                'email'        => $u->user_email,
                'avatar_url'   => get_avatar_url( $u->ID, array( 'size' => 48 ) ),
                'is_pro'       => $is_pro,
                'registered'   => $u->user_registered,
            );
        }

        return new WP_REST_Response( array(
            'members' => $result,
            'total'   => intval( $total ),
            'page'    => $page,
            'per_page' => $per_page,
        ), 200 );
    }

    /**
     * POST /admin/members/{id}/grant-pro — add bpu_pro role to a user.
     */
    public function admin_grant_pro( WP_REST_Request $request ) {
        $user_id = intval( $request->get_param( 'id' ) );
        $user    = get_userdata( $user_id );

        if ( ! $user ) {
            return new WP_Error( 'bpu_not_found', __( 'User not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $user->add_role( 'bpu_pro' );

        return new WP_REST_Response( array( 'success' => true, 'is_pro' => true ), 200 );
    }

    /**
     * POST /admin/members/{id}/revoke-pro — remove bpu_pro role from a user.
     */
    public function admin_revoke_pro( WP_REST_Request $request ) {
        $user_id = intval( $request->get_param( 'id' ) );
        $user    = get_userdata( $user_id );

        if ( ! $user ) {
            return new WP_Error( 'bpu_not_found', __( 'User not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        $user->remove_role( 'bpu_pro' );

        // Ensure they keep at least subscriber so they can still log in
        if ( empty( $user->roles ) ) {
            $user->add_role( 'subscriber' );
        }

        return new WP_REST_Response( array( 'success' => true, 'is_pro' => false ), 200 );
    }

    /**
     * GET /admin/birthdays — members with a birthday in the given month, filterable
     * by email status (sent / missed / today / upcoming) and by name/email search.
     */
    public function admin_get_birthdays_dashboard( WP_REST_Request $request ) {
        $year   = (int) date( 'Y' );
        $month  = max( 1, min( 12, intval( $request->get_param( 'month' ) ?: date( 'n' ) ) ) );
        $status = sanitize_text_field( $request->get_param( 'status' ) ?: 'all' );
        $search = sanitize_text_field( $request->get_param( 'search' ) ?: '' );

        $all_rows   = $this->get_all_members_with_birthdays();
        $month_rows = array_values( array_filter( $all_rows, fn( $r ) => $r['month'] === $month ) );

        if ( $search !== '' ) {
            $needle     = strtolower( $search );
            $month_rows = array_values( array_filter( $month_rows, function ( $r ) use ( $needle ) {
                return str_contains( strtolower( $r['name'] ), $needle ) || str_contains( strtolower( $r['email'] ), $needle );
            } ) );
        }

        if ( 'sent' === $status ) {
            $month_rows = array_values( array_filter( $month_rows, fn( $r ) => $r['occurred'] && $r['sent_this_year'] ) );
        } elseif ( 'missed' === $status ) {
            $month_rows = array_values( array_filter( $month_rows, fn( $r ) => $r['occurred'] && ! $r['sent_this_year'] && ! $r['is_today'] ) );
        } elseif ( 'today' === $status ) {
            $month_rows = array_values( array_filter( $month_rows, fn( $r ) => $r['is_today'] ) );
        } elseif ( 'upcoming' === $status ) {
            $month_rows = array_values( array_filter( $month_rows, fn( $r ) => ! $r['occurred'] ) );
        }

        $summary = array(
            'today'    => count( array_filter( $month_rows, fn( $r ) => $r['is_today'] ) ),
            'sent'     => count( array_filter( $month_rows, fn( $r ) => $r['occurred'] && $r['sent_this_year'] ) ),
            'missed'   => count( array_filter( $month_rows, fn( $r ) => $r['occurred'] && ! $r['sent_this_year'] && ! $r['is_today'] ) ),
            'upcoming' => count( array_filter( $month_rows, fn( $r ) => ! $r['occurred'] ) ),
        );

        return new WP_REST_Response( array(
            'year'    => $year,
            'month'   => $month,
            'rows'    => $month_rows,
            'summary' => $summary,
        ), 200 );
    }

    /**
     * POST /admin/birthdays/send — manually send (or resend) the birthday email to one member.
     */
    public function admin_send_birthday_email( WP_REST_Request $request ) {
        $user_id = intval( $request->get_param( 'user_id' ) );
        $user    = get_userdata( $user_id );

        if ( ! $user ) {
            return new WP_Error( 'bpu_not_found', __( 'User not found.', 'bpu' ), array( 'status' => 404 ) );
        }

        if ( ! $this->send_single_birthday_email( $user ) ) {
            return new WP_Error( 'bpu_send_failed', __( 'Email failed to send.', 'bpu' ), array( 'status' => 500 ) );
        }

        return new WP_REST_Response( array(
            'success' => true,
            'sent_at' => get_user_meta( $user_id, '_bpu_last_birthday_email_sent', true ),
        ), 200 );
    }

    /**
     * The profile fields tracked by the "profile completeness" dashboard,
     * keyed by ACF field name (as used with get_field()/update_field()),
     * mapped to a human-readable label.
     */
    private function get_profile_completeness_fields(): array {
        return array(
            'birthday'                    => 'Date of birth',
            'phone_number'                => 'Phone number',
            'industry'                    => 'Industry',
            'industryfield_of_expertise'  => 'Field of expertise',
            'current_employment_status'   => 'Employment status',
            'level_of_education'          => 'Education level',
            'years_of_experience'         => 'Years of experience',
            'skills_separate'             => 'Skills',
            'country_location'            => 'Country',
            'location_city'               => 'City',
            'user_bio'                    => 'Bio',
        );
    }

    /** True if an ACF/user-meta value should count as "not filled in". */
    private function is_profile_field_empty( $value ): bool {
        if ( is_array( $value ) ) {
            return empty( $value );
        }
        return null === $value || '' === trim( (string) $value );
    }

    /**
     * GET /admin/profile-completeness — for each tracked profile field,
     * how many members (and what %) have not filled it in, plus how many
     * members have every tracked field filled in.
     */
    public function admin_get_profile_completeness( WP_REST_Request $request ) {
        $fields = $this->get_profile_completeness_fields();
        $users  = ( new WP_User_Query( array( 'number' => -1, 'fields' => 'ID' ) ) )->get_results();
        $total  = count( $users );

        $missing_counts = array_fill_keys( array_keys( $fields ), 0 );
        $fully_complete = 0;

        foreach ( $users as $user_id ) {
            $any_missing = false;
            foreach ( $fields as $key => $label ) {
                $value = function_exists( 'get_field' ) ? get_field( $key, 'user_' . $user_id ) : get_user_meta( $user_id, $key, true );
                if ( $this->is_profile_field_empty( $value ) ) {
                    $missing_counts[ $key ]++;
                    $any_missing = true;
                }
            }
            if ( ! $any_missing ) {
                $fully_complete++;
            }
        }

        $breakdown = array();
        foreach ( $fields as $key => $label ) {
            $missing = $missing_counts[ $key ];
            $breakdown[] = array(
                'field'         => $key,
                'label'         => $label,
                'missing_count' => $missing,
                'missing_pct'   => $total > 0 ? round( $missing / $total * 100, 1 ) : 0,
            );
        }

        return new WP_REST_Response( array(
            'total_members'        => $total,
            'fully_complete_count' => $fully_complete,
            'fully_complete_pct'   => $total > 0 ? round( $fully_complete / $total * 100, 1 ) : 0,
            'fields'                => $breakdown,
        ), 200 );
    }

    /**
     * GET /admin/profile-completeness/export?field=birthday — CSV (as a JSON
     * string, same convention as admin_export_applications()) of every
     * member missing the given field, for outreach/follow-up.
     */
    public function admin_export_profile_completeness( WP_REST_Request $request ) {
        $fields = $this->get_profile_completeness_fields();
        $field  = sanitize_key( (string) $request->get_param( 'field' ) );

        if ( '' === $field || ! isset( $fields[ $field ] ) ) {
            return new WP_Error( 'bpu_invalid_field', __( 'Unknown profile field.', 'bpu' ), array( 'status' => 400 ) );
        }

        $users = ( new WP_User_Query( array( 'number' => -1 ) ) )->get_results();

        $csv_rows = array( 'ID,Name,Email,Phone,Registered' );
        $count    = 0;

        foreach ( $users as $user ) {
            $value = function_exists( 'get_field' ) ? get_field( $field, 'user_' . $user->ID ) : get_user_meta( $user->ID, $field, true );
            if ( ! $this->is_profile_field_empty( $value ) ) {
                continue;
            }
            $count++;
            $csv_rows[] = implode( ',', array(
                $user->ID,
                $this->csv_escape( $user->display_name ),
                $this->csv_escape( $user->user_email ),
                $this->csv_escape( (string) get_user_meta( $user->ID, 'phone_number', true ) ),
                $this->csv_escape( $user->user_registered ),
            ) );
        }

        return new WP_REST_Response( array(
            'success'  => true,
            'filename' => 'missing-' . $field . '-' . gmdate( 'Y-m-d' ) . '.csv',
            'count'    => $count,
            'label'    => $fields[ $field ],
            'csv'      => implode( "\r\n", $csv_rows ),
        ), 200 );
    }

    /**
     * GET /admin/team — list all team members (users with admin roles).
     */
    public function admin_get_team( WP_REST_Request $request ) {
        $team_roles = array( 'administrator', 'bpu_editor', 'bpu_moderator' );
        $users = get_users( array(
            'role__in' => $team_roles,
            'orderby'  => 'display_name',
            'order'    => 'ASC',
        ) );

        $role_labels = array(
            'administrator' => 'Administrator',
            'bpu_editor'    => 'Editor',
            'bpu_moderator' => 'Moderator',
        );

        $role_capabilities = array(
            'administrator' => array( 'bpu_view_dashboard', 'bpu_manage_jobs', 'bpu_manage_applications', 'bpu_manage_team', 'bpu_view_reports' ),
            'bpu_editor'    => array( 'bpu_view_dashboard', 'bpu_manage_jobs', 'bpu_manage_applications', 'bpu_view_reports' ),
            'bpu_moderator' => array( 'bpu_view_dashboard', 'bpu_manage_applications' ),
        );

        $members = array();
        foreach ( $users as $user ) {
            $team_role = 'subscriber';
            foreach ( $team_roles as $r ) {
                if ( in_array( $r, (array) $user->roles, true ) ) {
                    $team_role = $r;
                    break;
                }
            }
            $members[] = array(
                'id'           => $user->ID,
                'display_name' => $user->display_name,
                'email'        => $user->user_email,
                'role'         => $team_role,
                'role_label'   => $role_labels[ $team_role ] ?? $team_role,
                'capabilities' => $role_capabilities[ $team_role ] ?? array(),
                'registered'   => $user->user_registered,
            );
        }

        $counts = array(
            'all'           => count( $members ),
            'administrator' => 0,
            'bpu_editor'    => 0,
            'bpu_moderator' => 0,
        );
        foreach ( $members as $m ) {
            if ( isset( $counts[ $m['role'] ] ) ) {
                $counts[ $m['role'] ]++;
            }
        }

        return new WP_REST_Response( array(
            'members' => $members,
            'counts'  => $counts,
            'roles'   => array(
                array( 'slug' => 'administrator', 'label' => 'Administrator', 'description' => 'Full access to all admin features', 'capabilities' => $role_capabilities['administrator'] ),
                array( 'slug' => 'bpu_editor',    'label' => 'Editor',        'description' => 'Manage jobs, applications, and view reports', 'capabilities' => $role_capabilities['bpu_editor'] ),
                array( 'slug' => 'bpu_moderator', 'label' => 'Moderator',    'description' => 'View dashboard and manage applications', 'capabilities' => $role_capabilities['bpu_moderator'] ),
            ),
        ), 200 );
    }

    /**
     * POST /admin/team/{id}/role — change a team member's role.
     */
    public function admin_update_team_role( WP_REST_Request $request ) {
        $user_id  = intval( $request['id'] );
        $new_role = sanitize_text_field( $request->get_param( 'role' ) );

        $allowed_roles = array( 'administrator', 'bpu_editor', 'bpu_moderator' );
        if ( ! in_array( $new_role, $allowed_roles, true ) ) {
            return new WP_Error( 'invalid_role', 'Invalid role.', array( 'status' => 400 ) );
        }

        $user = get_userdata( $user_id );
        if ( ! $user ) {
            return new WP_Error( 'user_not_found', 'User not found.', array( 'status' => 404 ) );
        }

        $payload   = $this->verify_jwt_bearer( $request );
        $actor_id  = intval( $payload['user_id'] );
        if ( $actor_id === $user_id ) {
            return new WP_Error( 'cannot_change_own_role', 'You cannot change your own role.', array( 'status' => 400 ) );
        }

        $team_roles = array( 'administrator', 'bpu_editor', 'bpu_moderator' );
        foreach ( $team_roles as $r ) {
            $user->remove_role( $r );
        }
        $user->add_role( $new_role );

        return new WP_REST_Response( array( 'success' => true, 'role' => $new_role ), 200 );
    }

    /**
     * POST /admin/team/invite — invite a user to the admin team by email.
     */
    public function admin_invite_team_member( WP_REST_Request $request ) {
        $email = sanitize_email( $request->get_param( 'email' ) );
        $role  = sanitize_text_field( $request->get_param( 'role' ) );

        if ( ! is_email( $email ) ) {
            return new WP_Error( 'invalid_email', 'Please provide a valid email address.', array( 'status' => 400 ) );
        }

        $allowed_roles = array( 'bpu_editor', 'bpu_moderator' );
        if ( ! in_array( $role, $allowed_roles, true ) ) {
            return new WP_Error( 'invalid_role', 'Can only invite as Editor or Moderator.', array( 'status' => 400 ) );
        }

        $user = get_user_by( 'email', $email );
        if ( ! $user ) {
            return new WP_Error( 'user_not_found', 'No account found with that email. The user must register first.', array( 'status' => 404 ) );
        }

        $team_roles = array( 'administrator', 'bpu_editor', 'bpu_moderator' );
        $already_team = false;
        foreach ( $team_roles as $r ) {
            if ( in_array( $r, (array) $user->roles, true ) ) {
                $already_team = true;
                break;
            }
        }
        if ( $already_team ) {
            return new WP_Error( 'already_team_member', 'This user is already a team member.', array( 'status' => 400 ) );
        }

        $user->add_role( $role );

        return new WP_REST_Response( array(
            'success' => true,
            'member'  => array(
                'id'           => $user->ID,
                'display_name' => $user->display_name,
                'email'        => $user->user_email,
                'role'         => $role,
            ),
        ), 200 );
    }

    /**
     * POST /admin/team/{id}/remove — remove a user from the admin team.
     */
    public function admin_remove_team_member( WP_REST_Request $request ) {
        $user_id = intval( $request['id'] );
        $user    = get_userdata( $user_id );
        if ( ! $user ) {
            return new WP_Error( 'user_not_found', 'User not found.', array( 'status' => 404 ) );
        }

        $payload  = $this->verify_jwt_bearer( $request );
        $actor_id = intval( $payload['user_id'] );
        if ( $actor_id === $user_id ) {
            return new WP_Error( 'cannot_remove_self', 'You cannot remove yourself from the team.', array( 'status' => 400 ) );
        }

        if ( in_array( 'administrator', (array) $user->roles, true ) ) {
            return new WP_Error( 'cannot_remove_admin', 'Cannot remove an administrator. Demote them first.', array( 'status' => 400 ) );
        }

        $team_roles = array( 'bpu_editor', 'bpu_moderator' );
        foreach ( $team_roles as $r ) {
            $user->remove_role( $r );
        }
        if ( empty( array_intersect( (array) $user->roles, array( 'subscriber', 'bpu_pro', 'mentor', 'bpu_employer' ) ) ) ) {
            $user->add_role( 'subscriber' );
        }

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Interview Prep — culture-add question generation
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * POST /bpu/v1/member/interview-prep
     * Accepts job_description (required) + optional cv_file upload.
     * Falls back to the member's stored CV if no file uploaded.
     * Returns { questions: [{question, type, hint, aim}] }.
     */
    public function handle_member_interview_prep( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'bpu_unauthorized', __( 'Invalid or missing token.', 'bpu' ), array( 'status' => 401 ) );
        }

        $user_id = intval( $payload['user_id'] );

        // Per-user rate limit: one generation per 30 seconds.
        $rate_key = 'bpu_iprep_rl_' . $user_id;
        if ( get_transient( $rate_key ) ) {
            return new WP_Error( 'bpu_rate_limit', __( 'Please wait a moment before generating more questions.', 'bpu' ), array( 'status' => 429 ) );
        }

        $body     = $request->get_body_params();
        $job_desc = isset( $body['job_description'] ) ? sanitize_textarea_field( $body['job_description'] ) : '';

        if ( empty( trim( $job_desc ) ) ) {
            return new WP_Error( 'bpu_missing_field', __( 'job_description is required.', 'bpu' ), array( 'status' => 400 ) );
        }

        // Cap job description length to prevent oversized Gemini prompts.
        if ( mb_strlen( $job_desc ) > 20000 ) {
            return new WP_Error( 'bpu_field_too_long', __( 'Job description must be 20,000 characters or fewer.', 'bpu' ), array( 'status' => 400 ) );
        }

        // Resolve PDF: uploaded file takes priority, else stored CV.
        $files      = $request->get_file_params();
        $base64_pdf = '';
        $max_bytes  = 10 * 1024 * 1024; // 10 MB

        if ( ! empty( $files['cv_file'] ) && $files['cv_file']['error'] === UPLOAD_ERR_OK ) {
            // File size check before reading into memory.
            if ( $files['cv_file']['size'] > $max_bytes ) {
                return new WP_Error( 'bpu_file_too_large', __( 'CV file must be 10 MB or smaller.', 'bpu' ), array( 'status' => 400 ) );
            }

            // MIME type check on actual file bytes, not just the extension.
            if ( function_exists( 'finfo_open' ) ) {
                $finfo = finfo_open( FILEINFO_MIME_TYPE );
                $mime  = finfo_file( $finfo, $files['cv_file']['tmp_name'] );
                finfo_close( $finfo );
                if ( 'application/pdf' !== $mime ) {
                    return new WP_Error( 'bpu_invalid_file', __( 'Only PDF files are supported.', 'bpu' ), array( 'status' => 400 ) );
                }
            } else {
                // Fallback to extension check if finfo unavailable.
                $file_type = wp_check_filetype( $files['cv_file']['name'] );
                if ( 'pdf' !== $file_type['ext'] ) {
                    return new WP_Error( 'bpu_invalid_file', __( 'Only PDF files are supported.', 'bpu' ), array( 'status' => 400 ) );
                }
            }

            $base64_pdf = base64_encode( file_get_contents( $files['cv_file']['tmp_name'] ) );
        } else {
            $cv_id = get_user_meta( $user_id, '_bpu_member_cv_id', true );
            if ( $cv_id ) {
                $cv_path = get_attached_file( $cv_id );
                if ( $cv_path && file_exists( $cv_path ) && filesize( $cv_path ) <= $max_bytes ) {
                    $base64_pdf = base64_encode( file_get_contents( $cv_path ) );
                }
            }
        }

        if ( empty( $base64_pdf ) ) {
            return new WP_Error( 'bpu_no_cv', __( 'No CV found. Please upload a PDF (max 10 MB).', 'bpu' ), array( 'status' => 400 ) );
        }

        // Lock the rate limit only after all validation passes.
        set_transient( $rate_key, 1, 30 );

        $questions = $this->generate_interview_prep_questions( $base64_pdf, $job_desc );
        if ( is_wp_error( $questions ) ) {
            return $questions;
        }

        return new WP_REST_Response( array( 'success' => true, 'questions' => $questions ), 200 );
    }

    /**
     * Call Gemini to generate structured culture-add interview questions.
     * Returns array of question objects, or WP_Error.
     */
    private function generate_interview_prep_questions( $base64_pdf, $job_description ) {
        $api_key = defined( 'GEMINI_API_KEY' ) ? GEMINI_API_KEY : get_option( 'bpu_gemini_api_key', '' );
        if ( empty( $api_key ) ) {
            return new WP_Error( 'gemini_missing_api_key', __( 'Gemini API Key is not configured.', 'bpu' ), array( 'status' => 500 ) );
        }

        $system_prompt = <<<'PROMPT'
You are an expert interviewer and talent acquisition specialist. Analyse the candidate's CV against the job description and generate exactly 8 culture-add interview questions.

Culture-add questions explore what UNIQUE perspectives, experiences, and values the candidate could bring to the team — not whether they match the existing culture.

For each question assign ONE of these types:
- "star"     → behavioural/experience questions ("Tell me about a time…", "Describe a situation…")
- "freetext" → values, motivational, or open-ended questions ("What unique perspective…", "Why…", "How do you…")
- "rating"   → self-assessment or reflection questions ("How would you rate your…", "On a scale of…", "How confident are you…")

Return ONLY valid JSON — no markdown, no code fences, no extra text. Use exactly this schema:
{
  "questions": [
    {
      "question": "The full interview question text",
      "type": "star|freetext|rating",
      "hint": "A brief prompt to help the candidate think about their answer (1–2 sentences)",
      "aim": "What this question is designed to uncover about the candidate (1 sentence)"
    }
  ]
}
PROMPT;

        $user_content = sprintf(
            "## Job Description\n\n%s",
            $job_description
        );

        $body = array(
            'system_instruction' => array(
                'parts' => array( array( 'text' => $system_prompt ) ),
            ),
            'contents' => array(
                array(
                    'parts' => array(
                        array( 'text' => $user_content ),
                        array(
                            'inline_data' => array(
                                'mime_type' => 'application/pdf',
                                'data'      => $base64_pdf,
                            ),
                        ),
                    ),
                ),
            ),
            'generationConfig' => array(
                'temperature'     => 0.7,
                'maxOutputTokens' => 3000,
                'responseMimeType' => 'application/json',
            ),
        );

        $data = $this->gemini_request( $body, $api_key, 120 );
        if ( is_wp_error( $data ) ) {
            return $data;
        }

        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
        if ( empty( $text ) ) {
            return new WP_Error( 'gemini_empty', __( 'Empty response from AI.', 'bpu' ), array( 'status' => 502 ) );
        }

        // Strip markdown code fences if Gemini wraps anyway.
        $text = preg_replace( '/^```(?:json)?\s*/i', '', trim( $text ) );
        $text = preg_replace( '/\s*```$/', '', $text );

        $decoded = json_decode( $text, true );
        if ( ! isset( $decoded['questions'] ) || ! is_array( $decoded['questions'] ) ) {
            return new WP_Error( 'gemini_invalid_json', __( 'Could not parse AI response.', 'bpu' ), array( 'status' => 502 ) );
        }

        // Validate and normalise each question.
        // AI-generated strings are rendered as React text nodes (XSS-safe by default),
        // so we trim whitespace rather than stripping punctuation with sanitize_text_field.
        $questions   = array();
        $valid_types = array( 'star', 'freetext', 'rating' );
        foreach ( $decoded['questions'] as $q ) {
            $question_text = trim( (string) ( $q['question'] ?? '' ) );
            if ( empty( $question_text ) ) continue;
            $questions[] = array(
                'question' => $question_text,
                'type'     => in_array( $q['type'] ?? '', $valid_types, true ) ? $q['type'] : 'freetext',
                'hint'     => trim( (string) ( $q['hint'] ?? '' ) ),
                'aim'      => trim( (string) ( $q['aim'] ?? '' ) ),
            );
        }

        if ( empty( $questions ) ) {
            return new WP_Error( 'gemini_no_questions', __( 'AI returned no questions.', 'bpu' ), array( 'status' => 502 ) );
        }

        return $questions;
    }

    // -------------------------------------------------------------------------
    // Support Ticket Helpers
    // -------------------------------------------------------------------------

    private function format_ticket( $post, $include_messages = false ) {
        $pid     = $post->ID;
        $status_map = array(
            'ticket_open'     => 'open',
            'ticket_progress' => 'in_progress',
            'ticket_resolved' => 'resolved',
            'ticket_closed'   => 'closed',
        );
        $raw_status = get_post_meta( $pid, '_bpu_ticket_status', true ) ?: 'open';
        $status     = $status_map[ $raw_status ] ?? $raw_status;

        $ticket = array(
            'id'            => $pid,
            'ref'           => get_post_meta( $pid, '_bpu_ticket_ref', true ) ?: '',
            'category'      => get_post_meta( $pid, '_bpu_ticket_category', true ) ?: '',
            'subject'       => get_the_title( $post ),
            'urgency'       => get_post_meta( $pid, '_bpu_ticket_urgency', true ) ?: 'normal',
            'status'        => $status,
            'created_at'    => get_the_date( 'c', $post ),
            'updated_at'    => get_the_modified_date( 'c', $post ),
            'message_count' => (int) get_comments_number( $pid ),
        );

        if ( $include_messages ) {
            $comments = get_comments( array(
                'post_id'    => $pid,
                'type'       => 'bpu_ticket_reply',
                'status'     => 'approve',
                'order'      => 'ASC',
                'orderby'    => 'comment_date',
            ) );
            $messages = array();
            foreach ( $comments as $c ) {
                $author_type = get_comment_meta( $c->comment_ID, '_bpu_reply_author_type', true ) ?: 'member';
                $messages[] = array(
                    'id'          => (int) $c->comment_ID,
                    'author'      => $c->comment_author,
                    'author_type' => $author_type,
                    'content'     => $c->comment_content,
                    'created_at'  => mysql2date( 'c', $c->comment_date_gmt, false ),
                );
            }
            $ticket['messages'] = $messages;
        }

        return $ticket;
    }

    private function generate_ticket_ref() {
        return 'TKT-' . strtoupper( substr( uniqid(), -6 ) );
    }

    // -------------------------------------------------------------------------
    // Member Support Ticket Endpoints
    // -------------------------------------------------------------------------

    public function member_list_tickets( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'unauthorized', 'Unauthorized.', array( 'status' => 401 ) );
        }
        $user_id  = (int) $payload['user_id'];
        $page     = max( 1, (int) ( $request->get_param( 'page' ) ?: 1 ) );
        $per_page = 20;

        $query = new WP_Query( array(
            'post_type'      => 'bpu_support_ticket',
            'post_status'    => 'publish',
            'author'         => $user_id,
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'orderby'        => 'modified',
            'order'          => 'DESC',
        ) );

        $tickets = array();
        foreach ( $query->posts as $post ) {
            $tickets[] = $this->format_ticket( $post );
        }
        wp_reset_postdata();

        return new WP_REST_Response( array(
            'success'  => true,
            'tickets'  => $tickets,
            'total'    => $query->found_posts,
            'page'     => $page,
            'per_page' => $per_page,
            'pages'    => ceil( $query->found_posts / $per_page ),
        ), 200 );
    }

    public function member_create_ticket( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'unauthorized', 'Unauthorized.', array( 'status' => 401 ) );
        }
        $user_id = (int) $payload['user_id'];
        $user    = get_userdata( $user_id );
        if ( ! $user ) {
            return new WP_Error( 'user_not_found', 'User not found.', array( 'status' => 404 ) );
        }

        $category = sanitize_text_field( $request->get_param( 'category' ) ?: '' );
        $subject  = sanitize_text_field( $request->get_param( 'subject' ) ?: '' );
        $message  = sanitize_textarea_field( $request->get_param( 'message' ) ?: '' );
        $urgency  = in_array( $request->get_param( 'urgency' ), array( 'normal', 'high' ), true )
            ? $request->get_param( 'urgency' ) : 'normal';

        if ( ! $category || ! $subject || ! $message ) {
            return new WP_Error( 'missing_fields', 'Category, subject and message are required.', array( 'status' => 400 ) );
        }

        $post_id = wp_insert_post( array(
            'post_type'   => 'bpu_support_ticket',
            'post_title'  => $subject,
            'post_status' => 'publish',
            'post_author' => $user_id,
        ), true );

        if ( is_wp_error( $post_id ) ) {
            return new WP_Error( 'insert_failed', 'Failed to create ticket.', array( 'status' => 500 ) );
        }

        update_post_meta( $post_id, '_bpu_ticket_ref', $this->generate_ticket_ref() );
        update_post_meta( $post_id, '_bpu_ticket_category', $category );
        update_post_meta( $post_id, '_bpu_ticket_urgency', $urgency );
        update_post_meta( $post_id, '_bpu_ticket_status', 'ticket_open' );

        // Save the opening message as first comment/reply
        $comment_id = wp_insert_comment( array(
            'comment_post_ID'  => $post_id,
            'comment_author'   => $user->display_name,
            'comment_author_email' => $user->user_email,
            'comment_content'  => $message,
            'comment_type'     => 'bpu_ticket_reply',
            'comment_approved' => 1,
            'user_id'          => $user_id,
        ) );
        if ( $comment_id ) {
            update_comment_meta( $comment_id, '_bpu_reply_author_type', 'member' );
        }

        // Handle optional file attachment
        if ( ! empty( $_FILES['attachment']['tmp_name'] ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
            $attachment_id = media_handle_upload( 'attachment', $post_id );
            if ( ! is_wp_error( $attachment_id ) ) {
                update_post_meta( $post_id, '_bpu_ticket_attachment_id', $attachment_id );
            }
        }

        // Admin notification
        $admin_email = get_option( '_bpu_support_ticket_notification_email' ) ?: get_option( '_bpu_form_notification_email' ) ?: get_option( 'admin_email' );
        $ref         = get_post_meta( $post_id, '_bpu_ticket_ref', true );
        wp_mail(
            $admin_email,
            sprintf( '[BPU Support] New ticket: %s [%s]', $subject, $ref ),
            sprintf(
                "A new support ticket has been submitted.\n\nRef: %s\nCategory: %s\nUrgency: %s\nFrom: %s <%s>\n\n---\n%s",
                $ref, $category, $urgency,
                $user->display_name, $user->user_email,
                $message
            ),
            array( 'Content-Type: text/plain; charset=UTF-8' )
        );

        return new WP_REST_Response( array(
            'success' => true,
            'id'      => $post_id,
            'ref'     => $ref,
        ), 201 );
    }

    public function member_get_ticket( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'unauthorized', 'Unauthorized.', array( 'status' => 401 ) );
        }
        $user_id   = (int) $payload['user_id'];
        $ticket_id = (int) $request->get_param( 'id' );

        $post = get_post( $ticket_id );
        if ( ! $post || $post->post_type !== 'bpu_support_ticket' || (int) $post->post_author !== $user_id ) {
            return new WP_Error( 'not_found', 'Ticket not found.', array( 'status' => 404 ) );
        }

        return new WP_REST_Response( array(
            'success' => true,
            'ticket'  => $this->format_ticket( $post, true ),
        ), 200 );
    }

    public function member_reply_ticket( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'unauthorized', 'Unauthorized.', array( 'status' => 401 ) );
        }
        $user_id   = (int) $payload['user_id'];
        $ticket_id = (int) $request->get_param( 'id' );
        $user      = get_userdata( $user_id );

        $post = get_post( $ticket_id );
        if ( ! $post || $post->post_type !== 'bpu_support_ticket' || (int) $post->post_author !== $user_id ) {
            return new WP_Error( 'not_found', 'Ticket not found.', array( 'status' => 404 ) );
        }

        $raw_status = get_post_meta( $ticket_id, '_bpu_ticket_status', true ) ?: 'ticket_open';
        if ( in_array( $raw_status, array( 'ticket_resolved', 'ticket_closed' ), true ) ) {
            return new WP_Error( 'ticket_closed', 'This ticket is closed.', array( 'status' => 400 ) );
        }

        $message = sanitize_textarea_field( $request->get_param( 'message' ) ?: '' );
        if ( ! $message ) {
            return new WP_Error( 'missing_message', 'Message is required.', array( 'status' => 400 ) );
        }

        $comment_id = wp_insert_comment( array(
            'comment_post_ID'      => $ticket_id,
            'comment_author'       => $user ? $user->display_name : '',
            'comment_author_email' => $user ? $user->user_email : '',
            'comment_content'      => $message,
            'comment_type'         => 'bpu_ticket_reply',
            'comment_approved'     => 1,
            'user_id'              => $user_id,
        ) );

        if ( ! $comment_id ) {
            return new WP_Error( 'insert_failed', 'Failed to save reply.', array( 'status' => 500 ) );
        }
        update_comment_meta( $comment_id, '_bpu_reply_author_type', 'member' );

        // Touch post modified date so ticket sorts to top
        wp_update_post( array( 'ID' => $ticket_id ) );

        // Handle optional attachment
        if ( ! empty( $_FILES['attachment']['tmp_name'] ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
            media_handle_upload( 'attachment', $ticket_id );
        }

        return new WP_REST_Response( array(
            'success' => true,
            'id'      => $comment_id,
        ), 201 );
    }

    // -------------------------------------------------------------------------
    // Admin Support Ticket Endpoints
    // -------------------------------------------------------------------------

    public function admin_list_tickets( WP_REST_Request $request ) {
        $status   = sanitize_text_field( $request->get_param( 'status' ) ?: 'all' );
        $category = sanitize_text_field( $request->get_param( 'category' ) ?: '' );
        $urgency  = sanitize_text_field( $request->get_param( 'urgency' ) ?: '' );
        $search   = sanitize_text_field( $request->get_param( 'search' ) ?: '' );
        $page     = max( 1, (int) ( $request->get_param( 'page' ) ?: 1 ) );
        $per_page = 25;

        $status_map = array(
            'open'        => 'ticket_open',
            'in_progress' => 'ticket_progress',
            'resolved'    => 'ticket_resolved',
            'closed'      => 'ticket_closed',
        );

        $args = array(
            'post_type'      => 'bpu_support_ticket',
            'post_status'    => 'publish',
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'orderby'        => 'modified',
            'order'          => 'DESC',
            'meta_query'     => array( 'relation' => 'AND' ),
        );

        if ( $status !== 'all' && isset( $status_map[ $status ] ) ) {
            $args['meta_query'][] = array(
                'key'   => '_bpu_ticket_status',
                'value' => $status_map[ $status ],
            );
        }
        if ( $category ) {
            $args['meta_query'][] = array(
                'key'   => '_bpu_ticket_category',
                'value' => $category,
            );
        }
        if ( $urgency ) {
            $args['meta_query'][] = array(
                'key'   => '_bpu_ticket_urgency',
                'value' => $urgency,
            );
        }
        if ( $search ) {
            $args['s'] = $search;
        }

        $query   = new WP_Query( $args );
        $tickets = array();
        foreach ( $query->posts as $post ) {
            $t       = $this->format_ticket( $post );
            $author  = get_userdata( (int) $post->post_author );
            $t['member'] = $author ? array(
                'id'           => (int) $post->post_author,
                'display_name' => $author->display_name,
                'email'        => $author->user_email,
            ) : null;
            $tickets[] = $t;
        }
        wp_reset_postdata();

        return new WP_REST_Response( array(
            'success'  => true,
            'tickets'  => $tickets,
            'total'    => $query->found_posts,
            'page'     => $page,
            'per_page' => $per_page,
            'pages'    => ceil( $query->found_posts / $per_page ),
        ), 200 );
    }

    public function admin_get_ticket( WP_REST_Request $request ) {
        $ticket_id = (int) $request->get_param( 'id' );
        $post = get_post( $ticket_id );
        if ( ! $post || $post->post_type !== 'bpu_support_ticket' ) {
            return new WP_Error( 'not_found', 'Ticket not found.', array( 'status' => 404 ) );
        }
        $ticket = $this->format_ticket( $post, true );
        $author = get_userdata( (int) $post->post_author );
        $ticket['member'] = $author ? array(
            'id'           => (int) $post->post_author,
            'display_name' => $author->display_name,
            'email'        => $author->user_email,
        ) : null;
        return new WP_REST_Response( array( 'success' => true, 'ticket' => $ticket ), 200 );
    }

    public function admin_update_ticket_status( WP_REST_Request $request ) {
        $ticket_id = (int) $request->get_param( 'id' );
        $body      = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();

        $status_map = array(
            'open'        => 'ticket_open',
            'in_progress' => 'ticket_progress',
            'resolved'    => 'ticket_resolved',
            'closed'      => 'ticket_closed',
        );
        $new_status = sanitize_text_field( $body['status'] ?? '' );
        if ( ! isset( $status_map[ $new_status ] ) ) {
            return new WP_Error( 'invalid_status', 'Invalid status.', array( 'status' => 400 ) );
        }

        $post = get_post( $ticket_id );
        if ( ! $post || $post->post_type !== 'bpu_support_ticket' ) {
            return new WP_Error( 'not_found', 'Ticket not found.', array( 'status' => 404 ) );
        }

        update_post_meta( $ticket_id, '_bpu_ticket_status', $status_map[ $new_status ] );
        wp_update_post( array( 'ID' => $ticket_id ) );

        // Optionally notify member
        $member = get_userdata( (int) $post->post_author );
        if ( $member ) {
            $subject = sprintf( '[BPU Support] Your ticket "%s" status updated', get_the_title( $post ) );
            $body_text = sprintf( "Hi %s,\n\nYour support ticket has been updated to: %s.\n\nView it here: %s\n\nBPU Support Team",
                $member->display_name, ucfirst( str_replace( '_', ' ', $new_status ) ),
                home_url( '/support/' . $ticket_id ) );
            wp_mail( $member->user_email, $subject, $body_text );
        }

        return new WP_REST_Response( array( 'success' => true, 'status' => $new_status ), 200 );
    }

    public function admin_reply_ticket( WP_REST_Request $request ) {
        $payload   = $this->verify_jwt_bearer( $request );
        $ticket_id = (int) $request->get_param( 'id' );
        $body      = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();

        $message = sanitize_textarea_field( $body['message'] ?? '' );
        if ( ! $message ) {
            return new WP_Error( 'missing_message', 'Message is required.', array( 'status' => 400 ) );
        }

        $post = get_post( $ticket_id );
        if ( ! $post || $post->post_type !== 'bpu_support_ticket' ) {
            return new WP_Error( 'not_found', 'Ticket not found.', array( 'status' => 404 ) );
        }

        $admin_user_id = $payload ? ( $payload['user_id'] ?? 0 ) : 0;
        $admin         = $admin_user_id ? get_userdata( (int) $admin_user_id ) : null;

        $comment_id = wp_insert_comment( array(
            'comment_post_ID'      => $ticket_id,
            'comment_author'       => 'BPU Support',
            'comment_author_email' => get_option( 'admin_email' ),
            'comment_content'      => $message,
            'comment_type'         => 'bpu_ticket_reply',
            'comment_approved'     => 1,
            'user_id'              => $admin_user_id,
        ) );

        if ( ! $comment_id ) {
            return new WP_Error( 'insert_failed', 'Failed to save reply.', array( 'status' => 500 ) );
        }
        update_comment_meta( $comment_id, '_bpu_reply_author_type', 'staff' );

        // If status is still open, move to in_progress
        $current = get_post_meta( $ticket_id, '_bpu_ticket_status', true );
        if ( $current === 'ticket_open' ) {
            update_post_meta( $ticket_id, '_bpu_ticket_status', 'ticket_progress' );
        }
        wp_update_post( array( 'ID' => $ticket_id ) );

        // Email the member
        $member = get_userdata( (int) $post->post_author );
        if ( $member ) {
            $subject  = sprintf( '[BPU Support] New reply on your ticket: %s', get_the_title( $post ) );
            $body_txt = sprintf( "Hi %s,\n\nBPU Support has replied to your ticket:\n\n---\n%s\n---\n\nView the full thread: %s\n\nBPU Support Team",
                $member->display_name, $message, home_url( '/support/' . $ticket_id ) );
            wp_mail( $member->user_email, $subject, $body_txt );
        }

        return new WP_REST_Response( array( 'success' => true, 'id' => $comment_id ), 201 );
    }

    // -------------------------------------------------------------------------
    // Service Request Helpers
    // -------------------------------------------------------------------------

    private function format_service_request( $post ) {
        $pid = $post->ID;
        return array(
            'id'         => $pid,
            'type'       => get_post_meta( $pid, '_bpu_sr_type', true ) ?: '',
            'status'     => get_post_meta( $pid, '_bpu_sr_status', true ) ?: 'pending',
            'data'       => json_decode( get_post_meta( $pid, '_bpu_sr_data', true ) ?: '{}', true ),
            'notes'      => get_post_meta( $pid, '_bpu_sr_notes', true ) ?: '',
            'created_at' => get_the_date( 'c', $post ),
            'updated_at' => get_the_modified_date( 'c', $post ),
        );
    }

    // -------------------------------------------------------------------------
    // Member Service Request Endpoints (Work Placement, Interview Prep, Ambassadorship)
    // -------------------------------------------------------------------------

    public function member_list_service_requests( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'unauthorized', 'Unauthorized.', array( 'status' => 401 ) );
        }
        $user_id = (int) $payload['user_id'];
        $type    = sanitize_text_field( $request->get_param( 'type' ) ?: '' );
        $page    = max( 1, (int) ( $request->get_param( 'page' ) ?: 1 ) );

        $meta_query = array( 'relation' => 'AND' );
        if ( $type ) {
            $meta_query[] = array( 'key' => '_bpu_sr_type', 'value' => $type );
        }

        $query = new WP_Query( array(
            'post_type'      => 'bpu_service_request',
            'post_status'    => 'publish',
            'author'         => $user_id,
            'posts_per_page' => 20,
            'paged'          => $page,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => $meta_query,
        ) );

        $items = array();
        foreach ( $query->posts as $post ) {
            $items[] = $this->format_service_request( $post );
        }
        wp_reset_postdata();

        return new WP_REST_Response( array(
            'success'  => true,
            'requests' => $items,
            'total'    => $query->found_posts,
            'page'     => $page,
        ), 200 );
    }

    public function member_submit_work_placement( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'unauthorized', 'Unauthorized.', array( 'status' => 401 ) );
        }
        $user_id = (int) $payload['user_id'];
        $user    = get_userdata( $user_id );

        $data = array(
            'current_level'     => sanitize_text_field( $request->get_param( 'current_level' ) ?: '' ),
            'areas_of_interest' => array_map( 'sanitize_text_field', (array) ( $request->get_param( 'areas_of_interest' ) ?: array() ) ),
            'career_goals'      => sanitize_textarea_field( $request->get_param( 'career_goals' ) ?: '' ),
            'how_heard'         => sanitize_text_field( $request->get_param( 'how_heard' ) ?: '' ),
        );

        if ( ! $data['current_level'] || empty( $data['areas_of_interest'] ) || ! $data['career_goals'] ) {
            return new WP_Error( 'missing_fields', 'Required fields missing.', array( 'status' => 400 ) );
        }

        $post_id = wp_insert_post( array(
            'post_type'   => 'bpu_service_request',
            'post_title'  => 'Work Placement — ' . ( $user ? $user->display_name : '' ),
            'post_status' => 'publish',
            'post_author' => $user_id,
        ), true );

        if ( is_wp_error( $post_id ) ) {
            return new WP_Error( 'insert_failed', 'Failed to submit request.', array( 'status' => 500 ) );
        }

        update_post_meta( $post_id, '_bpu_sr_type', 'work_placement' );
        update_post_meta( $post_id, '_bpu_sr_status', 'pending' );
        update_post_meta( $post_id, '_bpu_sr_data', wp_json_encode( $data ) );

        if ( ! empty( $_FILES['cv']['tmp_name'] ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
            $cv_id = media_handle_upload( 'cv', $post_id );
            if ( ! is_wp_error( $cv_id ) ) {
                update_post_meta( $post_id, '_bpu_sr_cv_id', $cv_id );
                update_user_meta( $user_id, '_bpu_member_cv_id', $cv_id );
            }
        }

        // Admin notification
        $admin_email = get_option( '_bpu_work_placement_notification_email' ) ?: get_option( '_bpu_programme_notification_email' ) ?: get_option( '_bpu_form_notification_email' ) ?: get_option( 'admin_email' );
        wp_mail(
            $admin_email,
            sprintf( '[BPU] New work placement request — %s', $user ? $user->display_name : 'Unknown' ),
            sprintf(
                "A new work placement request has been submitted.\n\nFrom: %s <%s>\nLevel: %s\nAreas: %s\n\nCareer Goals:\n%s",
                $user ? $user->display_name : '', $user ? $user->user_email : '',
                $data['current_level'],
                implode( ', ', $data['areas_of_interest'] ),
                $data['career_goals']
            ),
            array( 'Content-Type: text/plain; charset=UTF-8' )
        );

        return new WP_REST_Response( array( 'success' => true, 'id' => $post_id ), 201 );
    }

    public function member_submit_interview_prep_request( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'unauthorized', 'Unauthorized.', array( 'status' => 401 ) );
        }
        $user_id = (int) $payload['user_id'];
        $user    = get_userdata( $user_id );

        $data = array(
            'organisation'   => sanitize_text_field( $request->get_param( 'organisation' ) ?: '' ),
            'role'           => sanitize_text_field( $request->get_param( 'role' ) ?: '' ),
            'interview_type' => sanitize_text_field( $request->get_param( 'interview_type' ) ?: '' ),
            'industry'       => sanitize_text_field( $request->get_param( 'industry' ) ?: '' ),
            'interview_date' => sanitize_text_field( $request->get_param( 'interview_date' ) ?: '' ),
            'rounds_completed' => sanitize_text_field( $request->get_param( 'rounds_completed' ) ?: '0' ),
            'specific_help'  => sanitize_textarea_field( $request->get_param( 'specific_help' ) ?: '' ),
        );

        if ( ! $data['role'] || ! $data['interview_type'] || ! $data['specific_help'] ) {
            return new WP_Error( 'missing_fields', 'Required fields missing.', array( 'status' => 400 ) );
        }

        $post_id = wp_insert_post( array(
            'post_type'   => 'bpu_service_request',
            'post_title'  => 'Interview Prep — ' . ( $user ? $user->display_name : '' ) . ' · ' . $data['role'],
            'post_status' => 'publish',
            'post_author' => $user_id,
        ), true );

        if ( is_wp_error( $post_id ) ) {
            return new WP_Error( 'insert_failed', 'Failed to submit request.', array( 'status' => 500 ) );
        }

        update_post_meta( $post_id, '_bpu_sr_type', 'interview_prep' );
        update_post_meta( $post_id, '_bpu_sr_status', 'pending' );
        update_post_meta( $post_id, '_bpu_sr_data', wp_json_encode( $data ) );

        if ( ! empty( $_FILES['attachment']['tmp_name'] ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
            $att_id = media_handle_upload( 'attachment', $post_id );
            if ( ! is_wp_error( $att_id ) ) {
                update_post_meta( $post_id, '_bpu_sr_attachment_id', $att_id );
            }
        }

        // Admin notification
        $admin_email = get_option( '_bpu_interview_prep_notification_email' ) ?: get_option( '_bpu_form_notification_email' ) ?: get_option( 'admin_email' );
        wp_mail(
            $admin_email,
            sprintf( '[BPU] New interview prep request — %s', $user ? $user->display_name : 'Unknown' ),
            sprintf(
                "A new interview prep request has been submitted.\n\nFrom: %s <%s>\nRole: %s\nOrganisation: %s\nInterview Type: %s\nInterview Date: %s\n\nSpecific Help Needed:\n%s",
                $user ? $user->display_name : '', $user ? $user->user_email : '',
                $data['role'], $data['organisation'],
                $data['interview_type'], $data['interview_date'],
                $data['specific_help']
            ),
            array( 'Content-Type: text/plain; charset=UTF-8' )
        );

        return new WP_REST_Response( array( 'success' => true, 'id' => $post_id ), 201 );
    }

    public function member_submit_ambassadorship( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'unauthorized', 'Unauthorized.', array( 'status' => 401 ) );
        }
        $user_id = (int) $payload['user_id'];
        $user    = get_userdata( $user_id );

        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();

        $data = array(
            'region'               => sanitize_text_field( $body['region'] ?? '' ),
            'sector'               => sanitize_text_field( $body['sector'] ?? '' ),
            'motivation'           => sanitize_textarea_field( $body['motivation'] ?? '' ),
            'community_connection' => sanitize_textarea_field( $body['community_connection'] ?? '' ),
            'representation'       => sanitize_textarea_field( $body['representation'] ?? '' ),
            'linkedin_url'         => esc_url_raw( $body['linkedin_url'] ?? '' ),
        );

        if ( ! $data['region'] || ! $data['motivation'] || ! $data['representation'] ) {
            return new WP_Error( 'missing_fields', 'Region, motivation and representation are required.', array( 'status' => 400 ) );
        }

        $post_id = wp_insert_post( array(
            'post_type'   => 'bpu_service_request',
            'post_title'  => 'Ambassadorship — ' . ( $user ? $user->display_name : '' ),
            'post_status' => 'publish',
            'post_author' => $user_id,
        ), true );

        if ( is_wp_error( $post_id ) ) {
            return new WP_Error( 'insert_failed', 'Failed to submit application.', array( 'status' => 500 ) );
        }

        update_post_meta( $post_id, '_bpu_sr_type', 'ambassadorship' );
        update_post_meta( $post_id, '_bpu_sr_status', 'pending' );
        update_post_meta( $post_id, '_bpu_sr_data', wp_json_encode( $data ) );

        // Admin notification
        $admin_email = get_option( '_bpu_ambassadorship_notification_email' ) ?: get_option( '_bpu_form_notification_email' ) ?: get_option( 'admin_email' );
        wp_mail(
            $admin_email,
            sprintf( '[BPU] New ambassadorship application — %s', $user ? $user->display_name : 'Unknown' ),
            sprintf(
                "A new ambassadorship application has been submitted.\n\nFrom: %s <%s>\nRegion: %s\nSector: %s\nLinkedIn: %s\n\nMotivation:\n%s\n\nHow They Will Represent BPU:\n%s",
                $user ? $user->display_name : '', $user ? $user->user_email : '',
                $data['region'], $data['sector'], $data['linkedin_url'],
                $data['motivation'], $data['representation']
            ),
            array( 'Content-Type: text/plain; charset=UTF-8' )
        );

        return new WP_REST_Response( array( 'success' => true, 'id' => $post_id ), 201 );
    }

    // -------------------------------------------------------------------------
    // Admin Service Request Endpoints
    // -------------------------------------------------------------------------

    public function admin_list_service_requests( WP_REST_Request $request ) {
        $type     = sanitize_text_field( $request->get_param( 'type' ) ?: '' );
        $status   = sanitize_text_field( $request->get_param( 'status' ) ?: '' );
        $search   = sanitize_text_field( $request->get_param( 'search' ) ?: '' );
        $page     = max( 1, (int) ( $request->get_param( 'page' ) ?: 1 ) );
        $per_page = 25;

        $meta_query = array( 'relation' => 'AND' );
        if ( $type ) {
            $meta_query[] = array( 'key' => '_bpu_sr_type', 'value' => $type );
        } else {
            // Safe Space requests have their own admin section — exclude them here.
            $meta_query[] = array(
                'key'     => '_bpu_sr_type',
                'value'   => 'safe_space',
                'compare' => '!=',
            );
        }
        if ( $status ) {
            $meta_query[] = array( 'key' => '_bpu_sr_status', 'value' => $status );
        }

        $args = array(
            'post_type'      => 'bpu_service_request',
            'post_status'    => 'publish',
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => $meta_query,
        );
        if ( $search ) {
            $args['s'] = $search;
        }

        $query = new WP_Query( $args );
        $items = array();
        foreach ( $query->posts as $post ) {
            $item   = $this->format_service_request( $post );
            $author = get_userdata( (int) $post->post_author );
            $item['member'] = $author ? array(
                'id'           => (int) $post->post_author,
                'display_name' => $author->display_name,
                'email'        => $author->user_email,
            ) : null;
            $items[] = $item;
        }
        wp_reset_postdata();

        return new WP_REST_Response( array(
            'success'  => true,
            'requests' => $items,
            'total'    => $query->found_posts,
            'page'     => $page,
            'per_page' => $per_page,
            'pages'    => ceil( $query->found_posts / $per_page ),
        ), 200 );
    }

    public function admin_get_service_request( WP_REST_Request $request ) {
        $id   = (int) $request->get_param( 'id' );
        $post = get_post( $id );
        if ( ! $post || $post->post_type !== 'bpu_service_request' ) {
            return new WP_Error( 'not_found', 'Request not found.', array( 'status' => 404 ) );
        }
        $item   = $this->format_service_request( $post );
        $author = get_userdata( (int) $post->post_author );
        $item['member'] = $author ? array(
            'id'           => (int) $post->post_author,
            'display_name' => $author->display_name,
            'email'        => $author->user_email,
        ) : null;
        // Attachment URL if present
        $att_id = get_post_meta( $id, '_bpu_sr_attachment_id', true ) ?: get_post_meta( $id, '_bpu_sr_cv_id', true );
        $item['attachment_url'] = $att_id ? wp_get_attachment_url( (int) $att_id ) : null;
        return new WP_REST_Response( array( 'success' => true, 'request' => $item ), 200 );
    }

    public function admin_update_service_request_status( WP_REST_Request $request ) {
        $id   = (int) $request->get_param( 'id' );
        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();

        $allowed = array( 'pending', 'under_review', 'accepted', 'rejected', 'completed' );
        $new_status = sanitize_text_field( $body['status'] ?? '' );
        if ( ! in_array( $new_status, $allowed, true ) ) {
            return new WP_Error( 'invalid_status', 'Invalid status.', array( 'status' => 400 ) );
        }

        $post = get_post( $id );
        if ( ! $post || $post->post_type !== 'bpu_service_request' ) {
            return new WP_Error( 'not_found', 'Request not found.', array( 'status' => 404 ) );
        }

        update_post_meta( $id, '_bpu_sr_status', $new_status );
        wp_update_post( array( 'ID' => $id ) );

        // Notify member of status change
        $member = get_userdata( (int) $post->post_author );
        if ( $member ) {
            $type_label = str_replace( '_', ' ', get_post_meta( $id, '_bpu_sr_type', true ) );
            $subject = sprintf( '[BPU] Your %s application has been updated', ucwords( $type_label ) );
            $msg = sprintf( "Hi %s,\n\nYour %s application status has been updated to: %s.\n\nIf you have any questions, please contact support via the member portal.\n\nBPU Team",
                $member->display_name, ucwords( $type_label ), ucwords( str_replace( '_', ' ', $new_status ) ) );
            wp_mail( $member->user_email, $subject, $msg );
        }

        return new WP_REST_Response( array( 'success' => true, 'status' => $new_status ), 200 );
    }

    public function admin_add_service_request_note( WP_REST_Request $request ) {
        $id   = (int) $request->get_param( 'id' );
        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();

        $note = sanitize_textarea_field( $body['note'] ?? '' );
        if ( ! $note ) {
            return new WP_Error( 'missing_note', 'Note is required.', array( 'status' => 400 ) );
        }

        $post = get_post( $id );
        if ( ! $post || $post->post_type !== 'bpu_service_request' ) {
            return new WP_Error( 'not_found', 'Request not found.', array( 'status' => 404 ) );
        }

        // Append to existing notes with timestamp
        $existing = get_post_meta( $id, '_bpu_sr_notes', true ) ?: '';
        $payload  = $this->verify_jwt_bearer( $request );
        $admin    = $payload && ! empty( $payload['user_id'] ) ? get_userdata( (int) $payload['user_id'] ) : null;
        $timestamp = current_time( 'Y-m-d H:i' );
        $by        = $admin ? $admin->display_name : 'Admin';
        $new_note  = "[{$timestamp} · {$by}] {$note}";
        $combined  = $existing ? $existing . "\n\n" . $new_note : $new_note;

        update_post_meta( $id, '_bpu_sr_notes', $combined );
        wp_update_post( array( 'ID' => $id ) );

        return new WP_REST_Response( array( 'success' => true, 'note' => $new_note ), 201 );
    }

    // =========================================================================
    // Programme Applications — submission, admin list, admin update
    // =========================================================================

    /**
     * Shared submission handler for all /programmes/* routes.
     * Stores as bpu_service_request with _bpu_sr_programme meta.
     */
    private function programmes_submit( WP_REST_Request $request, string $programme ) {
        $payload = $this->verify_jwt_bearer( $request );
        $user_id = $payload ? (int) ( $payload['user_id'] ?? 0 ) : 0;
        $user    = $user_id ? get_userdata( $user_id ) : null;

        // Collect all form fields submitted as multipart/form-data
        $allowed_fields = array(
            'first-name', 'your-name', 'your-email', 'nearest-city', 'nearest-city-other',
            'selected-other', 'which-uni', 'year-of-study', 'ethnic-background',
            'your-nationality', 'work-rights', 'applicant-gender', 'years-experience',
            'your-phone', 'date-321', 'your-location', 'textarea-aspiration',
            'your-disabilities', 'your-school', 'current-level', 'select-area',
            'other-area', 'your-skills', 'select-jobtype',
            'organisation-name', 'contact-name', 'contact-title', 'additional-information',
        );
        $data = array();
        foreach ( $allowed_fields as $key ) {
            $val = $request->get_param( $key );
            if ( $val !== null && $val !== '' ) {
                $data[ $key ] = sanitize_text_field( (string) $val );
            }
        }

        // Multi-value interest-programme[] (talent-access form)
        $ip = $request->get_param( 'interest-programme' );
        if ( ! $ip && isset( $_POST['interest-programme'] ) ) {
            $ip = (array) $_POST['interest-programme'];
        }
        if ( is_array( $ip ) ) {
            $data['interest-programme[]'] = implode( ', ', array_map( 'sanitize_text_field', $ip ) );
        } elseif ( $ip ) {
            $data['interest-programme[]'] = sanitize_text_field( (string) $ip );
        }

        $email = $data['your-email'] ?? ( $user ? $user->user_email : '' );
        if ( ! is_email( $email ) ) {
            return new WP_Error( 'invalid_email', 'A valid email address is required.', array( 'status' => 400 ) );
        }

        $label   = ucwords( str_replace( '-', ' ', $programme ) );
        $name    = $data['first-name'] ?? $data['your-name'] ?? $data['contact-name'] ?? ( $user ? $user->display_name : 'Applicant' );
        $post_id = wp_insert_post( array_filter( array(
            'post_type'   => 'bpu_service_request',
            'post_title'  => $label . ' \xe2\x80\x94 ' . $name,
            'post_status' => 'publish',
            'post_author' => $user_id ?: null,
        ) ), true );

        if ( is_wp_error( $post_id ) ) {
            return new WP_Error( 'insert_failed', 'Failed to submit application.', array( 'status' => 500 ) );
        }

        update_post_meta( $post_id, '_bpu_sr_type',      'programme_' . str_replace( '-', '_', $programme ) );
        update_post_meta( $post_id, '_bpu_sr_programme',  $programme );
        update_post_meta( $post_id, '_bpu_sr_status',     'pending' );
        update_post_meta( $post_id, '_bpu_sr_data',       wp_json_encode( $data ) );

        // CV upload (field key differs by programme)
        $file_key = ( $programme === 'nextgen' ) ? 'file-cv' : 'your-file';
        if ( ! empty( $_FILES[ $file_key ]['tmp_name'] ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
            $cv_id = media_handle_upload( $file_key, $post_id );
            if ( ! is_wp_error( $cv_id ) ) {
                update_post_meta( $post_id, '_bpu_sr_cv_id', $cv_id );
                if ( $user_id ) {
                    update_user_meta( $user_id, '_bpu_member_cv_id', $cv_id );
                }
            }
        }

        // Notify admin
        $admin_email = get_option( '_bpu_programme_notification_email' ) ?: get_option( '_bpu_form_notification_email' ) ?: get_option( 'admin_email' );
        $tpl = $this->render_email_template( 'programme_application_submitted', array(
            'programme' => $label,
            'name'      => $name,
            'email'     => $email,
            'admin_url' => admin_url( 'post.php?post=' . $post_id . '&action=edit' ),
        ) );
        wp_mail( $admin_email, $tpl['subject'], $tpl['html'], array( 'Content-Type: text/html; charset=UTF-8' ) );

        return new WP_REST_Response( array( 'status' => 'success', 'id' => $post_id ), 201 );
    }

    /** GET /admin/programme-applications */
    public function admin_list_programme_applications( WP_REST_Request $request ) {
        $programme = sanitize_text_field( $request->get_param( 'programme' ) ?: '' );
        $status    = sanitize_text_field( $request->get_param( 'status' )    ?: '' );
        $search    = sanitize_text_field( $request->get_param( 'search' )    ?: '' );
        $page      = max( 1, (int) $request->get_param( 'page' ) );
        $per_page  = min( 100, max( 1, (int) $request->get_param( 'per_page' ) ) );

        $meta_query = array( 'relation' => 'AND' );
        if ( $programme ) {
            $meta_query[] = array( 'key' => '_bpu_sr_programme', 'value' => $programme );
        } else {
            $meta_query[] = array(
                'key'     => '_bpu_sr_type',
                'value'   => array( 'programme_black_interns', 'programme_experienced_talent', 'programme_nextgen', 'programme_talent_access' ),
                'compare' => 'IN',
            );
        }
        if ( $status ) {
            $meta_query[] = array( 'key' => '_bpu_sr_status', 'value' => $status );
        }

        $args = array(
            'post_type'      => 'bpu_service_request',
            'post_status'    => 'publish',
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => $meta_query,
        );
        if ( $search ) {
            $args['s'] = $search;
        }

        $query = new WP_Query( $args );
        $items = array();
        foreach ( $query->posts as $post ) {
            $pid    = $post->ID;
            $cv_id  = get_post_meta( $pid, '_bpu_sr_cv_id', true );
            $items[] = array(
                'id'         => $pid,
                'programme'  => get_post_meta( $pid, '_bpu_sr_programme', true ) ?: '',
                'status'     => get_post_meta( $pid, '_bpu_sr_status',    true ) ?: 'pending',
                'data'       => json_decode( get_post_meta( $pid, '_bpu_sr_data', true ) ?: '{}', true ),
                'notes'      => get_post_meta( $pid, '_bpu_sr_notes',     true ) ?: '',
                'cv_url'     => $cv_id ? wp_get_attachment_url( (int) $cv_id ) : null,
                'created_at' => get_the_date( 'c', $post ),
                'updated_at' => get_the_modified_date( 'c', $post ),
            );
        }
        wp_reset_postdata();

        return new WP_REST_Response( array(
            'applications' => $items,
            'total'        => $query->found_posts,
            'page'         => $page,
            'per_page'     => $per_page,
            'pages'        => (int) ceil( $query->found_posts / $per_page ),
        ), 200 );
    }

    /** POST /admin/programme-applications/{id}/status — update status or add note */
    public function admin_update_programme_application( WP_REST_Request $request ) {
        $id   = (int) $request->get_param( 'id' );
        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();

        $post = get_post( $id );
        if ( ! $post || $post->post_type !== 'bpu_service_request' ) {
            return new WP_Error( 'not_found', 'Application not found.', array( 'status' => 404 ) );
        }

        if ( isset( $body['status'] ) ) {
            $allowed = array( 'pending', 'under_review', 'shortlisted', 'accepted', 'rejected' );
            $new_status = sanitize_text_field( $body['status'] );
            if ( ! in_array( $new_status, $allowed, true ) ) {
                return new WP_Error( 'invalid_status', 'Invalid status value.', array( 'status' => 400 ) );
            }
            update_post_meta( $id, '_bpu_sr_status', $new_status );
            wp_update_post( array( 'ID' => $id ) );

            // When accepted, mark the user as programme-accepted for talent pool eligibility
            if ( $new_status === 'accepted' && $post->post_author ) {
                $prog = get_post_meta( $id, '_bpu_sr_programme', true ) ?: '';
                if ( $prog ) {
                    update_user_meta( (int) $post->post_author, '_bpu_programme_accepted', $prog );
                }
            }

            // Email notification to member
            $member = get_userdata( (int) $post->post_author );
            if ( $member ) {
                $prog_label   = ucwords( str_replace( array( 'programme_', '_' ), array( '', ' ' ), get_post_meta( $id, '_bpu_sr_type', true ) ?: '' ) );
                $status_label = ucwords( str_replace( '_', ' ', $new_status ) );
                $tpl = $this->render_email_template( 'programme_application_status', array_merge( $this->user_vars( $member ), array(
                    'programme'  => $prog_label,
                    'status'     => $status_label,
                    'portal_url' => 'https://app.blackprofessionals.uk/programmes',
                ) ) );
                wp_mail( $member->user_email, $tpl['subject'], $tpl['html'], array( 'Content-Type: text/html; charset=UTF-8' ) );
            }

            return new WP_REST_Response( array( 'success' => true, 'status' => $new_status ), 200 );
        }

        if ( isset( $body['note'] ) ) {
            $note = sanitize_textarea_field( $body['note'] );
            if ( ! $note ) {
                return new WP_Error( 'missing_note', 'Note text is required.', array( 'status' => 400 ) );
            }
            $payload   = $this->verify_jwt_bearer( $request );
            $admin     = $payload && ! empty( $payload['user_id'] ) ? get_userdata( (int) $payload['user_id'] ) : null;
            $new_note  = '[' . current_time( 'Y-m-d H:i' ) . ' \xc2\xb7 ' . ( $admin ? $admin->display_name : 'Admin' ) . '] ' . $note;
            $existing  = get_post_meta( $id, '_bpu_sr_notes', true ) ?: '';
            update_post_meta( $id, '_bpu_sr_notes', $existing ? $existing . "\n\n" . $new_note : $new_note );
            wp_update_post( array( 'ID' => $id ) );
            return new WP_REST_Response( array( 'success' => true, 'note' => $new_note ), 201 );
        }

        return new WP_Error( 'no_action', 'Provide status or note in request body.', array( 'status' => 400 ) );
    }

    // =========================================================================
    // Talent Pool
    // =========================================================================

    /** GET /member/talent-pool — return the authenticated member's opt-in status */
    public function member_get_talent_pool_status( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'unauthorized', 'Unauthorized.', array( 'status' => 401 ) );
        }
        $user_id   = (int) $payload['user_id'];
        $opted_in  = get_user_meta( $user_id, '_bpu_talent_pool_opted_in', true );
        $programme = get_user_meta( $user_id, '_bpu_programme_accepted', true ) ?: '';
        return new WP_REST_Response( array(
            'opted_in'  => $opted_in === '1',
            'programme' => $programme,
            'eligible'  => ! empty( $programme ),
        ), 200 );
    }

    /** POST /member/talent-pool — toggle opt-in */
    public function member_update_talent_pool_opt_in( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'unauthorized', 'Unauthorized.', array( 'status' => 401 ) );
        }
        $user_id = (int) $payload['user_id'];
        $body    = $request->get_json_params() ?: array();
        if ( ! isset( $body['opt_in'] ) ) {
            return new WP_Error( 'missing_field', 'opt_in boolean is required.', array( 'status' => 400 ) );
        }
        $opt_in = (bool) $body['opt_in'];
        update_user_meta( $user_id, '_bpu_talent_pool_opted_in', $opt_in ? '1' : '0' );

        // Send opt-in confirmation email to member
        if ( $opt_in ) {
            $user = get_userdata( $user_id );
            if ( $user ) {
                $tpl = $this->render_email_template( 'talent_pool_opted_in', $this->user_vars( $user ) );
                wp_mail( $user->user_email, $tpl['subject'], $tpl['html'], array( 'Content-Type: text/html; charset=UTF-8' ) );
            }
        }

        return new WP_REST_Response( array( 'opted_in' => $opt_in ), 200 );
    }

    /** GET /talent-pool — employer/admin browse of opted-in members */
    public function employer_browse_talent_pool( WP_REST_Request $request ) {
        $payload = $this->verify_jwt_bearer( $request );
        if ( ! $payload || empty( $payload['user_id'] ) ) {
            return new WP_Error( 'unauthorized', 'Unauthorized.', array( 'status' => 401 ) );
        }

        $programme = sanitize_text_field( $request->get_param( 'programme' ) ?: '' );
        $search    = sanitize_text_field( $request->get_param( 'search' )    ?: '' );
        $page      = max( 1, (int) $request->get_param( 'page' ) );
        $per_page  = min( 50, max( 1, (int) $request->get_param( 'per_page' ) ) );

        $meta_query = array(
            array( 'key' => '_bpu_talent_pool_opted_in', 'value' => '1' ),
            array( 'key' => '_bpu_programme_accepted',   'compare' => 'EXISTS' ),
        );
        if ( $programme ) {
            $meta_query[] = array( 'key' => '_bpu_programme_accepted', 'value' => $programme );
        }

        $query_args = array(
            'meta_query' => $meta_query,
            'number'     => $per_page,
            'offset'     => ( $page - 1 ) * $per_page,
            'orderby'    => 'registered',
            'order'      => 'DESC',
        );
        if ( $search ) {
            $query_args['search']         = '*' . esc_attr( $search ) . '*';
            $query_args['search_columns'] = array( 'display_name', 'user_email' );
        }

        $query = new WP_User_Query( $query_args );

        // Separate count query
        $count_args  = array_merge( $query_args, array( 'count_total' => true, 'number' => 1, 'offset' => 0 ) );
        $count_query = new WP_User_Query( $count_args );
        $total       = (int) $count_query->get_total();

        $members = array();
        foreach ( $query->get_results() as $u ) {
            $uid  = $u->ID;
            $acf  = function_exists( 'get_fields' ) ? ( get_fields( 'user_' . $uid ) ?: array() ) : array();

            // Anonymise: first name + last initial only
            $first   = $acf['first_name'] ?? $u->first_name ?? '';
            $last    = $acf['last_name']  ?? $u->last_name  ?? '';
            $display = trim( $first . ' ' . ( $last ? strtoupper( substr( $last, 0, 1 ) ) . '.' : '' ) ) ?: $u->display_name;

            $photo_id = get_user_meta( $uid, '_bpu_photo_id', true ) ?: get_user_meta( $uid, 'profile_photo_id', true );
            $cv_id    = get_user_meta( $uid, '_bpu_member_cv_id', true );

            $members[] = array(
                'id'               => $uid,
                'display_name'     => $display,
                'photo_url'        => $photo_id ? wp_get_attachment_url( (int) $photo_id ) : ( get_user_meta( $uid, 'photo_url', true ) ?: null ),
                'cv_url'           => $cv_id    ? wp_get_attachment_url( (int) $cv_id    ) : null,
                'programme'        => get_user_meta( $uid, '_bpu_programme_accepted', true ) ?: '',
                'city'             => $acf['location_city']               ?? $acf['where_in_the_uk']           ?? '',
                'industry'         => $acf['industry']                    ?? $acf['industryfield_of_expertise'] ?? '',
                'skills'           => $acf['skills_separate']             ?? '',
                'years_experience' => $acf['years_of_experience']         ?? '',
                'availability'     => $acf['open_to_opportunities']       ?? '',
            );
        }

        return new WP_REST_Response( array(
            'members'  => $members,
            'total'    => $total,
            'page'     => $page,
            'per_page' => $per_page,
            'pages'    => (int) ceil( $total / $per_page ),
        ), 200 );
    }

    // ── General contact form handler ────────────────────────────────────────

    /** POST /contact — public contact form, no auth required */
    public function contact_submit( WP_REST_Request $request ) {
        $name    = sanitize_text_field( $request->get_param( 'name' ) );
        $email   = sanitize_email( $request->get_param( 'email' ) );
        $subject = sanitize_text_field( $request->get_param( 'subject' ) ?: 'General Enquiry' );
        $message = sanitize_textarea_field( $request->get_param( 'message' ) );

        if ( ! $name || ! $email || ! $message ) {
            return new WP_Error( 'missing_fields', 'Name, email and message are required.', array( 'status' => 400 ) );
        }

        $admin_email = get_option( '_bpu_contact_notification_email' ) ?: get_option( '_bpu_form_notification_email' ) ?: get_option( 'admin_email' );
        $tpl         = $this->render_email_template( 'contact_enquiry', array(
            'name'    => $name,
            'email'   => $email,
            'subject' => $subject,
            'message' => $message,
        ) );
        $headers = array( 'Reply-To: ' . $name . ' <' . $email . '>', 'Content-Type: text/html; charset=UTF-8' );
        wp_mail( $admin_email, $tpl['subject'], $tpl['html'], $headers );

        return new WP_REST_Response( array( 'status' => 'success' ), 200 );
    }

    // ── Partnership enquiry handlers ────────────────────────────────────────

    /** POST /safe-space — public submission, no auth required */
    public function report_engage_submit( WP_REST_Request $request ) {
        $allowed = array( 're_name', 're_email', 're_org', 're_role', 're_enquiry_type', 're_message' );
        $data    = array();
        foreach ( $allowed as $key ) {
            $val = $request->get_param( $key );
            if ( $val !== null ) {
                $data[ $key ] = sanitize_textarea_field( $val );
            }
        }

        if ( empty( $data['re_name'] ) || empty( $data['re_email'] ) || empty( $data['re_message'] ) ) {
            return new WP_Error( 'missing_fields', 'Name, email and message are required.', array( 'status' => 400 ) );
        }

        $post_id = wp_insert_post( array(
            'post_type'   => 'bpu_service_request',
            'post_title'  => sanitize_text_field( $data['re_name'] ) . ' — Policy Engagement',
            'post_status' => 'publish',
        ) );

        if ( is_wp_error( $post_id ) ) {
            return new WP_Error( 'insert_failed', 'Failed to save request.', array( 'status' => 500 ) );
        }

        update_post_meta( $post_id, '_bpu_sr_type',   'report_engage' );
        update_post_meta( $post_id, '_bpu_sr_status', 'new' );
        update_post_meta( $post_id, '_bpu_sr_data',   wp_json_encode( $data ) );

        $admin_email = get_option( '_bpu_programme_notification_email' ) ?: get_option( '_bpu_form_notification_email' ) ?: get_option( 'admin_email' );
        $subject     = 'New Policy Engagement: ' . ( $data['re_enquiry_type'] ?? 'General' ) . ' — ' . $data['re_name'];
        $body        = '<h2>New Policy Engagement Enquiry</h2>'
            . '<p><strong>Name:</strong> ' . esc_html( $data['re_name'] ) . '</p>'
            . '<p><strong>Email:</strong> ' . esc_html( $data['re_email'] ) . '</p>'
            . ( ! empty( $data['re_org'] )          ? '<p><strong>Organisation:</strong> ' . esc_html( $data['re_org'] ) . '</p>'          : '' )
            . ( ! empty( $data['re_role'] )         ? '<p><strong>Role:</strong> ' . esc_html( $data['re_role'] ) . '</p>'                 : '' )
            . ( ! empty( $data['re_enquiry_type'] ) ? '<p><strong>Type:</strong> ' . esc_html( $data['re_enquiry_type'] ) . '</p>'         : '' )
            . '<p><strong>Message:</strong><br>' . nl2br( esc_html( $data['re_message'] ) ) . '</p>';

        wp_mail(
            $admin_email,
            $subject,
            $body,
            array( 'Content-Type: text/html; charset=UTF-8', 'Reply-To: ' . sanitize_email( $data['re_email'] ) )
        );

        return new WP_REST_Response( array( 'status' => 'success', 'id' => $post_id ), 201 );
    }

    public function safe_space_submit( WP_REST_Request $request ) {
        $allowed = array( 'ss_name', 'ss_phone', 'ss_email', 'ss_intent', 'ss_support_type', 'ss_experience', 'ss_mindful' );
        $data    = array();
        foreach ( $allowed as $key ) {
            $val = $request->get_param( $key );
            if ( $val !== null ) {
                $data[ $key ] = sanitize_textarea_field( $val );
            }
        }

        if ( empty( $data['ss_name'] ) || empty( $data['ss_email'] ) ) {
            return new WP_Error( 'missing_fields', 'Name and email are required.', array( 'status' => 400 ) );
        }

        $post_id = wp_insert_post( array(
            'post_type'   => 'bpu_service_request',
            'post_title'  => sanitize_text_field( $data['ss_name'] ) . ' — Safe Space Request',
            'post_status' => 'publish',
        ) );

        if ( is_wp_error( $post_id ) ) {
            return new WP_Error( 'insert_failed', 'Failed to save request.', array( 'status' => 500 ) );
        }

        update_post_meta( $post_id, '_bpu_sr_type',   'safe_space' );
        update_post_meta( $post_id, '_bpu_sr_status', 'new' );
        update_post_meta( $post_id, '_bpu_sr_data',   wp_json_encode( $data ) );

        $admin_email = get_option( '_bpu_safe_space_notification_email' ) ?: get_option( '_bpu_form_notification_email' ) ?: get_option( 'admin_email' );
        $tpl = $this->render_email_template( 'safe_space_request', array(
            'name'         => $data['ss_name']         ?? '',
            'email'        => $data['ss_email']        ?? '',
            'phone'        => $data['ss_phone']        ?? '',
            'intent'       => $data['ss_intent']       ?? '',
            'support_type' => $data['ss_support_type'] ?? '',
            'experience'   => $data['ss_experience']   ?? '',
            'mindful'      => $data['ss_mindful']      ?? '',
        ) );
        wp_mail(
            $admin_email,
            $tpl['subject'],
            $tpl['html'],
            array( 'Content-Type: text/html; charset=UTF-8', 'Reply-To: ' . sanitize_email( $data['ss_email'] ) )
        );

        return new WP_REST_Response( array( 'status' => 'success', 'id' => $post_id ), 201 );
    }

    /** GET /admin/safe-space — paginated list */
    public function admin_list_safe_space( WP_REST_Request $request ) {
        $status   = sanitize_text_field( $request->get_param( 'status' ) ?: '' );
        $search   = sanitize_text_field( $request->get_param( 'search' ) ?: '' );
        $page     = max( 1, (int) ( $request->get_param( 'page' ) ?: 1 ) );
        $per_page = 25;

        $meta_query = array( array( 'key' => '_bpu_sr_type', 'value' => 'safe_space' ) );
        if ( $status ) {
            $meta_query[] = array( 'key' => '_bpu_sr_status', 'value' => $status );
        }

        $args = array(
            'post_type'      => 'bpu_service_request',
            'post_status'    => 'publish',
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => $meta_query,
        );
        if ( $search ) {
            $args['s'] = $search;
        }

        $query = new WP_Query( $args );
        $rows  = array();
        foreach ( $query->posts as $post ) {
            $raw  = get_post_meta( $post->ID, '_bpu_sr_data', true );
            $data = $raw ? json_decode( $raw, true ) : array();
            $rows[] = array(
                'id'         => $post->ID,
                'status'     => get_post_meta( $post->ID, '_bpu_sr_status', true ) ?: 'new',
                'notes'      => get_post_meta( $post->ID, '_bpu_sr_notes', true ) ?: '',
                'data'       => $data,
                'created_at' => get_the_date( 'c', $post ),
                'updated_at' => get_the_modified_date( 'c', $post ),
            );
        }
        wp_reset_postdata();

        return new WP_REST_Response( array(
            'requests' => $rows,
            'total'    => $query->found_posts,
            'page'     => $page,
            'per_page' => $per_page,
            'pages'    => ceil( $query->found_posts / $per_page ),
        ), 200 );
    }

    /** POST /admin/safe-space/{id}/status — update status or add note */
    public function admin_update_safe_space( WP_REST_Request $request ) {
        $id   = (int) $request->get_param( 'id' );
        $body = $request->get_json_params();
        if ( ! is_array( $body ) ) $body = array();

        $post = get_post( $id );
        if ( ! $post || get_post_meta( $id, '_bpu_sr_type', true ) !== 'safe_space' ) {
            return new WP_Error( 'not_found', 'Request not found.', array( 'status' => 404 ) );
        }

        $allowed_statuses = array( 'new', 'in_progress', 'resolved', 'closed' );
        if ( ! empty( $body['status'] ) && in_array( $body['status'], $allowed_statuses, true ) ) {
            update_post_meta( $id, '_bpu_sr_status', $body['status'] );
        }

        $note = '';
        if ( ! empty( $body['note'] ) ) {
            $note     = sanitize_textarea_field( $body['note'] );
            $existing = get_post_meta( $id, '_bpu_sr_notes', true ) ?: '';
            $ts       = current_time( 'Y-m-d H:i' );
            $appended = $existing ? $existing . "\n\n[{$ts}] " . $note : "[{$ts}] " . $note;
            update_post_meta( $id, '_bpu_sr_notes', $appended );
        }

        return new WP_REST_Response( array( 'success' => true, 'note' => $note ), 200 );
    }

    /** POST /partnership — public submission, no auth required */
    public function partnership_submit( WP_REST_Request $request ) {
        $allowed = array( 'org_name', 'contact_name', 'email', 'phone', 'website', 'org_type', 'interests', 'message' );
        $data    = array();
        foreach ( $allowed as $key ) {
            $val = $request->get_param( $key );
            if ( $val !== null ) {
                $data[ $key ] = is_array( $val )
                    ? implode( ', ', array_map( 'sanitize_text_field', $val ) )
                    : sanitize_text_field( $val );
            }
        }

        if ( empty( $data['org_name'] ) || empty( $data['email'] ) ) {
            return new WP_Error( 'missing_fields', 'Organisation name and email are required.', array( 'status' => 400 ) );
        }

        $post_id = wp_insert_post( array(
            'post_type'   => 'bpu_service_request',
            'post_title'  => sanitize_text_field( $data['org_name'] ) . ' — Partnership Enquiry',
            'post_status' => 'publish',
        ) );

        if ( is_wp_error( $post_id ) ) {
            return new WP_Error( 'insert_failed', 'Failed to save enquiry.', array( 'status' => 500 ) );
        }

        update_post_meta( $post_id, '_bpu_sr_type',   'partnership' );
        update_post_meta( $post_id, '_bpu_sr_status', 'new' );
        update_post_meta( $post_id, '_bpu_sr_data',   wp_json_encode( $data ) );

        // Admin notification
        $admin_email = get_option( '_bpu_partnership_notification_email' ) ?: get_option( '_bpu_form_notification_email' ) ?: get_option( 'admin_email' );
        $tpl = $this->render_email_template( 'partnership_enquiry', array(
            'org_name'     => $data['org_name']     ?? '',
            'contact_name' => $data['contact_name'] ?? '',
            'email'        => $data['email']         ?? '',
            'phone'        => $data['phone']         ?? '',
            'website'      => $data['website']       ?? '',
            'org_type'     => $data['org_type']      ?? '',
            'interests'    => $data['interests']     ?? '',
            'message'      => $data['message']       ?? '',
            'admin_url'    => admin_url( 'admin.php?page=bpu-partnerships' ),
        ) );
        wp_mail( $admin_email, $tpl['subject'], $tpl['html'], array( 'Content-Type: text/html; charset=UTF-8' ) );

        return new WP_REST_Response( array( 'status' => 'success', 'id' => $post_id ), 201 );
    }

    /** GET /admin/partnerships — paginated list for admin */
    public function admin_list_partnerships( WP_REST_Request $request ) {
        $status   = $request->get_param( 'status' );
        $search   = $request->get_param( 'search' );
        $page     = max( 1, (int) $request->get_param( 'page' ) );
        $per_page = min( 100, max( 1, (int) $request->get_param( 'per_page' ) ) );
        $offset   = ( $page - 1 ) * $per_page;

        $meta_query = array( array( 'key' => '_bpu_sr_type', 'value' => 'partnership' ) );
        if ( $status ) {
            $meta_query[] = array( 'key' => '_bpu_sr_status', 'value' => sanitize_text_field( $status ) );
        }

        $args = array(
            'post_type'      => 'bpu_service_request',
            'post_status'    => 'publish',
            'posts_per_page' => $per_page,
            'offset'         => $offset,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => array_merge( array( 'relation' => 'AND' ), $meta_query ),
        );

        if ( $search ) {
            $args['s'] = sanitize_text_field( $search );
        }

        $query = new WP_Query( $args );
        $total = $query->found_posts;

        $enquiries = array();
        foreach ( $query->posts as $post ) {
            $raw_data = get_post_meta( $post->ID, '_bpu_sr_data', true );
            $data     = $raw_data ? json_decode( $raw_data, true ) : array();

            // If search is set, filter by org_name or email in data
            if ( $search ) {
                $haystack = strtolower( ( $data['org_name'] ?? '' ) . ' ' . ( $data['email'] ?? '' ) . ' ' . ( $data['contact_name'] ?? '' ) );
                if ( strpos( $haystack, strtolower( $search ) ) === false ) {
                    $total--;
                    continue;
                }
            }

            $enquiries[] = array(
                'id'         => $post->ID,
                'status'     => get_post_meta( $post->ID, '_bpu_sr_status', true ) ?: 'new',
                'data'       => $data,
                'notes'      => get_post_meta( $post->ID, '_bpu_sr_notes', true ) ?: '',
                'created_at' => $post->post_date_gmt,
                'updated_at' => $post->post_modified_gmt,
            );
        }

        return new WP_REST_Response( array(
            'enquiries' => $enquiries,
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $per_page,
            'pages'     => (int) ceil( $total / $per_page ),
        ), 200 );
    }

    /** POST /admin/partnerships/{id}/status — update status or add note */
    public function admin_update_partnership( WP_REST_Request $request ) {
        $post_id = (int) $request->get_param( 'id' );
        $post    = get_post( $post_id );

        if ( ! $post || $post->post_type !== 'bpu_service_request' ) {
            return new WP_Error( 'not_found', 'Enquiry not found.', array( 'status' => 404 ) );
        }
        if ( get_post_meta( $post_id, '_bpu_sr_type', true ) !== 'partnership' ) {
            return new WP_Error( 'not_found', 'Enquiry not found.', array( 'status' => 404 ) );
        }

        $new_status = $request->get_param( 'status' );
        $new_note   = $request->get_param( 'note' );

        $allowed_statuses = array( 'new', 'in_progress', 'converted', 'declined' );

        if ( $new_status && in_array( $new_status, $allowed_statuses, true ) ) {
            update_post_meta( $post_id, '_bpu_sr_status', $new_status );
            wp_update_post( array( 'ID' => $post_id, 'post_modified' => current_time( 'mysql' ), 'post_modified_gmt' => current_time( 'mysql', true ) ) );
        }

        $appended_note = '';
        if ( $new_note ) {
            $current_user  = wp_get_current_user();
            $timestamp     = current_time( 'Y-m-d H:i' );
            $admin_name    = $current_user->display_name ?: 'Admin';
            $appended_note = "[{$timestamp} · {$admin_name}] " . sanitize_textarea_field( $new_note );
            $existing      = get_post_meta( $post_id, '_bpu_sr_notes', true );
            $updated       = $existing ? $existing . "\n\n" . $appended_note : $appended_note;
            update_post_meta( $post_id, '_bpu_sr_notes', $updated );
        }

        return new WP_REST_Response( array(
            'status' => get_post_meta( $post_id, '_bpu_sr_status', true ),
            'note'   => $appended_note,
        ), 200 );
    }

    /**
     * POST /bpu/v1/member/change-username
     * Allows an authenticated member to change their own WordPress user_login.
     */
    public function member_change_username( WP_REST_Request $request ) {
        $user_id = get_current_user_id();
        if ( ! $user_id ) {
            return new WP_Error( 'not_authenticated', 'Not authenticated.', array( 'status' => 401 ) );
        }

        $body        = $request->get_json_params();
        $new_username = isset( $body['username'] ) ? trim( sanitize_user( $body['username'] ) ) : '';

        if ( empty( $new_username ) ) {
            return new WP_Error( 'missing_username', 'Username is required.', array( 'status' => 400 ) );
        }

        // Format: 3–30 chars, letters/numbers/dots/hyphens/underscores only
        if ( ! preg_match( '/^[a-zA-Z0-9._\-]{3,30}$/', $new_username ) ) {
            return new WP_Error( 'invalid_username', 'Username must be 3–30 characters and contain only letters, numbers, dots, hyphens or underscores.', array( 'status' => 400 ) );
        }

        // Block URL-shaped usernames
        if ( preg_match( '/\.(com|uk|net|org|io|co|info|biz|xyz)\b/i', $new_username ) || preg_match( '#https?://#i', $new_username ) ) {
            return new WP_Error( 'invalid_username', 'That username is not allowed.', array( 'status' => 400 ) );
        }

        // Check uniqueness (excluding the current user)
        $existing = get_user_by( 'login', $new_username );
        if ( $existing && (int) $existing->ID !== $user_id ) {
            return new WP_Error( 'username_taken', 'That username is already taken.', array( 'status' => 409 ) );
        }

        // No change needed
        $current_user = get_userdata( $user_id );
        if ( $current_user->user_login === $new_username ) {
            return new WP_REST_Response( array( 'success' => true, 'username' => $new_username ), 200 );
        }

        // WordPress doesn't expose user_login via wp_update_user normally;
        // use direct DB update then bust the user cache.
        global $wpdb;
        $updated = $wpdb->update(
            $wpdb->users,
            array(
                'user_login'    => $new_username,
                'user_nicename' => sanitize_title( $new_username ),
            ),
            array( 'ID' => $user_id ),
            array( '%s', '%s' ),
            array( '%d' )
        );

        if ( false === $updated ) {
            return new WP_Error( 'db_error', 'Failed to update username. Please try again.', array( 'status' => 500 ) );
        }

        // Bust WordPress's user object cache
        clean_user_cache( $user_id );

        return new WP_REST_Response( array( 'success' => true, 'username' => $new_username ), 200 );
    }

} // end class BPU_Headless_Connector

new BPU_Headless_Connector();

register_activation_hook( __FILE__, 'bpu_schedule_weekly_digest' );
register_deactivation_hook( __FILE__, 'bpu_unschedule_weekly_digest' );

function bpu_schedule_weekly_digest() {
    if ( ! wp_next_scheduled( 'bpu_weekly_job_digest' ) ) {
        wp_schedule_event( strtotime( 'next Monday 08:00:00' ), 'weekly', 'bpu_weekly_job_digest' );
    }
}

function bpu_unschedule_weekly_digest() {
    wp_clear_scheduled_hook( 'bpu_weekly_job_digest' );
}

register_activation_hook( __FILE__, 'bpu_schedule_birthday_check' );
register_deactivation_hook( __FILE__, 'bpu_unschedule_birthday_check' );

function bpu_schedule_birthday_check() {
    if ( ! wp_next_scheduled( 'bpu_daily_birthday_check' ) ) {
        wp_schedule_event( strtotime( 'tomorrow 08:00:00' ), 'daily', 'bpu_daily_birthday_check' );
    }
}

function bpu_unschedule_birthday_check() {
    wp_clear_scheduled_hook( 'bpu_daily_birthday_check' );
}
