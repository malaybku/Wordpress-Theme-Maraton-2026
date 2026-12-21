<?php
/* Template Name: Participants */
if ( ! is_user_logged_in() ) { wp_safe_redirect( bmw_login_page_url() ); exit; }
get_header();
?>
<section class="section participant-dashboard-section">
<?php bmw_participant_dashboard_titlebar(); ?>
<div class="wrap participant-dashboard">
<?php bmw_participant_dashboard(); ?>
</div></section>
<?php get_footer();
