<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CP_POLLS_BaseClass {

    protected $item = 1;
    private $option_buffered_item = null;
    private $option_buffered_id = -1;

    /**
     * Capability required to manage polls, votes, reports, and settings.
     *
     * @return string
     */
    public function get_admin_capability() {
        return apply_filters( 'cppolls_admin_capability', 'manage_options' );
    }

    /**
     * Check whether the current user can administer CP Polls.
     *
     * @return bool
     */
    public function is_administrator() {
        return current_user_can( $this->get_admin_capability() );
    }

    /**
     * Plugin activation handler (supports multisite network activation).
     *
     * @param bool $networkwide Whether activated network-wide.
     */
    public function install( $networkwide = false ) {
        if ( is_multisite() && $networkwide ) {
            $site_ids = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
            foreach ( $site_ids as $site_id ) {
                switch_to_blog( (int) $site_id );
                $this->_install();
                restore_current_blog();
            }
            return;
        }
        $this->_install();
    }

    /**
     * Install database tables when a new multisite subsite is created.
     *
     * @param WP_Site $new_site New site object.
     */
    public function install_new_site( $new_site ) {
        if ( ! is_object( $new_site ) || empty( $new_site->blog_id ) ) {
            return;
        }
        if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        if ( is_plugin_active_for_network( plugin_basename( dirname( __DIR__ ) . '/cp-polls.php' ) ) ) {
            switch_to_blog( (int) $new_site->blog_id );
            $this->_install();
            restore_current_blog();
        }
    }

    /**
     * Clean up scheduled WP-Cron hooks on plugin deactivation.
     */
    public function deactivate() {
        wp_clear_scheduled_hook( 'cppolls_scheduled_reports' );
        wp_clear_scheduled_hook( 'cppolls_gdpr_retention_cleanup' );
    }

    /**
     * Safely retrieve a request parameter with wp_unslash().
     *
     * @param string $key    Parameter key.
     * @param string $method 'any', 'get', or 'post'.
     * @return mixed
     */
    public function get_param( $key, $method = 'any' ) {
        if ( ( 'any' === $method || 'get' === $method ) && isset( $_GET[ $key ] ) && '' !== $_GET[ $key ] ) {
            return wp_unslash( $_GET[ $key ] );
        }
        if ( ( 'any' === $method || 'post' === $method ) && isset( $_POST[ $key ] ) && '' !== $_POST[ $key ] ) {
            return wp_unslash( $_POST[ $key ] );
        }
        return '';
    }

    /**
     * Get the relative site path (without trailing slash) for the current blog.
     *
     * @param bool $admin Whether to return the admin path.
     * @return string
     */
    public function get_site_url( $admin = false ) {
        $blog   = get_current_blog_id();
        $url    = $admin ? get_admin_url( $blog ) : get_home_url( $blog );
        $parsed = wp_parse_url( $url );
        $path   = isset( $parsed['path'] ) ? (string) $parsed['path'] : '';
        return rtrim( $path, '/' );
    }

    /**
     * Get the full site or admin URL safely using WordPress core functions (no HTTP_HOST injection).
     *
     * @param bool $admin Whether to return the admin URL.
     * @return string
     */
    public function get_FULL_site_url( $admin = false ) {
        $blog = get_current_blog_id();
        $url  = $admin ? get_admin_url( $blog ) : get_home_url( $blog );
        return untrailingslashit( $url );
    }

    /**
     * Normalize stored form JSON strings.
     *
     * @param string $str Raw JSON string.
     * @return string
     */
    public function cleanJSON( $str ) {
        if ( ! is_string( $str ) ) {
            return '';
        }
        $str = str_replace( '&qquot;', '"', $str );
        $str = str_replace( "\t", ' ', $str );
        $str = str_replace( "\n", '\n', $str );
        $str = str_replace( "\r", '', $str );
        return $str;
    }

    /**
     * Safely verify and add a column to a plugin table.
     *
     * @param string $table Full table name.
     * @param string $field Column name.
     * @param string $type  SQL column definition.
     */
    public function add_field_verify( $table, $field, $type = 'text' ) {
        global $wpdb;

        if ( ! preg_match( '/^[A-Za-z0-9_]+$/', $table ) || ! preg_match( '/^[A-Za-z0-9_]+$/', $field ) ) {
            return;
        }
        if ( ! preg_match( '/^(VARCHAR\(\d+\)|INT(\(\d+\))?|TEXT|MEDIUMTEXT)(\s+(NOT\s+NULL|DEFAULT\s+(\'[^\']*\'|-?\d+)))*$/i', trim( $type ) ) ) {
            return;
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $results = $wpdb->get_results( $wpdb->prepare( "SHOW COLUMNS FROM `{$table}` WHERE Field = %s", $field ) );
        if ( empty( $results ) ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $wpdb->query( "ALTER TABLE `{$table}` ADD `{$field}` {$type}" );
        }
    }

    /**
     * Clear the cached row for the current poll item.
     */
    public function clear_option_cache() {
        $this->option_buffered_item = null;
        $this->option_buffered_id   = -1;
    }

    /**
     * Retrieve a setting column from the current poll's database row.
     *
     * @param string $field         Column name.
     * @param mixed  $default_value Fallback default.
     * @return mixed
     */
    public function get_option( $field, $default_value = '' ) {
        global $wpdb;

        $item_id = absint( $this->item );
        if ( $this->option_buffered_id !== $item_id ) {
            $table  = $wpdb->prefix . $this->table_items;
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $myrows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$table}` WHERE id = %d LIMIT 1", $item_id ) );
            if ( ! empty( $myrows ) ) {
                $this->option_buffered_item = $myrows[0];
                $this->option_buffered_id   = $item_id;
            } else {
                $this->option_buffered_item = null;
                $this->option_buffered_id   = $item_id;
                return $default_value;
            }
        }

        if ( is_object( $this->option_buffered_item ) && property_exists( $this->option_buffered_item, $field ) ) {
            $value = $this->option_buffered_item->$field;
        } else {
            $value = '';
        }

        $form_structure = ( is_object( $this->option_buffered_item ) && property_exists( $this->option_buffered_item, 'form_structure' ) )
            ? $this->option_buffered_item->form_structure
            : '';

        if ( '' === $value && '' === $form_structure ) {
            return $default_value;
        }
        return $value;
    }

    /**
     * Safely decode stored submission data (supports new JSON format and legacy serialized arrays).
     *
     * @param string $raw Raw database string.
     * @return array
     */
    public function decode_posted_data( $raw ) {
        if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
            return array();
        }
        $trimmed = trim( $raw );
        if ( '{' === $trimmed[0] || '[' === $trimmed[0] ) {
            $decoded = json_decode( $trimmed, true );
            if ( is_array( $decoded ) ) {
                return $decoded;
            }
        }
        if ( is_serialized( $trimmed ) ) {
            $decoded = @unserialize( $trimmed, array( 'allowed_classes' => false ) );
            if ( is_array( $decoded ) ) {
                return $decoded;
            }
        }
        return array();
    }

    /**
     * Encode submission data safely as JSON (eliminates PHP Object Injection risk).
     *
     * @param array $data Submission data array.
     * @return string
     */
    public function encode_posted_data( $data ) {
        $encoded = wp_json_encode( is_array( $data ) ? $data : array() );
        return false !== $encoded ? $encoded : '{}';
    }

    /**
     * Retrieve sanitized custom CSS (seamlessly supports both plain CSS and legacy Base64 storage).
     *
     * @return string
     */
    public function get_custom_css() {
        $raw = get_option( 'CP_POLLS_CSS', '' );
        if ( ! is_string( $raw ) || '' === $raw ) {
            return '';
        }
        // Detect legacy Base64-encoded CSS if no plain CSS punctuation is present.
        if ( preg_match( '/^[A-Za-z0-9+\/\r\n]+=*$/', trim( $raw ) ) && 0 === strlen( trim( $raw ) ) % 4 ) {
            $decoded = base64_decode( $raw, true );
            if ( false !== $decoded && '' !== $decoded && preg_match( '//u', $decoded ) ) {
                $raw = $decoded;
            }
        }
        return $this->sanitize_custom_css( $raw );
    }

    /**
     * Sanitize custom CSS without corrupting valid CSS combinators like '>' or quotes.
     *
     * @param string $css Raw CSS string.
     * @return string
     */
    public function sanitize_custom_css( $css ) {
        $css = str_replace( "\0", '', (string) $css );
        $css = wp_strip_all_tags( $css );
        $css = preg_replace( '#<\s*/?\s*style[^>]*>#i', '', $css );
        return trim( (string) $css );
    }

    /**
     * Get a global GDPR option from wp_options.
     *
     * @param string $key     Option suffix (without CP_POLLS_gdpr_ prefix).
     * @param mixed  $default Default value.
     * @return mixed
     */
    public function get_gdpr_option( $key, $default = '' ) {
        return get_option( 'CP_POLLS_gdpr_' . $key, $default );
    }

    /**
     * Resolve effective IP storage mode for the current poll ('none', 'hash', 'anonymize', 'full').
     *
     * @return string
     */
    public function get_effective_ip_mode() {
        $allowed = array( 'none', 'hash', 'anonymize', 'full' );
        $poll    = (string) $this->get_option( 'gdpr_ip_mode', 'inherit' );
        if ( '' !== $poll && 'inherit' !== $poll && in_array( $poll, $allowed, true ) ) {
            return $poll;
        }
        $global = (string) $this->get_gdpr_option( 'ip_mode', CP_POLLS_DEFAULT_GDPR_IP_MODE );
        return in_array( $global, $allowed, true ) ? $global : CP_POLLS_DEFAULT_GDPR_IP_MODE;
    }

    /**
     * Resolve effective vote-limit cookie lifetime in days for the current poll.
     *
     * @return int
     */
    public function get_effective_cookie_days() {
        $poll_val = $this->get_option( 'gdpr_cookie_days', '-1' );
        if ( '' !== $poll_val && is_numeric( $poll_val ) && intval( $poll_val ) >= 0 ) {
            return max( 1, min( 3650, intval( $poll_val ) ) );
        }
        $global = intval( $this->get_gdpr_option( 'cookie_days', CP_POLLS_DEFAULT_GDPR_COOKIE_DAYS ) );
        return max( 1, min( 3650, $global > 0 ? $global : CP_POLLS_DEFAULT_GDPR_COOKIE_DAYS ) );
    }

    /**
     * Resolve whether the GDPR consent checkbox is enabled for the current poll.
     *
     * @return bool
     */
    public function get_effective_consent_enabled() {
        $poll_val = (string) $this->get_option( 'gdpr_consent_enabled', 'inherit' );
        if ( 'true' === $poll_val ) {
            return true;
        }
        if ( 'false' === $poll_val ) {
            return false;
        }
        return ( 'true' === (string) $this->get_gdpr_option( 'consent_enabled', CP_POLLS_DEFAULT_GDPR_CONSENT_ENABLED ) );
    }

    /**
     * Resolve effective GDPR consent checkbox label text for the current poll.
     *
     * @return string
     */
    public function get_effective_consent_text() {
        $poll_text = trim( (string) $this->get_option( 'gdpr_consent_text', '' ) );
        if ( '' !== $poll_text ) {
            return $poll_text;
        }
        $global_text = trim( (string) $this->get_gdpr_option( 'consent_text', CP_POLLS_DEFAULT_GDPR_CONSENT_TEXT ) );
        return '' !== $global_text ? $global_text : CP_POLLS_DEFAULT_GDPR_CONSENT_TEXT;
    }

    /**
     * Get the validated client IP address.
     *
     * @return string
     */
    public function get_client_ip() {
        $raw = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
        $ip  = filter_var( $raw, FILTER_VALIDATE_IP );
        return $ip ? $ip : '';
    }

    /**
     * Transform a raw client IP according to the active GDPR IP handling mode.
     *
     * @param string      $raw_ip  Raw IP address.
     * @param int         $form_id Poll ID (used to scope salted hashes per poll).
     * @param string|null $mode    Optional explicit mode override.
     * @return string
     */
    public function process_ip_for_storage( $raw_ip, $form_id, $mode = null ) {
        $mode = null !== $mode ? $mode : $this->get_effective_ip_mode();
        $ip   = filter_var( trim( (string) $raw_ip ), FILTER_VALIDATE_IP );
        if ( ! $ip || 'none' === $mode ) {
            return '';
        }
        if ( 'hash' === $mode ) {
            return 'sha256:' . hash_hmac( 'sha256', $ip . '|' . absint( $form_id ), wp_salt( 'nonce' ) );
        }
        if ( 'anonymize' === $mode ) {
            if ( function_exists( 'wp_privacy_anonymize_ip' ) ) {
                return wp_privacy_anonymize_ip( $ip );
            }
            return '';
        }
        return $ip;
    }

    /**
     * Determine whether a stored IP string is a salted hash.
     *
     * @param string $value Stored ipaddr value.
     * @return bool
     */
    public function is_hashed_ip( $value ) {
        return is_string( $value ) && 0 === strpos( $value, 'sha256:' );
    }

    /**
     * Strictly validate a YYYY-MM-DD calendar date.
     *
     * @param string $date Candidate date string.
     * @return bool
     */
    public function is_valid_ymd_date( $date ) {
        if ( ! is_string( $date ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
            return false;
        }
        $dt = DateTime::createFromFormat( 'Y-m-d', $date );
        return ( false !== $dt && $dt->format( 'Y-m-d' ) === $date );
    }
}
