<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\ManagementPeriod;
use App\Models\Member;
use App\Models\Position;
use App\Models\PositionAssignment;
use App\Models\Program;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Aturan yang dijaga: "Data periode lama tidak boleh hilang atau tertimpa oleh periode baru."
 * Aktivasi periode hanya memindahkan status, seluruh baris lama harus tetap ada.
 */
class PeriodHistoryTest extends TestCase
{
    use RefreshDatabase;

    private ManagementPeriod $old;

    private ManagementPeriod $new;

    private function superAdmin(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create(['email' => 'super@example.test']);
        $user->roles()->attach(Role::where('code', 'super-admin')->value('id'));

        return $user->fresh();
    }

    /** Periode lama beserta struktur, program, dan transaksinya. */
    private function seedOldPeriod(): void
    {
        $this->old = ManagementPeriod::create([
            'name' => 'Kepengurusan 2024/2025',
            'code' => 'PER-2024',
            'year_start' => 2024,
            'year_end' => 2025,
            'status' => 'active',
        ]);

        $this->new = ManagementPeriod::create([
            'name' => 'Kepengurusan 2025/2026',
            'code' => 'PER-2025',
            'year_start' => 2025,
            'year_end' => 2026,
            'status' => 'draft',
        ]);

        $member = Member::create(['nim' => '20210001', 'full_name' => 'Anggota Lama', 'batch' => 2021]);

        $department = Department::create([
            'management_period_id' => $this->old->getKey(),
            'name' => 'Departemen Akademik Lama',
            'code' => 'DAK',
            'slug' => 'departemen-akademik-lama',
        ]);

        $position = Position::create([
            'management_period_id' => $this->old->getKey(),
            'name' => 'Ketua Departemen Akademik',
            'code' => 'KORDAK',
            'tier' => 'kepala_departemen',
            'department_id' => $department->getKey(),
        ]);

        PositionAssignment::create([
            'position_id' => $position->getKey(),
            'member_id' => $member->getKey(),
            'management_period_id' => $this->old->getKey(),
            'started_at' => '2024-01-10',
        ]);

        Program::create([
            'code' => 'PROG-LAMA',
            'name' => 'Workshop Lama',
            'slug' => 'workshop-lama',
            'management_period_id' => $this->old->getKey(),
        ]);

        $category = FinanceCategory::create(['name' => 'Iuran Lama', 'type' => 'income', 'code' => 'INC-LAMA']);

        FinanceTransaction::create([
            'code' => 'TRX-LAMA',
            'management_period_id' => $this->old->getKey(),
            'type' => 'income',
            'finance_category_id' => $category->getKey(),
            'transaction_date' => '2024-03-01',
            'amount' => 150000,
            'description' => 'Iuran anggota periode lama',
        ]);
    }

    /** @return array<string, int> */
    private function oldDataSnapshot(): array
    {
        return [
            'departments' => Department::where('management_period_id', $this->old->getKey())->count(),
            'positions' => Position::where('management_period_id', $this->old->getKey())->count(),
            'assignments' => PositionAssignment::where('management_period_id', $this->old->getKey())->count(),
            'programs' => Program::where('management_period_id', $this->old->getKey())->count(),
            'transactions' => FinanceTransaction::where('management_period_id', $this->old->getKey())->count(),
        ];
    }

    public function test_activating_a_new_period_archives_the_old_one_without_touching_its_data(): void
    {
        $this->seedOldPeriod();
        $before = $this->oldDataSnapshot();

        $this->actingAs($this->superAdmin())
            ->patch('/admin/periode/' . $this->new->getKey() . '/activate')
            ->assertRedirect(route('admin.periods.show', $this->new));

        $this->assertSame([
            'departments' => 1, 'positions' => 1, 'assignments' => 1, 'programs' => 1, 'transactions' => 1,
        ], $before);
        $this->assertSame($before, $this->oldDataSnapshot(), 'Data periode lama berubah setelah aktivasi.');

        $this->assertSame('archived', $this->old->fresh()->status);
        $this->assertSame('active', $this->new->fresh()->status);
        $this->assertSame(1, ManagementPeriod::where('status', 'active')->count());
        $this->assertNotNull(ManagementPeriod::find($this->old->getKey()), 'Periode lama terhapus.');
    }

