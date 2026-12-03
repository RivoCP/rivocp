<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class DirectiveSnippet extends Model
{
    use RecordsDatalog;

    protected $table = 'directive_snippets';

    protected $primaryKey = 'directive_snippets_id';

    public $timestamps = false;

    protected $guarded = ['directive_snippets_id'];
}
