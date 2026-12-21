<?php /* Template Name: Participant Login / Register */ get_header();
$auth_message = bmw_auth_message( sanitize_key( wp_unslash( $_GET['bmw_auth'] ?? '' ) ) );
$portal_url = admin_url( 'admin.php?page=' . BMW_PAGE );
?>
<section class="section"><div class="wrap participant-auth">
<h1>Participants Login / Register</h1>
<?php if ( $auth_message ) : ?><p class="note"><?php echo esc_html( $auth_message ); ?></p><?php endif; ?>
<?php if ( is_user_logged_in() ) : ?>
<p>You are logged in.</p>
<p><a class="btn btn-red" href="<?php echo esc_url( $portal_url ); ?>">Open participant form</a> <a class="btn btn-ghost-dark" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Log out</a></p>
<?php else : ?>
<div class="grid-2">
<div class="card"><h2>Login</h2>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="verify-form">
<input type="hidden" name="action" value="bmw_participant_login"><?php wp_nonce_field( 'bmw_participant_login' ); ?>
<label for="login_mobile">Mobile number</label>
<input id="login_mobile" name="mobile_number" type="tel" inputmode="numeric" autocomplete="username" required>
<label for="login_password">Password</label>
<input id="login_password" name="password" type="password" autocomplete="current-password" required>
<button class="btn btn-red" type="submit">Login</button>
</form></div>
<div class="card"><h2>Register</h2>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="verify-form">
<input type="hidden" name="action" value="bmw_participant_register"><?php wp_nonce_field( 'bmw_participant_register' ); ?>
<label for="register_mobile">Mobile number</label>
<input id="register_mobile" name="mobile_number" type="tel" inputmode="numeric" autocomplete="username" required>
<label for="register_password">Password</label>
<input id="register_password" name="password" type="password" autocomplete="new-password" minlength="8" required>
<label for="register_password_confirm">Confirm password</label>
<input id="register_password_confirm" name="password_confirm" type="password" autocomplete="new-password" minlength="8" required>
<button class="btn btn-red" type="submit">Create account</button>
</form></div>
</div>
<?php endif; ?>
</div></section>
<?php get_footer();
