<?php
/**
 * Template Name: Contact
 *
 * @package AstroLuxi_Hardware
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();

$sent   = isset( $_GET['contact'] ) && 'sent' === $_GET['contact'];
$failed = isset( $_GET['contact'] ) && 'error' === $_GET['contact'];
?>

<section class="page-hero">
	<div class="container">
		<span class="eyebrow">Get In Touch</span>
		<h1>Contact Us</h1>
		<p>Questions about a product or need guidance choosing a reading? Our team is here to help.</p>
	</div>
</section>

<div class="container contact-body">

	<div class="contact-grid">
		<!-- Info -->
		<aside class="contact-info">
			<div class="contact-info__item"><span class="ico">📍</span><div><strong>Address</strong><p>88 Celeste Avenue, Los Angeles, CA 90001</p></div></div>
			<div class="contact-info__item"><span class="ico">📞</span><div><strong>Phone</strong><p>+1 (800) 555-0199 (9am – 9pm)</p></div></div>
			<div class="contact-info__item"><span class="ico">✉️</span><div><strong>Email</strong><p>hello@astroluxi.com</p></div></div>
			<div class="contact-info__item"><span class="ico">🕘</span><div><strong>Opening hours</strong><p>Mon – Sun: 9:00am – 9:00pm</p></div></div>
			<div class="contact-map"><div class="ph">🗺️ Store map</div></div>
		</aside>

		<!-- Form -->
		<div class="contact-form-wrap">
			<?php if ( $sent ) : ?>
				<div class="woocommerce-message">✅ Thank you! Your message has been sent. We'll reply as soon as the stars align.</div>
			<?php elseif ( $failed ) : ?>
				<div class="woocommerce-error">⚠️ Please fill in all required fields with a valid email address.</div>
			<?php endif; ?>

			<h2>Send us a message</h2>
			<form class="contact-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="astroluxi_contact">
				<input type="hidden" name="al_redirect" value="<?php echo esc_url( get_permalink() ); ?>">
				<?php wp_nonce_field( 'astroluxi_contact', 'astroluxi_contact_nonce' ); ?>
				<div class="form-row-2">
					<label>Full name *
						<input type="text" name="al_name" required>
					</label>
					<label>Email *
						<input type="email" name="al_email" required>
					</label>
				</div>
				<div class="form-row-2">
					<label>Phone
						<input type="tel" name="al_phone">
					</label>
					<label>Subject
						<input type="text" name="al_subject">
					</label>
				</div>
				<label>Message *
					<textarea name="al_message" rows="6" required></textarea>
				</label>
				<button class="btn btn--primary" type="submit">Send Message</button>
			</form>
		</div>
	</div>

</div>

<?php
get_footer();
