<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class BackupService
{
    public function __construct(private ActivityLogger $activity) {}

    public function directory(): string
    {
        $directory = storage_path(app()->environment('testing') ? 'app/backups-testing' : 'app/backups');

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        return $directory;
    }

    public function make(string $description = 'Manual backup'): string
    {
        $fileName = 'Al_Qayyum_Electronics_Backup_'.now()->format('Y-m-d').'.sql';
        $path = $this->directory().DIRECTORY_SEPARATOR.$fileName;

        if (file_exists($path)) {
            $fileName = 'Al_Qayyum_Electronics_Backup_'.now()->format('Y-m-d_H-i-s').'.sql';
            $path = $this->directory().DIRECTORY_SEPARATOR.$fileName;
        }

        $counter = 1;
        while (file_exists($path)) {
            $fileName = 'Al_Qayyum_Electronics_Backup_'.now()->format('Y-m-d_H-i-s').'_'.str_pad((string) $counter, 2, '0', STR_PAD_LEFT).'.sql';
            $path = $this->directory().DIRECTORY_SEPARATOR.$fileName;
            $counter++;
        }

        $this->writeDump($path);
        Setting::setValue('last_backup_at', now()->toDateTimeString());
        $this->activity->record(ActivityLog::BACKUP_MADE, $description.' — '.$fileName);

        return $path;
    }

    /**
     * @return array{name: string, path: string, created_at: Carbon}|null
     */
    public function latest(): ?array
    {
        $files = $this->files();

        if ($files === []) {
            return null;
        }

        $path = $files[0];

        return [
            'name' => basename($path),
            'path' => $path,
            'created_at' => Carbon::createFromTimestamp((int) filemtime($path), config('app.timezone')),
        ];
    }

    public function isStale(): bool
    {
        $latest = $this->latest();

        return $latest === null || $latest['created_at']->lt(now()->subDays(7));
    }

    public function restore(UploadedFile $file): void
    {
        $this->make('Automatic backup before restore');

        $sql = File::get($file->getRealPath());

        if (! is_string($sql) || trim($sql) === '') {
            throw new RuntimeException('The backup file is empty.');
        }

        $this->import($sql);
        $this->activity->record(ActivityLog::BACKUP_RESTORED, 'Backup file restored.');
    }

    /**
     * @return list<string>
     */
    public function files(): array
    {
        $files = glob($this->directory().DIRECTORY_SEPARATOR.'*.sql') ?: [];
        $files = array_filter($files, function (string $path): bool {
            $name = basename($path);

            return preg_match('/^(?:backup_|Al_Qayyum_Electronics_Backup_).+\.sql$/', $name) === 1;
        });
        usort($files, fn (string $left, string $right) => filemtime($right) <=> filemtime($left));

        return array_values($files);
    }

    /**
     * @return array{name: string, path: string, created_at: Carbon}|null
     */
    public function resolve(string $file): ?array
    {
        if (basename($file) !== $file
            || preg_match('/^(?:backup_|Al_Qayyum_Electronics_Backup_)[A-Za-z0-9_.-]+\.sql$/', $file) !== 1) {
            return null;
        }

        $directory = realpath($this->directory());
        $path = realpath($this->directory().DIRECTORY_SEPARATOR.$file);

        if ($directory === false
            || $path === false
            || ! is_file($path)
            || ! str_starts_with($path, rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)) {
            return null;
        }

        return [
            'name' => basename($path),
            'path' => $path,
            'created_at' => Carbon::createFromTimestamp((int) filemtime($path), config('app.timezone')),
        ];
    }

    private function writeDump(string $path): void
    {
        $connection = config('database.default');

        if ($connection === 'mysql' && $this->binaryExists((string) config('shop.mysqldump_path'))) {
            $this->runMysqlDump($path);

            return;
        }

        File::put($path, $this->phpDump());
    }

    private function runMysqlDump(string $path): void
    {
        $database = config('database.connections.mysql');
        $command = sprintf(
            '%s --host=%s --port=%s --user=%s --password=%s --default-character-set=utf8mb4 --single-transaction --routines --triggers --result-file=%s %s',
            $this->quote((string) config('shop.mysqldump_path')),
            $this->quote((string) $database['host']),
            $this->quote((string) $database['port']),
            $this->quote((string) $database['username']),
            $this->quote((string) $database['password']),
            $this->quote($path),
            $this->quote((string) $database['database']),
        );

        exec($command.' 2>&1', $output, $status);

        if ($status !== 0 || ! file_exists($path) || filesize($path) === 0) {
            throw new RuntimeException('The backup could not be created. '.implode(' ', $output));
        }
    }

    private function phpDump(): string
    {
        $driver = Schema::getConnection()->getDriverName();
        $sql = $driver === 'sqlite' ? "PRAGMA foreign_keys=OFF;\n" : "SET FOREIGN_KEY_CHECKS=0;\n";

        foreach ($this->tables() as $table) {
            $sql .= 'DROP TABLE IF EXISTS '.$this->wrap($table).";\n";
            $sql .= $this->createStatement($table).";\n";

            foreach (DB::table($table)->orderBy($this->orderColumn($table))->cursor() as $row) {
                $values = [];
                foreach ((array) $row as $value) {
                    $values[] = $value === null ? 'NULL' : DB::getPdo()->quote((string) $value);
                }
                $sql .= 'INSERT INTO '.$this->wrap($table).' VALUES ('.implode(', ', $values).");\n";
            }
        }

        $sql .= $driver === 'sqlite' ? "PRAGMA foreign_keys=ON;\n" : "SET FOREIGN_KEY_CHECKS=1;\n";

        return $sql;
    }

    private function import(string $sql): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql' && $this->binaryExists((string) config('shop.mysql_path')) && str_contains($sql, 'CREATE TABLE')) {
            $temp = $this->directory().DIRECTORY_SEPARATOR.'restore_tmp.sql';
            File::put($temp, $sql);
            $this->runMysqlImport($temp);
            File::delete($temp);

            return;
        }

        Schema::disableForeignKeyConstraints();

        foreach ($this->tables() as $table) {
            Schema::dropIfExists($table);
        }

        foreach ($this->statements($sql) as $statement) {
            if ($statement === '') {
                continue;
            }
            DB::unprepared($statement);
        }

        Schema::enableForeignKeyConstraints();
    }

    private function runMysqlImport(string $path): void
    {
        $database = config('database.connections.mysql');
        $command = sprintf(
            '%s --host=%s --port=%s --user=%s --password=%s --default-character-set=utf8mb4 %s < %s',
            $this->quote((string) config('shop.mysql_path')),
            $this->quote((string) $database['host']),
            $this->quote((string) $database['port']),
            $this->quote((string) $database['username']),
            $this->quote((string) $database['password']),
            $this->quote((string) $database['database']),
            $this->quote($path),
        );

        if (PHP_OS_FAMILY === 'Windows') {
            $command = 'cmd /c '.$command;
        }

        exec($command.' 2>&1', $output, $status);

        if ($status !== 0) {
            throw new RuntimeException('The backup could not be restored. '.implode(' ', $output));
        }
    }

    /**
     * @return list<string>
     */
    private function tables(): array
    {
        return collect(Schema::getTables())
            ->pluck('name')
            ->reject(fn (string $name) => str_starts_with($name, 'sqlite_'))
            ->values()
            ->all();
    }

    private function createStatement(string $table): string
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            $row = DB::selectOne('SELECT sql FROM sqlite_master WHERE type = ? AND name = ?', ['table', $table]);

            return (string) ($row->sql ?? '');
        }

        $row = DB::selectOne('SHOW CREATE TABLE '.$this->wrap($table));
        $values = (array) $row;

        return (string) ($values['Create Table'] ?? array_values($values)[1] ?? '');
    }

    private function orderColumn(string $table): string
    {
        return Schema::hasColumn($table, 'id') ? 'id' : Schema::getColumnListing($table)[0];
    }

    /**
     * @return list<string>
     */
    private function statements(string $sql): array
    {
        $parts = preg_split('/;\s*\n/', $sql) ?: [];

        return array_map(fn (string $part) => trim($part), $parts);
    }

    private function wrap(string $table): string
    {
        return Schema::getConnection()->getDriverName() === 'mysql' ? '`'.$table.'`' : '"'.$table.'"';
    }

    private function quote(string $value): string
    {
        return '"'.str_replace('"', '\"', $value).'"';
    }

    private function binaryExists(string $binary): bool
    {
        if ($binary === '') {
            return false;
        }

        if (file_exists($binary)) {
            return true;
        }

        exec($this->quote($binary).' --version 2>&1', $output, $status);

        return $status === 0;
    }
}
