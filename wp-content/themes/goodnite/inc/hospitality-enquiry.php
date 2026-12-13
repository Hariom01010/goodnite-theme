<?php
/**
 * Hospitality Project Enquiry AJAX and POST Submission Handler.
 *
 * @package Goodnite
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve recipient email for hospitality project enquiries.
 *
 * @param int $post_id Optional page ID.
 * @return string
 */
function goodnite_get_hospitality_recipient( int $post_id = 0 ): string {
	$recipient = (string) get_option( 'admin_email' );

	if ( function_exists( 'get_field' ) ) {
		$custom = $post_id ? get_field( 'hosp_enquiry_recipient_email', $post_id ) : get_field( 'hosp_enquiry_recipient_email' );
		if ( empty( $custom ) ) {
			$custom = get_field( 'contact_recipient_email', 'option' );
		}
		if ( ! empty( $custom ) && is_string( $custom ) && is_email( $custom ) ) {
			$recipient = $custom;
		}
	}

	return $recipient;
}

/**
 * Handle hospitality enquiry submission via AJAX.
 */
function goodnite_ajax_submit_hospitality(): void {
	$nonce_verified = false;

	if ( ! empty( $_POST['nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'goodnite_hospitality_enquiry_action' ) ) {
		$nonce_verified = true;
	} elseif ( ! empty( $_POST['goodnite_hospitality_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['goodnite_hospitality_nonce'] ) ), 'goodnite_hospitality_enquiry_action' ) ) {
		$nonce_verified = true;
	}

	if ( ! $nonce_verified ) {
		wp_send_json_error(
			array(
				'message' => __( 'Security verification failed. Please refresh the page and try again.', 'goodnite' ),
			),
			403
		);
	}

	if ( ! empty( $_POST['goodnite_hp'] ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'Bot activity detected.', 'goodnite' ),
			),
			400
		);
	}

	$name     = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$phone    = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
	$company  = sanitize_text_field( wp_unslash( $_POST['company'] ?? '' ) );
	$city     = sanitize_text_field( wp_unslash( $_POST['city'] ?? '' ) );
	$interest = sanitize_text_field( wp_unslash( $_POST['interest'] ?? '' ) );
	$consent  = ! empty( $_POST['consent'] );
	$post_id  = absint( $_POST['page_id'] ?? 0 );

	$digits = (string) preg_replace( '/\D/', '', $phone );
	if ( 12 === strlen( $digits ) && 0 === strpos( $digits, '91' ) ) {
		$digits = substr( $digits, 2 );
	}

	if (
		strlen( $name ) < 2
		|| strlen( $company ) < 2
		|| strlen( $city ) < 2
		|| ! preg_match( '/^[6-9]\d{9}$/', $digits )
		|| ! $consent
	) {
		wp_send_json_error(
			array(
				'message' => __( 'Please check the highlighted fields and try again.', 'goodnite' ),
			),
			422
		);
	}

	$recipient   = goodnite_get_hospitality_recipient( $post_id );
	$subject     = sprintf( __( 'Hospitality Enquiry from %1$s (%2$s) - Goodnite', 'goodnite' ), $company, $city );
	$interest_ln = '' !== $interest ? "Interest: {$interest}\n" : '';
	$body        = sprintf(
		"Name: %s\nMobile: +91 %s\nProperty / Company: %s\nCity: %s\n%s\n---\nSent from Goodnite Hospitality Page: %s",
		$name,
		$digits,
		$company,
		$city,
		$interest_ln,
		home_url( '/hospitality/' )
	);

	$server_host = isset( $_SERVER['SERVER_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_NAME'] ) ) : 'goodnite.local';
	$headers     = array(
		'Content-Type: text/plain; charset=UTF-8',
		'From: Goodnite India <no-reply@' . $server_host . '>',
	);

	wp_mail( $recipient, $subject, $body, $headers );

	wp_send_json_success(
		array(
			'message' => __( 'Thanks. Our hospitality team will be in touch shortly.', 'goodnite' ),
		)
	);
}
add_action( 'wp_ajax_goodnite_submit_hospitality', 'goodnite_ajax_submit_hospitality' );
add_action( 'wp_ajax_nopriv_goodnite_submit_hospitality', 'goodnite_ajax_submit_hospitality' );

/**
 * Handle standard POST fallback for non-JS browsers.
 */
function goodnite_post_submit_hospitality(): void {
	$nonce = isset( $_POST['goodnite_hospitality_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['goodnite_hospitality_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'goodnite_hospitality_enquiry_action' ) ) {
		wp_die( esc_html__( 'Security check failed. Please return and try again.', 'goodnite' ), 403 );
	}

	if ( ! empty( $_POST['goodnite_hp'] ) ) {
		wp_die( esc_html__( 'Bot activity detected.', 'goodnite' ), 400 );
	}

	$name     = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$phone    = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
	$company  = sanitize_text_field( wp_unslash( $_POST['company'] ?? '' ) );
	$city     = sanitize_text_field( wp_unslash( $_POST['city'] ?? '' ) );
	$interest = sanitize_text_field( wp_unslash( $_POST['interest'] ?? '' ) );
	$consent  = ! empty( $_POST['consent'] );
	$post_id  = absint( $_POST['page_id'] ?? 0 );

	$referer = wp_get_referer();
	if ( ! $referer ) {
		$referer = home_url( '/hospitality/' );
	}

	$digits = (string) preg_replace( '/\D/', '', $phone );
	if ( 12 === strlen( $digits ) && 0 === strpos( $digits, '91' ) ) {
		$digits = substr( $digits, 2 );
	}

	if (
		strlen( $name ) < 2
		|| strlen( $company ) < 2
		|| strlen( $city ) < 2
		|| ! preg_match( '/^[6-9]\d{9}$/', $digits )
		|| ! $consent
	) {
		$redirect_url = add_query_arg( 'enquiry_status', 'error', $referer ) . '#enquiry';
		wp_safe_redirect( $redirect_url );
		exit;
	}

	$recipient   = goodnite_get_hospitality_recipient( $post_id );
	$subject     = sprintf( __( 'Hospitality Enquiry from %1$s (%2$s) - Goodnite', 'goodnite' ), $company, $city );
	$interest_ln = '' !== $interest ? "Interest: {$interest}\n" : '';
	$body        = sprintf(
		"Name: %s\nMobile: +91 %s\nProperty / Company: %s\nCity: %s\n%s\n---\nSent from Goodnite Hospitality Page: %s",
		$name,
		$digits,
		$company,
		$city,
		$interest_ln,
		home_url( '/hospitality/' )
	);

	$server_host = isset( $_SERVER['SERVER_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_NAME'] ) ) : 'goodnite.local';
	$headers     = array(
		'Content-Type: text/plain; charset=UTF-8',
		'From: Goodnite India <no-reply@' . $server_host . '>',
	);

	wp_mail( $recipient, $subject, $body, $headers );

	$redirect_url = add_query_arg( 'enquiry_status', 'success', $referer ) . '#enquiry';
	wp_safe_redirect( $redirect_url );
	exit;
}
add_action( 'admin_post_goodnite_submit_hospitality', 'goodnite_post_submit_hospitality' );
add_action( 'admin_post_nopriv_goodnite_submit_hospitality', 'goodnite_post_submit_hospitality' );
