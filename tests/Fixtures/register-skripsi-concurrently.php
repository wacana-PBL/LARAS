<?php

use App\Models\Mahasiswa;
use App\Services\PersyaratanSkripsi;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

DB::statement("set application_name = 'laras-skripsi-race-".($argv[2] === 'hold' ? 'first' : 'second')."'");
if ($argv[2] === 'hold') {
    DB::listen(function (QueryExecuted $query) {
        if (str_contains($query->sql, 'mahasiswas') && str_contains($query->sql, 'for update')) {
            echo "LOCKED\n";
            flush();
            fgets(STDIN);
        }
    });
}

try {
    app(PersyaratanSkripsi::class)->daftarkan(Mahasiswa::findOrFail((int) $argv[1]));
    echo "CREATED\n";
} catch (ValidationException $exception) {
    echo 'BLOCKED '.json_encode($exception->errors())."\n";
}
