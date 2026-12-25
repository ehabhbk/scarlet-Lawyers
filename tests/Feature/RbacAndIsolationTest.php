<?php

namespace Tests\Feature;

use App\Models\CaseLawyer;
use App\Models\Client;
use App\Models\Lawyer;
use App\Models\LegalCase;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacAndIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBaseline();
    }

    private function makeLawyerUser(string $email, string $name): array
    {
        $user = User::factory()->create(['email' => $email, 'name' => $name, 'status' => 'active']);
        $user->roles()->sync([Role::where('slug', 'lawyer')->value('id')]);
        $lawyer = Lawyer::create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-' . strtoupper(substr($email, 0, 1)) . rand(1000, 9999),
            'full_name' => $name,
            'salary' => 5000,
            'commission_rate' => 10,
            'employment_status' => 'active',
        ]);

        return [$user, $lawyer];
    }

    private function makeCase(Client $client, Lawyer $lawyer, string $code): LegalCase
    {
        $case = LegalCase::create([
            'code' => $code,
            'title' => 'قضية اختبار ' . $code,
            'client_id' => $client->id,
            'lawyer_id' => $lawyer->id,
            'status' => 'litigating',
            'agreed_fee' => 10000,
        ]);
        CaseLawyer::create(['case_id' => $case->id, 'lawyer_id' => $lawyer->id, 'role' => 'responsible']);

        return $case;
    }

    public function test_lawyer_sees_only_own_cases_and_cannot_view_others(): void
    {
        [$lawyerA, $profileA] = $this->makeLawyerUser('a@test.local', 'محامي أ');
        [$lawyerB, $profileB] = $this->makeLawyerUser('b@test.local', 'محامي ب');
        $client = Client::create(['name' => 'موكل اختبار', 'code' => 'CLI-T1', 'type' => 'individual']);
        $own = $this->makeCase($client, $profileA, 'CASE-T-0001');
        $other = $this->makeCase($client, $profileB, 'CASE-T-0002');

        $this->apiGet('/api/v1/cases', $lawyerA)
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.id', $own->id);

        $this->apiGet('/api/v1/cases/' . $other->id, $lawyerA)->assertForbidden();
        $this->apiGet('/api/v1/cases/' . $own->id, $lawyerA)->assertOk();
    }

    public function test_associated_lawyer_can_view_shared_case(): void
    {
        [$lawyerA, $profileA] = $this->makeLawyerUser('a@test.local', 'محامي أ');
        [$lawyerB, $profileB] = $this->makeLawyerUser('b@test.local', 'محامي ب');
        $client = Client::create(['name' => 'موكل اختبار', 'code' => 'CLI-T1', 'type' => 'individual']);
        $case = $this->makeCase($client, $profileA, 'CASE-T-0001');
        CaseLawyer::create(['case_id' => $case->id, 'lawyer_id' => $profileB->id, 'role' => 'associated']);

        $this->apiGet('/api/v1/cases/' . $case->id, $lawyerB)->assertOk();
    }

    public function test_super_admin_sees_all_cases_and_viewer_cannot_create(): void
    {
        [$lawyerA, $profileA] = $this->makeLawyerUser('a@test.local', 'محامي أ');
        $client = Client::create(['name' => 'موكل اختبار', 'code' => 'CLI-T1', 'type' => 'individual']);
        $this->makeCase($client, $profileA, 'CASE-T-0001');
        $this->makeCase($client, $profileA, 'CASE-T-0002');

        $admin = User::where('email', 'admin@scarlet.local')->firstOrFail();
        $this->apiGet('/api/v1/cases', $admin)->assertOk()->assertJsonCount(2, 'data.data');

        $viewer = $this->actingAsRole('viewer');
        $this->apiGet('/api/v1/cases', $viewer)->assertOk();
        $this->apiPost('/api/v1/clients', ['name' => 'ممنوع', 'type' => 'individual'], $viewer)->assertForbidden();
    }

    public function test_rbac_matrix_requires_permission(): void
    {
        $accountant = $this->actingAsRole('accountant');
        $this->apiGet('/api/v1/rbac/matrix', $accountant)->assertForbidden();

        $admin = User::where('email', 'admin@scarlet.local')->firstOrFail();
        $this->apiGet('/api/v1/rbac/matrix', $admin)->assertOk()->assertJsonStructure(['data' => ['roles', 'permissions', 'modules']]);
    }
}
