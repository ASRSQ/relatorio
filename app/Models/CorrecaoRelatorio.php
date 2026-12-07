<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CorrecaoRelatorio extends Model
{
    protected $table = 'correcoes_relatorio';
    protected $guarded = [];

    public function relatorio(): BelongsTo { return $this->belongsTo(EstagioRelatorio::class, 'relatorio_id'); }
}
