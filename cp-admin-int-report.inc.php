<?php

if ( ! defined( 'ABSPATH' ) || ! is_admin() || ! $this->is_administrator() ) {
    wp_die( esc_html__( 'Direct access not allowed.', 'cp-polls' ), 403 );
}

global $wpdb;

$this->setId( isset( $_GET['cal'] ) ? absint( $_GET['cal'] ) : 0 );
$items_table = $wpdb->prefix . $this->table_items;
$msg_table   = $wpdb->prefix . $this->table_messages;

$myform = array();
if ( $this->item > 0 ) {
    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $myform = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$items_table}` WHERE id = %d LIMIT 1", absint( $this->item ) ) );
}

$search     = isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '';
$date_start = isset( $_GET['dfrom'] ) ? sanitize_text_field( wp_unslash( $_GET['dfrom'] ) ) : '';
$date_end   = isset( $_GET['dto'] ) ? sanitize_text_field( wp_unslash( $_GET['dto'] ) ) : '';

if ( ! $this->is_valid_ymd_date( $date_start ) ) {
    $date_start = '';
}
if ( ! $this->is_valid_ymd_date( $date_end ) ) {
    $date_end = '';
}

$where_clauses = array( '1 = 1' );
$where_args    = array();

if ( '' !== $search ) {
    $like            = '%' . $wpdb->esc_like( $search ) . '%';
    $where_clauses[] = '(data LIKE %s OR posted_data LIKE %s)';
    $where_args[]    = $like;
    $where_args[]    = $like;
}
if ( '' !== $date_start ) {
    $where_clauses[] = '`time` >= %s';
    $where_args[]    = $date_start . ' 00:00:00';
}
if ( '' !== $date_end ) {
    $where_clauses[] = '`time` <= %s';
    $where_args[]    = $date_end . ' 23:59:59';
}
if ( $this->item > 0 ) {
    $where_clauses[] = 'formid = %d';
    $where_args[]    = absint( $this->item );
}

$sql = "SELECT ipaddr, time, posted_data FROM `{$msg_table}` WHERE " . implode( ' AND ', $where_clauses ) . ' ORDER BY `time` DESC';
if ( ! empty( $where_args ) ) {
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $events = $wpdb->get_results( $wpdb->prepare( $sql, $where_args ) );
} else {
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $events = $wpdb->get_results( $sql );
}

$effective_ip_mode = $this->item > 0
    ? $this->get_effective_ip_mode()
    : (string) $this->get_gdpr_option( 'ip_mode', CP_POLLS_DEFAULT_GDPR_IP_MODE );
$show_ip_report    = in_array( $effective_ip_mode, array( 'anonymize', 'full' ), true );

$fields         = array();
$fields['date'] = array();
$fields['time'] = array();
if ( $show_ip_report ) {
    $fields['ip'] = array();
}

$total_in_range = is_array( $events ) ? count( $events ) : 0;

if ( is_array( $events ) ) {
    foreach ( $events as $ev ) {
        $day_key  = 'k' . substr( (string) $ev->time, 0, 10 );
        $hour_key = 'k' . substr( (string) $ev->time, 11, 2 );

        if ( ! isset( $fields['date'][ $day_key ] ) ) {
            $fields['date'][ $day_key ] = 0;
        }
        $fields['date'][ $day_key ]++;

        if ( ! isset( $fields['time'][ $hour_key ] ) ) {
            $fields['time'][ $hour_key ] = 0;
        }
        $fields['time'][ $hour_key ]++;

        if ( $show_ip_report && '' !== $ev->ipaddr && ! $this->is_hashed_ip( $ev->ipaddr ) ) {
            $ip_key = 'k' . (string) $ev->ipaddr;
            if ( ! isset( $fields['ip'][ $ip_key ] ) ) {
                $fields['ip'][ $ip_key ] = 0;
            }
            $fields['ip'][ $ip_key ]++;
        }

        $params = $this->decode_posted_data( $ev->posted_data );
        foreach ( $params as $param => $value ) {
            if ( $this->is_internal_param_key( $param ) ) {
                continue;
            }
            $val_str = is_array( $value ) ? implode( ', ', $value ) : (string) $value;
            if ( '' === $val_str || strlen( $val_str ) >= 100 ) {
                continue;
            }
            $vk = 'k' . $val_str;
            if ( ! isset( $fields[ $param ][ $vk ] ) ) {
                $fields[ $param ][ $vk ] = 0;
            }
            $fields[ $param ][ $vk ]++;
        }
    }
}

$hourly_values = array();
for ( $i = 0; $i <= 23; $i++ ) {
    $hk              = 'k' . sprintf( '%02d', $i );
    $hourly_values[] = isset( $fields['time'][ $hk ] ) ? (int) $fields['time'][ $hk ] : 0;
}

if ( '' === $date_start ) {
    if ( ! empty( $fields['date'] ) ) {
        $candidate  = substr( (string) min( array_keys( $fields['date'] ) ), 1 );
        $date_start = $this->is_valid_ymd_date( $candidate ) ? $candidate : gmdate( 'Y-m-d' );
    } else {
        $date_start = gmdate( 'Y-m-d' );
    }
}
if ( '' === $date_end ) {
    if ( ! empty( $fields['date'] ) ) {
        $candidate = substr( (string) max( array_keys( $fields['date'] ) ), 1 );
        $date_end  = $this->is_valid_ymd_date( $candidate ) ? $candidate : gmdate( 'Y-m-d', strtotime( '+30 days' ) );
    } else {
        $date_end = gmdate( 'Y-m-d', strtotime( '+30 days' ) );
    }
}
if ( $date_start > $date_end ) {
    $tmp        = $date_start;
    $date_start = $date_end;
    $date_end   = $tmp;
}

$daily_values = array();
$start_dt     = DateTime::createFromFormat( 'Y-m-d', $date_start );
$end_dt       = DateTime::createFromFormat( 'Y-m-d', $date_end );
if ( false !== $start_dt && false !== $end_dt ) {
    $max_days = 3660;
    $steps    = 0;
    $cursor   = clone $start_dt;
    while ( $cursor <= $end_dt && $steps < $max_days ) {
        $dk             = 'k' . $cursor->format( 'Y-m-d' );
        $daily_values[] = isset( $fields['date'][ $dk ] ) ? (int) $fields['date'][ $dk ] : 0;
        $cursor->modify( '+1 day' );
        $steps++;
    }
}

$selected_field = isset( $_GET['field'] ) ? sanitize_key( wp_unslash( $_GET['field'] ) ) : 'time';
if ( ! isset( $fields[ $selected_field ] ) ) {
    $selected_field = 'time';
}

$color_array = array( '72aee6', '9ec2e6', '68de7c', 'f0c33c', 'f86368', 'a7aaad', '4f94d4', 'c5d9ed', 'b8e6bf', 'f5e6ab' );

$form = array();
if ( $this->item > 0 ) {
    $decoded = json_decode( $this->cleanJSON( $this->get_option( 'form_structure', CP_POLLS_DEFAULT_form_structure ) ) );
    if ( is_array( $decoded ) && isset( $decoded[0] ) && is_array( $decoded[0] ) ) {
        $form = $decoded[0];
    }
}

$csv_nonce  = wp_create_nonce( 'cppolls_export_csv' );
// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$all_forms  = $wpdb->get_results( "SELECT id, form_name FROM `{$items_table}` ORDER BY form_name ASC" );
$back_url   = admin_url( 'options-general.php?page=' . $this->menu_parameter );
$votes_url  = admin_url( 'options-general.php?page=' . $this->menu_parameter . '&cal=' . absint( $this->item ) . '&list=1' );
$edit_url   = $this->item > 0 ? admin_url( 'options-general.php?page=' . $this->menu_parameter . '&cal=' . absint( $this->item ) ) : '';
$scope_name = ( $this->item > 0 && ! empty( $myform ) ) ? (string) $myform[0]->form_name : __( 'All Polls', 'cp-polls' );

$daily_chart_json  = wp_json_encode( array( array( 'color' => '#2271b1', 'values' => $daily_values ) ) );
$hourly_chart_json = wp_json_encode( array( array( 'color' => '#2271b1', 'values' => $hourly_values ) ) );
?>
<div class="wrap cppolls-admin">

    <div class="cpp-topbar">
        <div class="cpp-topbar-left">
            <a class="cpp-back-link" href="<?php echo esc_url( $back_url ); ?>">
                <span class="dashicons dashicons-arrow-left-alt2"></span>
                <?php esc_html_e( 'Polls', 'cp-polls' ); ?>
            </a>
            <div>
                <h1 class="cpp-topbar-title">
                    <?php esc_html_e( 'Analytics & Reports', 'cp-polls' ); ?>
                    <span class="cpp-version-pill"><?php echo esc_html( number_format_i18n( $total_in_range ) ); ?> <?php esc_html_e( 'votes', 'cp-polls' ); ?></span>
                </h1>
                <p class="cpp-topbar-subtitle"><?php echo esc_html( $scope_name ); ?></p>
            </div>
        </div>
        <div class="cpp-topbar-right">
            <?php if ( '' !== $edit_url ) : ?>
                <a class="button cpp-icon-label" href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit Poll', 'cp-polls' ); ?></a>
            <?php endif; ?>
            <a class="button" href="<?php echo esc_url( $votes_url ); ?>"><?php esc_html_e( 'Votes List', 'cp-polls' ); ?></a>
            <button type="button" class="button cpp-print-btn">
                <span class="dashicons dashicons-printer"></span>
                <?php esc_html_e( 'Print Report', 'cp-polls' ); ?>
            </button>
        </div>
    </div>

    <div class="cpp-card">
        <div class="cpp-card-body">
            <form action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" method="get" class="cpp-filter-bar">
                <input type="hidden" name="page" value="<?php echo esc_attr( $this->menu_parameter ); ?>" />
                <input type="hidden" name="report" value="1" />
                <input type="hidden" name="field" value="<?php echo esc_attr( $selected_field ); ?>" />
                <input type="hidden" name="cppolls_csv_nonce" value="<?php echo esc_attr( $csv_nonce ); ?>" />

                <div class="cpp-filter-item">
                    <label for="cpp-rep-search"><?php esc_html_e( 'Search', 'cp-polls' ); ?></label>
                    <input type="text" id="cpp-rep-search" name="search" value="<?php echo esc_attr( $search ); ?>" />
                </div>
                <div class="cpp-filter-item">
                    <label for="dfrom"><?php esc_html_e( 'From', 'cp-polls' ); ?></label>
                    <input type="date" id="dfrom" name="dfrom" value="<?php echo esc_attr( $date_start ); ?>" />
                </div>
                <div class="cpp-filter-item">
                    <label for="dto"><?php esc_html_e( 'To', 'cp-polls' ); ?></label>
                    <input type="date" id="dto" name="dto" value="<?php echo esc_attr( $date_end ); ?>" />
                </div>
                <div class="cpp-filter-item">
                    <label for="cal"><?php esc_html_e( 'Poll', 'cp-polls' ); ?></label>
                    <select id="cal" name="cal">
                        <option value="0"><?php esc_html_e( 'All Polls', 'cp-polls' ); ?></option>
                        <?php if ( is_array( $all_forms ) ) : ?>
                            <?php foreach ( $all_forms as $fitem ) : ?>
                                <option value="<?php echo absint( $fitem->id ); ?>"<?php selected( absint( $fitem->id ), absint( $this->item ) ); ?>>
                                    <?php echo esc_html( $fitem->form_name ); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <button type="submit" name="ds" value="1" class="button button-primary cpp-icon-label"><?php esc_html_e( 'Update Charts', 'cp-polls' ); ?></button>
                <button type="submit" name="<?php echo esc_attr( $this->prefix ); ?>_csv" value="1" class="button">
                    <span class="dashicons dashicons-download"></span>
                    <?php esc_html_e( 'Export CSV', 'cp-polls' ); ?>
                </button>
            </form>
        </div>
    </div>

    <div class="cpp-grid-2">
        <div class="cpp-card">
            <div class="cpp-card-header">
                <h2><span class="dashicons dashicons-chart-line"></span> <?php esc_html_e( 'Votes per Day', 'cp-polls' ); ?></h2>
                <span class="cpp-help"><?php echo esc_html( $date_start . ' — ' . $date_end ); ?></span>
            </div>
            <div class="cpp-card-body">
                <canvas class="cpp-line-chart" id="cardio1" data-height="210" data-questions="<?php echo esc_attr( $daily_chart_json ); ?>"></canvas>
            </div>
        </div>

        <div class="cpp-card">
            <div class="cpp-card-header">
                <h2><span class="dashicons dashicons-clock"></span> <?php esc_html_e( 'Votes by Hour of Day', 'cp-polls' ); ?></h2>
                <span class="cpp-help"><?php esc_html_e( '00:00 — 23:00', 'cp-polls' ); ?></span>
            </div>
            <div class="cpp-card-body">
                <canvas class="cpp-line-chart" id="cardio2" data-height="210" data-questions="<?php echo esc_attr( $hourly_chart_json ); ?>"></canvas>
            </div>
        </div>
    </div>

    <div class="cpp-card" id="formrep">
        <div class="cpp-card-header">
            <h2><span class="dashicons dashicons-chart-bar"></span> <?php esc_html_e( 'Field Breakdown', 'cp-polls' ); ?></h2>
            <form action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>#formrep" name="cfm_formrep" method="get" class="cpp-row-actions">
                <input type="hidden" name="page" value="<?php echo esc_attr( $this->menu_parameter ); ?>" />
                <input type="hidden" name="cal" value="<?php echo absint( $this->item ); ?>" />
                <input type="hidden" name="report" value="1" />
                <input type="hidden" name="search" value="<?php echo esc_attr( $search ); ?>" />
                <input type="hidden" name="dfrom" value="<?php echo esc_attr( $date_start ); ?>" />
                <input type="hidden" name="dto" value="<?php echo esc_attr( $date_end ); ?>" />
                <label for="cppolls-report-field" style="font-size:12px;font-weight:600;"><?php esc_html_e( 'Field:', 'cp-polls' ); ?></label>
                <select id="cppolls-report-field" name="field" onchange="document.cfm_formrep.submit();">
                    <?php
                    $options_html = '';
                    foreach ( $fields as $fname => $fvals ) {
                        $opt          = '<option value="' . esc_attr( $fname ) . '"' . selected( $selected_field, $fname, false ) . '>'
                            . esc_html( $this->get_form_field_label( $fname, $form ) )
                            . '</option>';
                        $options_html = $opt . $options_html;
                    }
                    echo wp_kses( $options_html, array( 'option' => array( 'value' => array(), 'selected' => array() ) ) );
                    ?>
                </select>
            </form>
        </div>

        <div class="cpp-card-body" id="dex_printable_contents">
            <h3 style="margin-top:0;"><?php echo esc_html( $this->get_form_field_label( $selected_field, $form ) ); ?></h3>
            <?php
            $arr = isset( $fields[ $selected_field ] ) && is_array( $fields[ $selected_field ] ) ? $fields[ $selected_field ] : array();
            arsort( $arr, SORT_NUMERIC );
            $total = array_sum( $arr );
            $max   = ! empty( $arr ) ? max( $arr ) : 0;

            if ( $total > 0 && $max > 0 ) {
                $count = 0;
                foreach ( $arr as $item_key => $value ) {
                    $label_text = substr( (string) $item_key, 1 );
                    if ( strlen( $label_text ) > 80 ) {
                        $label_text = substr( $label_text, 0, 80 ) . '...';
                    }
                    $pct       = round( ( $value / $total ) * 100, 2 );
                    $width_pct = min( 100, max( 2, (int) round( ( $value / $total ) * 100 ) ) );
                    $color_hex = $color_array[ $count % count( $color_array ) ];
                    ?>
                    <div class="cpp-report-bar-item">
                        <div class="cpp-report-bar-meta">
                            <strong><?php echo esc_html( $label_text ); ?></strong>
                            <span><?php echo absint( $value ); ?> <?php esc_html_e( 'votes', 'cp-polls' ); ?> (<?php echo esc_html( $pct . '%' ); ?>)</span>
                        </div>
                        <div class="cpp-bar-track">
                            <div class="cpp-bar-fill" style="width:<?php echo absint( $width_pct ); ?>%;background-color:#<?php echo esc_attr( $color_hex ); ?>;">
                                <?php echo esc_html( $pct . '%' ); ?>
                            </div>
                        </div>
                    </div>
                    <?php
                    $count++;
                }
            } else {
                echo '<p class="cpp-help">' . esc_html__( 'No data available for the selected date range.', 'cp-polls' ) . '</p>';
            }
            ?>
            <?php if ( ! $show_ip_report ) : ?>
                <p class="cpp-help" style="margin-top:12px;">
                    <span class="dashicons dashicons-shield" style="font-size:15px;width:15px;height:15px;vertical-align:text-bottom;"></span>
                    <?php esc_html_e( 'IP address breakdown is hidden under your active GDPR IP privacy setting.', 'cp-polls' ); ?>
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>
