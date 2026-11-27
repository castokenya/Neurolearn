<?php

namespace Tests\Feature;

use App\Models\FeePayment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private const SEEDED_ADMIN_PASSWORD = 'Testing-admin-passphrase-2026!';

    public function test_admin_dashboard_is_available_to_authenticated_admin(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_admin_dashboard_displays_fee_totals_and_recent_payments(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $studentUser = User::factory()->create(['name' => 'Alex Learner', 'role' => 'student']);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'admission_number' => 'NLH-2026-001',
        ]);

        FeePayment::create([
            'student_id' => $student->id,
            'term' => 'Term 1 - 2026',
            'amount_due' => 25000,
            'amount_paid' => 12000,
            'status' => 'partial',
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Fees & Payments', false)
            ->assertSee('Fees Collected')
            ->assertSee('KES 12,000')
            ->assertSee('Pending Fee Balance')
            ->assertSee('KES 13,000')
            ->assertSee('Recent Fee Payments')
            ->assertSee('Alex Learner')
            ->assertSee(route('admin.fees.index'));

        $this->get(route('admin.fees.index'))
            ->assertOk()
            ->assertSee('Fee Collection & Guardian Balances', false)
            ->assertSee('Alex Learner');
    }

    public function test_admin_dashboard_requires_authentication(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_open_reports_and_download_csv_exports(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $studentUser = User::factory()->create(['name' => 'Report Learner', 'role' => 'student']);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'admission_number' => 'NLH-2026-077',
        ]);
        FeePayment::create([
            'student_id' => $student->id,
            'term' => 'Term 1 - 2026',
            'amount_due' => 1000,
            'amount_paid' => 250,
            'status' => 'partial',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Fee balances & unpaid guardians', false)
            ->assertSee('School-wide attendance summary');

        $this->get(route('admin.reports.fees'))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=fee-balances-unpaid-guardians.csv');
        $this->get(route('admin.reports.attendance'))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=school-attendance-summary.csv');
    }

    public function test_database_seeder_creates_the_admin_account(): void
    {
        config(['admin.password' => self::SEEDED_ADMIN_PASSWORD]);
        $this->seed();

        $admin = User::where('email', 'admin@neurolearn.ac.ke')->first();

        $this->assertNotNull($admin);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check(self::SEEDED_ADMIN_PASSWORD, $admin->password));

        $this->post(route('login'), [
            'email' => 'admin@neurolearn.ac.ke',
            'password' => self::SEEDED_ADMIN_PASSWORD,
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_seeder_repairs_existing_admin_credentials(): void
    {
        config(['admin.password' => self::SEEDED_ADMIN_PASSWORD]);
        User::factory()->create([
            'name' => 'Old Account',
            'email' => 'admin@neurolearn.ac.ke',
            'role' => 'student',
            'password' => 'old-password',
        ]);

        $this->seed(\Database\Seeders\AdminSeeder::class);

        $admin = User::where('email', 'admin@neurolearn.ac.ke')->firstOrFail();

        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check(self::SEEDED_ADMIN_PASSWORD, $admin->password));
    }

    public function test_admin_seeder_requires_a_configured_password(): void
    {
        config(['admin.password' => null]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Set ADMIN_PASSWORD');

        $this->seed(\Database\Seeders\AdminSeeder::class);
    }
}
