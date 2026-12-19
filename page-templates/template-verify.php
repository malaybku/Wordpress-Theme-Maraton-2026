<?php /* Template Name: Verify Registration */ get_header();
$code = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
$r = $code ? bmw_verify_lookup( $code ) : null;
?>
<section class="section"><div class="wrap narrow"><h1><?php the_title(); ?></h1>
<form method="get" class="verify"><label for="code">Verification code from your receipt</label><br>
<input id="code" name="code" value="<?php echo esc_attr( $code ); ?>" required style="padding:10px;min-width:280px"> <button class="btn btn-red" type="submit">Verify</button></form>
<?php if ( false === $r ) : ?><p class="note">Too many attempts. Please try again in a few minutes.</p>
<?php elseif ( $code && ! $r ) : ?><p class="note">No registration matches this code.</p>
<?php elseif ( $r ) : ?>
<div class="card" style="margin-top:20px"><h3>Valid registration</h3>
<p><strong><?php echo esc_html( $r->full_name ); ?></strong></p>
<p>Registration ID: <?php echo esc_html( $r->registration_id ); ?><br>BIB: <?php echo esc_html( $r->bib_number ); ?><br>Category: <?php echo esc_html( $r->race_category ); ?><br>Status: <?php echo esc_html( ucfirst( $r->registration_status ) ); ?><br>Receipt: <?php echo esc_html( $r->receipt_number ); ?></p></div>
<?php endif; ?>
</div></section>
<?php get_footer();
