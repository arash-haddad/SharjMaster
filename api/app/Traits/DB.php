<?php

namespace App\Traits;

use App\Models\Sequence;
use Exception;

trait DB
{
    ### setIdAttribute
    public function setIdAttribute($value)
    {
        $this->attributes['id'] = $value ?:
            $this->attributes[$this->primaryKey ?? 'id'] ??
            self::randomId($this->table ?? get_class($this));
    }
    ### randomId
    public static function randomId($table = null, $try = 0)
    {
        if ($try > 50) {
            throw new Exception("Cannot Create ID");
        }
        try {
            $id = $try > 5 ? crc32(time() . rand()) * 10000000000 + crc32(time() . rand()) : crc32(time() . rand());
            Sequence::insertGetId([
                'uuid' => $id,
                'table' => $table,
            ]);
            return $id;
        } catch (\Throwable $e) {
            return self::randomId($table, $try + 1);
        }
    }
    ### store
    public static function store($data, $id = null)
    {
        $stmt = new static;
        if ($id) {
            $stmt->find($id);
        }
        foreach ($data as $key => $val) {
            if (is_array($stmt->fillable) && !in_array($key, $stmt->fillable)) {
                continue;
            }
            if (is_array($stmt->guarded) && in_array($key, $stmt->guarded)) {
                continue;
            }
            $stmt->{$key} = $val;
        }
        $id = $stmt->primaryKey ?? 'id';
        if (empty($stmt->{$id})) {
            $stmt->{$id} = $stmt->randomId();
        }
        dd($stmt);
        return $stmt->save();
    }
    ### getTranslatables
    public static function getTranslatables()
    {
        return (new static)->translatable ?? [];
    }
}
