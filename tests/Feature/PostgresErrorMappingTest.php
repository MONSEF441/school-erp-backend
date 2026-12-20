<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithTenants;
use Tests\TestCase;

class PostgresErrorMappingTest extends TestCase
{
    use RefreshDatabase;
    use InteractsWithTenants;

    public function test_foreign_key_violation_returns_422(): void
    {
        $tenantId = $this->createTenant('school-fk');
        $user = User::factory()->create(['tenant_id' => $tenantId]);

        $this->assignRole($tenantId, $user->id, 'admin');

        Sanctum::actingAs($user);

        $this->withHeaders([
            'X-Tenant-ID' => $tenantId,
        ])->postJson('http://school-fk.localhost/api/terms', [
            'academic_year_id' => (string) Str::uuid(),
            'name' => 'Invalid FK Term',
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'is_current' => false,
        ])->assertStatus(422);
    }
}