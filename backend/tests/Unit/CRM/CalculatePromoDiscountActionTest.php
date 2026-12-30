<?php

namespace Tests\Unit\CRM;

use App\Modules\CRM\Actions\CalculatePromoDiscountAction;
use App\Modules\CRM\Enums\CustomerType;
use App\Modules\CRM\Enums\DiscountType;
use App\Modules\CRM\Enums\PromotionStatus;
use App\Modules\CRM\Enums\PromotionTarget;
use App\Modules\CRM\Models\Customer;
use App\Modules\CRM\Models\Promotion;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalculatePromoDiscountActionTest extends TestCase
{
    use RefreshDatabase;

    private CalculatePromoDiscountAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->action = new CalculatePromoDiscountAction;
    }

    public function test_calculates_percentage_discount_for_eligible_member(): void
    {
        $member = Customer::query()->create([
            'kode_customer' => 'MBR-0001',
            'nama_customer' => 'Budi Member',
            'tipe_pelanggan' => CustomerType::Member->value,
            'poin_member' => 10,
            'tanggal_daftar' => '2026-12-01',
        ]);

        $promo = Promotion::query()->create([
            'kode_promo' => 'MEMBER10',
            'nama_promo' => 'Diskon Member 10%',
            'tipe_diskon' => DiscountType::Persen->value,
            'nilai_diskon' => 10,
            'min_belanja' => 50000,
            'target_pelanggan' => PromotionTarget::Member->value,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'status' => PromotionStatus::Aktif->value,
        ]);

        $result = $this->action->calculate('member10', 120000, $member, Carbon::parse('2026-12-15'));

        $this->assertTrue($result->eligible);
        $this->assertSame($promo->id_promotion, $result->promotion?->id_promotion);
        $this->assertSame(12000.0, $result->discountAmount);
        $this->assertSame(108000.0, $result->totalAfterDiscount);
        $this->assertNull($result->reason);
    }

    public function test_caps_nominal_discount_at_total_belanja(): void
    {
        $promo = Promotion::query()->create([
            'kode_promo' => 'VOUCHER50K',
            'nama_promo' => 'Voucher 50K',
            'tipe_diskon' => DiscountType::Nominal->value,
            'nilai_diskon' => 50000,
            'min_belanja' => 0,
            'target_pelanggan' => PromotionTarget::Semua->value,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'status' => PromotionStatus::Aktif->value,
        ]);

        $result = $this->action->calculate($promo, 30000, null, Carbon::parse('2026-12-15'));

        $this->assertTrue($result->eligible);
        $this->assertSame(30000.0, $result->discountAmount);
        $this->assertSame(0.0, $result->totalAfterDiscount);
    }

    public function test_rejects_inactive_upcoming_expired_min_spend_and_non_member_promos(): void
    {
        $umum = Customer::query()->create([
            'kode_customer' => 'CUST-0001',
            'nama_customer' => 'Pelanggan Umum',
            'tipe_pelanggan' => CustomerType::Umum->value,
        ]);

        $inactive = Promotion::query()->create([
            'kode_promo' => 'INACTIVE',
            'nama_promo' => 'Promo Nonaktif',
            'tipe_diskon' => DiscountType::Nominal->value,
            'nilai_diskon' => 5000,
            'min_belanja' => 0,
            'target_pelanggan' => PromotionTarget::Semua->value,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'status' => PromotionStatus::Nonaktif->value,
        ]);

        $memberOnly = Promotion::query()->create([
            'kode_promo' => 'VIPONLY',
            'nama_promo' => 'Promo Khusus Member',
            'tipe_diskon' => DiscountType::Persen->value,
            'nilai_diskon' => 15,
            'min_belanja' => 100000,
            'target_pelanggan' => PromotionTarget::Member->value,
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-20',
            'status' => PromotionStatus::Aktif->value,
        ]);

        $notFoundResult = $this->action->calculate('TIDAKADA', 100000);
        $this->assertFalse($notFoundResult->eligible);

        $inactiveResult = $this->action->calculate($inactive, 100000, null, Carbon::parse('2026-12-15'));
        $this->assertFalse($inactiveResult->eligible);
        $this->assertStringContainsString('aktif', (string) $inactiveResult->reason);

        $upcomingResult = $this->action->calculate($memberOnly, 200000, null, Carbon::parse('2026-12-05'));
        $this->assertFalse($upcomingResult->eligible);
        $this->assertStringContainsString('belum', (string) $upcomingResult->reason);

        $expiredResult = $this->action->calculate($memberOnly, 200000, null, Carbon::parse('2026-12-25'));
        $this->assertFalse($expiredResult->eligible);
        $this->assertStringContainsString('melewati', (string) $expiredResult->reason);

        $nonMemberResult = $this->action->calculate($memberOnly, 200000, $umum, Carbon::parse('2026-12-15'));
        $this->assertFalse($nonMemberResult->eligible);
        $this->assertStringContainsString('member', (string) $nonMemberResult->reason);

        $member = Customer::query()->create([
            'kode_customer' => 'MBR-0002',
            'nama_customer' => 'Siti Member',
            'tipe_pelanggan' => CustomerType::Member->value,
        ]);

        $belowMinResult = $this->action->calculate($memberOnly, 50000, $member, Carbon::parse('2026-12-15'));
        $this->assertFalse($belowMinResult->eligible);
        $this->assertStringContainsString('Minimal belanja', (string) $belowMinResult->reason);
    }

    public function test_returns_eligible_promotions_sorted_by_highest_discount_descending(): void
    {
        $member = Customer::query()->create([
            'kode_customer' => 'MBR-0001',
            'nama_customer' => 'Ani Member',
            'tipe_pelanggan' => CustomerType::Member->value,
        ]);

        Promotion::query()->create([
            'kode_promo' => 'FLAT5K',
            'nama_promo' => 'Potongan 5K',
            'tipe_diskon' => DiscountType::Nominal->value,
            'nilai_diskon' => 5000,
            'min_belanja' => 20000,
            'target_pelanggan' => PromotionTarget::Semua->value,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'status' => PromotionStatus::Aktif->value,
        ]);

        Promotion::query()->create([
            'kode_promo' => 'MEMBER20',
            'nama_promo' => 'Diskon Member 20%',
            'tipe_diskon' => DiscountType::Persen->value,
            'nilai_diskon' => 20,
            'min_belanja' => 50000,
            'target_pelanggan' => PromotionTarget::Member->value,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'status' => PromotionStatus::Aktif->value,
        ]);

        Promotion::query()->create([
            'kode_promo' => 'HIGHMIN',
            'nama_promo' => 'Minimal 500K',
            'tipe_diskon' => DiscountType::Nominal->value,
            'nilai_diskon' => 100000,
            'min_belanja' => 500000,
            'target_pelanggan' => PromotionTarget::Semua->value,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'status' => PromotionStatus::Aktif->value,
        ]);

        $eligible = $this->action->getEligiblePromotions(100000, $member, Carbon::parse('2026-12-15'));

        $this->assertCount(2, $eligible);
        $this->assertSame('MEMBER20', $eligible[0]->promotion?->kode_promo);
        $this->assertSame(20000.0, $eligible[0]->discountAmount);
        $this->assertSame('FLAT5K', $eligible[1]->promotion?->kode_promo);
        $this->assertSame(5000.0, $eligible[1]->discountAmount);
    }
}
