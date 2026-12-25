<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiModel extends Model
{
    use HasFactory;

    protected $fillable = [
        'config_id',
        'model_name',
    ];

    public function config()
    {
        return $this->belongsTo(AiModelConfig::class, 'config_id');
    }
}