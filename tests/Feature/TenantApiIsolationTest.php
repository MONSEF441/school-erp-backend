<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithTenants;
use Tests\TestCase;

class TenantApiIsolationTest extends TestCase
{
    use RefreshDatabase;
    use InteractsWithTenants;

    public function test_teacher_cannot_create_import_batch(): void
    {
        $tenantId = $this->createTenant('school-a');
        $user = User::factory()->create(['tenant_id' => $tenantId]);

        $this->assignRole($tenantId, $user->id, 'teacher');

        Sanctum::actingAs($user);

        $this->withHeaders([
            'X-Tenant-ID' => $tenantId,
        ])->postJson('http://school-a.localhost/api/import-batches', [
            'entity_type' => 'students',
            'source_filename' => 'students.csv',
        ])->assertStatus(403);
    }

    public function test_import_batch_is_idempotent_per_tenant(): void
    {
        $tenantId = $this->createTenant('school-b');
        $user = User::factory()->create(['tenant_id' => $tenantId]);

        $this->assignRole($tenantId, $user->id, 'admin');

        Sanctum::actingAs($user);

        $headers = [
            'X-Tenant-ID' => $tenantId,
            'Idempotency-Key' => 'batch-2026-001',
        ];

        $first = $this->withHeaders($headers)
            ->postJson('http://school-b.localhost/api/import-batches', [
                'entity_type' => 'grades',
                'source_filename' => 'grades.csv',
            ])
            ->assertStatus(201);

        $second = $this->withHeaders($headers)
            ->postJson('http://school-b.localhost/api/import-batches', [
                'entity_type' => 'grades',
                'source_filename' => 'grades.csv',
            ])
            ->assertStatus(200)
            ->assertJsonPath('idempotent_replay', true);

        $this->assertSame(
            $first->json('data.id'),
            $second->json('data.id')
        );
    }

    public function test_terms_are_isolated_by_tenant(): void
    {
        $tenantA = $this->createTenant('alpha');
        $tenantB = $this->createTenant('beta');

        $yearA = (string) Str::uuid();
        DB::table('academic_years')->insert([
            'id' => $yearA,
            'tenant_id' => $tenantA,
            'name' => '2026-2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('terms')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantA,
            'academic_year_id' => $yearA,
            'name' => 'Semestre 1',
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $userB = User::factory()->create(['tenant_id' => $tenantB]);
        $this->assignRole($tenantB, $userB->id, 'admin');

        Sanctum::actingAs($userB);

        $response = $this->withHeaders([
            'X-Tenant-ID' => $tenantB,
        ])->getJson('http://beta.localhost/api/terms');

        $response->assertOk();
        $this->assertCount(0, $response->json('data') ?? []);
    }
}