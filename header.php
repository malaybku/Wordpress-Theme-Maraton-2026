<!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo( 'charset' ); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to content</a>
<div class="page-loader" id="pageLoader" aria-hidden="true">
	<div class="page-loader-text"><span class="page-loader-event"><?php echo esc_html( bmw_get( 'event_name' ) ); ?></span><span class="page-loader-organizer"><?php echo esc_html( bmw_get( 'organizer' ) ); ?></span></div>
</div>
<header class="site-header<?php echo is_page_template( 'page-templates/template-login.php' ) || is_page_template( 'page-templates/template-participants.php' ) ? ' participant-header' : ''; ?>" id="siteHeader">
	<div class="wrap bar">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bmw_logo_img( 'brand-logo' ); ?><span><?php echo esc_html( bmw_get( 'event_name' ) ); ?></span></a>
		<button class="nav-toggle" aria-expanded="false" aria-controls="primaryNav">Menu</button>
		<nav id="primaryNav" class="nav" aria-label="Primary">
			<?php bmw_onepage_nav(); ?>
			<?php if ( bmw_get( 'reg_open' ) ) : ?><a class="btn btn-red" href="<?php echo esc_url( bmw_anchor( 'registration' ) ); ?>">Register now</a><?php endif; ?>
		</nav>
	</div>
</header>
<main id="main">
