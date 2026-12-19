<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------- Reports ---------- */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'bmw-marathon_page_bmw-reports' === $hook ) wp_enqueue_script( 'bmw-chart', BMW_URI . '/assets/vendor/chart.umd.js', [], '4.6.3', true );
} );

function bmw_page_reports() {
	if ( ! current_user_can( 'bmw_view_reports' ) ) wp_die( 'Not allowed.', 403 );
	global $wpdb; $t = $wpdb->prefix . 'bmw_participants';
	$grp = function ( $col ) use ( $wpdb, $t ) { $o = []; foreach ( $wpdb->get_results( "SELECT COALESCE(NULLIF($col,''),'Not set') k, COUNT(*) c FROM $t GROUP BY k ORDER BY c DESC" ) as $r ) $o[ $r->k ] = (int) $r->c; return $o; };
	$bands = [ 'Under 18' => 'age < 18', '18-25' => 'age BETWEEN 18 AND 25', '26-35' => 'age BETWEEN 26 AND 35', '36-45' => 'age BETWEEN 36 AND 45', '46-60' => 'age BETWEEN 46 AND 60', 'Over 60' => 'age > 60' ];
	$age = []; foreach ( $bands as $l => $cond ) $age[ $l ] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE $cond" );
	$days = []; foreach ( $wpdb->get_results( "SELECT DATE(created_at) d, COUNT(*) c FROM $t WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY d ORDER BY d" ) as $r ) $days[ $r->d ] = (int) $r->c;
	$rev = (float) $wpdb->get_var( "SELECT COALESCE(SUM(registration_fee),0) FROM $t WHERE payment_status = 'paid'" );
	$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t" );
	$sets = [ 'cat' => [ 'Race category', $grp( 'race_category' ), 'bar' ], 'gen' => [ 'Gender', $grp( 'gender' ), 'doughnut' ], 'age' => [ 'Age groups', $age, 'bar' ],
		'sta' => [ 'Registration status', $grp( 'registration_status' ), 'doughnut' ], 'pay' => [ 'Payment status', $grp( 'payment_status' ), 'doughnut' ], 'day' => [ 'Registrations, last 30 days', $days, 'line' ] ];
	echo '<div class="wrap">';
	bmw_admin_header( 'Reports', 'Registration, participation and payment insights for the event.' );
	echo '<div class="row g-4 mb-4"><div class="col-sm-6"><div class="bmw-admin-stat"><span class="bmw-admin-stat-label">Total participants</span><strong class="bmw-admin-stat-value">' . esc_html( $total ) . '</strong><p class="bmw-admin-stat-foot">All recorded registrations</p></div></div>';
	echo '<div class="col-sm-6"><div class="bmw-admin-stat"><span class="bmw-admin-stat-label">Fees collected</span><strong class="bmw-admin-stat-value">₹' . esc_html( number_format_i18n( $rev, 2 ) ) . '</strong><p class="bmw-admin-stat-foot">Payments marked as paid</p></div></div></div>';
	echo '<div class="bmw-admin-report-grid">';
	foreach ( $sets as $k => $s ) echo '<div class="bmw-admin-report-card"><h3>' . esc_html( $s[0] ) . '</h3><canvas id="c-' . $k . '" height="200"></canvas></div>';
	echo '</div><script>window.addEventListener("load",function(){if(!window.Chart)return;var P=["#182EAB","#E31E24","#62C52B","#101828","#f5a623","#7b61ff","#14b8a6"],S=' . wp_json_encode( $sets ) . ';';
	echo 'Object.keys(S).forEach(function(k){var s=S[k],l=Object.keys(s[1]),v=l.map(function(x){return s[1][x];}),t=s[2];new Chart(document.getElementById("c-"+k),{type:t,data:{labels:l,datasets:[{label:s[0],data:v,backgroundColor:t==="line"?"#182EAB":P,borderColor:"#182EAB",tension:.3}]},options:{plugins:{legend:{display:t==="doughnut"}},scales:t==="doughnut"?{}:{y:{beginAtZero:true,ticks:{precision:0}}}}});});});</script></div>';
}

/* ---------- Minimal XLSX writer (ZipArchive, inline strings; no formulas, so no formula injection) ---------- */
function bmw_xlsx_col( $i ) { $s = ''; for ( $i++; $i > 0; $i = intdiv( $i - 1, 26 ) ) $s = chr( 65 + ( $i - 1 ) % 26 ) . $s; return $s; }

