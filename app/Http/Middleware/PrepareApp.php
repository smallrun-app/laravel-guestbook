<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Database\QueryException;
use Illuminate\Encryption\Encrypter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes the APP_KEY, the database and its tables on the first request, and
 * runs new migrations on the first request after a deploy.
 */
class PrepareApp
{
    public function __construct(private Migrator $migrator) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->isReady()) {
            $this->prepare();
        }

        return $next($request);
    }

    private function isReady(): bool
    {
        return $this->loadKey() && $this->isMigrated();
    }

    /** The first requests may come together: one prepares, the others wait. */
    private function prepare(): void
    {
        $lock = fopen(storage_path('app/prepare.lock'), 'c');
        flock($lock, LOCK_EX);

        try {
            if (! $this->loadKey()) {
                $key = 'base64:'.base64_encode(Encrypter::generateKey(config('app.cipher')));
                File::replace($this->keyFile(), $key, 0600);
                $this->loadKey();
            }

            if (! $this->isMigrated()) {
                Artisan::call('migrate', ['--force' => true]);
            }
        } finally {
            fclose($lock);
        }
    }

    /** An APP_KEY in the environment wins over the one the app made. */
    private function loadKey(): bool
    {
        if (! config('app.key') && File::exists($this->keyFile())) {
            config(['app.key' => File::get($this->keyFile())]);
        }

        return (bool) config('app.key');
    }

    private function keyFile(): string
    {
        return storage_path('app/app.key');
    }

    private function isMigrated(): bool
    {
        try {
            if (! $this->migrator->repositoryExists()) {
                return false;
            }
        } catch (QueryException) {
            return false; // There is no database file yet.
        }

        $files = $this->migrator->getMigrationFiles(database_path('migrations'));

        return array_diff(array_keys($files), $this->migrator->getRepository()->getRan()) === [];
    }
}
