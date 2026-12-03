<?php

use Illuminate\Support\Facades\DB;

it('runs the MySQL session in UTC, so column defaults match Laravel', function () {
    $row = DB::selectOne('select now() as n, utc_timestamp() as u');

    expect($row->n)->toBe($row->u);
});
