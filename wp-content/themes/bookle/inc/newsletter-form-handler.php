<?php
/**
 * Newsletter Form Handler
 * Обработчик формы подписки на новости
 *
 * @package bookle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handle newsletter form submission
 */
function bookle_handle_newsletter_form() {
	// Verify nonce for security
	if ( ! isset( $_POST['newsletter_form_nonce'] ) || ! wp_verify_nonce( $_POST['newsletter_form_nonce'], 'newsletter_form_submit' ) ) {
		wp_send_json_error( array( 'message' => 'Security check failed' ) );
		return;
	}

	// Sanitize and validate input
	$email = isset( $_POST['newsletter_email'] ) ? sanitize_email( $_POST['newsletter_email'] ) : '';

	// Validate email
	if ( empty( $email ) || ! is_email( $email ) ) {
		wp_send_json_error( array( 'message' => 'Введите корректный email адрес' ) );
		return;
	}

	// Get email recipient from environment or use default
	// In development: use hrohas@gmail.com
	// In production: use site admin email
	if ( ! function_exists( 'bookle_get_form_email' ) ) {
		// Fallback if function is not available
		$to = get_option( 'admin_email' );
	} else {
		$to = bookle_get_form_email();
	}
	
	// Prepare email
	$subject = 'Новая подписка на новости с сайта ' . get_bloginfo( 'name' );
	
	$email_body = "Новая подписка на новости\n\n";
	$email_body .= "Email: {$email}\n";
	$email_body .= "\n---\n";
	$email_body .= "Отправлено с сайта: " . get_bloginfo( 'url' ) . "\n";
	$email_body .= "Дата: " . current_time( 'mysql' ) . "\n";
	$email_body .= "IP адрес: " . ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( $_SERVER['REMOTE_ADDR'] ) : 'неизвестен' ) . "\n";

	// Set proper headers for email
	$headers = array();
	$headers[] = 'Content-Type: text/plain; charset=UTF-8';
	$headers[] = 'From: ' . get_bloginfo( 'name' ) . ' <' . get_option( 'admin_email' ) . '>';
	$headers[] = 'Reply-To: ' . get_bloginfo( 'name' ) . ' <' . get_option( 'admin_email' ) . '>';

	// Add filters to ensure email is sent
	add_filter( 'wp_mail_from', function( $from_email ) {
		return get_option( 'admin_email' );
	});
	
	add_filter( 'wp_mail_from_name', function( $from_name ) {
		return get_bloginfo( 'name' );
	});

	// Send email
	$sent = wp_mail( $to, $subject, $email_body, $headers );
	
	// Log for debugging (remove in production)
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		error_log( 'Newsletter form email sent: ' . ( $sent ? 'success' : 'failed' ) );
		error_log( 'To: ' . $to );
		error_log( 'Subject: ' . $subject );
		error_log( 'Email: ' . $email );
	}

	if ( $sent ) {
		// Success
		wp_send_json_success( array( 'message' => 'Спасибо за подписку! Мы свяжемся с вами в ближайшее время.' ) );
	} else {
		// Error sending email
		wp_send_json_error( array( 'message' => 'Ошибка при отправке. Попробуйте позже.' ) );
	}
}
add_action( 'wp_ajax_newsletter_subscribe', 'bookle_handle_newsletter_form' );
add_action( 'wp_ajax_nopriv_newsletter_subscribe', 'bookle_handle_newsletter_form' );

