<?php
/**
 * Contact Form Handler
 * Обработчик формы обратной связи
 *
 * @package bookle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handle contact form submission
 */
function bookle_handle_contact_form() {
	// Verify nonce for security
	if ( ! isset( $_POST['contact_form_nonce'] ) || ! wp_verify_nonce( $_POST['contact_form_nonce'], 'contact_form_submit' ) ) {
		wp_die( 'Security check failed', 'Error', array( 'response' => 403 ) );
	}

	// Sanitize and validate input
	$name    = isset( $_POST['contact_name'] ) ? sanitize_text_field( $_POST['contact_name'] ) : '';
	$email   = isset( $_POST['contact_email'] ) ? sanitize_email( $_POST['contact_email'] ) : '';
	$message = isset( $_POST['contact_message'] ) ? sanitize_textarea_field( $_POST['contact_message'] ) : '';
	$privacy = isset( $_POST['contact_privacy'] ) ? sanitize_text_field( $_POST['contact_privacy'] ) : '';

	// Validate required fields
	$errors = array();

	if ( empty( $name ) ) {
		$errors[] = 'Имя обязательно для заполнения';
	}

	if ( empty( $email ) || ! is_email( $email ) ) {
		$errors[] = 'Введите корректный email адрес';
	}

	if ( empty( $message ) ) {
		$errors[] = 'Сообщение обязательно для заполнения';
	}

	if ( $privacy !== '1' ) {
		$errors[] = 'Необходимо согласиться с политикой конфиденциальности';
	}

	// If there are errors, redirect back with error message
	if ( ! empty( $errors ) ) {
		$error_message = implode( ', ', $errors );
		$redirect_url = wp_get_referer();
		if ( ! $redirect_url ) {
			$redirect_url = home_url( '/' );
		}
		wp_redirect( add_query_arg( 'contact_error', urlencode( $error_message ), $redirect_url ) . '#contact-form' );
		exit;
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
	$subject = 'Новое сообщение с сайта ' . get_bloginfo( 'name' );
	
	$email_body = "Новое сообщение с формы обратной связи\n\n";
	$email_body .= "Имя: {$name}\n";
	$email_body .= "Email: {$email}\n";
	$email_body .= "Сообщение:\n{$message}\n";
	$email_body .= "\n---\n";
	$email_body .= "Отправлено с сайта: " . get_bloginfo( 'url' ) . "\n";
	$email_body .= "Дата: " . current_time( 'mysql' ) . "\n";

	// Set proper headers for email
	$headers = array();
	$headers[] = 'Content-Type: text/plain; charset=UTF-8';
	$headers[] = 'From: ' . get_bloginfo( 'name' ) . ' <' . get_option( 'admin_email' ) . '>';
	$headers[] = 'Reply-To: ' . $name . ' <' . $email . '>';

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
		error_log( 'Contact form email sent: ' . ( $sent ? 'success' : 'failed' ) );
		error_log( 'To: ' . $to );
		error_log( 'Subject: ' . $subject );
	}

	if ( $sent ) {
		// Success - redirect with success message
		$redirect_url = wp_get_referer();
		if ( ! $redirect_url ) {
			$redirect_url = home_url( '/' );
		}
		wp_redirect( add_query_arg( 'contact_success', '1', $redirect_url ) . '#contact-form' );
		exit;
	} else {
		// Error sending email
		$redirect_url = wp_get_referer();
		if ( ! $redirect_url ) {
			$redirect_url = home_url( '/' );
		}
		wp_redirect( add_query_arg( 'contact_error', urlencode( 'Ошибка при отправке сообщения. Попробуйте позже.' ), $redirect_url ) . '#contact-form' );
		exit;
	}
}
add_action( 'admin_post_nopriv_contact_form_submit', 'bookle_handle_contact_form' );
add_action( 'admin_post_contact_form_submit', 'bookle_handle_contact_form' );

