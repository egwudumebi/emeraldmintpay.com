<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    /**
     * A complete, valid registration payload. Fakes the private disk the ID upload lands on.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function registrationDetails(array $overrides = []): array
    {
        Storage::fake('local');

        $business = ($overrides['entity'] ?? null) === 'business' ? [
            'business_name' => 'Emerald Test Holdings LLC',
            'business_structure' => 'llc',
            'ein' => '12-3456789',
            'business_role' => 'Owner',
        ] : [];

        return array_merge([
            'first_name' => 'Ada',
            'middle_name' => 'Grace',
            'last_name' => 'Okafor',
            'email' => 'ada@emeraldmint.test',
            'phone' => '+1 212 555 0100',
            'date_of_birth' => '1990-04-02',
            'nationality' => 'Nigerian',
            'occupation' => 'Software engineer',
            'address_line' => '240 Greenwich Street',
            'address_line_2' => 'Apt 12B',
            'city' => 'New York',
            'state' => 'NY',
            'postal_code' => '10007',
            'country' => 'United States',
            'document_type' => 'passport',
            'document_number' => 'A12345678',
            'issuing_country' => 'Nigeria',
            'document_expires_at' => now()->addYears(5)->toDateString(),
            'document_file' => UploadedFile::fake()->create('passport.pdf', 120, 'application/pdf'),
            'password' => 'preview-pass',
            'password_confirmation' => 'preview-pass',
            'entity' => 'personal',
        ], $business, $overrides);
    }
}
