<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Setting;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BackupAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/backups-testing'));

        parent::tearDown();
    }

    public function test_backup_now_creates_a_dated_sql_file_outside_the_public_folder(): void
    {
        $this->travelTo('2026-12-25 15:30:00');

        $response = $this->post(route('backups.store'));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertFileExists(storage_path('app/backups-testing/Al_Qayyum_Electronics_Backup_2026-12-25.sql'));
        $this->assertDirectoryDoesNotExist(public_path('backups'));
        $this->assertDatabaseHas('activity_logs', [
            'action' => ActivityLog::BACKUP_MADE,
        ]);
    }

    public function test_download_backup_returns_the_latest_file(): void
    {
        $this->travelTo('2026-12-25 15:30:00');
        $this->post(route('backups.store'));

        $response = $this->get(route('backups.download'));

        $response->assertOk();
        $response->assertDownload('Al_Qayyum_Electronics_Backup_2026-12-25.sql');
    }

    public function test_dashboard_has_no_backup_shortcut_but_keeps_the_sidebar_link(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertOk();
        $response->assertDontSee('No backup yet');
        $response->assertDontSee('The last backup is older than 7 days');
        $response->assertDontSee('Make a backup now');
        $response->assertDontSee('class="page-card mb-4 backup-meta"', false);
        $response->assertSee('href="'.route('backups.index').'"', false);
    }

    public function test_restore_requires_two_confirmations_and_the_login_password(): void
    {
        $user = User::factory()->create(['password' => 'Shop@12345']);
        $this->actingAs($user);
        $path = app(BackupService::class)->make();
        $file = new UploadedFile($path, basename($path), 'application/sql', null, true);

        $response = $this->from(route('backups.restore'))->post(route('backups.restore.store'), [
            'backup_file' => $file,
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('backups.restore'));
        $response->assertSessionHasErrors(['confirm_first', 'confirm_second', 'password']);
    }

    public function test_restore_saves_current_data_first_and_then_restores_the_backup(): void
    {
        $user = User::factory()->create(['password' => 'Shop@12345']);
        $this->actingAs($user);
        $customer = Customer::factory()->create(['name' => 'اصل گاہک']);
        $path = app(BackupService::class)->make();
        $customer->update(['name' => 'بدلا ہوا نام']);

        $file = new UploadedFile($path, basename($path), 'application/sql', null, true);

        $response = $this->post(route('backups.restore.store'), [
            'backup_file' => $file,
            'confirm_first' => '1',
            'confirm_second' => '1',
            'password' => 'Shop@12345',
        ]);

        $response->assertRedirect(route('backups.index'));
        $response->assertSessionHas('success');
        $this->assertSame('اصل گاہک', Customer::query()->find($customer->id)?->name);
        $this->assertGreaterThanOrEqual(2, count(app(BackupService::class)->files()));
        $this->assertDatabaseHas('activity_logs', [
            'action' => ActivityLog::BACKUP_RESTORED,
        ]);
    }

    public function test_old_backups_are_preserved_after_a_new_backup(): void
    {
        $directory = app(BackupService::class)->directory();

        for ($i = 1; $i <= 31; $i++) {
            $path = $directory.DIRECTORY_SEPARATOR.'backup_2026-01-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT).'_1200.sql';
            File::put($path, '-- backup '.$i);
            touch($path, now()->subDays(40 - $i)->getTimestamp());
        }

        app(BackupService::class)->make();

        $this->assertCount(32, app(BackupService::class)->files());
        $this->assertFileExists($directory.DIRECTORY_SEPARATOR.'backup_2026-01-01_1200.sql');
        $this->assertFileExists($directory.DIRECTORY_SEPARATOR.'backup_2026-01-31_1200.sql');
    }

    public function test_backups_page_shows_only_the_latest_file_by_modification_time(): void
    {
        $directory = app(BackupService::class)->directory();
        $old = $directory.DIRECTORY_SEPARATOR.'Al_Qayyum_Electronics_Backup_2026-01-01.sql';
        $latest = $directory.DIRECTORY_SEPARATOR.'Al_Qayyum_Electronics_Backup_2026-12-26.sql';
        File::put($old, '-- old');
        File::put($latest, '-- latest');
        touch($old, now()->subDay()->getTimestamp());
        touch($latest, now()->getTimestamp());

        $response = $this->get(route('backups.index'));

        $response->assertOk();
        $response->assertSee(basename($latest));
        $response->assertDontSee(basename($old));
        $response->assertSee(
            'href="'.route('backups.download', ['file' => basename($latest)]).'"',
            false
        );
    }

    public function test_two_backups_on_the_same_day_use_distinct_names_and_both_remain(): void
    {
        $this->travelTo('2026-12-26 11:30:45');
        $first = app(BackupService::class)->make();

        $this->travelTo('2026-12-26 11:31:00');
        $second = app(BackupService::class)->make();

        $this->assertFileExists($first);
        $this->assertFileExists($second);
        $this->assertNotSame($first, $second);
        $this->assertSame(
            'Al_Qayyum_Electronics_Backup_2026-12-26.sql',
            basename($first)
        );
        $this->assertSame(
            'Al_Qayyum_Electronics_Backup_2026-12-26_11-31-00.sql',
            basename($second)
        );
    }

    public function test_download_rejects_a_file_outside_the_backup_directory(): void
    {
        $response = $this->get(route('backups.download', ['file' => 'missing.sql']));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_settings_page_saves_shop_values_and_records_the_activity(): void
    {
        Setting::setValue('shop_name', 'پرانا نام');

        $response = $this->put(route('settings.update'), [
            'shop_name' => 'ال قیوم الیکٹرانکس',
            'shop_address' => 'ملتان',
            'shop_phones' => '0300-1111111',
            'receipt_prefix' => 'AQ-',
            'default_penalty_percent' => 15,
            'agreement_terms' => 'نئی شرائط',
            'whatsapp_message' => 'یاد دہانی {customer_name}',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertSame('ال قیوم الیکٹرانکس', Setting::getValue('shop_name'));
        $this->assertSame('AQ-', Setting::getValue('receipt_prefix'));
        $this->assertDatabaseHas('activity_logs', [
            'action' => ActivityLog::SETTINGS_CHANGED,
        ]);

        $dashboard = $this->get(route('dashboard'));
        $dashboard->assertSee('ال قیوم الیکٹرانکس');
        $dashboard->assertDontSee('پرانا نام');
    }

    #[TestWith(['03111234567'])]
    #[TestWith(['0311-1234567'])]
    #[TestWith(['+92 311 1234567'])]
    #[TestWith(['923111234567'])]
    #[TestWith(['00923111234567'])]
    public function test_saved_whatsapp_number_changes_the_public_button(string $number): void
    {
        Setting::setValue('shop_whatsapp', '03030394000');

        $response = $this->put(route('settings.update'), $this->settingsPayload(['shop_whatsapp' => $number]));

        $response->assertSessionHasNoErrors();
        $this->assertSame('03111234567', Setting::getValue('shop_whatsapp'));
        $this->assertSame('0300-1111111', Setting::getValue('shop_phones'));
        $this->get(route('home'))
            ->assertSee('https://wa.me/923111234567?text=', false)
            ->assertDontSee('wa.me/923030394000', false);
        $this->get(route('settings.edit'))
            ->assertSee('WhatsApp Contact Number')
            ->assertSee('value="03111234567"', false);
    }

    #[TestWith(['12345'])]
    #[TestWith(['061-4512345'])]
    #[TestWith(['call 03111234567'])]
    public function test_invalid_whatsapp_number_is_rejected(string $number): void
    {
        Setting::setValue('shop_whatsapp', '03030394000');

        $response = $this->put(route('settings.update'), $this->settingsPayload(['shop_whatsapp' => $number]));

        $response->assertSessionHasErrors([
            'shop_whatsapp' => 'WhatsApp number must be a valid Pakistani mobile number, for example 03001234567 or +923001234567.',
        ]);
        $this->assertSame('03030394000', Setting::getValue('shop_whatsapp'));
    }

    public function test_clearing_the_whatsapp_number_hides_the_public_button(): void
    {
        Setting::setValue('shop_whatsapp', '03030394000');

        $this->put(route('settings.update'), $this->settingsPayload(['shop_whatsapp' => '']))->assertSessionHasNoErrors();

        $this->get(route('home'))->assertDontSee('wa.me', false);
    }

    public function test_guest_cannot_update_the_settings(): void
    {
        auth()->logout();

        $this->put(route('settings.update'), $this->settingsPayload(['shop_whatsapp' => '03111234567']))
            ->assertRedirect(route('login'));

        $this->assertNull(Setting::getValue('shop_whatsapp'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function settingsPayload(array $overrides = []): array
    {
        return array_merge([
            'shop_name' => 'Al Qayyum Electronics',
            'shop_address' => 'ملتان',
            'shop_phones' => '0300-1111111',
            'receipt_prefix' => 'R-',
            'default_penalty_percent' => 20,
            'agreement_terms' => 'شرائط',
            'whatsapp_message' => 'یاد دہانی {customer_name}',
        ], $overrides);
    }

    public function test_activity_log_can_be_filtered_by_date_and_has_no_delete_route(): void
    {
        $this->travelTo('2026-12-20 10:00:00');
        ActivityLog::query()->create([
            'user_id' => auth()->id(),
            'action' => ActivityLog::CUSTOMER_EDITED,
            'description' => 'پرانی سرگرمی',
        ]);

        $this->travelTo('2026-12-25 10:00:00');
        ActivityLog::query()->create([
            'user_id' => auth()->id(),
            'action' => ActivityLog::SETTINGS_CHANGED,
            'description' => 'آج کی سرگرمی',
        ]);

        $response = $this->get(route('activity.index', [
            'from' => '2026-12-25',
            'to' => '2026-12-25',
        ]));

        $response->assertOk();
        $response->assertSee('آج کی سرگرمی');
        $response->assertDontSee('پرانی سرگرمی');
        $this->post('/activity')->assertStatus(405);
        $this->delete('/activity')->assertStatus(405);
    }

    public function test_missing_page_shows_the_english_error_message(): void
    {
        $response = $this->get('/yeh-safha-nahi-hai');

        $response->assertNotFound();
        $response->assertSee('This page does not exist');
    }
}
