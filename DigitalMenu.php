<?php

namespace App\Models;

use App\Services\QrCode;
use Illuminate\Database\Eloquent\Model;

class DigitalMenu extends Model
{
    protected $fillable = ['name', 'tagline'];

    public function items()
    {
        return $this->hasMany(MenuItem::class);
    }

    public function getAvailableItems()
    {
        return $this->items()->with('components')->get()->filter(fn ($item) => $item->effectiveAvailable());
    }

    public function getQrUrlAttribute(): string
    {
        return rtrim(config('app.url'), '/').'/menu';
    }

    public function generateQR(): string
    {
        return (new QrCode)->svg($this->qr_url, $this->name);
    }

    public static function current(): self
    {
        return self::unguarded(fn () => self::firstOrCreate(['id' => 1], ['name' => 'Crema & Co.', 'tagline' => 'Sip through the Crema']));
    }
}
