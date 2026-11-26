<?php
/*
Plugin Name: Polls CP
Plugin URI: https://wordpress.dwbooster.com/forms/cp-polls
Description: Create classic polls and advanced polls with dependant questions.
Version: 1.1.0
Requires at least: 5.8
Requires PHP: 7.4
Author: CodePeople
Author URI: https://wordpress.dwbooster.com/forms/cp-polls
License: GPLv2
Text Domain: cp-polls
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'CP_POLLS_VERSION', '1.1.0' );
define( 'CP_POLLS_DB_VERSION', '1.1.0' );

define( 'CP_POLLS_DEFER_SCRIPTS_LOADING', ( get_option( 'CP_POLLS_LOAD_SCRIPTS', '1' ) === '1' ) );

define( 'CP_POLLS_DEFAULT_form_structure', '[[{"form_identifier":"","name":"fieldname1","shortlabel":"","index":0,"ftype":"fradio","userhelp":"","userhelpTooltip":false,"csslayout":"","title":"Select a Choice","layout":"one_column","required":true,"choiceSelected":"","showDep":false,"choices":["First Choice","Second Choice","Third Choice"],"choicesVal":["First Choice","Second Choice","Third Choice"],"choicesDep":[[],[],[]],"fBuild":{}}],[{"title":"Sample Poll","description":"Here is a sample question for the poll.","formlayout":"top_aligned","formtemplate":""}]]' );
define( 'CP_POLLS_DEFAULT_form_structure2', '[[{"form_identifier":"","name":"fieldname1","shortlabel":"","index":0,"ftype":"fradio","userhelp":"","userhelpTooltip":false,"csslayout":"","title":"Do you like this plugin?","layout":"one_column","required":true,"choiceSelected":"","showDep":true,"choices":["Yes","No"],"choicesVal":["Yes","No"],"choicesDep":[["fieldname2"],["fieldname3"]],"fBuild":{}},{"form_identifier":"","name":"fieldname2","shortlabel":"","index":1,"ftype":"fradio","userhelp":"","userhelpTooltip":false,"csslayout":"","title":"Please select why you like this plugin?","layout":"one_column","required":true,"choiceSelected":"","showDep":false,"choices":["The drag and drop form builder","The reports","The availability of multiple features"],"choicesVal":["The drag and drop form builder","The reports","The availability of multiple features"],"choicesDep":[[],[],[]],"fBuild":{}},{"form_identifier":"","name":"fieldname3","shortlabel":"","index":2,"ftype":"fradio","userhelp":"","userhelpTooltip":false,"csslayout":"","title":"Please select why you don\'t like this plugin?","layout":"one_column","required":true,"choiceSelected":"","showDep":false,"choices":["I want more features","Form builder isn\'t enough","More reports needed"],"choicesVal":["I want more features","Form builder isn\'t enough","More reports needed"],"choicesDep":[[],[],[]],"fBuild":{}}],[{"title":"Poll with dependent/cascade fields","description":"Sample poll: Plugin evaluation. Note that this poll is just a sample, the results won\'t be sent to the developers.","formlayout":"top_aligned","formtemplate":""}]]' );

define( 'CP_POLLS_POLL_LIMIT', '2' );
define( 'CP_POLLS_POLL_PRIVATE_REPORTS', 'false' );
define( 'CP_POLLS_POLL_SEE_RESULTS', 'true' );
define( 'CP_POLLS_POLL_TEXT_SEERES', 'See results' );
define( 'CP_POLLS_POLL_TEXT_PRIVATE', 'Thank you for your vote!' );
define( 'CP_POLLS_POLL_TEXT_VOTES', 'votes' );

define( 'CP_POLLS_DEFAULT_fp_subject', 'Contact from the blog...' );
define( 'CP_POLLS_DEFAULT_fp_inc_additional_info', 'false' );
define( 'CP_POLLS_DEFAULT_fp_return_page', '' );
define( 'CP_POLLS_DEFAULT_fp_message', "The following contact message has been sent:\n\n<%INFO%>\n\n" );

define( 'CP_POLLS_DEFAULT_cu_enable_copy_to_user', 'false' );
define( 'CP_POLLS_DEFAULT_cu_user_email_field', '' );
define( 'CP_POLLS_DEFAULT_cu_subject', 'Confirmation: Message received...' );
define( 'CP_POLLS_DEFAULT_cu_message', "Thank you for your message. We will reply you as soon as possible.\n\nThis is a copy of the data sent:\n\n<%INFO%>\n\nBest Regards." );
define( 'CP_POLLS_DEFAULT_email_format', 'text' );

define( 'CP_POLLS_DEFAULT_vs_use_validation', 'true' );

define( 'CP_POLLS_DEFAULT_vs_text_is_required', 'This field is required.' );
define( 'CP_POLLS_DEFAULT_vs_text_is_email', 'Please enter a valid email address.' );
define( 'CP_POLLS_DEFAULT_vs_text_datemmddyyyy', 'Please enter a valid date with this format(mm/dd/yyyy)' );
define( 'CP_POLLS_DEFAULT_vs_text_dateddmmyyyy', 'Please enter a valid date with this format(dd/mm/yyyy)' );
define( 'CP_POLLS_DEFAULT_vs_text_number', 'Please enter a valid number.' );
define( 'CP_POLLS_DEFAULT_vs_text_digits', 'Please enter only digits.' );
define( 'CP_POLLS_DEFAULT_vs_text_max', 'Please enter a value less than or equal to {0}.' );
define( 'CP_POLLS_DEFAULT_vs_text_min', 'Please enter a value greater than or equal to {0}.' );

define( 'CP_POLLS_DEFAULT_cv_enable_captcha', 'false' );
define( 'CP_POLLS_DEFAULT_cv_width', '170' );
define( 'CP_POLLS_DEFAULT_cv_height', '60' );
define( 'CP_POLLS_DEFAULT_cv_chars', '5' );
define( 'CP_POLLS_DEFAULT_cv_font', 'font-1.ttf' );
define( 'CP_POLLS_DEFAULT_cv_min_font_size', '25' );
define( 'CP_POLLS_DEFAULT_cv_max_font_size', '35' );
define( 'CP_POLLS_DEFAULT_cv_noise', '200' );
define( 'CP_POLLS_DEFAULT_cv_noise_length', '4' );
define( 'CP_POLLS_DEFAULT_cv_background', 'ffffff' );
define( 'CP_POLLS_DEFAULT_cv_border', '000000' );
define( 'CP_POLLS_DEFAULT_cv_text_enter_valid_captcha', 'Please enter a valid captcha code.' );

// GDPR & Privacy defaults.
define( 'CP_POLLS_DEFAULT_GDPR_IP_MODE', 'hash' );
define( 'CP_POLLS_DEFAULT_GDPR_COOKIE_DAYS', 30 );
define( 'CP_POLLS_DEFAULT_GDPR_RETENTION_DAYS', 0 );
define( 'CP_POLLS_DEFAULT_GDPR_RETENTION_ACTION', 'anonymize' );
define( 'CP_POLLS_DEFAULT_GDPR_ERASURE_MODE', 'anonymize' );
define( 'CP_POLLS_DEFAULT_GDPR_INCLUDE_PII_CSV', 'false' );
define( 'CP_POLLS_DEFAULT_GDPR_CONSENT_ENABLED', 'false' );
define( 'CP_POLLS_DEFAULT_GDPR_CONSENT_TEXT', 'I agree to the processing of my poll response in accordance with the {privacy_policy}.' );

if ( file_exists( dirname( __FILE__ ) . '/banner.php' ) ) {
    require_once dirname( __FILE__ ) . '/banner.php';
    $codepeople_promote_banner_plugins['cp-polls'] = array(
        'plugin_name' => 'CP Polls',
        'plugin_url'  => 'https://wordpress.org/support/plugin/cp-polls/reviews/',
    );
}

/* Initialization / install */
include_once dirname( __FILE__ ) . '/classes/cp-base-class.inc.php';
include_once dirname( __FILE__ ) . '/cp-main-class.inc.php';

