<?php
/**
 * WordPress Admin UI and handlers for Goodnite Catalog Import / Export.
 *
 * @package Goodnite
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Capability required to use Goodnite Catalog Sync.
 *
 * @return string
 */
function goodnite_catalog_cap(): string {
	return current_user_can( 'manage_woocommerce' ) ? 'manage_woocommerce' : 'manage_options';
}

/**
 * Register Products -> Goodnite Import / Export admin submenu.
 */
function goodnite_catalog_register_admin_menu(): void {
	$cap = goodnite_catalog_cap();
	add_submenu_page(
		'edit.php?post_type=product',
		__( 'Goodnite Catalog Import / Export', 'goodnite' ),
		__( 'Goodnite Import / Export', 'goodnite' ),
		$cap,
		'goodnite-catalog-sync',
		'goodnite_catalog_render_admin_page'
	);
}
add_action( 'admin_menu', 'goodnite_catalog_register_admin_menu', 60 );

/**
 * Resolve staging directory inside wp-content/uploads with index guard.
 *
 * @return string|null Directory path or null on failure.
 */
function goodnite_catalog_staging_dir(): ?string {
	$upload = wp_upload_dir();
	if ( ! empty( $upload['error'] ) ) {
		return null;
	}
	$dir = trailingslashit( $upload['basedir'] ) . 'goodnite-catalog-staging';
	if ( ! is_dir( $dir ) ) {
		if ( ! wp_mkdir_p( $dir ) ) {
			return null;
		}
		@file_put_contents( $dir . '/index.php', "<?php // Silence is golden.\n" );
		@file_put_contents( $dir . '/.htaccess', "Deny from all\n" );
	}
	return $dir;
}

/**
 * Clean staging JSON files older than 2 hours.
 *
 * @param string $dir Staging directory.
 */
function goodnite_catalog_cleanup_staging( string $dir ): void {
	$files = glob( $dir . '/*.json' );
	if ( ! is_array( $files ) ) {
		return;
	}
	$cutoff = time() - ( 2 * HOUR_IN_SECONDS );
	foreach ( $files as $file ) {
		if ( @filemtime( $file ) < $cutoff ) {
			@unlink( $file );
		}
	}
}

/**
 * Handle multipart file upload & dry-run staging (admin-post).
 */
