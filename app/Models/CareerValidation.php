<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CareerValidation extends Model
{
    use HasFactory;

    protected $table = 'career_validations';

    protected $guarded = [];

    protected static function booted(): void
    {
        $syncAttributes = function (CareerValidation$model): void {
            if (!Schema::hasTable('career_validations')) {
                return;
            }

            $tableInfo    = DB::select('PRAGMA table_info(career_validations)');$validColumns = [];

            foreach ($tableInfo as$col) {
                $name           =$col->name;
                $validColumns[] =$name;

                if (in_array($name, ['id', 'created_at', 'updated_at'], true)) {
                    continue;
                }

                // Isi nilai default otomatis jika kolom lama di SQLite bersifat NOT NULL
                if ((int) $col->notnull === 1 && !isset($model->attributes[$name])) {
                    $type = strtolower((string)$col->type);
                    if (
                        str_contains($type, 'int') ||
                        str_contains($type, 'real') ||
                        str_contains($type, 'float') ||
                        str_contains($type, 'num') ||
                        str_contains($type, 'dec')
                    ) {
                        $model->attributes[$name] = 0;
                    } else {
                        $model->attributes[$name] = '';
                    }
                }
            }

            // Hapus key yang tidak ada di tabel agar tidak memicu "has no column named ..."
            foreach (array_keys($model->attributes) as$attrKey) {
                if (!in_array($attrKey,$validColumns, true)) {
                    unset($model->attributes[$attrKey]);
                }
            }
        };

        static::creating($syncAttributes);
        static::updating($syncAttributes);
    }
}