<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ForumDiskusi extends Model
{
    use SoftDeletes;

    protected $table = 'forum_diskusi';

    protected $fillable = [
        'pengajaran_id',
        'user_id',
        'parent_id',
        'judul',
        'isi',
    ];

    public function pengajaran() { return $this->belongsTo(Pengajaran::class); }
    public function user()       { return $this->belongsTo(User::class); }
    public function parent()     { return $this->belongsTo(ForumDiskusi::class, 'parent_id'); }
    public function replies()    { return $this->hasMany(ForumDiskusi::class, 'parent_id')->orderBy('created_at'); }

    public function isTopik(): bool
    {
        return $this->parent_id === null;
    }
}
