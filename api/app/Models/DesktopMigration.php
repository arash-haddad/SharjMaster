<?php

namespace App\Models;

use App\Traits\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DesktopMigration extends Model
{
    use HasFactory;
    use DB;

    protected $primaryKey = "migrate_id";
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'migrate_id',
        'title',
        'status',
        'runat',
        'batch',
        'system_version',
        'sql',
    ];
}
