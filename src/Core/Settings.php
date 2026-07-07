<?php
/**
 * Settings manager.
 *
 * Reads and writes plugin settings from the WordPress options table,
 * merging stored values with sensible defaults from Config.
 *
 * Sensitive fields (API keys) are stored encrypted and are NEVER
 * returned to the frontend directly.
 *
 * @package SpeedLens\Core
 */

declare(strict_types=1);

namespace SpeedLens\Core;

use SpeedLens\Security\Encryption;

class Settings {

	private const OPTION_KEY = 'speedlens_settings';

	/** @var array<string, mixed> In-memory cache of current settings. */
	private array $cache = [];

	public function __construct( private readonly Config $config ) {}

	/**
	 * Get a setting value.
	 *
	 * @param string $key      Setting key.
	 * @param mixed  $fallback Default when the key is missing.
	 */
	public function get( string $key, mixed $fallback = null ): mixed {
		$settings = $this->all();
		return $settings[ $key ] ?? $this->config->get( $key, $fallback );
	}

	/**
	 * Update one or more settings atomically.
	 *
	 * @param array<string, mixed> $data Key-value pairs to persist.
	 */
	public function set( array $data ): bool {
		$current = $this->all();
		$updated = array_merge( $current, $this->sanitize( $data ) );

		// Encrypt sensitive fields before storage.
		$encrypted = $this->encryptSensitive( $updated );

		$result      = update_option( self::OPTION_KEY, $encrypted, false );
		$this->cache = [];  // Bust in-memory cache.
		return $result;
	}

	/**
	 * Retrieve all settings, decrypting sensitive fields.
	 *
	 * @return array<string, mixed>
	 */
	public function all(): array {
		if ( ! empty( $this->cache ) ) {
			return $this->cache;
		}

		$stored      = get_option( self::OPTION_KEY, [] );
		$decrypted   = $this->decryptSensitive( is_array( $stored ) ? $stored : [] );
		$this->cache = array_merge( $this->config->all(), $decrypted );

		return $this->cache;
	}

	/**
	 * Return a masked API key for display purposes.
	 *
	 * Returns '••••••••[last 4 chars]' or empty string.
	 */
	public function getMaskedKey( string $provider ): string {
		$key = $this->get( "ai_{$provider}_api_key", '' );
		if ( empty( $key ) ) {
			return '';
		}
		$visible = substr( (string) $key, -4 );
		return str_repeat( '•', 12 ) . $visible;
	}

	/**
	 * Sanitize raw settings input.
	 *
	 * @param array<string, mixed> $data
	 * @return array<string, mixed>
	 */
	private function sanitize( array $data ): array {
		$clean = [];

		foreach ( $data as $key => $value ) {
			$key = sanitize_key( $key );

			$clean[ $key ] = match ( true ) {
				is_bool( $value )  => (bool) $value,
				is_int( $value )   => (int) $value,
				is_float( $value ) => (float) $value,
				is_array( $value ) => array_map( 'sanitize_text_field', $value ),
				default            => sanitize_text_field( (string) $value ),
			};
		}

		return $clean;
	}

	/** @var array<string> Settings keys that hold API keys / secrets. */
	private array $sensitiveKeys = [
		'ai_openai_api_key',
		'ai_claude_api_key',
		'ai_gemini_api_key',
		'ai_openrouter_api_key',
		'ai_custom_api_key',
	];

	/**
	 * Encrypt sensitive fields before writing to DB.
	 *
	 * @param array<string, mixed> $data
	 * @return array<string, mixed>
	 */
	private function encryptSensitive( array $data ): array {
		foreach ( $this->sensitiveKeys as $key ) {
			if ( isset( $data[ $key ] ) && ! empty( $data[ $key ] ) ) {
				$data[ $key ] = Encryption::encrypt( (string) $data[ $key ] );
			}
		}
		return $data;
	}

	/**
	 * Decrypt sensitive fields after reading from DB.
	 *
	 * @param array<string, mixed> $data
	 * @return array<string, mixed>
	 */
	private function decryptSensitive( array $data ): array {
		foreach ( $this->sensitiveKeys as $key ) {
			if ( isset( $data[ $key ] ) && ! empty( $data[ $key ] ) ) {
				$decrypted = Encryption::decrypt( (string) $data[ $key ] );
				// If decryption fails return empty string, never expose raw ciphertext.
				$data[ $key ] = ( false !== $decrypted ) ? $decrypted : '';
			}
		}
		return $data;
	}
}