function bmw_xlsx_file( array $cols, array $rows, $title = 'Sheet1' ) {
	$e = fn( $v ) => htmlspecialchars( (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $v ), ENT_XML1 | ENT_QUOTES, 'UTF-8' );
	$sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
	foreach ( array_merge( [ $cols ], $rows ) as $ri => $row ) {
		$sheet .= '<row r="' . ( $ri + 1 ) . '">';
		foreach ( array_values( $row ) as $ci => $v ) $sheet .= '<c r="' . bmw_xlsx_col( $ci ) . ( $ri + 1 ) . '" t="inlineStr"><is><t xml:space="preserve">' . $e( $v ) . '</t></is></c>';
		$sheet .= '</row>';
	}
	$sheet .= '</sheetData></worksheet>';
	$tmp = wp_tempnam( 'bmw.xlsx' ); $z = new ZipArchive();
	if ( true !== $z->open( $tmp, ZipArchive::OVERWRITE ) ) return false;
	$z->addFromString( '[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>' );
	$z->addFromString( '_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>' );
	$z->addFromString( 'xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . $e( substr( $title, 0, 31 ) ) . '" sheetId="1" r:id="rId1"/></sheets></workbook>' );
	$z->addFromString( 'xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>' );
	$z->addFromString( 'xl/worksheets/sheet1.xml', $sheet );
	$z->close();
	return $tmp;
}

/* ---------- Exports: csv | xlsx | print (print-to-PDF) ---------- */
add_action( 'admin_post_bmw_export', function () {
	global $wpdb;
	check_admin_referer( 'bmw_export' );
	if ( ! current_user_can( 'bmw_export_data' ) ) wp_die( 'Not allowed.', 403 );
	[ $where, $args ] = bmw_query_args( $_GET );
	$sql = "SELECT * FROM {$wpdb->prefix}bmw_participants WHERE $where ORDER BY id";
	$rows = $wpdb->get_results( $args ? $wpdb->prepare( $sql, $args ) : $sql, ARRAY_A );
	$bibs = 'bibs' === ( $_GET['type'] ?? '' ); $fmt = sanitize_key( $_GET['format'] ?? 'csv' ); $name = 'bmw-' . ( $bibs ? 'bibs' : 'participants' ) . '-' . gmdate( 'Ymd' );
	$cols = $bibs ? [ 'bib_number','registration_id','full_name','bib_name','race_category' ]
		: [ 'registration_id','bib_number','full_name','bib_name','date_of_birth','age','gender','blood_group','mobile_number','email','race_category','t_shirt_size',
			'running_club','registration_status','payment_status','registration_fee','created_at' ]; // Government ID and medical data are never exported.
	$data = array_map( fn( $r ) => array_map( fn( $c ) => (string) $r[ $c ], $cols ), $rows );
	bmw_audit( 'export', 'participant', 0, "$fmt:" . ( $bibs ? 'bibs' : 'participants' ) . ':' . count( $rows ) );
	if ( 'xlsx' === $fmt ) {
		if ( ! class_exists( 'ZipArchive' ) ) wp_die( 'Excel export needs the PHP zip extension. Use CSV instead.' );
		$f = bmw_xlsx_file( $cols, $data, $bibs ? 'BIB list' : 'Participants' ); if ( ! $f ) wp_die( 'Could not build the file.' );
		header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' ); header( 'Content-Disposition: attachment; filename="' . $name . '.xlsx"' );
		header( 'Content-Length: ' . filesize( $f ) ); readfile( $f ); wp_delete_file( $f ); exit;
	}
	if ( 'print' === $fmt ) {
		nocache_headers(); header( 'X-Robots-Tag: noindex' );
		echo '<!doctype html><html><head><meta charset="utf-8"><title>' . esc_html( $name ) . '</title><style>@page{size:A4 landscape;margin:10mm}body{font:12px/1.4 "Noto Sans Bengali","Segoe UI",Arial,sans-serif}table{border-collapse:collapse;width:100%}th,td{border:1px solid #bbb;padding:4px 6px;text-align:left}th{background:#eef1f8}@media print{.t{display:none}}</style></head><body>';
		echo '<p class="t"><button onclick="window.print()">Print / Save as PDF</button></p><h2>' . esc_html( bmw_get( 'event_name' ) . ' - ' . ( $bibs ? 'BIB list' : 'Participants' ) ) . '</h2><table><thead><tr>';
		foreach ( $cols as $c ) echo '<th>' . esc_html( ucwords( str_replace( '_', ' ', $c ) ) ) . '</th>'; echo '</tr></thead><tbody>';
		foreach ( $data as $r ) { echo '<tr>'; foreach ( $r as $v ) echo '<td>' . esc_html( $v ) . '</td>'; echo '</tr>'; }
		echo '</tbody></table></body></html>'; exit;
	}
	header( 'Content-Type: text/csv; charset=utf-8' ); header( 'Content-Disposition: attachment; filename="' . $name . '.csv"' );
	$o = fopen( 'php://output', 'w' ); fwrite( $o, "\xEF\xBB\xBF" ); fputcsv( $o, $cols );
	foreach ( $data as $r ) fputcsv( $o, array_map( 'bmw_csv_cell', $r ) );
	exit;
} );

/* ---------- Backup and export ---------- */
add_action( 'admin_post_bmw_backup', function () {
	global $wpdb;
	check_admin_referer( 'bmw_backup' );
	if ( ! current_user_can( 'bmw_manage_all' ) ) wp_die( 'Not allowed.', 403 );
	$what = sanitize_key( $_GET['what'] ?? 'json' ); $p = $wpdb->prefix . 'bmw_';
	if ( 'docs' === $what ) {
		if ( ! class_exists( 'ZipArchive' ) ) wp_die( 'The PHP zip extension is required.' );
		$tmp = wp_tempnam( 'bmw-docs.zip' ); $z = new ZipArchive(); $z->open( $tmp, ZipArchive::OVERWRITE ); $n = 0;
		foreach ( $wpdb->get_results( "SELECT * FROM {$p}documents ORDER BY id" ) as $d ) if ( $path = bmw_doc_path( $d ) ) { $z->addFile( $path, $d->participant_id . '/' . $d->id . '-' . $d->document_type . '-' . $d->original_filename ); $n++; }
		$z->close(); bmw_audit( 'backup_documents', 'backup', 0, "$n files" );
		header( 'Content-Type: application/zip' ); header( 'Content-Disposition: attachment; filename="bmw-documents-' . gmdate( 'Ymd' ) . '.zip"' ); header( 'Content-Length: ' . filesize( $tmp ) );
		readfile( $tmp ); wp_delete_file( $tmp ); exit;
	}
	$dump = [ 'exported_at' => gmdate( 'c' ), 'theme_version' => BMW_VERSION, 'db_version' => BMW_DB_VERSION, 'tables' => [], 'options' => [] ];
	foreach ( [ 'participants','documents','payments','receipts','routes','categories','events','counters' ] as $tb ) $dump['tables'][ $tb ] = $wpdb->get_results( "SELECT * FROM {$p}$tb", ARRAY_A );
	foreach ( [ 'bmw_event','bmw_gallery','bmw_route_geometry','bmw_email','bmw_theme' ] as $o ) $dump['options'][ $o ] = get_option( $o );
	bmw_audit( 'backup_data', 'backup', 0, count( $dump['tables']['participants'] ) . ' participants' );
	header( 'Content-Type: application/json; charset=utf-8' ); header( 'Content-Disposition: attachment; filename="bmw-backup-' . gmdate( 'Ymd-His' ) . '.json"' );
	echo wp_json_encode( $dump, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ); exit;
} );

function bmw_page_backup() {
	if ( ! current_user_can( 'bmw_manage_all' ) ) wp_die( 'Not allowed.', 403 );
	$u = fn( $w ) => esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bmw_backup&what=' . $w ), 'bmw_backup' ) );
	echo '<div class="wrap">';
	bmw_admin_header( 'Backup and export', 'Keep secure copies of event data and uploaded documents.' );
	echo '<p class="text-muted">The participant data lives in its own database tables and private folder, so it stays when the theme is switched. Keep regular backups anyway.</p>';
	bmw_admin_card_start( 'Data backup', 'Includes government ID numbers and medical notes. Store it securely.' );
	echo '<a class="btn btn-primary" href="' . $u( 'json' ) . '">Download data backup (JSON)</a>';
	bmw_admin_card_end();
	bmw_admin_card_start( 'Document archive', 'Download all uploaded documents as a ZIP file. Can be large.' );
	echo '<a class="btn btn-outline-secondary" href="' . $u( 'docs' ) . '">Download documents (ZIP)</a>';
	bmw_admin_card_end();
	echo '<p class="form-text">Restoring is done by your host or developer from these files. Participant and BIB list exports are on the Participants and BIB pages.</p></div>';
}