    public function test_current_period_and_public_board_follow_the_new_activation(): void
    {
        $this->seedOldPeriod();

        $this->assertSame($this->old->getKey(), ManagementPeriod::current()->getKey());

        $this->actingAs($this->superAdmin())
            ->patch('/admin/periode/' . $this->new->getKey() . '/activate');

        $this->assertSame($this->new->getKey(), ManagementPeriod::current()->getKey());
        $this->assertSame($this->old->getKey(), Department::find($this->old->departments()->value('id'))->management_period_id);
    }

    public function test_archived_period_stays_listed_and_openable_as_history(): void
    {
        $this->seedOldPeriod();
        $admin = $this->superAdmin();

        $this->actingAs($admin)->patch('/admin/periode/' . $this->new->getKey() . '/activate');

        $this->actingAs($admin)->get('/admin/periode')
            ->assertOk()
            ->assertSee('Kepengurusan 2024/2025')
            ->assertSee('Kepengurusan 2025/2026');

        $this->actingAs($admin)->get('/admin/periode/' . $this->old->getKey())
            ->assertOk()
            ->assertSee('Departemen Akademik Lama');
    }

    public function test_only_a_single_active_period_may_exist(): void
    {
        $this->seedOldPeriod();
        $admin = $this->superAdmin();

        $third = ManagementPeriod::create([
            'name' => 'Kepengurusan 2026/2027',
            'code' => 'PER-2026',
            'year_start' => 2026,
            'year_end' => 2027,
            'status' => 'draft',
        ]);

        $this->actingAs($admin)->patch('/admin/periode/' . $this->new->getKey() . '/activate');
        $this->actingAs($admin)->patch('/admin/periode/' . $third->getKey() . '/activate');

        $this->assertSame('archived', $this->old->fresh()->status);
        $this->assertSame('archived', $this->new->fresh()->status);
        $this->assertSame('active', $third->fresh()->status);
        $this->assertSame(1, ManagementPeriod::where('status', 'active')->count());
    }

    public function test_reactivating_an_old_period_keeps_the_newer_history_intact(): void
    {
        $this->seedOldPeriod();
        $admin = $this->superAdmin();

        $this->actingAs($admin)->patch('/admin/periode/' . $this->new->getKey() . '/activate');
        $this->actingAs($admin)->patch('/admin/periode/' . $this->old->getKey() . '/activate');

        $this->assertSame('active', $this->old->fresh()->status);
        $this->assertSame('archived', $this->new->fresh()->status);
        $this->assertSame(1, Program::where('management_period_id', $this->old->getKey())->count());
    }

    public function test_non_draft_periods_cannot_be_deleted(): void
    {
        $this->seedOldPeriod();
        $admin = $this->superAdmin();

        $this->actingAs($admin)->patch('/admin/periode/' . $this->new->getKey() . '/activate');

        $this->actingAs($admin)->delete('/admin/periode/' . $this->old->getKey())
            ->assertSessionHas('error');
        $this->assertDatabaseHas('management_periods', ['id' => $this->old->getKey(), 'deleted_at' => null]);

        $this->actingAs($admin)->delete('/admin/periode/' . $this->new->getKey())
            ->assertSessionHas('error');
        $this->assertDatabaseHas('management_periods', ['id' => $this->new->getKey(), 'deleted_at' => null]);
    }

    public function test_empty_draft_period_can_still_be_deleted(): void
    {
        $this->seedOldPeriod();

        $empty = ManagementPeriod::create([
            'name' => 'Draft Kosong',
            'code' => 'PER-KOSONG',
            'year_start' => 2030,
            'year_end' => 2031,
            'status' => 'draft',
        ]);

        $this->actingAs($this->superAdmin())
            ->delete('/admin/periode/' . $empty->getKey())
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('management_periods', ['id' => $empty->getKey(), 'deleted_at' => null]);
        $this->assertSame(1, Program::where('management_period_id', $this->old->getKey())->count());
    }

    public function test_activating_the_period_that_is_already_active_is_refused(): void
    {
        $this->seedOldPeriod();

        $this->actingAs($this->superAdmin())
            ->patch('/admin/periode/' . $this->old->getKey() . '/activate')
            ->assertSessionHas('error');

        $this->assertSame('active', $this->old->fresh()->status);
        $this->assertSame('draft', $this->new->fresh()->status);
    }
}
