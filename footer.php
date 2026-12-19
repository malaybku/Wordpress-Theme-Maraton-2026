</main>
<footer class="site-footer">
	<div class="wrap foot-grid">
		<div><?php bmw_logo_img( 'brand-logo' ); ?><h3><?php echo esc_html( bmw_get( 'event_name' ) ); ?></h3><p><?php echo esc_html( bmw_get( 'organizer' ) ); ?></p>
			<?php if ( bmw_get( 'footer_text' ) ) echo '<p>' . esc_html( bmw_get( 'footer_text' ) ) . '</p>'; ?></div>
		<div><h3>Contact</h3><p><?php echo esc_html( bmw_get( 'contact_address' ) ); ?></p>
			<?php if ( bmw_get( 'contact_phone' ) ) echo '<p>' . esc_html( bmw_get( 'contact_phone' ) ) . '</p>'; ?>
			<?php if ( bmw_get( 'contact_email' ) ) echo '<p><a href="mailto:' . esc_attr( bmw_get( 'contact_email' ) ) . '">' . esc_html( bmw_get( 'contact_email' ) ) . '</a></p>'; ?></div>
		<div><h3>Links</h3><ul>
			<li><a href="<?php echo esc_url( bmw_anchor( 'route' ) ); ?>">Marathon route</a></li>
			<li><a href="<?php echo esc_url( bmw_anchor( 'registration' ) ); ?>">Registration</a></li>
			<li><a href="<?php echo esc_url( bmw_anchor( 'verify' ) ); ?>">Verify registration</a></li>
			<li><a href="<?php echo esc_url( bmw_page_url( 'privacy-policy' ) ); ?>">Privacy policy</a></li></ul>
			<p class="social"><?php foreach ( [ 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube' ] as $k => $l ) if ( bmw_get( $k ) ) echo '<a rel="noopener" target="_blank" href="' . esc_url( bmw_get( $k ) ) . '">' . esc_html( $l ) . '</a> '; ?></p></div>
	</div>
	<p class="copy">&copy; <?php echo esc_html( gmdate( 'Y' ) . ' ' . bmw_get( 'organizer' ) ); ?></p>
</footer>
<?php wp_footer(); ?></body></html>
