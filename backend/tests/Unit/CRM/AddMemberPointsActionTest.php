<?php

namespace Tests\Unit\CRM;

use App\Modules\CRM\Actions\AddMemberPointsAction;
use App\Modules\CRM\Enums\CustomerType;
use App\Modules\CRM\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AddMemberPointsActionTest extends TestCase
{
    use RefreshDatabase;

    private AddMemberPointsAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->action = new AddMemberPointsAction;
    }

    public function test_calculates_one_point_per_ten_thousand_rupiah_floored(): void
    {
        $this->assertSame(0, $this->action->calculateEarnedPoints(0));
        $this->assertSame(0, $this->action->calculateEarnedPoints(9999.99));
        $this->assertSame(1, $this->action->calculateEarnedPoints(10000));
        $this->assertSame(2, $this->action->calculateEarnedPoints(29999));
        $this->assertSame(10, $this->action->calculateEarnedPoints(105000));
    }

    public function test_awards_points_only_to_member_customers(): void
    {
        $member = Customer::query()->create([
            'kode_customer' => 'MBR-0001',
            'nama_customer' => 'Rina Member',
            'tipe_pelanggan' => CustomerType::Member->value,
            'poin_member' => 5,
        ]);

        $umum = Customer::query()->create([
            'kode_customer' => 'CUST-0001',
            'nama_customer' => 'Andi Umum',
            'tipe_pelanggan' => CustomerType::Umum->value,
            'poin_member' => 0,
        ]);

        $memberEarned = $this->action->awardFromTransaction($member, 75000);
        $umumEarned = $this->action->awardFromTransaction($umum, 75000);

        $this->assertSame(7, $memberEarned);
        $this->assertSame(12, $member->poin_member);
        $this->assertSame(0, $umumEarned);
        $this->assertSame(0, $umum->fresh()->poin_member);
    }

    public function test_adds_and_redeems_member_points_with_insufficient_balance_guard(): void
    {
        $member = Customer::query()->create([
            'kode_customer' => 'MBR-0002',
            'nama_customer' => 'Dedi Member',
            'tipe_pelanggan' => CustomerType::Member->value,
            'poin_member' => 20,
        ]);

        $afterAdd = $this->action->adjustPoints($member, 'add', 15);
        $this->assertSame(35, $afterAdd->poin_member);

        $afterRedeem = $this->action->adjustPoints($afterAdd, 'redeem', 10);
        $this->assertSame(25, $afterRedeem->poin_member);

        $this->expectException(ValidationException::class);
        $this->action->adjustPoints($afterRedeem, 'redeem', 30);
    }

    public function test_rejects_point_adjustment_for_non_member(): void
    {
        $umum = Customer::query()->create([
            'kode_customer' => 'CUST-0002',
            'nama_customer' => 'Bambang Umum',
            'tipe_pelanggan' => CustomerType::Umum->value,
            'poin_member' => 0,
        ]);

        $this->expectException(ValidationException::class);
        $this->action->adjustPoints($umum, 'add', 10);
    }
}
