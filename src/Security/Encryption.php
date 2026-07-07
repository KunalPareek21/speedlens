<?php
/**
 * Symmetric encryption helper for storing API keys.
 *
 * Uses AES-256-CBC with a key derived from WordPress AUTH_KEY + SECURE_AUTH_KEY.
 * Falls back gracefully when the openssl extension is unavailable.
 *
 * IMPORTANT: API keys are NEVER logged, never returned in REST responses,
 * and never embedded in frontend JavaScript.
 *
 * @package SpeedLens\Security
 */

declare(strict_types=1);

namespace SpeedLens\Security;

class Encryption {

	private const CIPHER    = 'AES-256-CBC';
	private const IV_LENGTH = 16;

	/**
	 * Encrypt a plaintext string.
	 *
	 * Returns a Base64-encoded string containing the IV prepended to the
	 * ciphertext: base64(iv . ciphertext).
	 *
	 * Returns the original value unchanged if OpenSSL is unavailable.
	 */
	public static function encrypt( string $plaintext ): string {
		if ( ! function_exists( 'openssl_encrypt' ) || empty( $plaintext ) ) {
			return $plaintext;
		}

		$key = self::deriveKey();
		$iv  = random_bytes( self::IV_LENGTH );

		$ciphertext = openssl_encrypt( $plaintext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv );

		if ( false === $ciphertext ) {
			return $plaintext;
		}

		return base64_encode( $iv . $ciphertext );
	}

	/**
	 * Decrypt a value previously encrypted with encrypt().
	 *
	 * Returns false on failure so callers can distinguish failed decryption
	 * from an intentionally empty value.
	 */
	public static function decrypt( string $encoded ): string|false {
		if ( ! function_exists( 'openssl_decrypt' ) || empty( $encoded ) ) {
			return $encoded;
		}

		$decoded = base64_decode( $encoded, true );
		if ( false === $decoded || strlen( $decoded ) <= self::IV_LENGTH ) {
			return false;
		}

		$iv         = substr( $decoded, 0, self::IV_LENGTH );
		$ciphertext = substr( $decoded, self::IV_LENGTH );
		$key        = self::deriveKey();

		$plaintext = openssl_decrypt( $ciphertext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv );

		return ( false === $plaintext ) ? false : $plaintext;
	}

	/**
	 * Derive a 32-byte key from WordPress secret keys so encryption is tied
	 * to this specific WordPress installation.
	 */
	private static function deriveKey(): string {
		$secret = ( defined( 'AUTH_KEY' ) ? AUTH_KEY : '' )
				. ( defined( 'SECURE_AUTH_KEY' ) ? SECURE_AUTH_KEY : '' )
				. get_bloginfo( 'url' );

		return hash( 'sha256', $secret, true );
	}
}
