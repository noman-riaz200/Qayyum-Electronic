<?php

namespace App\Http\Controllers;

use App\Http\Requests\RestoreBackupRequest;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class BackupController extends Controller
{
    public function index(BackupService $backups): View
    {
        return view('backups.index', [
            'latest' => $backups->latest(),
            'stale' => $backups->isStale(),
        ]);
    }

    public function store(BackupService $backups): RedirectResponse
    {
        try {
            $path = $backups->make();
        } catch (Throwable $exception) {
            return back()->with('error', 'The backup could not be created. '.$exception->getMessage());
        }

        return back()->with('success', 'Backup created: '.basename($path));
    }

    public function download(BackupService $backups, ?string $file = null): BinaryFileResponse|RedirectResponse
    {
        $backup = $file === null ? $backups->latest() : $backups->resolve($file);

        if ($backup === null) {
            return back()->with('error', 'The requested backup file was not found.');
        }

        return response()->download($backup['path'], $backup['name']);
    }

    public function restoreForm(): View
    {
        return view('backups.restore');
    }

    public function restore(RestoreBackupRequest $request, BackupService $backups): RedirectResponse
    {
        try {
            $backups->restore($request->file('backup_file'));
        } catch (Throwable $exception) {
            return back()->with('error', 'The restore failed. '.$exception->getMessage());
        }

        return redirect()
            ->route('backups.index')
            ->with('success', 'The backup was restored. The current data was saved first.');
    }
}
