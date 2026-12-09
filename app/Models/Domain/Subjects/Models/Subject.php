<?php

namespace App\Models\Domain\Subjects\Models;

use Database\Factories\Domain\Subjects\Models\SubjectFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    /** @use HasFactory<SubjectFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['school_id', 'name', 'code'];
}