function goodnite_catalog_handle_stage_upload(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to import products.', 'goodnite' ) );
	}
	check_admin_referer( 'goodnite_catalog_stage', 'goodnite_stage_nonce' );

	$base_url = admin_url( 'edit.php?post_type=product&page=goodnite-catalog-sync' );

	if ( empty( $_FILES['catalog_file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['catalog_file']['tmp_name'] ) ) {
		wp_safe_redirect( add_query_arg( 'gn_error', rawurlencode( __( 'Please select an Excel (.xlsx) or CSV (.csv) file to upload.', 'goodnite' ) ), $base_url ) );
		exit;
	}

	$orig_name = sanitize_file_name( (string) ( $_FILES['catalog_file']['name'] ?? 'upload.xlsx' ) );
	$ext       = strtolower( pathinfo( $orig_name, PATHINFO_EXTENSION ) );
	$tmp_path  = (string) $_FILES['catalog_file']['tmp_name'];

	if ( 'xlsx' === $ext ) {
		$parsed_raw = goodnite_read_xlsx_rows( $tmp_path );
	} elseif ( 'csv' === $ext ) {
		$parsed_raw = goodnite_read_csv_rows( $tmp_path );
	} else {
		wp_safe_redirect( add_query_arg( 'gn_error', rawurlencode( __( 'Unsupported file format. Please upload a .xlsx or .csv file.', 'goodnite' ) ), $base_url ) );
		exit;
	}

	if ( empty( $parsed_raw['ok'] ) ) {
		wp_safe_redirect( add_query_arg( 'gn_error', rawurlencode( (string) ( $parsed_raw['error'] ?? 'Could not parse file.' ) ), $base_url ) );
		exit;
	}

	$structured = goodnite_catalog_parse_rows( $parsed_raw['rows'] ?? array() );
	if ( empty( $structured['ok'] ) ) {
		wp_safe_redirect( add_query_arg( 'gn_error', rawurlencode( (string) ( $structured['error'] ?? 'Invalid spreadsheet data.' ) ), $base_url ) );
		exit;
	}

	$dir = goodnite_catalog_staging_dir();
	if ( ! $dir ) {
		wp_safe_redirect( add_query_arg( 'gn_error', rawurlencode( __( 'Could not create uploads staging directory.', 'goodnite' ) ), $base_url ) );
		exit;
	}
	goodnite_catalog_cleanup_staging( $dir );

	$options = array(
		'update_existing'    => ! empty( $_POST['update_existing'] ),
		'preserve_media'     => ! empty( $_POST['preserve_media'] ),
		'prune_variations'   => ! empty( $_POST['prune_variations'] ),
		'coming_soon_status' => ( isset( $_POST['coming_soon_status'] ) && 'publish' === $_POST['coming_soon_status'] ) ? 'publish' : 'draft',
	);

	// Enrich preview with Create vs Update status.
	foreach ( $structured['products'] as &$prod ) {
		$existing_id             = goodnite_catalog_find_existing_product( (string) $prod['slug'], (string) $prod['sku'] );
		$prod['existing_id']     = $existing_id;
		$prod['planned_action']  = $existing_id > 0
			? ( $options['update_existing'] ? 'update' : 'skip' )
			: 'create';
	}
	unset( $prod );

	$token   = wp_generate_password( 20, false, false );
	$payload = array(
		'user_id'    => get_current_user_id(),
		'file_name'  => $orig_name,
		'sheet_name' => (string) ( $parsed_raw['sheet_name'] ?? 'CSV' ),
		'created_at' => time(),
		'options'    => $options,
		'summary'    => $structured['summary'],
		'warnings'   => $structured['warnings'],
		'products'   => $structured['products'],
		'imported'   => array(),
	);

	$written = file_put_contents( $dir . '/' . $token . '.json', wp_json_encode( $payload ) );
	if ( false === $written ) {
		wp_safe_redirect( add_query_arg( 'gn_error', rawurlencode( __( 'Failed to save staged import payload.', 'goodnite' ) ), $base_url ) );
		exit;
	}

	wp_safe_redirect( add_query_arg( 'staged', $token, $base_url ) );
	exit;
}
add_action( 'admin_post_goodnite_catalog_stage', 'goodnite_catalog_handle_stage_upload' );

/**
 * AJAX handler: import one staged product by index, or finalize recommendations.
 */
function goodnite_catalog_ajax_import_step(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
	}
	check_ajax_referer( 'goodnite_catalog_import_ajax', 'nonce' );

	$token = preg_replace( '/[^a-zA-Z0-9]/', '', (string) ( $_POST['token'] ?? '' ) );
	$step  = sanitize_text_field( (string) ( $_POST['step'] ?? '' ) );
	$dir   = goodnite_catalog_staging_dir();

	if ( '' === $token || ! $dir ) {
		wp_send_json_error( array( 'message' => 'Missing staging session.' ), 400 );
	}

	$file = $dir . '/' . $token . '.json';
	if ( ! is_readable( $file ) ) {
		wp_send_json_error( array( 'message' => 'Staged import expired. Please re-upload your file.' ), 404 );
	}

	$payload = json_decode( (string) file_get_contents( $file ), true );
	if ( ! is_array( $payload ) || (int) ( $payload['user_id'] ?? 0 ) !== get_current_user_id() ) {
		wp_send_json_error( array( 'message' => 'Invalid staging session.' ), 403 );
	}

	if ( 'finalize' === $step ) {
		$imported_ids = array_values( array_filter( array_map( 'intval', (array) ( $payload['imported'] ?? array() ) ) ) );
		$linked       = goodnite_catalog_resolve_recommendations( $imported_ids );
		@unlink( $file );
		wp_send_json_success(
			array(
				'done'    => true,
				'linked'  => $linked,
				'message' => sprintf( 'Import complete! Linked recommendations on %d products and cleaned up temporary files.', $linked ),
			)
		);
	}

	$index    = (int) $step;
	$products = $payload['products'] ?? array();
	if ( ! isset( $products[ $index ] ) ) {
		wp_send_json_error( array( 'message' => 'Product index out of range.' ), 400 );
	}

	$result = goodnite_catalog_import_product( $products[ $index ], (array) ( $payload['options'] ?? array() ) );
	if ( ! empty( $result['post_id'] ) ) {
		$payload['imported'][]       = (int) $result['post_id'];
		$result['edit_url']          = get_edit_post_link( (int) $result['post_id'], 'raw' );
		$result['view_url']          = get_permalink( (int) $result['post_id'] );
		file_put_contents( $file, wp_json_encode( $payload ) );
	}

	wp_send_json_success( $result );
}
add_action( 'wp_ajax_goodnite_catalog_import_step', 'goodnite_catalog_ajax_import_step' );

