<?php

use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    config(['database.connections.handoff_migration' => [
        'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
    ]]);
});

afterEach(function (): void {
    DB::purge('handoff_migration');
});

it('installs delivery history over existing tasks without rewriting their data', function (): void {
    $migration = 'database/migrations/2026_12_01_152705_create_task_handoffs_table.php';
    $previousMigrations = array_values(array_filter(
        glob(database_path('migrations/*.php')),
        fn (string $path): bool => basename($path) < basename($migration),
    ));
    $this->artisan('migrate', [
        '--database' => 'handoff_migration', '--path' => $previousMigrations, '--realpath' => true, '--force' => true,
    ])->assertSuccessful();
    $database = DB::connection('handoff_migration');
    $projectId = $database->table('projects')->insertGetId(['name' => 'Existing project']);
    $taskId = $database->table('tasks')->insertGetId([
        'name' => 'Existing task', 'description' => 'Keep the original details.', 'project_id' => $projectId,
        'assignee' => 'agent', 'status' => 'in_review', 'due_date' => '2026-12-05',
    ]);
    $original = (array) $database->table('tasks')->find($taskId);

    $this->artisan('migrate', [
        '--database' => 'handoff_migration', '--path' => $migration, '--force' => true,
    ])->assertSuccessful();
    expect($database->table('task_handoffs')->count())->toBe(0);
    expect((array) $database->table('tasks')->find($taskId))->toBe($original);

    $this->artisan('migrate:rollback', [
        '--database' => 'handoff_migration', '--path' => $migration, '--step' => 1, '--force' => true,
    ])->assertSuccessful();
    expect($database->getSchemaBuilder()->hasTable('task_handoffs'))->toBeFalse();
    expect((array) $database->table('tasks')->find($taskId))->toBe($original);
});
