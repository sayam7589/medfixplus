<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NetworkDiagram extends Model
{
    protected $table = 'network_diagrams';

    protected $fillable = ['department_id', 'note', 'file_path', 'original_name', 'mime', 'size', 'uploaded_by', 'updated_by'];

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }
}
