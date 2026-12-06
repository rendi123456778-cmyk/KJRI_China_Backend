<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\User;
use App\Models\VisaType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileAccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_profile_response_hides_sensitive_values(): void
    {
        [$member] = $this->createProfile();

        $this->actingAs($member)
            ->getJson('/api/my-profile')
            ->assertOk()
            ->assertJsonMissingPath('data.nik')
            ->assertJsonMissingPath('data.passport_number')
            ->assertJsonMissingPath('data.home_lat')
            ->assertJsonMissingPath('data.home_lng');
    }

    public function test_admin_can_access_sensitive_profile_values(): void
    {
        [, $profile] = $this->createProfile();
        $admin = User::factory()->create();
        $admin->role = 'admin';
        $admin->save();

        $this->actingAs($admin)
            ->getJson("/api/admin/profiles/{$profile->id}")
            ->assertOk()
            ->assertJsonPath('data.nik', '1234567890123456')
            ->assertJsonPath('data.passport_number', 'E12345678')
            ->assertJsonPath('data.home_lat', 39.9042)
            ->assertJsonPath('data.home_lng', 116.4074);
    }

    public function test_member_cannot_access_admin_profile_routes(): void
    {
        [$member] = $this->createProfile();

        $this->actingAs($member)
            ->getJson('/api/admin/profiles')
            ->assertForbidden();
    }

    private function createProfile(): array
    {
        $city = City::create(['name' => 'Beijing']);
        $category = Category::create(['name' => 'Mahasiswa']);
        $visaType = VisaType::create(['name' => 'Residence permit']);
        $member = User::factory()->create();
        $member->role = 'member';
        $member->save();

        $profile = $member->profile()->create([
            'city_id' => $city->id,
            'category_id' => $category->id,
            'visa_type_id' => $visaType->id,
            'nik' => '1234567890123456',
            'passport_number' => 'E12345678',
            'home_lat' => 39.9042,
            'home_lng' => 116.4074,
        ]);

        return [$member, $profile];
    }
}
