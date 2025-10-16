<?php

namespace App\Models;
use CodeIgniter\Model;

class RubricModel extends Model
{
    protected $table = 'rubrics';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'assessment_id',
        'section',
        'criteria',
        'weight',
        'scales',
        'marks',
        'created_at',
        'updated_at'
    ];

    protected $useTimestamps = true;
}
