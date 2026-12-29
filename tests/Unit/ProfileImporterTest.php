<?php

namespace Tests\Unit;

use App\Services\ProfileImporter;
use PHPUnit\Framework\TestCase;

class ProfileImporterTest extends TestCase
{
    public function test_json_resume_is_mapped_to_application_fields(): void
    {
        $fields = (new ProfileImporter)->jsonResume(json_encode([
            'basics' => ['name' => 'Sara Benali', 'email' => 'sara@mail.test', 'phone' => '0661234567', 'location' => ['city' => 'Rabat']],
            'skills' => [['name' => 'PHP'], ['name' => 'Laravel']],
            'work' => [['startDate' => '2019-01-01', 'endDate' => '2022-01-01'], ['startDate' => '2020-01-01', 'endDate' => '2022-06-01']],
        ]));

        $this->assertSame('Sara Benali', $fields['name']);
        $this->assertSame('Rabat', $fields['city']);
        $this->assertSame('PHP, Laravel', $fields['skills']);
        $this->assertSame(3, $fields['years_experience'], 'Les périodes qui se chevauchent ne comptent qu\'une fois.');
    }

    public function test_vcard_and_garbage(): void
    {
        $importer = new ProfileImporter;
        $card = $importer->vcard("BEGIN:VCARD\nFN:Omar Tazi\nEMAIL;TYPE=work:omar@mail.test\nTEL:0600000000\nADR:;;1 rue;Fès;;;MA\nEND:VCARD");

        $this->assertSame('Omar Tazi', $card['name']);
        $this->assertSame('Fès', $card['city']);
        $this->assertSame([], $importer->jsonResume('pas du json'));
    }
}
