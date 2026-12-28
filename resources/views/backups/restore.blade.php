<x-layouts.app title="Restore backup">
    <x-page-header title="Restore backup" :crumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Backup', 'url' => route('backups.index')], ['label' => 'Restore']]" />

    <div class="alert alert-warning">
        Restore will replace the current data. The system will first make a backup of the current data.
    </div>
    <form method="POST" action="{{ route('backups.restore.store') }}" enctype="multipart/form-data" data-confirm="Restore this backup? Current data will be replaced.">
        @csrf
        <x-form-section title="Confirm restore">
            <div class="mb-3">
                <label class="form-label" for="backup_file">Backup file <span class="required-mark">*</span></label>
                <input type="file" name="backup_file" id="backup_file" class="form-control @error('backup_file') is-invalid @enderror" accept=".sql" required>
                @error('backup_file')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input @error('confirm_first') is-invalid @enderror" type="checkbox" name="confirm_first" id="confirm_first" value="1">
                <label class="form-check-label" for="confirm_first">I understand that the current data will be replaced.</label>
                @error('confirm_first')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input @error('confirm_second') is-invalid @enderror" type="checkbox" name="confirm_second" id="confirm_second" value="1">
                <label class="form-check-label" for="confirm_second">I confirm again that I want to restore.</label>
                @error('confirm_second')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <x-form.input name="password" label="Login password" type="password" required />
        </x-form-section>
        <div class="form-actions">
            <button type="submit" class="btn btn-danger">Restore</button>
            <a href="{{ route('backups.index') }}" class="btn btn-outline-secondary">Back</a>
        </div>
    </form>
</x-layouts.app>