$cp_pollsnv_plugin = new CP_Polls();

register_activation_hook( __FILE__, array( $cp_pollsnv_plugin, 'install' ) );
register_deactivation_hook( __FILE__, array( $cp_pollsnv_plugin, 'deactivate' ) );

add_action( 'wp_initialize_site', array( $cp_pollsnv_plugin, 'install_new_site' ), 10, 1 );
add_action( 'plugins_loaded', array( $cp_pollsnv_plugin, 'maybe_upgrade_db' ) );
add_action( 'media_buttons', array( $cp_pollsnv_plugin, 'insert_button' ), 11 );
add_action( 'init', array( $cp_pollsnv_plugin, 'data_management' ) );
add_action( 'init', array( $cp_pollsnv_plugin, 'ensure_cron_scheduled' ) );

// Scheduled WP-Cron tasks.
add_action( 'cppolls_scheduled_reports', array( $cp_pollsnv_plugin, 'run_scheduled_reports' ) );
add_action( 'cppolls_gdpr_retention_cleanup', array( $cp_pollsnv_plugin, 'run_gdpr_retention_cleanup' ) );

// WordPress Core Privacy Tools (GDPR Exporter, Eraser, Policy Guide).
add_filter( 'wp_privacy_personal_data_exporters', array( $cp_pollsnv_plugin, 'register_privacy_exporter' ) );
add_filter( 'wp_privacy_personal_data_erasers', array( $cp_pollsnv_plugin, 'register_privacy_eraser' ) );
add_action( 'admin_init', array( $cp_pollsnv_plugin, 'add_privacy_policy_content' ) );

