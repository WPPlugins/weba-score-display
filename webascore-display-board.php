<?php
/**
 * Plugin Name: WEBA Score Display
 * Description: Embed a live WEBA Score display board or tournament scoreboard on any page using a shortcode. No user interaction required — just paste your share code.
 * Version:     1.0.2
 * Author:      WEBA Score
 * Author URI:  https://webascore.co.uk
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: webascore-display-board
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBASCORE_BOARD_VERSION', '1.0.2' );
define( 'WEBASCORE_APP_URL', 'https://app.webascore.co.uk' );

// ---------------------------------------------------------------------------
// Shortcode: [webascore_board]
//
// For a club display board (shows all live club matches):
//   [webascore_board type="board" share_code="YOURCODE-1234"]
//
// For a tournament scoreboard:
//   [webascore_board type="tournament" share_code="ABC123"]
//
// type defaults to "board". share_code falls back to the saved setting.
//
// Optional attributes:
//   width   — iframe width,  default "100%"
//   height  — iframe height in px, default 700
//   title   — accessible iframe title
// ---------------------------------------------------------------------------

add_shortcode( 'webascore_board', 'webascore_board_shortcode' );

function webascore_board_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'type'       => 'board',
			'share_code' => '',
			'width'      => '100%',
			'height'     => '',
			'title'      => '',
		),
		$atts,
		'webascore_board'
	);

	$type       = sanitize_key( $atts['type'] );
	$share_code = sanitize_text_field( $atts['share_code'] );

	// Fall back to saved defaults if no share_code given in shortcode.
	if ( empty( $share_code ) ) {
		$option_key = ( $type === 'tournament' )
			? 'webascore_tournament_default_code'
			: 'webascore_board_default_share_code';
		$share_code = get_option( $option_key, '' );
	}

	if ( empty( $share_code ) ) {
		if ( current_user_can( 'manage_options' ) ) {
			$settings_url = esc_url( admin_url( 'options-general.php?page=webascore-board-settings' ) );
			return '<p style="color:red;border:1px solid red;padding:8px;"><strong>WEBA Score:</strong> No share code provided. '
				. 'Add <code>share_code="..."</code> to the shortcode or set a default in '
				. '<a href="' . $settings_url . '">Settings → WEBA Score Board</a>.</p>';
		}
		return '';
	}

	// Build the embed URL based on type. embed=true suppresses navigation buttons in the app.
	if ( $type === 'tournament' ) {
		$src = WEBASCORE_APP_URL . '/tournament-view?code=' . rawurlencode( strtoupper( $share_code ) ) . '&embed=true';
	} else {
		$src = WEBASCORE_APP_URL . '/board?shareCode=' . rawurlencode( $share_code ) . '&embed=true';
	}

	$default_height = get_option( 'webascore_board_default_height', 700 );
	$height = ! empty( $atts['height'] ) ? absint( $atts['height'] ) : absint( $default_height );
	$width  = esc_attr( sanitize_text_field( $atts['width'] ) );

	$default_title = ( $type === 'tournament' ) ? 'WEBA Score Tournament Board' : 'WEBA Score Live Display Board';
	$title  = esc_attr( ! empty( $atts['title'] ) ? sanitize_text_field( $atts['title'] ) : $default_title );

	ob_start();
	?>
	<div class="webascore-board-wrapper" style="width:<?php echo esc_attr( $width ); ?>; max-width:100%; overflow:hidden;">
		<iframe
			src="<?php echo esc_url( $src ); ?>"
			width="<?php echo esc_attr( $width ); ?>"
			height="<?php echo absint( $height ); ?>"
			title="<?php echo esc_attr( $title ); ?>"
			frameborder="0"
			scrolling="no"
			allow="fullscreen"
			loading="lazy"
			style="border:none; display:block; width:<?php echo esc_attr( $width ); ?>; height:<?php echo absint( $height ); ?>px;"
		></iframe>
	</div>
	<?php
	return ob_get_clean();
}

// ---------------------------------------------------------------------------
// Admin settings page
// ---------------------------------------------------------------------------

add_action( 'admin_menu', 'webascore_board_add_settings_page' );

function webascore_board_add_settings_page() {
	add_options_page(
		'WEBA Score Board Settings',
		'WEBA Score Board',
		'manage_options',
		'webascore-board-settings',
		'webascore_board_settings_page'
	);
}

add_action( 'admin_init', 'webascore_board_register_settings' );

function webascore_board_register_settings() {
	register_setting( 'webascore_board_settings_group', 'webascore_board_default_share_code',
		array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field', 'default' => '' ) );

	register_setting( 'webascore_board_settings_group', 'webascore_tournament_default_code',
		array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field', 'default' => '' ) );

	register_setting( 'webascore_board_settings_group', 'webascore_board_default_height',
		array( 'type' => 'integer', 'sanitize_callback' => 'absint', 'default' => 700 ) );

	add_settings_section( 'webascore_board_main_section', 'Default Settings', '__return_null', 'webascore-board-settings' );

	add_settings_field( 'webascore_board_default_share_code', 'Club Board Share Code',
		'webascore_field_board_code', 'webascore-board-settings', 'webascore_board_main_section' );

	add_settings_field( 'webascore_tournament_default_code', 'Tournament Share Code',
		'webascore_field_tournament_code', 'webascore-board-settings', 'webascore_board_main_section' );

	add_settings_field( 'webascore_board_default_height', 'Default Height (px)',
		'webascore_field_height', 'webascore-board-settings', 'webascore_board_main_section' );
}

function webascore_field_board_code() {
	$v = get_option( 'webascore_board_default_share_code', '' );
	echo '<input type="text" name="webascore_board_default_share_code" value="' . esc_attr( $v ) . '" class="regular-text" />';
	echo '<p class="description">Found in the WEBA Score app under <strong>Display Boards</strong>. Format: your club code followed by a dash and 4 digits.</p>';
}

function webascore_field_tournament_code() {
	$v = get_option( 'webascore_tournament_default_code', '' );
	echo '<input type="text" name="webascore_tournament_default_code" value="' . esc_attr( $v ) . '" class="regular-text" />';
	echo '<p class="description">The 6-character code shown when you share a tournament in the WEBA Score app.</p>';
}

function webascore_field_height() {
	$v = get_option( 'webascore_board_default_height', 700 );
	echo '<input type="number" name="webascore_board_default_height" value="' . absint( $v ) . '" min="400" max="1200" step="50" class="small-text" />';
	echo '<p class="description">Height in pixels. 700 works well for most screens.</p>';
}

function webascore_board_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1>WEBA Score Display Board</h1>
		<p>Embed live WEBA Score boards on any page or post. No sign-in or interaction needed for visitors.</p>

		<h2>Shortcode Examples</h2>
		<table class="widefat striped" style="max-width:680px; margin-bottom:24px;">
			<thead><tr><th>What to embed</th><th>Shortcode</th></tr></thead>
			<tbody>
				<tr>
					<td>Club display board (all live matches)</td>
					<td><code>[webascore_board]</code> or <code>[webascore_board type="board" share_code="..."]</code></td>
				</tr>
				<tr>
					<td>Tournament scoreboard</td>
					<td><code>[webascore_board type="tournament" share_code="..."]</code></td>
				</tr>
				<tr>
					<td>Custom height</td>
					<td><code>[webascore_board height="800"]</code></td>
				</tr>
			</tbody>
		</table>

		<form method="post" action="options.php">
			<?php
			settings_fields( 'webascore_board_settings_group' );
			do_settings_sections( 'webascore-board-settings' );
			submit_button( 'Save Settings' );
			?>
		</form>

		<hr />
		<h2>Shortcode Attribute Reference</h2>
		<table class="widefat striped" style="max-width:680px;">
			<thead>
				<tr><th>Attribute</th><th>Values</th><th>Description</th></tr>
			</thead>
			<tbody>
				<tr><td><code>type</code></td><td><code>board</code> / <code>tournament</code></td><td>Which type of board to embed (default: <code>board</code>)</td></tr>
				<tr><td><code>share_code</code></td><td>your code</td><td>Overrides the default saved above</td></tr>
				<tr><td><code>height</code></td><td>number</td><td>Height in pixels (default: saved setting)</td></tr>
				<tr><td><code>width</code></td><td>px or %</td><td>Width (default: <code>100%</code>)</td></tr>
			</tbody>
		</table>

		<p style="margin-top:24px; color:#666; font-size:12px;">
			WEBA Score Plugin v<?php echo esc_html( WEBASCORE_BOARD_VERSION ); ?> &mdash;
			<a href="https://webascore.co.uk" target="_blank" rel="noopener">webascore.co.uk</a>
		</p>
	</div>
	<?php
}

// ---------------------------------------------------------------------------
// Gutenberg block
// ---------------------------------------------------------------------------

// Must run on every request, not just in the editor: the block is rendered by
// PHP, so if it is not registered on the public page visitors see nothing.
add_action( 'init', 'webascore_board_register_block' );

function webascore_board_register_block() {
	wp_register_script(
		'webascore-board-block',
		plugins_url( 'block.js', __FILE__ ),
		array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ),
		WEBASCORE_BOARD_VERSION,
		true
	);

	register_block_type(
		'webascore/display-board',
		array(
			'editor_script'   => 'webascore-board-block',
			'render_callback' => 'webascore_board_block_render',
			'attributes'      => array(
				'boardType'  => array( 'type' => 'string', 'default' => 'board' ),
				'shareCode'  => array( 'type' => 'string', 'default' => '' ),
				'height'     => array( 'type' => 'number', 'default' => 700 ),
			),
		)
	);
}

function webascore_board_block_render( $attributes ) {
	return webascore_board_shortcode( array(
		'type'       => $attributes['boardType'] ?? 'board',
		'share_code' => $attributes['shareCode'] ?? '',
		'height'     => $attributes['height'] ?? 700,
	) );
}
