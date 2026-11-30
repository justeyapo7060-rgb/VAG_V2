<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Ex-« Formation » : un module regroupe plusieurs parcours (ex. Cuisine professionnelle). */
class Module extends Model
{
    use HasUuids;

    protected $primaryKey = 'id_module';

    protected $keyType = 'string';

    protected $fillable = [
        'intitule',
        'description',
    ];

    public function parcours()
    {
        return $this->hasMany(Parcours::class, 'id_module', 'id_module');
    }
}
