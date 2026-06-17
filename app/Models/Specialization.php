<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Medical specialization credential, e.g. "Sp.PD" (Internal Medicine),
 * "Sp.A" (Pediatrics), "Sp.JP" (Cardiology).
 *
 * @property int    $id
 * @property string $name
 * @property string|null $description
 */
class Specialization extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description'];

    public function doctors(): HasMany
    {
        return $this->hasMany(Doctor::class);
    }
}