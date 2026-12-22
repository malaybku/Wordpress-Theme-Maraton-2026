<?php /* Template Name: Participant Login / Register */ nocache_headers(); get_header();
$auth_message = bmw_auth_message( sanitize_key( wp_unslash( $_GET['bmw_auth'] ?? '' ) ) );
$can_portal = current_user_can( 'bmw_participant_portal' );
?>
<section class="section participant-auth-section">
<div class="participant-auth-bar"><div class="wrap participant-auth participant-auth-bar-inner">
	<div><span class="participant-auth-eyebrow">BMW Marathon · Participant access</span><h1>Participants Login / Register</h1><p>Access your registration form securely with your mobile number and password.</p></div>
	<a class="btn btn-ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>">Back to home</a>
</div></div>
<div class="wrap participant-auth">
<?php if ( $auth_message ) : ?><p class="note"><?php echo esc_html( $auth_message ); ?></p><?php endif; ?>
<?php if ( is_user_logged_in() && $can_portal ) : ?>
<div class="card participant-auth-card participant-account-card"><span class="participant-auth-eyebrow dark">Your account</span><h2>Ready for your form?</h2><p>Your participant dashboard is available on the frontend.</p><p><a class="btn btn-red" href="<?php echo esc_url( bmw_participants_page_url() ); ?>">Open Participants dashboard</a> <a class="btn btn-ghost-dark" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Log out</a></p></div>
<?php elseif ( is_user_logged_in() ) : ?>
<div class="card participant-auth-card"><h2>Participant access required</h2><p class="note">This WordPress account does not have participant access. Log out and register with a mobile number to continue.</p><a class="btn btn-ghost-dark" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Log out</a></div>
<?php else : ?>
<div class="grid-2 participant-auth-grid">
<div class="card participant-auth-card"><span class="participant-auth-eyebrow dark">Existing participant</span><h2>Login</h2><p>Enter your registered mobile number and password.</p>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="verify-form">
<input type="hidden" name="action" value="bmw_participant_login"><?php wp_nonce_field( 'bmw_participant_login' ); ?>
<label for="login_mobile">Mobile number</label>
<input id="login_mobile" name="mobile_number" type="tel" inputmode="numeric" autocomplete="username" placeholder="e.g. 9876543210" required>
<label for="login_password">Password</label>
<input id="login_password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
<button class="btn btn-red participant-auth-submit" type="submit">Login to my form</button>
</form></div>
<div class="card participant-auth-card"><span class="participant-auth-eyebrow dark">New participant</span><h2>Register</h2><p>Create your account, then complete your registration form.</p>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="verify-form">
<input type="hidden" name="action" value="bmw_participant_register"><?php wp_nonce_field( 'bmw_participant_register' ); ?>
<label for="register_mobile">Mobile number</label>
<input id="register_mobile" name="mobile_number" type="tel" inputmode="numeric" autocomplete="username" placeholder="e.g. 9876543210" required>
<label for="register_password">Password</label>
<input id="register_password" name="password" type="password" autocomplete="new-password" minlength="8" placeholder="At least 8 characters" required>
<label for="register_password_confirm">Confirm password</label>
<input id="register_password_confirm" name="password_confirm" type="password" autocomplete="new-password" minlength="8" placeholder="Repeat your password" required>
<button class="btn btn-red participant-auth-submit" type="submit">Create account and continue</button>
</form></div>
</div>
<?php endif; ?>
</div></section>
<?php get_footer();
