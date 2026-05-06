<?php

namespace Plugins\CekGempa\Models;

use Illuminate\Database\Eloquent\Model;

class CekGempaTarget extends Model
{
    protected $guarded = ['id'];

    protected $table = 'cek_gempa_targets';

    protected static function booted(): void
    {
        static::created(fn ($m) => $m->clearCacheNode());
        static::updated(fn ($m) => $m->clearCacheNode());
        static::deleted(fn ($m) => $m->clearCacheNode());
    }

    public function clearCacheNode(): void
    {
        // Signal Node.js to reload targets for this device
        cache()->forget('cek_gempa_targets_' . $this->device_id);
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function device()
    {
        return $this->belongsTo(\App\Models\Device::class, 'device_id', 'device_id');
    }
}
