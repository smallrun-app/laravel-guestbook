<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class FirstStartTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        // An app with an empty storage folder and no database file.
        $this->folder = sys_get_temp_dir().'/guestbook-'.uniqid();
        File::makeDirectory("$this->folder/app", recursive: true);
        $this->app->useStoragePath($this->folder);
        config(['app.key' => null, 'database.connections.sqlite.database' => "$this->folder/test.sqlite"]);
        DB::purge();
    }

    protected function tearDown(): void
    {
        DB::purge();
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_the_first_request_makes_the_key_and_the_tables_and_later_ones_keep_them(): void
    {
        $this->get('/')->assertOk();

        $key = File::get("$this->folder/app/app.key");
        $this->assertStringStartsWith('base64:', $key);
        DB::table('messages')->insert(['user_id' => 'ann', 'user_name' => 'Ann', 'body' => 'Hello', 'created_at' => now()]);

        config(['app.key' => null]);
        $this->get('/')->assertOk()->assertSee('Hello');
        $this->assertSame($key, config('app.key'));
        $this->assertStringEqualsFile("$this->folder/app/app.key", $key);
    }

    public function test_a_new_migration_runs_on_the_next_request(): void
    {
        $this->get('/healthz')->assertOk();

        // As if the migration came with a new deploy.
        DB::table('migrations')->delete();
        DB::statement('drop table messages');
        DB::statement('drop table recent_posts');

        $this->get('/healthz')->assertOk();
        $this->assertSame(1, DB::table('migrations')->count());
    }

    public function test_an_app_key_in_the_environment_is_used(): void
    {
        config(['app.key' => $key = 'base64:'.base64_encode(random_bytes(32))]);

        $this->get('/')->assertOk();
        $this->assertSame($key, config('app.key'));
        $this->assertFileDoesNotExist("$this->folder/app/app.key");
    }
}
