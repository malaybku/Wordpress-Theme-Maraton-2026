<?php
/** Standalone A4 receipt. Vars: $p (participant array), $receipt, $pay. Never prints Government ID or medical data. */
if ( ! defined( 'ABSPATH' ) ) exit;
$date = bmw_get( 'event_date' ) ? date_i18n( 'j F Y', strtotime( bmw_get( 'event_date' ) ) ) : 'To be announced';
$fee  = null !== $p['registration_fee'] ? '₹ ' . number_format_i18n( (float) $p['registration_fee'], 2 ) : '—';
$rows = [ 'Registration ID' => $p['registration_id'], 'BIB number' => $p['bib_number'], 'Participant' => $p['full_name'],
	'Date of birth' => $p['date_of_birth'] ? date_i18n( 'j F Y', strtotime( $p['date_of_birth'] ) ) : '—', 'Age' => $p['age'], 'Gender' => $p['gender'], 'Blood group' => $p['blood_group'],
	'Race category' => $p['race_category'], 'T-shirt size' => $p['t_shirt_size'], 'Mobile' => $p['mobile_number'], 'Email' => $p['email'], 'Emergency contact phone' => $p['emergency_phone'],
	'Registration date' => date_i18n( 'j F Y', strtotime( $p['created_at'] ) ), 'Event date' => $date, 'Event location' => bmw_get( 'start_point' ),
	'Registration fee' => $fee, 'Payment status' => ucfirst( $p['payment_status'] ), 'Payment method' => $pay->method ?? '—', 'Transaction ID' => $pay->transaction_id ?? '—',
	'Registration status' => ucfirst( $p['registration_status'] ) ];
if ( ! empty( $p['guardian_name'] ) ) $rows['Guardian'] = trim( $p['guardian_name'] . ( $p['guardian_relationship'] ? ' (' . $p['guardian_relationship'] . ')' : '' ) );
if ( ! empty( $p['guardian_mobile'] ) ) $rows['Guardian mobile'] = $p['guardian_mobile'];
$vurl = bmw_verify_url( $receipt->verify_token );
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Registration application <?php echo esc_html( $receipt->receipt_number ); ?></title>
<style>
@page{size:A4;margin:12mm}
body{margin:0;background:#eef0f5;font:14px/1.5 "Noto Sans Bengali","Segoe UI",Arial,sans-serif;color:#101828}
.tools{max-width:210mm;margin:12px auto;display:flex;gap:8px}
.tools button,.tools a{padding:8px 16px;border:0;border-radius:6px;background:#E31E24;color:#fff;font:600 14px inherit;text-decoration:none;cursor:pointer}
.tools a{background:#182EAB}
.sheet{width:210mm;min-height:297mm;margin:0 auto 20px;background:#fff;padding:14mm;box-sizing:border-box;border-top:8px solid #182EAB}
.head{display:flex;align-items:center;gap:16px;border-bottom:3px solid #62C52B;padding-bottom:12px}
.head img{width:72px;height:72px;object-fit:contain}.head h1{margin:0;font-size:26px;color:#182EAB}.head p{margin:0;font-weight:600}
.participant-photo{display:flex;align-items:center;gap:16px;margin:16px 0;padding:12px;background:#f5f7fb;border-radius:8px}.participant-photo img,.photo-placeholder{width:96px;height:120px;object-fit:cover;border-radius:6px}.photo-placeholder{display:grid;place-items:center;padding:6px;background:#e2e8f0;color:#64748b;font-size:11px;text-align:center}.participant-photo strong{color:#182EAB}
.meta{display:flex;justify-content:space-between;margin:14px 0}.meta b{color:#E31E24}
table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:7px 10px;border-bottom:1px solid #e3e6ee}th{width:38%;background:#f5f7fb;font-weight:600}
.qr{display:flex;gap:16px;align-items:center;margin-top:18px}.qr svg{width:110px;height:110px}.qr small{display:block;color:#555;word-break:break-all}
.sign{display:flex;justify-content:space-between;margin-top:60px}.sign div{width:42%;border-top:1px solid #101828;padding-top:4px;text-align:center}
.foot{margin-top:24px;font-size:12px;color:#555;text-align:center}
@media print{body{background:#fff}.tools{display:none}.sheet{margin:0;width:auto;min-height:0;padding:0;border-top:0}}
</style></head><body>
<div class="tools"><button onclick="window.print()">Print / Save as PDF</button>
<?php if ( ! empty( $can_manage ) ) : ?><a href="<?php echo esc_url( bmw_receipt_url( $p['id'], 'regen' ) ); ?>">Regenerate</a><?php endif; ?>
<a href="<?php echo esc_url( $back_url ); ?>"><?php echo ! empty( $is_owner ) ? 'Back to dashboard' : 'Back to participant'; ?></a></div>
<div class="sheet">
	<div class="head"><img src="<?php echo esc_url( bmw_logo_url() ); ?>" alt=""><div><h1><?php echo esc_html( bmw_get( 'event_name' ) ); ?></h1><p><?php echo esc_html( bmw_get( 'organizer' ) ); ?></p></div></div>
	<div class="meta"><div>Registration application / Receipt<br><b><?php echo esc_html( $receipt->receipt_number ); ?></b></div><div style="text-align:right">Issued<br><b><?php echo esc_html( date_i18n( 'j F Y', strtotime( $receipt->generated_at ) ) ); ?></b></div></div>
	<div class="participant-photo"><?php if ( ! empty( $photo_url ) ) : ?><img src="<?php echo esc_url( $photo_url ); ?>" alt="Participant photo"><?php else : ?><div class="photo-placeholder">Photo not uploaded</div><?php endif; ?><div><strong>Participant photo</strong><br><span><?php echo esc_html( $p['full_name'] ); ?></span></div></div>
	<table><?php foreach ( $rows as $l => $v ) echo '<tr><th>' . esc_html( $l ) . '</th><td>' . esc_html( (string) ( $v ?? '—' ) ?: '—' ) . '</td></tr>'; ?></table>
	<div class="qr"><div id="qr" aria-label="Verification QR code"></div><div><strong>Verify this registration</strong><small>Scan the QR code or open:<br><?php echo esc_html( $vurl ); ?></small></div></div>
	<div class="sign"><div>Participant</div><div>Organizer signature</div></div>
	<p class="foot">Keep this registration application safe and carry it on event day.</p>
</div>
<script src="<?php echo esc_url( BMW_URI . '/assets/vendor/qrcode.js' ); ?>"></script>
<script>var q=qrcode(0,'M');q.addData(<?php echo wp_json_encode( $vurl ); ?>);q.make();document.getElementById('qr').innerHTML=q.createSvgTag({cellSize:4,margin:0,scalable:true});</script>
</body></html>
