<?php
/*
PHP Captcha by Codepeople.net
Modernized stateless transient-backed captcha with clean typography,
subtle gradient canvas, soft wave/dot noise, and per-character rendering.
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'imagecreatetruecolor' ) || ! function_exists( 'imagepng' ) ) {
    status_header( 503 );
    exit;
}

while ( ob_get_level() > 0 ) {
    ob_end_clean();
}

nocache_headers();
header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
header( 'Pragma: no-cache' );

if ( ! function_exists( 'cpcff_decodeColor' ) ) {
    function cpcff_decodeColor( $hexcolor ) {
        if ( is_int( $hexcolor ) ) {
            $color = max( 0, min( 0xFFFFFF, $hexcolor ) );
        } else {
            $clean = preg_replace( '/[^0-9a-fA-F]/', '', (string) $hexcolor );
            if ( 3 === strlen( $clean ) ) {
                $clean = $clean[0] . $clean[0] . $clean[1] . $clean[1] . $clean[2] . $clean[2];
            }
            $color = ( 6 === strlen( $clean ) ) ? (int) hexdec( $clean ) : 0xFFFFFF;
        }
        return array(
            'r' => ( $color >> 16 ) & 0xFF,
            'g' => ( $color >> 8 ) & 0xFF,
            'b' => $color & 0xFF,
        );
    }
}

$is_admin_preview = (
    ! empty( $_GET['inAdmin'] ) &&
    isset( $this ) &&
    method_exists( $this, 'is_administrator' ) &&
    $this->is_administrator() &&
    ! empty( $_GET['_wpnonce'] ) &&
    wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'cppolls_captcha_preview' )
);

if ( $is_admin_preview ) {
    $raw_width       = isset( $_GET['width'] ) ? intval( $_GET['width'] ) : intval( CP_POLLS_DEFAULT_cv_width );
    $raw_height      = isset( $_GET['height'] ) ? intval( $_GET['height'] ) : intval( CP_POLLS_DEFAULT_cv_height );
    $raw_letters     = isset( $_GET['letter_count'] ) ? intval( $_GET['letter_count'] ) : intval( CP_POLLS_DEFAULT_cv_chars );
    $raw_min_size    = isset( $_GET['min_size'] ) ? intval( $_GET['min_size'] ) : intval( CP_POLLS_DEFAULT_cv_min_font_size );
    $raw_max_size    = isset( $_GET['max_size'] ) ? intval( $_GET['max_size'] ) : intval( CP_POLLS_DEFAULT_cv_max_font_size );
    $raw_noise       = isset( $_GET['noise'] ) ? intval( $_GET['noise'] ) : intval( CP_POLLS_DEFAULT_cv_noise );
    $raw_noiselength = isset( $_GET['noiselength'] ) ? intval( $_GET['noiselength'] ) : intval( CP_POLLS_DEFAULT_cv_noise_length );
    $raw_bcolor      = isset( $_GET['bcolor'] ) ? sanitize_text_field( wp_unslash( $_GET['bcolor'] ) ) : CP_POLLS_DEFAULT_cv_background;
    $raw_border      = isset( $_GET['border'] ) ? sanitize_text_field( wp_unslash( $_GET['border'] ) ) : CP_POLLS_DEFAULT_cv_border;
    $raw_font        = isset( $_GET['font'] ) ? sanitize_file_name( wp_unslash( $_GET['font'] ) ) : CP_POLLS_DEFAULT_cv_font;
} else {
    $poll_id = isset( $_GET['cp_poll_id'] ) ? absint( $_GET['cp_poll_id'] ) : 0;
    if ( isset( $this ) && $poll_id > 0 ) {
        $this->setId( $poll_id );
        $raw_width       = intval( $this->get_option( 'cv_width', CP_POLLS_DEFAULT_cv_width ) );
        $raw_height      = intval( $this->get_option( 'cv_height', CP_POLLS_DEFAULT_cv_height ) );
        $raw_letters     = intval( $this->get_option( 'cv_chars', CP_POLLS_DEFAULT_cv_chars ) );
        $raw_min_size    = intval( $this->get_option( 'cv_min_font_size', CP_POLLS_DEFAULT_cv_min_font_size ) );
        $raw_max_size    = intval( $this->get_option( 'cv_max_font_size', CP_POLLS_DEFAULT_cv_max_font_size ) );
        $raw_noise       = intval( $this->get_option( 'cv_noise', CP_POLLS_DEFAULT_cv_noise ) );
        $raw_noiselength = intval( $this->get_option( 'cv_noise_length', CP_POLLS_DEFAULT_cv_noise_length ) );
        $raw_bcolor      = (string) $this->get_option( 'cv_background', CP_POLLS_DEFAULT_cv_background );
        $raw_border      = (string) $this->get_option( 'cv_border', CP_POLLS_DEFAULT_cv_border );
        $raw_font        = (string) $this->get_option( 'cv_font', CP_POLLS_DEFAULT_cv_font );
    } else {
        $raw_width       = intval( CP_POLLS_DEFAULT_cv_width );
        $raw_height      = intval( CP_POLLS_DEFAULT_cv_height );
        $raw_letters     = intval( CP_POLLS_DEFAULT_cv_chars );
        $raw_min_size    = intval( CP_POLLS_DEFAULT_cv_min_font_size );
        $raw_max_size    = intval( CP_POLLS_DEFAULT_cv_max_font_size );
        $raw_noise       = intval( CP_POLLS_DEFAULT_cv_noise );
        $raw_noiselength = intval( CP_POLLS_DEFAULT_cv_noise_length );
        $raw_bcolor      = CP_POLLS_DEFAULT_cv_background;
        $raw_border      = CP_POLLS_DEFAULT_cv_border;
        $raw_font        = CP_POLLS_DEFAULT_cv_font;
    }
}

// Enforce safe bounds to prevent DoS and PHP 8+ ValueErrors.
$imgX         = max( 80, min( $raw_width > 0 ? $raw_width : 170, 500 ) );
$imgY         = max( 36, min( $raw_height > 0 ? $raw_height : 60, 200 ) );
$letter_count = max( 3, min( $raw_letters > 0 ? $raw_letters : 5, 10 ) );
$min_size     = max( 12, min( $raw_min_size > 0 ? $raw_min_size : 24, 64 ) );
$max_size     = max( $min_size, min( $raw_max_size > 0 ? $raw_max_size : 30, 64 ) );
$noise        = max( 0, min( $raw_noise >= 0 ? $raw_noise : 200, 1000 ) );
$noiselength  = max( 1, min( $raw_noiselength > 0 ? $raw_noiselength : 4, 30 ) );

$bcolor = cpcff_decodeColor( '' !== $raw_bcolor ? $raw_bcolor : 'FFFFFF' );
$border = cpcff_decodeColor( '' !== $raw_border ? $raw_border : 'DCDCDE' );

// Generate unambiguous lowercase characters (excludes easily confused i, l, o).
$alphabet   = 'abcdefghjkmnpqrstuvwxyz';
$alpha_max  = strlen( $alphabet ) - 1;
$chars      = array();
$clean_code = '';
for ( $i = 0; $i < $letter_count; $i++ ) {
    $ch          = $alphabet[ random_int( 0, $alpha_max ) ];
    $chars[]     = $ch;
    $clean_code .= $ch;
}

// Store salted hash in a 15-minute WordPress transient keyed by cp_token (zero cookies / zero PHP sessions).
if ( ! $is_admin_preview && isset( $_GET['cp_token'] ) ) {
    $token = preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_GET['cp_token'] ) );
    if ( strlen( $token ) >= 16 && strlen( $token ) <= 64 ) {
        set_transient( 'cppolls_cap_' . md5( $token ), wp_hash( strtolower( $clean_code ) ), 15 * MINUTE_IN_SECONDS );
    }
}

$image = imagecreatetruecolor( $imgX, $imgY );
imagealphablending( $image, true );
if ( function_exists( 'imageantialias' ) ) {
    @imageantialias( $image, true );
}

// 1. Soft vertical gradient background derived from chosen bcolor.
$bg_luma = ( 0.299 * $bcolor['r'] + 0.587 * $bcolor['g'] + 0.114 * $bcolor['b'] );
$is_dark = ( $bg_luma < 128 );
for ( $row = 0; $row < $imgY; $row++ ) {
    $ratio = $row / max( 1, $imgY - 1 );
    $shift = $is_dark ? (int) round( $ratio * 16 ) : (int) round( -$ratio * 12 );
    $r     = max( 0, min( 255, $bcolor['r'] + $shift ) );
    $g     = max( 0, min( 255, $bcolor['g'] + $shift ) );
    $b     = max( 0, min( 255, $bcolor['b'] + $shift ) );
    $line_col = imagecolorallocate( $image, $r, $g, $b );
    imageline( $image, 0, $row, $imgX, $row, $line_col );
}

// 2. Curated high-contrast modern palette (auto-adapts for light or dark backgrounds).
$palette_hex = $is_dark
    ? array( '93C5FD', 'FDE68A', 'A7F3D0', 'FBCFE8', 'C4B5FD', 'E2E8F0' )
    : array( '1E3A5F', '2271B1', '0F5132', '6B21A8', '9A3412', '334155' );

// 3. Soft geometric background accents & semi-transparent noise.
if ( $noise > 0 ) {
    // Subtle translucent circles in background.
    $blob_count = max( 2, min( 5, (int) round( $noise / 60 ) ) );
    for ( $b_idx = 0; $b_idx < $blob_count; $b_idx++ ) {
        $p_rgb   = cpcff_decodeColor( $palette_hex[ random_int( 0, count( $palette_hex ) - 1 ) ] );
        $blob_c  = imagecolorallocatealpha( $image, $p_rgb['r'], $p_rgb['g'], $p_rgb['b'], 114 );
        $cx      = random_int( 0, $imgX );
        $cy      = random_int( 0, $imgY );
        $diam    = random_int( (int) ( $imgY * 0.4 ), (int) ( $imgY * 1.1 ) );
        imagefilledellipse( $image, $cx, $cy, $diam, $diam, $blob_c );
    }

    // Subtle fine dot/dash texture scaled cleanly from $noise.
    $dot_count = min( 260, max( 15, (int) round( $noise * 0.65 ) ) );
    for ( $d_idx = 0; $d_idx < $dot_count; $d_idx++ ) {
        $p_rgb = cpcff_decodeColor( $palette_hex[ random_int( 0, count( $palette_hex ) - 1 ) ] );
        $dot_c = imagecolorallocatealpha( $image, $p_rgb['r'], $p_rgb['g'], $p_rgb['b'], 96 );
        $x1    = random_int( 2, max( 2, $imgX - 3 ) );
        $y1    = random_int( 2, max( 2, $imgY - 3 ) );
        if ( $noiselength > 2 && 0 === $d_idx % 3 ) {
            $dx = random_int( -$noiselength, $noiselength );
            $dy = random_int( -$noiselength, $noiselength );
            imageline( $image, $x1, $y1, $x1 + $dx, $y1 + $dy, $dot_c );
        } else {
            imagefilledellipse( $image, $x1, $y1, 2, 2, $dot_c );
        }
    }

    // 1–2 gentle sine waves across the background for clean anti-OCR distortion.
    $waves = $noise >= 100 ? 2 : 1;
    for ( $w = 0; $w < $waves; $w++ ) {
        $w_rgb  = cpcff_decodeColor( $palette_hex[ random_int( 0, count( $palette_hex ) - 1 ) ] );
        $wave_c = imagecolorallocatealpha( $image, $w_rgb['r'], $w_rgb['g'], $w_rgb['b'], 92 );
        $amp    = random_int( 3, max( 4, (int) round( $imgY * 0.14 ) ) );
        $freq   = random_int( 18, 34 ) / 1000.0;
        $phase  = random_int( 0, 628 ) / 100.0;
        $y_base = random_int( (int) round( $imgY * 0.25 ), (int) round( $imgY * 0.75 ) );
        $prev_x = 0;
        $prev_y = (int) round( $y_base + sin( $phase ) * $amp );
        for ( $px = 2; $px < $imgX; $px += 2 ) {
            $py = (int) round( $y_base + sin( $px * $freq + $phase ) * $amp );
            imageline( $image, $prev_x, $prev_y, $px, $py, $wave_c );
            $prev_x = $px;
            $prev_y = $py;
        }
    }
}

// 4. Render each character individually with crisp spacing, slight jitter, and subtle drop shadow.
$allowed_fonts = array( 'font-1.ttf', 'font-2.ttf', 'font-3.ttf', 'font-4.ttf' );
$selected_font = in_array( $raw_font, $allowed_fonts, true ) ? $raw_font : 'font-1.ttf';
$font          = dirname( __FILE__ ) . '/' . $selected_font;
$use_ttf       = file_exists( $font ) && function_exists( 'imagettfbbox' ) && function_exists( 'imagettftext' );

// Cap font size proportionally to image height & width so characters never clip.
$max_fit_h  = max( 12, (int) floor( $imgY * 0.56 ) );
$max_fit_w  = max( 12, (int) floor( ( $imgX * 0.80 ) / $letter_count ) );
$eff_max    = min( $max_size, $max_fit_h, $max_fit_w );
$eff_min    = min( $min_size, $eff_max );

$pad_x      = max( 10, (int) round( $imgX * 0.08 ) );
$slot_w     = ( $imgX - 2 * $pad_x ) / $letter_count;
$shadow_col = $is_dark
    ? imagecolorallocatealpha( $image, 0, 0, 0, 75 )
    : imagecolorallocatealpha( $image, 15, 23, 42, 108 );

for ( $i = 0; $i < $letter_count; $i++ ) {
    $ch       = $chars[ $i ];
    $p_rgb    = cpcff_decodeColor( $palette_hex[ random_int( 0, count( $palette_hex ) - 1 ) ] );
    $char_col = imagecolorallocate( $image, $p_rgb['r'], $p_rgb['g'], $p_rgb['b'] );

    if ( $use_ttf ) {
        $fsize = random_int( $eff_min, $eff_max );
        $angle = random_int( -16, 16 );
        $box   = imagettfbbox( $fsize, $angle, $font, $ch );
        $min_x = min( $box[0], $box[2], $box[4], $box[6] );
        $max_x = max( $box[0], $box[2], $box[4], $box[6] );
        $min_y = min( $box[1], $box[3], $box[5], $box[7] );
        $max_y = max( $box[1], $box[3], $box[5], $box[7] );
        $cw    = $max_x - $min_x;
        $ch_h  = $max_y - $min_y;

        $slot_center_x = $pad_x + ( $i + 0.5 ) * $slot_w;
        $jitter_y      = random_int( -4, 4 );
        $x             = (int) round( $slot_center_x - ( $cw / 2 ) - $min_x );
        $y             = (int) round( ( ( $imgY - $ch_h ) / 2 ) - $min_y + $jitter_y );

        // Soft 1px shadow + crisp glyph.
        imagettftext( $image, $fsize, $angle, $x + 1, $y + 1, $shadow_col, $font, $ch );
        imagettftext( $image, $fsize, $angle, $x, $y, $char_col, $font, $ch );
    } else {
        $fb_font = 5;
        $cw      = imagefontwidth( $fb_font );
        $ch_h    = imagefontheight( $fb_font );
        $x       = (int) round( $pad_x + ( $i + 0.5 ) * $slot_w - ( $cw / 2 ) );
        $y       = (int) round( ( $imgY - $ch_h ) / 2 + random_int( -3, 3 ) );
        imagestring( $image, $fb_font, $x, $y, $ch, $char_col );
    }
}

// 5. Subtle modern 1px frame using the configured border color.
$border_col = imagecolorallocatealpha( $image, $border['r'], $border['g'], $border['b'], 75 );
imagerectangle( $image, 0, 0, $imgX - 1, $imgY - 1, $border_col );

header( 'Content-Type: image/png' );
imagepng( $image );
if ( PHP_VERSION_ID < 80000 ) {
    imagedestroy( $image );
}
exit;
