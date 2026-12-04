<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Inventory_type extends Model
{
    use HasFactory;

    protected $table = 'inventory_type';

    protected $fillable = [
        'type_name',
        'type_group',
        'is_active',
        'is_computer',
        'sort_order',
    ];

    protected $casts = [
        'type_group'  => 'integer',
        'is_active'   => 'boolean',
        'is_computer' => 'boolean',
    ];

    /** ประเภทที่เลือกได้ในฟอร์ม เรียงตามกลุ่มและลำดับ */
    public function scopeSelectable($query)
    {
        return $query->where('is_active', true)->orderBy('type_group')->orderBy('sort_order')->orderBy('id');
    }

    public function isOther(): bool
    {
        return (int) $this->type_group === \App\Support\InventoryTypeCatalog::GROUP_OTHER;
    }

    public function groupLabel(): string
    {
        return \App\Support\InventoryTypeCatalog::groupLabel($this->type_group);
    }
}
