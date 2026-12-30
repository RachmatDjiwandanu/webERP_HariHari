<?php

namespace App\Modules\CRM\Models;

use App\Modules\CRM\Enums\CustomerType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $table = 'customers';

    protected $primaryKey = 'id_customer';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'kode_customer',
        'nama_customer',
        'no_telepon',
        'email',
        'alamat',
        'tipe_pelanggan',
        'poin_member',
        'tanggal_daftar',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'poin_member' => 'integer',
            'tanggal_daftar' => 'date:Y-m-d',
        ];
    }

    public function isMember(): bool
    {
        return $this->tipe_pelanggan === CustomerType::Member->value;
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
            $q->where('kode_customer', 'like', $term)
                ->orWhere('nama_customer', 'like', $term)
                ->orWhere('no_telepon', 'like', $term)
                ->orWhere('email', 'like', $term);
        });
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeTipe(Builder $query, ?string $tipe): Builder
    {
        if ($tipe === null || trim($tipe) === '') {
            return $query;
        }

        return $query->where('tipe_pelanggan', $tipe);
    }
}
