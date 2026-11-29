<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

/*
| Test arsitektur (Pest Arch): menjaga aturan MVC & best practice secara otomatis.
| Bila suatu hari ada kode yang melanggar, test ini langsung gagal.
*/

arch('tidak ada fungsi debug yang tertinggal')
    ->expect(['dd', 'dump', 'ddd', 'ray', 'var_dump', 'print_r'])
    ->not->toBeUsed();

arch('controller tipis: tidak memakai DB facade atau query mentah')
    ->expect('App\Http\Controllers')
    ->not->toUse([DB::class, 'Illuminate\Database\Query\Builder']);

arch('semua controller turunan base Controller')
    ->expect('App\Http\Controllers')
    ->classes()
    ->toExtend('App\Http\Controllers\Controller')
    ->ignoring('App\Http\Controllers\Controller');

arch('semua controller berakhiran "Controller"')
    ->expect('App\Http\Controllers')
    ->toHaveSuffix('Controller');

arch('validasi memakai Form Request')
    ->expect('App\Http\Requests')
    ->toExtend(FormRequest::class)
    ->toHaveSuffix('Request');

arch('semua model turunan Eloquent Model')
    ->expect('App\Models')
    ->classes()
    ->toExtend(Model::class);

arch('role & difficulty memakai PHP Enum')
    ->expect('App\Enums')
    ->toBeEnums();

arch('semua policy berakhiran "Policy"')
    ->expect('App\Policies')
    ->toHaveSuffix('Policy');

arch('action class punya method handle()')
    ->expect(['App\Actions\Recipes', 'App\Actions\Categories'])
    ->toHaveMethod('handle')
    ->toHaveSuffix('Action');

arch('model tidak bergantung pada controller atau request HTTP')
    ->expect('App\Models')
    ->not->toUse(['App\Http', 'Illuminate\Http\Request']);

arch('action tidak bergantung pada request HTTP (bisa dipakai ulang di mana saja)')
    ->expect('App\Actions')
    ->not->toUse('Illuminate\Http\Request');
