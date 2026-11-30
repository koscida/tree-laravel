<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FileMapping extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'file_upload_id',
        'column_idx',
        'map_kind',
        'relationship_id',
        'name_part_id',
        'milestone_id',
        'date_part_id',
        'record_label_id',
        'source_part_id',
    ];

    public static function getMappings()
    {
        return [
            'surnames' => [
                'map_kind' => 'relationship',
                'relationship_id' => [1, 6, 17],
                'name_part_id' => [2, 3]
            ],
            'sources' => [
                'map_kind' => 'source',
            ]
        ];
    }

    public static function getMappingObjects($mapping)
    {
        $objMappings = FileMapping::getMappings();

        $objs = [];

        $parts = [
            'relationship_id',
            'name_part_id',
            'milestone_id',
            'date_part_id',
            'record_label_id',
            'source_part_id'
        ];

        foreach($objMappings as $obj => $map) {
            if($map['map_kind'] == $mapping->map_kind)
            {
                $pass = true;
                foreach($parts as $part) {
                    if($mapping->$part
                        && $mapping->$part != null
                        && array_key_exists($part, $map)
                        && !in_array((int) $mapping->$part, $map[$part], true))
                    {
                        $pass = false;
                    }
                }

                if($pass) {
                    $objs[] = $obj;
                }
            }
        }

        return $objs;
    }
}
