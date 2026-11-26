<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Historial extends Model
{
    protected $table = 'historiales';

    protected $fillable = ['paciente_id', 'medico_id', 'fecha', 'motivo', 'diagnostico', 'tratamiento', 'observaciones'];

    protected function casts(): array
    {
        return ['fecha' => 'date:Y-m-d'];
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paciente_id');
    }

    public function medico(): BelongsTo
    {
        return $this->belongsTo(User::class, 'medico_id');
    }
}