function cppolls_plugin_init() {
    load_plugin_textdomain( 'cp-polls', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );
}
add_action( 'init', 'cppolls_plugin_init' );

if ( is_admin() ) {
    add_action( 'admin_enqueue_scripts', array( $cp_pollsnv_plugin, 'insert_adminScripts' ), 1 );
    add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $cp_pollsnv_plugin, 'plugin_page_links' ) );
    add_action( 'admin_menu', array( $cp_pollsnv_plugin, 'admin_menu' ) );
    add_action( 'enqueue_block_editor_assets', array( $cp_pollsnv_plugin, 'gutenberg_block' ) );
} else {
    add_shortcode( $cp_pollsnv_plugin->shorttag, array( $cp_pollsnv_plugin, 'filter_content' ) );
}

// Register Gutenberg block.
function cppolls_register_blocks() {
    global $cp_pollsnv_plugin;
    if ( function_exists( 'register_block_type' ) ) {
        register_block_type(
            'cppolls/form-rendering',
            array(
                'api_version'     => 3,
                'attributes'      => array(
                    'formId'     => array(
                        'type' => 'string',
                    ),
                    'instanceId' => array(
                        'type' => 'string',
                    ),
                ),
                'render_callback' => array( $cp_pollsnv_plugin, 'render_form_admin' ),
            )
        );
    }
}
add_action( 'init', 'cppolls_register_blocks' );

add_filter( 'block_categories_all', 'cppolls_register_block_category', 10, 2 );
function cppolls_register_block_category( $categories, $post ) {
    return array_merge(
        $categories,
        array(
            array(
                'slug'  => 'cppolls',
                'title' => __( 'CP Polls', 'cp-polls' ),
            ),
        )
    );
}

// Optional opt-in deactivation feedback.
if ( file_exists( dirname( __FILE__ ) . '/cp-feedback.php' ) ) {
    require_once dirname( __FILE__ ) . '/cp-feedback.php';
}

// Runtime compatibility filters with third-party optimization plugins (no DB option mutations).
add_filter( 'autoptimize_filter_js_exclude', 'cppolls_autoptimize_js_exclude' );
function cppolls_autoptimize_js_exclude( $exclude ) {
    $exclude = is_string( $exclude ) ? $exclude : '';
    if ( false === strpos( $exclude, 'jquery.validate.js' ) ) {
        $exclude = trim( 'jquery.validate.js, ' . $exclude, ', ' );
    }
    return $exclude;
}

add_filter( 'litespeed_cache_optimize_js_excludes', 'cppolls_litespeed_cache_optimize_js_excludes' );
function cppolls_litespeed_cache_optimize_js_excludes( $options ) {
    $prefix = "jquery.validate.min.js\njquery.validate.js\njquery.js\n";
    if ( is_array( $options ) ) {
        return array_unique( array_merge( array( 'jquery.validate.min.js', 'jquery.validate.js', 'jquery.js' ), $options ) );
    }
    return $prefix . (string) $options;
}

add_filter( 'option_sbp_settings', 'cppolls_sbp_fix_conflict' );
function cppolls_sbp_fix_conflict( $option ) {
    if ( ! is_admin() && is_array( $option ) && isset( $option['jquery_to_footer'] ) ) {
        unset( $option['jquery_to_footer'] );
    }
    return $option;
}

// Memoized Elementor element cache bypass for posts containing a CP Polls form.
add_action(
    'init',
    function () {
        add_filter(
            'get_post_metadata',
            function ( $v, $object_id, $meta_key, $single, $meta_type = '' ) {
                if ( '_elementor_element_cache' !== $meta_key ) {
                    return $v;
                }
                static $cache = array();
                $object_id = absint( $object_id );
                if ( ! isset( $cache[ $object_id ] ) ) {
                    global $wpdb;
                    $like = '%' . $wpdb->esc_like( 'orm_structure' ) . '%';
                    $cache[ $object_id ] = (bool) $wpdb->get_var(
                        $wpdb->prepare(
                            "SELECT 1 FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s AND meta_value LIKE %s LIMIT 1",
                            $object_id,
                            '_elementor_element_cache',
                            $like
                        )
                    );
                }
                if ( $cache[ $object_id ] ) {
                    return false;
                }
                return $v;
            },
            10,
            5
        );
    }
);
