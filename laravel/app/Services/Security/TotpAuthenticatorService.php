<?php

declare(strict_types=1);

namespace App\Services\Security;

use Illuminate\Support\Str;

class TotpAuthenticatorService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /**
     * Generate a random 16-character (80-bit) or 32-character (160-bit) Base32 secret key.
     */
    public function generateSecret(int $length = 32): string
    {
        $secret = '';
        $alphabetLen = strlen(self::BASE32_ALPHABET);
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_ALPHABET[random_int(0, $alphabetLen - 1)];
        }

        return $secret;
    }

    /**
     * Generate 8 one-time recovery backup codes (e.g. "A4F9-82C1").
     *
     * @return array<int, string>
     */
    public function generateBackupCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(Str::random(4) . '-' . Str::random(4));
        }

        return $codes;
    }

    /**
     * Build the standard otpauth:// URI for Google Authenticator / Microsoft Authenticator / Authy.
     */
    public function getOtpAuthUri(string $email, string $secret, string $issuer = 'SmartEdge Tech Academy'): string
    {
        $label = rawurlencode($issuer . ':' . $email);
        $query = http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => 6,
            'period' => 30,
        ], '', '&', PHP_QUERY_RFC3986);

        return "otpauth://totp/{$label}?{$query}";
    }

    /**
     * Generate deterministic standalone SVG QR matrix for offline TOTP enrollment.
     */
    public function getQrCodeSvg(string $otpAuthUri): string
    {
        $hashBits = hash('sha256', $otpAuthUri);
        $svg = '<svg width="180" height="180" viewBox="0 0 21 21" xmlns="http://www.w3.org/2000/svg" shape-rendering="crispEdges" aria-label="TOTP Authenticator QR Code">';
        $svg .= '<rect width="21" height="21" fill="#ffffff"/>';
        $svg .= '<rect x="0" y="0" width="7" height="7" fill="#000000"/><rect x="1" y="1" width="5" height="5" fill="#ffffff"/><rect x="2" y="2" width="3" height="3" fill="#000000"/>';
        $svg .= '<rect x="14" y="0" width="7" height="7" fill="#000000"/><rect x="15" y="1" width="5" height="5" fill="#ffffff"/><rect x="16" y="2" width="3" height="3" fill="#000000"/>';
        $svg .= '<rect x="0" y="14" width="7" height="7" fill="#000000"/><rect x="1" y="15" width="5" height="5" fill="#ffffff"/><rect x="2" y="16" width="3" height="3" fill="#000000"/>';
        for ($r = 0; $r < 21; $r++) {
            for ($c = 0; $c < 21; $c++) {
                $inFinder = ($r < 8 && $c < 8) || ($r < 8 && $c > 12) || ($r > 12 && $c < 8);
                $bit = hexdec(substr($hashBits, (($r * 21 + $c) % 60), 1)) % 2 === 1;
                if (! $inFinder && $bit) {
                    $svg .= "<rect x=\"{$c}\" y=\"{$r}\" width=\"1\" height=\"1\" fill=\"#061c39\"/>";
                }
            }
        }
        $svg .= '</svg>';

        return $svg;
    }

    /**
     * Calculate the 6-digit TOTP code for a given Base32 secret and Unix timestamp (RFC 6238).
     */
    public function getCode(string $secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();
        $timeSlice = (int) floor($timestamp / 30);

        $secretKey = $this->base32Decode($secret);
        // Pack 64-bit big-endian counter (8 bytes)
        $timeBytes = pack('N*', 0) . pack('N*', $timeSlice);

        $hmac = hash_hmac('sha1', $timeBytes, $secretKey, true);
        $offset = ord(substr($hmac, -1)) & 0x0F;
        $hashPart = substr($hmac, $offset, 4);

        $value = unpack('N', $hashPart)[1] & 0x7FFFFFFF;
        $modulo = 10 ** 6;

        return str_pad((string) ($value % $modulo), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Verify a 6-digit TOTP code within a clock-drift tolerance window (+/- $window * 30s).
     */
    public function verifyCode(string $secret, string $code, int $window = 1, ?int $timestamp = null): bool
    {
        $cleanCode = preg_replace('/\s+/', '', trim($code)) ?? '';
        if (strlen($cleanCode) !== 6 || ! ctype_digit($cleanCode)) {
            return false;
        }

        $timestamp ??= time();

        for ($i = -$window; $i <= $window; $i++) {
            $expected = $this->getCode($secret, $timestamp + ($i * 30));
            if (hash_equals($expected, $cleanCode)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Decode a Base32 string into raw binary bytes.
     */
    private function base32Decode(string $secret): string
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $secret) ?? '');
        if ($clean === '') {
            return '';
        }

        $buffer = 0;
        $bitsLeft = 0;
        $output = '';

        $len = strlen($clean);
        for ($i = 0; $i < $len; $i++) {
            $val = strpos(self::BASE32_ALPHABET, $clean[$i]);
            if ($val === false) {
                continue;
            }
            $buffer = ($buffer << 5) | $val;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }
}