/**
 * Stream a CSV download with UTF-8 BOM so Excel opens INR symbols and quotes cleanly.
 *
 * @param string                         $filename Download filename.
 * @param array<int, array<int, string>> $rows     Rows to output.
 */
function goodnite_catalog_stream_csv_download( string $filename, array $rows ): void {
	nocache_headers();
	header( 'Content-Type: text/csv; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
	$out = fopen( 'php://output', 'wb' );
	if ( false !== $out ) {
		fwrite( $out, "\xEF\xBB\xBF" );
		foreach ( $rows as $row ) {
			fputcsv( $out, $row, ',', '"', '' );
		}
		fclose( $out );
	}
	exit;
}

/**
 * Stream an XLSX workbook download and clean temporary output file.
 *
 * @param string                           $filename Download filename.
 * @param array<int, array<string, mixed>> $sheets   Worksheets payload.
 */
function goodnite_catalog_stream_xlsx_download( string $filename, array $sheets ): void {
	$tmp = tempnam( sys_get_temp_dir(), 'gn_export_' );
	if ( false === $tmp ) {
		wp_die( esc_html__( 'Could not create temporary export file.', 'goodnite' ) );
	}
	$res = goodnite_write_xlsx_file( $tmp, $sheets );
	if ( empty( $res['ok'] ) ) {
		@unlink( $tmp );
		wp_die( esc_html( (string) ( $res['error'] ?? 'Failed to generate XLSX.' ) ) );
	}

	nocache_headers();
	header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
	header( 'Content-Length: ' . (string) filesize( $tmp ) );
	readfile( $tmp );
	@unlink( $tmp );
	exit;
}

/**
 * Handle live catalog export download (XLSX or CSV).
 */
function goodnite_catalog_handle_export(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Permission denied.', 'goodnite' ) );
	}
	check_admin_referer( 'goodnite_catalog_export', 'goodnite_export_nonce' );

	$format     = ( isset( $_POST['export_format'] ) && 'csv' === $_POST['export_format'] ) ? 'csv' : 'xlsx';
	$collection = sanitize_title( (string) ( $_POST['export_collection'] ?? 'all' ) );
	$status     = sanitize_key( (string) ( $_POST['export_status'] ?? 'any' ) );

	$rows     = goodnite_catalog_export_rows(
		array(
			'collection' => $collection,
			'status'     => $status,
		)
	);
	$datestamp = gmdate( 'Y-m-d' );

	if ( 'csv' === $format ) {
		goodnite_catalog_stream_csv_download( "goodnite-product-catalog-{$datestamp}.csv", $rows );
	}

	goodnite_catalog_stream_xlsx_download(
		"goodnite-product-catalog-{$datestamp}.xlsx",
		array(
			array(
				'name'         => 'Product Data',
				'rows'         => $rows,
				'numeric_cols' => goodnite_catalog_numeric_column_indices(),
			),
		)
	);
}
add_action( 'admin_post_goodnite_catalog_export', 'goodnite_catalog_handle_export' );

/**
 * Handle starter template download (XLSX or CSV).
 */
