<?php

namespace Tests\Unit;

use App\Services\DuplicateDetector;
use PHPUnit\Framework\TestCase;

class DuplicateDetectorTest extends TestCase
{
    public function test_phone_numbers_are_compared_on_their_last_nine_digits(): void
    {
        $this->assertSame('661234567', DuplicateDetector::normalizePhone('+212 661-234-567'));
        $this->assertSame('661234567', DuplicateDetector::normalizePhone('0661234567'));
        $this->assertNull(DuplicateDetector::normalizePhone('12345'));
    }

    public function test_fingerprint_ignores_word_order_case_and_accents(): void
    {
        $this->assertSame(
            DuplicateDetector::fingerprint('Hamza Berrada', 'Fès'),
            DuplicateDetector::fingerprint('BERRADA  hamza', 'fes')
        );
        $this->assertNotSame(
            DuplicateDetector::fingerprint('Hamza Berrada', 'Fès'),
            DuplicateDetector::fingerprint('Hamza Berrada', 'Rabat')
        );
    }
}
