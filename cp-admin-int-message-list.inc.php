<?php

if ( ! defined( 'ABSPATH' ) || ! is_admin() || ! $this->is_administrator() ) {
    wp_die( esc_html__( 'Direct access not allowed.', 'cp-polls' ), 403 );
}

global $wpdb;

$this->setId( isset( $_GET['cal'] ) ? absint( $_GET['cal'] ) : 0 );
$items_table   = $wpdb->prefix . $this->table_items;
$msg_table     = $wpdb->prefix . $this->table_messages;
$message       = '';
$error_message = '';

// Handle all state-changing actions via POST + nonce verification.
if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['cppolls_mlist_action'] ) ) {
    $nonce = isset( $_POST['rsave'] ) ? sanitize_text_field( wp_unslash( $_POST['rsave'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'cfpoll_update_actions_mlist' ) ) {
        $error_message = __( 'Security check failed (invalid nonce). Please reload the page and try again.', 'cp-polls' );
    } else {
        $action = sanitize_key( wp_unslash( $_POST['cppolls_mlist_action'] ) );

        if ( 'delete_single' === $action ) {
            $del_id = isset( $_POST['msg_id'] ) ? absint( $_POST['msg_id'] ) : 0;
            if ( $del_id > 0 ) {
                $wpdb->delete( $msg_table, array( 'id' => $del_id ), array( '%d' ) );
                $message = __( 'Vote record deleted.', 'cp-polls' );
            }
        } elseif ( 'bulk_action' === $action ) {
            $bulk_op = isset( $_POST['bulk_op'] ) ? sanitize_key( wp_unslash( $_POST['bulk_op'] ) ) : '';
            $sel_ids = isset( $_POST['msg_ids'] ) && is_array( $_POST['msg_ids'] )
                ? array_values( array_filter( array_map( 'absint', wp_unslash( $_POST['msg_ids'] ) ) ) )
                : array();

            if ( empty( $sel_ids ) ) {
                $error_message = __( 'Please select at least one vote record.', 'cp-polls' );
            } elseif ( 'delete' === $bulk_op ) {
                $placeholders = implode( ',', array_fill( 0, count( $sel_ids ), '%d' ) );
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM `{$msg_table}` WHERE id IN ({$placeholders})", $sel_ids ) );
                $message = sprintf( __( '%d vote record(s) deleted.', 'cp-polls' ), absint( $deleted ) );
            } elseif ( 'anonymize' === $bulk_op ) {
                $updated = $this->anonymize_message_rows( $sel_ids );
                $message = sprintf( __( 'Personal data anonymized for %d vote record(s) while preserving poll vote counts.', 'cp-polls' ), absint( $updated ) );
            }
        } elseif ( 'delete_all_poll' === $action && $this->item > 0 ) {
            $deleted = $wpdb->delete( $msg_table, array( 'formid' => absint( $this->item ) ), array( '%d' ) );
            $message = sprintf( __( 'All %d vote record(s) for this poll were permanently deleted.', 'cp-polls' ), absint( $deleted ) );
        } elseif ( 'import_csv' === $action && $this->item > 0 ) {
            if ( empty( $_FILES['importfile'] ) || ! is_array( $_FILES['importfile'] ) || UPLOAD_ERR_OK !== (int) $_FILES['importfile']['error'] ) {
                $error_message = __( 'Please select a valid CSV file to import.', 'cp-polls' );
            } else {
                $tmp_name  = (string) $_FILES['importfile']['tmp_name'];
                $orig_name = (string) $_FILES['importfile']['name'];
                $file_size = isset( $_FILES['importfile']['size'] ) ? (int) $_FILES['importfile']['size'] : 0;
                $ext       = strtolower( pathinfo( $orig_name, PATHINFO_EXTENSION ) );

                if ( ! is_uploaded_file( $tmp_name ) || 'csv' !== $ext || $file_size <= 0 || $file_size > 5 * MB_IN_BYTES ) {
                    $error_message = __( 'Invalid file. Only .csv files up to 5 MB are allowed.', 'cp-polls' );
                } else {
                    $decoded_form = json_decode( $this->cleanJSON( $this->get_option( 'form_structure', CP_POLLS_DEFAULT_form_structure ) ) );
                    $form_fields  = ( is_array( $decoded_form ) && isset( $decoded_form[0] ) && is_array( $decoded_form[0] ) ) ? $decoded_form[0] : array();

                    $imported_count = 0;
                    $handle         = fopen( $tmp_name, 'r' );
                    if ( false !== $handle ) {
                        while ( ( $data = fgetcsv( $handle, 4096, ',' ) ) !== false ) {
                            if ( ! is_array( $data ) || count( $data ) < 3 ) {
                                continue;
                            }
                            $raw_time = trim( sanitize_text_field( (string) $data[0] ) );
                            $ts       = '' !== $raw_time ? strtotime( $raw_time ) : false;
                            $time     = false !== $ts ? gmdate( 'Y-m-d H:i:s', $ts ) : current_time( 'mysql' );
                            $raw_ip   = trim( sanitize_text_field( (string) $data[1] ) );
                            $ip       = $this->process_ip_for_storage( $raw_ip, $this->item );
                            $email    = sanitize_email( trim( (string) $data[2] ) );

                            $rowdata        = array();
                            $formatted_data = '';
                            $num            = count( $data );
                            for ( $c = 3; $c < $num; $c++ ) {
                                $field_idx = $c - 3;
                                if ( isset( $form_fields[ $field_idx ] ) && is_object( $form_fields[ $field_idx ] ) ) {
                                    $fname  = (string) $form_fields[ $field_idx ]->name;
                                    $ftitle = isset( $form_fields[ $field_idx ]->title ) ? (string) $form_fields[ $field_idx ]->title : $fname;
                                    $val    = sanitize_text_field( (string) $data[ $c ] );
                                    $rowdata[ $fname ] = $val;
                                    $formatted_data   .= $ftitle . ': ' . $val . "\n\n";
                                }
                            }

                            $inserted = $wpdb->insert(
                                $msg_table,
                                array(
                                    'formid'      => absint( $this->item ),
                                    'time'        => $time,
                                    'ipaddr'      => $ip,
                                    'notifyto'    => $email,
                                    'data'        => $formatted_data,
                                    'posted_data' => $this->encode_posted_data( $rowdata ),
                                ),
                                array( '%d', '%s', '%s', '%s', '%s', '%s' )
                            );
                            if ( false !== $inserted ) {
                                $imported_count++;
                            }
                        }
                        fclose( $handle );
                    }
                    $message = sprintf( __( 'CSV file imported (%d record(s)).', 'cp-polls' ), absint( $imported_count ) );
                }
            }
        }
    }
}

$myform = array();
if ( $this->item > 0 ) {
    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $myform = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$items_table}` WHERE id = %d LIMIT 1", absint( $this->item ) ) );
}

$current_page     = isset( $_GET['p'] ) ? max( 1, absint( $_GET['p'] ) ) : 1;
$records_per_page = 50;
$offset           = ( $current_page - 1 ) * $records_per_page;

$search = isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '';
$dfrom  = isset( $_GET['dfrom'] ) ? sanitize_text_field( wp_unslash( $_GET['dfrom'] ) ) : '';
$dto    = isset( $_GET['dto'] ) ? sanitize_text_field( wp_unslash( $_GET['dto'] ) ) : '';

$where_clauses = array( '1 = 1' );
$where_args    = array();

if ( '' !== $search ) {
    $like = '%' . $wpdb->esc_like( $search ) . '%';
    if ( ctype_digit( $search ) ) {
        $where_clauses[] = '(id = %d OR data LIKE %s OR posted_data LIKE %s)';
        $where_args[]    = absint( $search );
        $where_args[]    = $like;
        $where_args[]    = $like;
    } else {
        $where_clauses[] = '(data LIKE %s OR posted_data LIKE %s)';
        $where_args[]    = $like;
        $where_args[]    = $like;
    }
}
if ( $this->is_valid_ymd_date( $dfrom ) ) {
    $where_clauses[] = '`time` >= %s';
    $where_args[]    = $dfrom . ' 00:00:00';
} else {
    $dfrom = '';
}
if ( $this->is_valid_ymd_date( $dto ) ) {
    $where_clauses[] = '`time` <= %s';
    $where_args[]    = $dto . ' 23:59:59';
} else {
    $dto = '';
}
if ( $this->item > 0 ) {
    $where_clauses[] = 'formid = %d';
    $where_args[]    = absint( $this->item );
}

$where_sql = implode( ' AND ', $where_clauses );

$count_sql = "SELECT COUNT(id) FROM `{$msg_table}` WHERE {$where_sql}";
if ( ! empty( $where_args ) ) {
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $total_records = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $where_args ) );
} else {
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $total_records = (int) $wpdb->get_var( $count_sql );
}

$total_pages = max( 1, (int) ceil( $total_records / $records_per_page ) );
if ( $current_page > $total_pages ) {
    $current_page = $total_pages;
    $offset       = ( $current_page - 1 ) * $records_per_page;
}

$query_args = array_merge( $where_args, array( $records_per_page, $offset ) );
$select_sql = "SELECT * FROM `{$msg_table}` WHERE {$where_sql} ORDER BY `time` DESC LIMIT %d OFFSET %d";
// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
$events = $wpdb->get_results( $wpdb->prepare( $select_sql, $query_args ) );

$csv_nonce  = wp_create_nonce( 'cppolls_export_csv' );
$back_url   = admin_url( 'options-general.php?page=' . $this->menu_parameter );
$edit_url   = $this->item > 0 ? admin_url( 'options-general.php?page=' . $this->menu_parameter . '&cal=' . absint( $this->item ) ) : '';
$report_url = admin_url( 'options-general.php?page=' . $this->menu_parameter . '&cal=' . absint( $this->item ) . '&report=1' );
$action_url = add_query_arg(
    array(
        'page'   => $this->menu_parameter,
        'cal'    => absint( $this->item ),
        'list'   => '1',
        'search' => $search,
        'dfrom'  => $dfrom,
        'dto'    => $dto,
        'p'      => $current_page,
    ),
    admin_url( 'admin.php' )
);

// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$all_forms  = $wpdb->get_results( "SELECT id, form_name FROM `{$items_table}` ORDER BY form_name ASC" );
$scope_name = ( $this->item > 0 && ! empty( $myform ) ) ? (string) $myform[0]->form_name : __( 'All Polls', 'cp-polls' );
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
                    <?php esc_html_e( 'Votes List', 'cp-polls' ); ?>
                    <span class="cpp-version-pill"><?php echo esc_html( number_format_i18n( $total_records ) ); ?></span>
                </h1>
                <p class="cpp-topbar-subtitle"><?php echo esc_html( $scope_name ); ?></p>
            </div>
        </div>
        <div class="cpp-topbar-right">
            <?php if ( '' !== $edit_url ) : ?>
                <a class="button cpp-icon-label" href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit Poll', 'cp-polls' ); ?></a>
            <?php endif; ?>
            <a class="button" href="<?php echo esc_url( $report_url ); ?>"><?php esc_html_e( 'Reports', 'cp-polls' ); ?></a>
            <button type="button" class="button cpp-print-btn">
                <span class="dashicons dashicons-printer"></span>
                <?php esc_html_e( 'Print', 'cp-polls' ); ?>
            </button>
        </div>
    </div>

    <?php if ( '' !== $message ) : ?>
        <div class="notice notice-success is-dismissible"><p><strong><?php echo esc_html( $message ); ?></strong></p></div>
    <?php endif; ?>
    <?php if ( '' !== $error_message ) : ?>
        <div class="notice notice-error is-dismissible"><p><strong><?php echo esc_html( $error_message ); ?></strong></p></div>
    <?php endif; ?>

    <div class="cpp-card">
        <div class="cpp-card-body">
            <form action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" method="get" class="cpp-filter-bar">
                <input type="hidden" name="page" value="<?php echo esc_attr( $this->menu_parameter ); ?>" />
                <input type="hidden" name="list" value="1" />
                <input type="hidden" name="cppolls_csv_nonce" value="<?php echo esc_attr( $csv_nonce ); ?>" />

                <div class="cpp-filter-item">
                    <label for="cpp-search"><?php esc_html_e( 'Search', 'cp-polls' ); ?></label>
                    <input type="text" id="cpp-search" name="search" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'ID or answer text...', 'cp-polls' ); ?>" />
                </div>
                <div class="cpp-filter-item">
                    <label for="dfrom"><?php esc_html_e( 'From', 'cp-polls' ); ?></label>
                    <input type="date" id="dfrom" name="dfrom" value="<?php echo esc_attr( $dfrom ); ?>" />
                </div>
                <div class="cpp-filter-item">
                    <label for="dto"><?php esc_html_e( 'To', 'cp-polls' ); ?></label>
                    <input type="date" id="dto" name="dto" value="<?php echo esc_attr( $dto ); ?>" />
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
                <button type="submit" name="ds" value="1" class="button button-primary cpp-icon-label"><?php esc_html_e( 'Filter', 'cp-polls' ); ?></button>
                <button type="submit" name="<?php echo esc_attr( $this->prefix ); ?>_csv" value="1" class="button">
                    <span class="dashicons dashicons-download"></span>
                    <?php esc_html_e( 'Export CSV', 'cp-polls' ); ?>
                </button>
            </form>
        </div>
    </div>

    <form method="post" action="<?php echo esc_url( $action_url ); ?>" id="cppolls-bulk-form">
        <?php wp_nonce_field( 'cfpoll_update_actions_mlist', 'rsave' ); ?>
        <input type="hidden" name="cppolls_mlist_action" value="bulk_action" />

        <div class="cpp-card">
            <div class="cpp-card-header">
                <div class="cpp-row-actions">
                    <select name="bulk_op" aria-label="<?php esc_attr_e( 'Bulk GDPR Actions', 'cp-polls' ); ?>">
                        <option value=""><?php esc_html_e( 'Bulk Actions (GDPR)', 'cp-polls' ); ?></option>
                        <option value="anonymize"><?php esc_html_e( 'Anonymize PII (keep vote counts)', 'cp-polls' ); ?></option>
                        <option value="delete"><?php esc_html_e( 'Delete Selected Votes', 'cp-polls' ); ?></option>
                    </select>
                    <button type="submit" class="button" onclick="return confirm(<?php echo esc_attr( wp_json_encode( __( 'Apply this action to the selected vote records?', 'cp-polls' ) ) ); ?>);">
                        <?php esc_html_e( 'Apply', 'cp-polls' ); ?>
                    </button>
                </div>

                <div>
                    <?php
                    $paginate_base = add_query_arg(
                        array(
                            'page'   => $this->menu_parameter,
                            'cal'    => absint( $this->item ),
                            'list'   => '1',
                            'dfrom'  => $dfrom,
                            'dto'    => $dto,
                            'search' => $search,
                        ),
                        admin_url( 'admin.php' )
                    ) . '%_%';

                    echo wp_kses_post(
                        paginate_links(
                            array(
                                'base'      => $paginate_base,
                                'format'    => '&p=%#%',
                                'total'     => $total_pages,
                                'current'   => $current_page,
                                'show_all'  => false,
                                'end_size'  => 1,
                                'mid_size'  => 2,
                                'prev_next' => true,
                                'prev_text' => esc_html__( '&laquo; Prev', 'cp-polls' ),
                                'next_text' => esc_html__( 'Next &raquo;', 'cp-polls' ),
                                'type'      => 'plain',
                                'add_args'  => false,
                            )
                        )
                    );
                    ?>
                </div>
            </div>

            <div class="cpp-card-body is-flush" id="dex_printable_contents">
                <table class="cpp-table">
                    <thead>
                        <tr>
                            <th style="width:36px;" class="cpnopr"><input type="checkbox" id="cppolls-select-all" aria-label="<?php esc_attr_e( 'Select all', 'cp-polls' ); ?>" /></th>
                            <th style="width:65px;"><?php esc_html_e( 'ID', 'cp-polls' ); ?></th>
                            <th style="width:145px;"><?php esc_html_e( 'Date', 'cp-polls' ); ?></th>
                            <th style="width:185px;"><?php esc_html_e( 'Email', 'cp-polls' ); ?></th>
                            <th><?php esc_html_e( 'Vote Data', 'cp-polls' ); ?></th>
                            <th style="width:90px;" class="cpnopr"><?php esc_html_e( 'Action', 'cp-polls' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( ! empty( $events ) ) : ?>
                            <?php foreach ( $events as $ev ) : ?>
                                <?php
                                $ev_id       = absint( $ev->id );
                                $posted_data = $this->decode_posted_data( $ev->posted_data );
                                $is_anon     = ! empty( $posted_data['_gdpr_anonymized'] );
                                $attachments = array();
                                foreach ( $posted_data as $pk => $pv ) {
                                    if ( '_url' === substr( (string) $pk, -4 ) && is_string( $pv ) && '' !== $pv ) {
                                        $base_k        = substr( (string) $pk, 0, -4 );
                                        $label         = isset( $posted_data[ $base_k ] ) ? (string) $posted_data[ $base_k ] : basename( $pv );
                                        $attachments[] = array( 'url' => $pv, 'label' => $label );
                                    }
                                }
                                ?>
                                <tr>
                                    <td class="cpnopr">
                                        <input type="checkbox" name="msg_ids[]" value="<?php echo $ev_id; ?>" class="cppolls-row-cb" />
                                    </td>
                                    <td><strong>#<?php echo $ev_id; ?></strong></td>
                                    <td><?php echo esc_html( substr( (string) $ev->time, 0, 16 ) ); ?></td>
                                    <td>
                                        <?php
                                        $safe_mail = sanitize_email( (string) $ev->notifyto );
                                        echo '' !== $safe_mail ? esc_html( $safe_mail ) : '<span style="color:#8c8f94;">&mdash;</span>';
                                        if ( $is_anon ) {
                                            echo '<br /><span class="cpp-badge is-success" style="margin-top:4px;">' . esc_html__( 'Anonymized', 'cp-polls' ) . '</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?php
                                        echo nl2br( esc_html( trim( (string) $ev->data ) ) );
                                        if ( ! empty( $attachments ) ) {
                                            echo '<div style="margin-top:6px;"><strong>' . esc_html__( 'Attachments:', 'cp-polls' ) . '</strong> ';
                                            $links = array();
                                            foreach ( $attachments as $att ) {
                                                $links[] = '<a href="' . esc_url( $att['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $att['label'] ) . '</a>';
                                            }
                                            echo wp_kses( implode( ', ', $links ), array( 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) ) );
                                            echo '</div>';
                                        }
                                        ?>
                                    </td>
                                    <td class="cpnopr">
                                        <button type="button"
                                                class="button button-small cpp-btn-danger cpp-delete-single-vote"
                                                data-vote-id="<?php echo $ev_id; ?>"
                                                data-confirm="<?php esc_attr_e( 'Delete this vote record permanently?', 'cp-polls' ); ?>">
                                            <?php esc_html_e( 'Delete', 'cp-polls' ); ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr><td colspan="6" style="text-align:center;padding:30px;color:#646970;"><?php esc_html_e( 'No vote records match your filter.', 'cp-polls' ); ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </form>

    <form method="post" action="<?php echo esc_url( $action_url ); ?>" id="cppolls-single-delete-form" style="display:none;">
        <?php wp_nonce_field( 'cfpoll_update_actions_mlist', 'rsave' ); ?>
        <input type="hidden" name="cppolls_mlist_action" value="delete_single" />
        <input type="hidden" name="msg_id" id="cppolls-single-delete-id" value="0" />
    </form>

    <?php if ( $this->item > 0 ) : ?>
        <div class="cpp-grid-2">
            <div class="cpp-card">
                <div class="cpp-card-header">
                    <h2><span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Import Votes (CSV)', 'cp-polls' ); ?></h2>
                </div>
                <div class="cpp-card-body">
                    <form name="CPImportForm" action="<?php echo esc_url( $action_url ); ?>" method="post" enctype="multipart/form-data">
                        <?php wp_nonce_field( 'cfpoll_update_actions_mlist', 'rsave' ); ?>
                        <input type="hidden" name="cppolls_mlist_action" value="import_csv" />
                        <div class="cpp-row-actions" style="margin-bottom:10px;">
                            <input type="file" name="importfile" accept=".csv,text/csv" required="required" />
                            <button type="submit" class="button button-primary"><?php esc_html_e( 'Import CSV', 'cp-polls' ); ?></button>
                        </div>
                        <p class="cpp-help">
                            <?php esc_html_e( 'Comma-separated .csv (max 5 MB, no header row). Columns 1-3: time (YYYY-MM-DD HH:MM:SS), IP address (processed per your GDPR IP policy), email. Remaining columns match poll fields in order.', 'cp-polls' ); ?>
                        </p>
                    </form>
                </div>
            </div>

            <div class="cpp-card">
                <div class="cpp-card-header">
                    <h2><span class="dashicons dashicons-trash"></span> <?php esc_html_e( 'Danger Zone', 'cp-polls' ); ?></h2>
                </div>
                <div class="cpp-card-body">
                    <p class="cpp-help" style="margin-bottom:12px;">
                        <?php esc_html_e( 'Permanently erase all recorded votes for this poll. Poll questions and settings will remain intact.', 'cp-polls' ); ?>
                    </p>
                    <form method="post" action="<?php echo esc_url( $action_url ); ?>" onsubmit="return confirm(<?php echo esc_attr( wp_json_encode( __( 'Permanently delete ALL votes for this poll? This cannot be undone.', 'cp-polls' ) ) ); ?>);">
                        <?php wp_nonce_field( 'cfpoll_update_actions_mlist', 'rsave' ); ?>
                        <input type="hidden" name="cppolls_mlist_action" value="delete_all_poll" />
                        <button type="submit" class="button cpp-btn-danger"><?php esc_html_e( 'Delete All Votes for This Poll', 'cp-polls' ); ?></button>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
