<?php

namespace App\Modules\CRM\Models;

use App\Modules\CRM\Enums\PromotionStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    protected $table = 'promotions';

    protected $primaryKey = 'id_promotion';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'kode_promo',
        'nama_promo',
        'tipe_diskon',
        'nilai_diskon',
        'min_belanja',
        'target_pelanggan',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nilai_diskon' => 'decimal:2',
            'min_belanja' => 'decimal:2',
            'tanggal_mulai' => 'date:Y-m-d',
            'tanggal_selesai' => 'date:Y-m-d',
        ];
    }

    public function isActiveOn(?CarbonInterface $date = null): bool
    {
        if ($this->status !== PromotionStatus::Aktif->value) {
            return false;
        }

        $checkDate = ($date ?? now())->toDateString();

        return $this->tanggal_mulai->toDateString() <= $checkDate
            && $this->tanggal_selesai->toDateString() >= $checkDate;
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if ($search === null || trim($search) === '') {
            return $query;
        }

        $term = '%'.trim($search).'%';

        return $query->where(function (Builder $q) use ($term): void {
            $q->where('kode_promo', 'like', $term)
                ->orWhere('nama_promo', 'like', $term);
        });
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        if ($status === null || trim($status) === '') {
            return $query;
        }

        return $query->where('status', $status);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeTarget(Builder $query, ?string $target): Builder
    {
        if ($target === null || trim($target) === '') {
            return $query;
        }

        return $query->where('target_pelanggan', $target);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeTipeDiskon(Builder $query, ?string $tipeDiskon): Builder
    {
        if ($tipeDiskon === null || trim($tipeDiskon) === '') {
            return $query;
        }

        return $query->where('tipe_diskon', $tipeDiskon);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActiveOn(Builder $query, ?CarbonInterface $date = null): Builder
    {
        $checkDate = ($date ?? now())->toDateString();

        return $query
            ->where('status', PromotionStatus::Aktif->value)
            ->whereDate('tanggal_mulai', '<=', $checkDate)
            ->whereDate('tanggal_selesai', '>=', $checkDate);
    }
}
