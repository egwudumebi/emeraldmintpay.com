<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    /**
     * A complete, valid account application.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function registrationDetails(array $overrides = []): array
    {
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
            'country' => 'United States',
            'address_line' => '240 Greenwich Street',
            'address_line_2' => 'Apt 12B',
            'city' => 'New York',
            'state' => 'NY',
            'postal_code' => '10007',
            'date_of_birth' => '1990-04-02',
            'citizenship' => 'United States',
            'tax_id' => '123-45-6789',
            'employment_status' => 'employed',
            'occupation' => 'Software engineer',
            'source_of_funds' => ['salary'],
            'expected_monthly_activity' => '1k_5k',
            'esign_consent' => '1',
            'agreements' => '1',
            'tax_certification' => '1',
            'password' => 'preview-pass',
            'password_confirmation' => 'preview-pass',
            'entity' => 'personal',
        ], $business, $overrides);
    }

    /**
     * A complete identity verification submission. Fakes the private disk the ID upload lands on.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function identityDetails(array $overrides = []): array
    {
        Storage::fake('local');

        return array_merge([
            'legal_name' => 'Ada Grace Okafor',
            'country' => 'United States',
            'date_of_birth' => '1990-04-02',
            'nationality' => 'Nigerian',
            'occupation' => 'Software engineer',
            'address_line' => '240 Greenwich Street',
            'address_line_2' => 'Apt 12B',
            'city' => 'New York',
            'state' => 'NY',
            'postal_code' => '10007',
            'document_type' => 'passport',
            'document_number' => 'A12345678',
            'issuing_country' => 'Nigeria',
            'document_expires_at' => now()->addYears(5)->toDateString(),
            'document_file' => UploadedFile::fake()->create('passport.pdf', 120, 'application/pdf'),
            'selfie_file' => UploadedFile::fake()->image('selfie.jpg', 640, 480),
            'consent' => '1',
        ], $overrides);
    }
}
