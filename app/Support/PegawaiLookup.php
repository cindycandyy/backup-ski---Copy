<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;

/** Batch-fetch User by NIK, keyBy NIK -- hindari query per-baris (N+1) di endpoint "data" admin. */
class PegawaiLookup
{
    /**
     * @param  iterable<string>  $nikList
     * @return Collection<string, User>
     */
    public static function byNik(iterable $nikList): Collection
    {
        return User::whereIn('nik', $nikList)->get()->keyBy('nik');
    }
}
