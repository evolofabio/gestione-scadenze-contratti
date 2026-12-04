<?php
/**
 * Plugin Name:       Evolution CRM — Gestione Scadenze Contratti
 * Plugin URI:        https://github.com/evolofabio/gestione-scadenze-contratti
 * Description:        Replica locale (WordPress / LocalWP) del CRM "Evolution System" per la gestione delle scadenze contrattuali. Funziona interamente nel browser (localStorage), senza backend esterno.
 * Version:           1.0.0
 * Requires at least:  5.8
 * Requires PHP:       7.4
 * Author:            Evolution System
 * License:           MIT
 * Text Domain:       evolution-crm
 *
 * @package Evolution_CRM
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EVOLUTION_CRM_VERSION', '1.0.0' );
define( 'EVOLUTION_CRM_FILE', __FILE__ );
define( 'EVOLUTION_CRM_DIR', plugin_dir_path( __FILE__ ) );
define( 'EVOLUTION_CRM_URL', plugin_dir_url( __FILE__ ) );
define( 'EVOLUTION_CRM_ASSETS', EVOLUTION_CRM_URL . 'assets' );

require_once EVOLUTION_CRM_DIR . 'includes/render.php';

/**
 * CDN libraries used by the dashboard (export / charts / email).
 *
 * @return array[] List of [handle, src] pairs, in load order.
 */
function evolution_crm_cdn_scripts() {
	return array(
		array( 'evolution-crm-emailjs', 'https://cdn.jsdelivr.net/npm/@emailjs/browser@4/dist/email.min.js' ),
		array( 'evolution-crm-xlsx', 'https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js' ),
		array( 'evolution-crm-jspdf', 'https://cdn.jsdelivr.net/npm/jspdf@2.5.2/dist/jspdf.umd.min.js' ),
		array( 'evolution-crm-jspdf-autotable', 'https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.4/dist/jspdf.plugin.autotable.min.js' ),
		array( 'evolution-crm-chartjs', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js' ),
	);
}

/**
 * Engine scripts (ported verbatim from the original SPA), in load order.
 * local-mode.js must come first: it provides the Supabase stub.
 *
 * @return string[]
 */
function evolution_crm_engine_scripts() {
	return array( 'local-mode.js', 'app-core.js', 'app-ui.js', 'app-data.js', 'app-push.js' );
}

/**
 * Is the current request the standalone full-screen app page?
 *
 * @return bool
 */
function evolution_crm_is_app_request() {
	return isset( $_GET['evolution_crm'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/**
 * URL of the standalone full-screen app.
 *
 * @return string
 */
function evolution_crm_app_url() {
	return add_query_arg( 'evolution_crm', '1', home_url( '/' ) );
}

/**
 * Render the standalone full-screen dashboard document and stop.
 *
 * This bypasses the active theme entirely so the SPA looks identical to the
 * original, regardless of which WordPress theme is active.
 */
function evolution_crm_render_app() {
	if ( ! evolution_crm_is_app_request() ) {
		return;
	}

	$assets = EVOLUTION_CRM_ASSETS;
	$ver    = EVOLUTION_CRM_VERSION;

	header( 'Content-Type: text/html; charset=utf-8' );
	?>
<!DOCTYPE html>
<html lang="it" data-theme="light">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Evolution System - Gestione Scadenze Contratti</title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,300&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
	<link rel="icon" href="<?php echo esc_url( $assets . '/img/evolution-system.png' ); ?>" type="image/png">
	<link rel="stylesheet" href="<?php echo esc_url( $assets . '/styles/dashboard.css?ver=' . $ver ); ?>">
	<?php foreach ( evolution_crm_cdn_scripts() as $s ) : ?>
	<script src="<?php echo esc_url( $s[1] ); ?>"></script>
	<?php endforeach; ?>
</head>
<body>
<?php echo evolution_crm_app_shell_markup( $assets . '/img' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
<?php foreach ( evolution_crm_engine_scripts() as $js ) : ?>
<script src="<?php echo esc_url( $assets . '/scripts/' . $js . '?ver=' . $ver ); ?>"></script>
<?php endforeach; ?>
</body>
</html>
	<?php
	exit;
}
add_action( 'template_redirect', 'evolution_crm_render_app' );

/**
 * Shortcode [evolution_crm]: embed the dashboard in any page/post via an iframe
 * so the active theme's layout never interferes with the SPA.
 *
 * @param array $atts Shortcode attributes (height).
 * @return string
 */
function evolution_crm_shortcode( $atts ) {
	$atts   = shortcode_atts( array( 'height' => '820px' ), $atts, 'evolution_crm' );
	$height = preg_replace( '/[^0-9a-z%.]/', '', strtolower( (string) $atts['height'] ) );
	if ( '' === $height ) {
		$height = '820px';
	}

	return sprintf(
		'<iframe src="%s" title="Evolution CRM" loading="lazy" style="width:100%%;height:%s;border:0;border-radius:10px;box-shadow:0 2px 16px rgba(0,0,0,.08)"></iframe>',
		esc_url( evolution_crm_app_url() ),
		esc_attr( $height )
	);
}
add_shortcode( 'evolution_crm', 'evolution_crm_shortcode' );

/**
 * Register the admin menu entry.
 */
function evolution_crm_admin_menu() {
	add_menu_page(
		'Evolution CRM',
		'Evolution CRM',
		'edit_posts',
		'evolution-crm',
		'evolution_crm_admin_page',
		'dashicons-portfolio',
		26
	);
}
add_action( 'admin_menu', 'evolution_crm_admin_menu' );

/**
 * Admin page: full-height iframe of the standalone app.
 */
function evolution_crm_admin_page() {
	$url = evolution_crm_app_url();
	?>
	<div class="wrap" style="margin:0;padding:0">
		<div style="display:flex;align-items:center;gap:12px;padding:10px 16px">
			<h1 style="margin:0;font-size:18px">Evolution CRM</h1>
			<a class="button button-primary" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">Apri a schermo intero ↗</a>
		</div>
		<iframe
			src="<?php echo esc_url( $url ); ?>"
			title="Evolution CRM"
			style="width:100%;height:calc(100vh - 110px);border:0;border-top:1px solid #dcdcde"></iframe>
	</div>
	<?php
}

/**
 * Add a "Apri CRM" action link on the Plugins screen.
 *
 * @param string[] $links Existing action links.
 * @return string[]
 */
function evolution_crm_action_links( $links ) {
	$open = '<a href="' . esc_url( admin_url( 'admin.php?page=evolution-crm' ) ) . '">Apri CRM</a>';
	array_unshift( $links, $open );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'evolution_crm_action_links' );