function goodnite_catalog_handle_template_download(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Permission denied.', 'goodnite' ) );
	}
	check_admin_referer( 'goodnite_catalog_template', 'nonce' );

	$format = ( isset( $_GET['format'] ) && 'csv' === $_GET['format'] ) ? 'csv' : 'xlsx';
	$sheets = goodnite_catalog_template_sheets();

	if ( 'csv' === $format ) {
		goodnite_catalog_stream_csv_download( 'goodnite-product-template.csv', $sheets[0]['rows'] );
	}
	goodnite_catalog_stream_xlsx_download( 'goodnite-product-template.xlsx', $sheets );
}
add_action( 'admin_post_goodnite_catalog_template', 'goodnite_catalog_handle_template_download' );

/**
 * Render the Goodnite Catalog Import / Export admin page.
 */
function goodnite_catalog_render_admin_page(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'goodnite' ) );
	}

	$active_tab = isset( $_GET['tab'] ) ? sanitize_key( (string) $_GET['tab'] ) : 'import';
	$error_msg  = isset( $_GET['gn_error'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['gn_error'] ) ) : '';
	$token      = isset( $_GET['staged'] ) ? preg_replace( '/[^a-zA-Z0-9]/', '', (string) $_GET['staged'] ) : '';
	$staged     = null;

	if ( '' !== $token ) {
		$active_tab = 'import';
		$dir        = goodnite_catalog_staging_dir();
		$file       = $dir ? ( $dir . '/' . $token . '.json' ) : '';
		if ( $file && is_readable( $file ) ) {
			$decoded = json_decode( (string) file_get_contents( $file ), true );
			if ( is_array( $decoded ) && (int) ( $decoded['user_id'] ?? 0 ) === get_current_user_id() ) {
				$staged = $decoded;
			}
		}
		if ( ! $staged ) {
			$error_msg = __( 'Staged import preview expired. Please upload your spreadsheet again.', 'goodnite' );
		}
	}

	$base_url = admin_url( 'edit.php?post_type=product&page=goodnite-catalog-sync' );
	$cats     = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		)
	);
	?>
	<div class="wrap gn-sync-wrap">
		<h1><?php esc_html_e( 'Goodnite Product Catalog — Import & Export', 'goodnite' ); ?></h1>
		<p class="description">
			<?php esc_html_e( 'Manage mattresses, sizes, heights, pillow-top pricing, construction layers, technology cards, and FAQs using your standard Excel (.xlsx) or CSV spreadsheet — no WooCommerce meta codes required.', 'goodnite' ); ?>
		</p>

		<?php if ( '' !== $error_msg ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $error_msg ); ?></p></div>
		<?php endif; ?>

		<nav class="nav-tab-wrapper" style="margin:18px 0;">
			<a href="<?php echo esc_url( add_query_arg( 'tab', 'import', $base_url ) ); ?>" class="nav-tab <?php echo 'import' === $active_tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( '1. Import Spreadsheet', 'goodnite' ); ?></a>
			<a href="<?php echo esc_url( add_query_arg( 'tab', 'export', $base_url ) ); ?>" class="nav-tab <?php echo 'export' === $active_tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( '2. Export & Template', 'goodnite' ); ?></a>
			<a href="<?php echo esc_url( add_query_arg( 'tab', 'guide', $base_url ) ); ?>" class="nav-tab <?php echo 'guide' === $active_tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( '3. Handover Guide', 'goodnite' ); ?></a>
		</nav>

		<?php if ( 'import' === $active_tab ) : ?>
			<?php if ( $staged ) : ?>
				<?php
				$summary  = $staged['summary'] ?? array();
				$warnings = $staged['warnings'] ?? array();
				$products = $staged['products'] ?? array();
				$ajax_nonce = wp_create_nonce( 'goodnite_catalog_import_ajax' );
				?>
				<div class="card" style="max-width:1100px;padding:20px 24px;">
					<h2 style="margin-top:0;"><?php esc_html_e( 'Dry-Run Validation Preview', 'goodnite' ); ?></h2>
					<p>
						<strong><?php esc_html_e( 'File:', 'goodnite' ); ?></strong> <?php echo esc_html( (string) $staged['file_name'] ); ?>
						&nbsp;|&nbsp;
						<strong><?php esc_html_e( 'Products Ready:', 'goodnite' ); ?></strong> <?php echo (int) ( $summary['product_count'] ?? 0 ); ?>
						&nbsp;|&nbsp;
						<strong><?php esc_html_e( 'Variations:', 'goodnite' ); ?></strong> <?php echo (int) ( $summary['variation_count'] ?? 0 ); ?>
					</p>

					<?php if ( ! empty( $warnings ) ) : ?>
						<div class="notice notice-warning inline" style="margin:12px 0;padding:10px 14px;">
							<p><strong><?php esc_html_e( 'Validation Notices (Safe to Import):', 'goodnite' ); ?></strong></p>
							<ul style="list-style:disc;margin-left:20px;">
								<?php foreach ( array_slice( $warnings, 0, 20 ) as $warn ) : ?>
									<li><?php echo esc_html( (string) $warn ); ?></li>
								<?php endforeach; ?>
								<?php if ( count( $warnings ) > 20 ) : ?>
									<li><?php echo esc_html( sprintf( __( '…and %d more notices.', 'goodnite' ), count( $warnings ) - 20 ) ); ?></li>
								<?php endif; ?>
							</ul>
						</div>
					<?php endif; ?>

					<table class="widefat striped" style="margin:16px 0;">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Product', 'goodnite' ); ?></th>
								<th><?php esc_html_e( 'Slug / ID', 'goodnite' ); ?></th>
								<th><?php esc_html_e( 'Collection', 'goodnite' ); ?></th>
								<th><?php esc_html_e( 'Target Status', 'goodnite' ); ?></th>
								<th><?php esc_html_e( 'Action', 'goodnite' ); ?></th>
								<th><?php esc_html_e( 'Variations', 'goodnite' ); ?></th>
								<th><?php esc_html_e( 'Heights / Options', 'goodnite' ); ?></th>
								<th><?php esc_html_e( 'Starting Price', 'goodnite' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $products as $idx => $p ) : ?>
								<?php
								$opts       = $p['distinct_options'] ?? array();
								$opt_parts  = array();
								if ( ! empty( $opts['height'] ) ) {
									$opt_parts[] = count( $opts['height'] ) . ' heights';
								}
								if ( count( (array) ( $opts['pillow_top'] ?? array() ) ) > 1 ) {
									$opt_parts[] = 'PT options';
								}
								if ( ! empty( $opts['firmness'] ) ) {
									$opt_parts[] = implode( '/', $opts['firmness'] );
								}
								if ( count( (array) ( $opts['colour'] ?? array() ) ) > 1 ) {
									$opt_parts[] = count( $opts['colour'] ) . ' colours';
								}
								$status_norm = strtolower( (string) ( $p['status_raw'] ?? '' ) );
								$is_coming   = ( false !== strpos( $status_norm, 'coming' ) );
								$target_st   = ( $is_coming && 'draft' === ( $staged['options']['coming_soon_status'] ?? 'draft' ) ) ? 'Draft (Coming Soon)' : 'Published';
								?>
								<tr id="gn-sync-row-<?php echo (int) $idx; ?>">
									<td><strong><?php echo esc_html( (string) $p['name'] ); ?></strong></td>
									<td><code><?php echo esc_html( (string) $p['slug'] ); ?></code></td>
									<td><?php echo esc_html( (string) $p['collection_raw'] ); ?></td>
									<td><?php echo esc_html( $target_st ); ?></td>
									<td>
										<?php if ( 'create' === ( $p['planned_action'] ?? 'create' ) ) : ?>
											<span style="color:#0a6b2b;font-weight:600;"><?php esc_html_e( 'Create New', 'goodnite' ); ?></span>
										<?php elseif ( 'update' === ( $p['planned_action'] ?? '' ) ) : ?>
											<span style="color:#135e96;font-weight:600;"><?php esc_html_e( 'Update Existing', 'goodnite' ); ?></span>
										<?php else : ?>
											<span style="color:#666;"><?php esc_html_e( 'Skip', 'goodnite' ); ?></span>
										<?php endif; ?>
									</td>
									<td><?php echo (int) ( $p['variation_count'] ?? 0 ); ?></td>
									<td><?php echo esc_html( implode( ' · ', $opt_parts ) ?: 'Standard' ); ?></td>
									<td>₹<?php echo esc_html( number_format( (float) ( $p['starting_price'] ?? 0 ) ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>

					<div id="gn-sync-progress" style="display:none;margin:16px 0;">
						<div style="background:#e5e7eb;border-radius:4px;height:14px;overflow:hidden;">
							<div id="gn-sync-bar" style="background:#2271b1;height:100%;width:0%;transition:width 0.25s ease;"></div>
						</div>
						<p id="gn-sync-status" style="font-weight:600;margin-top:8px;"></p>
						<ul id="gn-sync-log" style="max-height:240px;overflow:auto;background:#f9fafb;border:1px solid #dcdcde;padding:10px 14px;list-style:none;margin:8px 0 0;"></ul>
					</div>

					<p style="display:flex;gap:12px;align-items:center;">
						<button type="button" id="gn-run-import-btn" class="button button-primary button-large">
							<?php esc_html_e( 'Run Import Now', 'goodnite' ); ?>
						</button>
						<a href="<?php echo esc_url( $base_url ); ?>" class="button button-secondary">
							<?php esc_html_e( 'Cancel / Upload Different File', 'goodnite' ); ?>
						</a>
					</p>
				</div>

				<script>
				(() => {
					const btn = document.getElementById('gn-run-import-btn');
					if (!btn) return;
					const total = <?php echo (int) count( $products ); ?>;
					const names = <?php echo wp_json_encode( array_column( $products, 'name' ) ); ?>;
					const token = <?php echo wp_json_encode( $token ); ?>;
					const nonce = <?php echo wp_json_encode( $ajax_nonce ); ?>;
					const progressWrap = document.getElementById('gn-sync-progress');
					const bar = document.getElementById('gn-sync-bar');
					const statusEl = document.getElementById('gn-sync-status');
					const logEl = document.getElementById('gn-sync-log');

					async function postStep(step) {
						const body = new URLSearchParams({
							action: 'goodnite_catalog_import_step',
							nonce: nonce,
							token: token,
							step: String(step)
						});
						const res = await fetch(ajaxurl, { method: 'POST', body });
						return res.json();
					}

					btn.addEventListener('click', async () => {
						btn.disabled = true;
						progressWrap.style.display = 'block';
						logEl.innerHTML = '';

						for (let i = 0; i < total; i++) {
							statusEl.textContent = `Importing ${names[i]} (${i + 1} of ${total})… Please keep this tab open.`;
							bar.style.width = `${Math.round((i / (total + 1)) * 100)}%`;

							try {
								const json = await postStep(i);
								const li = document.createElement('li');
								if (json.success && json.data) {
									const d = json.data;
									li.innerHTML = `<strong>✓</strong> ${d.message || names[i]} ` +
										(d.view_url ? ` <a href="${d.view_url}" target="_blank">View</a>` : '') +
										(d.edit_url ? ` · <a href="${d.edit_url}" target="_blank">Edit</a>` : '');
								} else {
									li.innerHTML = `<strong style="color:#b32d2e;">✗</strong> ${names[i]}: ${(json.data && json.data.message) || 'Import error'}`;
								}
								logEl.appendChild(li);
							} catch (err) {
								const li = document.createElement('li');
								li.innerHTML = `<strong style="color:#b32d2e;">✗</strong> ${names[i]}: Network or server error.`;
								logEl.appendChild(li);
							}
						}

						statusEl.textContent = 'Linking recommended products…';
						const fin = await postStep('finalize');
						bar.style.width = '100%';
						statusEl.textContent = (fin.success && fin.data && fin.data.message) ? fin.data.message : 'Import complete!';
					});
				})();
				</script>
			<?php else : ?>
				<div class="card" style="max-width:760px;padding:20px 24px;">
					<h2 style="margin-top:0;"><?php esc_html_e( 'Upload Client Product Spreadsheet (.xlsx or .csv)', 'goodnite' ); ?></h2>
					<p><?php esc_html_e( 'Upload your filled "Product Data" Excel workbook (.xlsx) or CSV file. You will see a full preview before anything changes in WooCommerce.', 'goodnite' ); ?></p>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
						<input type="hidden" name="action" value="goodnite_catalog_stage">
						<?php wp_nonce_field( 'goodnite_catalog_stage', 'goodnite_stage_nonce' ); ?>

						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="gn-catalog-file"><?php esc_html_e( 'Spreadsheet File', 'goodnite' ); ?></label></th>
								<td>
									<input type="file" id="gn-catalog-file" name="catalog_file" accept=".xlsx,.csv" required>
									<p class="description"><?php esc_html_e( 'Supports Microsoft Excel (.xlsx) and UTF-8 CSV (.csv) in the Product Data column format.', 'goodnite' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Import Behavior', 'goodnite' ); ?></th>
								<td>
									<label style="display:block;margin-bottom:8px;">
										<input type="checkbox" name="update_existing" value="1" checked>
										<?php esc_html_e( 'Update existing mattresses matched by Product ID / slug', 'goodnite' ); ?>
									</label>
									<label style="display:block;margin-bottom:8px;">
										<input type="checkbox" name="preserve_media" value="1" checked>
										<?php esc_html_e( 'Preserve existing product photos, icons, and technology videos when sheet has no images', 'goodnite' ); ?>
									</label>
									<label style="display:block;">
										<input type="checkbox" name="prune_variations" value="1" checked>
										<?php esc_html_e( 'Remove old variations no longer listed in the uploaded sheet', 'goodnite' ); ?>
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="gn-coming-soon"><?php esc_html_e( '"Coming Soon" Products', 'goodnite' ); ?></label></th>
								<td>
									<select id="gn-coming-soon" name="coming_soon_status">
										<option value="draft" selected><?php esc_html_e( 'Save as Draft (hidden from storefront until ready)', 'goodnite' ); ?></option>
										<option value="publish"><?php esc_html_e( 'Publish immediately alongside catalogue products', 'goodnite' ); ?></option>
									</select>
								</td>
							</tr>
						</table>

						<p class="submit">
							<button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Preview & Validate File', 'goodnite' ); ?></button>
						</p>
					</form>
				</div>
			<?php endif; ?>

		<?php elseif ( 'export' === $active_tab ) : ?>
			<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(360px,1fr));gap:20px;max-width:1050px;">
				<div class="card" style="padding:20px 24px;margin:0;">
					<h2 style="margin-top:0;"><?php esc_html_e( 'Export Live WooCommerce Catalog', 'goodnite' ); ?></h2>
					<p><?php esc_html_e( 'Download all mattresses, variations, prices, dimensions, construction layers, technology cards, and FAQs back into the clean 79-column Product Data format.', 'goodnite' ); ?></p>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="goodnite_catalog_export">
						<?php wp_nonce_field( 'goodnite_catalog_export', 'goodnite_export_nonce' ); ?>

						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="gn-exp-col"><?php esc_html_e( 'Collection', 'goodnite' ); ?></label></th>
								<td>
									<select id="gn-exp-col" name="export_collection">
										<option value="all"><?php esc_html_e( 'All Collections', 'goodnite' ); ?></option>
										<?php if ( ! is_wp_error( $cats ) && is_array( $cats ) ) : ?>
											<?php foreach ( $cats as $cat ) : ?>
												<?php if ( 'uncategorized' === $cat->slug ) : continue; endif; ?>
												<option value="<?php echo esc_attr( $cat->slug ); ?>"><?php echo esc_html( $cat->name ); ?></option>
											<?php endforeach; ?>
										<?php endif; ?>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="gn-exp-status"><?php esc_html_e( 'Status', 'goodnite' ); ?></label></th>
								<td>
									<select id="gn-exp-status" name="export_status">
										<option value="any"><?php esc_html_e( 'All (Published + Drafts / Coming Soon)', 'goodnite' ); ?></option>
										<option value="publish"><?php esc_html_e( 'Published Only', 'goodnite' ); ?></option>
										<option value="draft"><?php esc_html_e( 'Drafts / Coming Soon Only', 'goodnite' ); ?></option>
									</select>
								</td>
							</tr>
						</table>

						<p style="display:flex;gap:10px;flex-wrap:wrap;">
							<button type="submit" name="export_format" value="xlsx" class="button button-primary button-large"><?php esc_html_e( 'Download Excel (.xlsx)', 'goodnite' ); ?></button>
							<button type="submit" name="export_format" value="csv" class="button button-secondary button-large"><?php esc_html_e( 'Download CSV (.csv)', 'goodnite' ); ?></button>
						</p>
					</form>
				</div>

				<div class="card" style="padding:20px 24px;margin:0;">
					<h2 style="margin-top:0;"><?php esc_html_e( 'Download Starter Template', 'goodnite' ); ?></h2>
					<p><?php esc_html_e( 'Starting a new mattress range? Download the official template pre-loaded with example rows and a plain-English Field Guide tab.', 'goodnite' ); ?></p>
					<p style="display:flex;gap:10px;flex-wrap:wrap;margin-top:20px;">
						<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=goodnite_catalog_template&format=xlsx' ), 'goodnite_catalog_template', 'nonce' ) ); ?>" class="button button-primary button-large"><?php esc_html_e( 'Starter Template (.xlsx)', 'goodnite' ); ?></a>
						<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=goodnite_catalog_template&format=csv' ), 'goodnite_catalog_template', 'nonce' ) ); ?>" class="button button-secondary button-large"><?php esc_html_e( 'Starter Template (.csv)', 'goodnite' ); ?></a>
					</p>
				</div>
			</div>

		<?php else : ?>
			<div class="card" style="max-width:900px;padding:20px 26px;">
				<h2 style="margin-top:0;"><?php esc_html_e( 'Client Handover SOP — Updating & Adding Products', 'goodnite' ); ?></h2>
				<ol style="line-height:1.7;">
					<li><strong><?php esc_html_e( 'Always start from a fresh Export:', 'goodnite' ); ?></strong> <?php esc_html_e( 'Go to "2. Export & Template" and download the live Excel (.xlsx) sheet before making bulk price or specification edits.', 'goodnite' ); ?></li>
					<li><strong><?php esc_html_e( 'Never change Product ID once live:', 'goodnite' ); ?></strong> <?php esc_html_e( 'Keep the Product ID column (e.g. kayler, dream-maker) unchanged when updating an existing mattress so existing product URLs, photos, and videos stay linked.', 'goodnite' ); ?></li>
					<li><strong><?php esc_html_e( 'One row = one purchasable size combination:', 'goodnite' ); ?></strong> <?php esc_html_e( 'Each row specifies Bed Type, Length (in), Width (in), Height (in), Height, Pillow Top, optional Firmness Option / Colour, and Price (INR). Product-level details (Comfort Feel, Feature Pills, Layers 1–10, Tech Cards 1–6, FAQs) are read automatically from the product’s rows.', 'goodnite' ); ?></li>
					<li><strong><?php esc_html_e( 'Preview before importing:', 'goodnite' ); ?></strong> <?php esc_html_e( 'Upload the edited .xlsx or .csv file in "1. Import Spreadsheet" and click "Preview & Validate File". Check the variation counts and notices, then click "Run Import Now".', 'goodnite' ); ?></li>
					<li><strong><?php esc_html_e( 'Images & Videos stay safe:', 'goodnite' ); ?></strong> <?php esc_html_e( 'Upload gallery photos, construction diagrams, and MP4 technology videos directly on each Product edit screen in WordPress. Re-importing price sheets keeps those media files untouched.', 'goodnite' ); ?></li>
				</ol>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
