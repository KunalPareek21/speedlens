<?php
/**
 * Unit tests for the Encryption helper.
 *
 * @package SpeedLens\Tests\Unit\Security
 */

declare(strict_types=1);

namespace SpeedLens\Tests\Unit\Security;

use PHPUnit\Framework\TestCase;
use SpeedLens\Security\Encryption;

class EncryptionTest extends TestCase {

	public function test_encrypt_and_decrypt_roundtrip(): void {
		$plaintext = 'sk-test-api-key-1234567890';
		$encrypted = Encryption::encrypt( $plaintext );

		$this->assertNotEquals( $plaintext, $encrypted, 'Encrypted value must differ from plaintext.' );

		$decrypted = Encryption::decrypt( $encrypted );
		$this->assertSame( $plaintext, $decrypted, 'Decrypted value must match original.' );
	}

	public function test_encrypt_empty_string_returns_empty(): void {
		$this->assertSame( '', Encryption::encrypt( '' ) );
	}

	public function test_decrypt_invalid_data_returns_false(): void {
		$result = Encryption::decrypt( 'not-valid-base64-ciphertext' );
		$this->assertFalse( $result );
	}

	public function test_different_plaintexts_produce_different_ciphertexts(): void {
		$a = Encryption::encrypt( 'key-one' );
		$b = Encryption::encrypt( 'key-two' );
		$this->assertNotEquals( $a, $b );
	}

	public function test_same_plaintext_produces_different_ciphertexts_each_time(): void {
		// Each call uses a random IV, so ciphertexts should differ.
		$plaintext = 'same-key';
		$a = Encryption::encrypt( $plaintext );
		$b = Encryption::encrypt( $plaintext );
		$this->assertNotEquals( $a, $b, 'Random IV must produce unique ciphertexts.' );
	}
}
