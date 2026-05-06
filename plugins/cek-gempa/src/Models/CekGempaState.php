<?php

namespace Plugins\CekGempa\Models;

use Illuminate\Database\Eloquent\Model;

class CekGempaState extends Model
{
    protected $guarded = ['id'];

    protected $table = 'cek_gempa_states';

    protected $casts = [
        'auto_send'    => 'boolean',
        'last_sent_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::created(fn ($m) => $m->clearCacheNode());
        static::updated(fn ($m) => $m->clearCacheNode());
        static::deleted(fn ($m) => $m->clearCacheNode());
    }

    public function clearCacheNode(): void
    {
        cache()->forget('cek_gempa_state_' . $this->device_id);
    }

    public function device()
    {
        return $this->belongsTo(\App\Models\Device::class, 'device_id', 'device_id');
    }
}
