<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Guarantor;
use App\Models\InstallmentSchedule;
use App\Models\Payment;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ShopSampleSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $customers = $this->customers();
            $guarantors = $this->guarantors($customers);
            $this->linkSharedGuarantor($customers, $guarantors);
            $this->salesAndPayments($customers, $guarantors);
        });
    }

    /**
     * @return array<int, Customer>
     */
    private function customers(): array
    {
        $rows = [
            ['463', 'Muhammad Aslam', 'Ghulam Rasool', '3630212345671', '03001234501', 'نزد گھنٹہ گھر، ملتان', 'دکاندار', 'حسین آگاہی، ملتان'],
            ['464', 'Ali Raza', 'Muhammad Nawaz', '3630212345672', '03001234502', 'شاه رکن عالم کالونی، ملتان', 'ملازم', 'نیز پاک، ملتان'],
            ['465', 'Fatima Bibi', 'Ahmad Bakhsh', '3630212345673', '03011234503', 'ممتاز آباد، ملتان', 'گھریلو', 'ممتاز آباد، ملتان'],
            ['466', 'Kamran Hussain', 'Hussain Bakhsh', '3630212345674', '03021234504', 'نواب پور روڈ، ملتان', 'ڈرائیور', 'نواب پور روڈ، ملتان'],
            ['467', 'Nadeem Abbas', 'Abbas Ali', '3630212345675', '03031234505', 'بودلہ سنٹ، ملتان', 'الیکٹریشن', 'بودلہ سنٹ، ملتان'],
            ['468', 'Sara Khan', 'Imran Khan', '3630212345676', '03041234506', 'گلگشت کالونی، ملتان', 'استاد', 'گلگشت، ملتان'],
            ['469', 'Imran Yousaf', 'Yousaf Ali', '3630212345677', '03051234507', 'چوک کچہری، ملتان', 'تاجر', 'چوک کچہری، ملتان'],
            ['470', 'Bilal Ahmad', 'Ahmad Din', '3630212345678', '03061234508', 'شریف پورہ، ملتان', 'مزدور', 'شریف پورہ، ملتان'],
            ['471', 'Hina Parveen', 'Pervaiz Akhtar', '3630212345679', '03071234509', 'آفیسرز کالونی، ملتان', 'نرس', 'سول ہسپتال، ملتان'],
            ['472', 'Waqas Mahmood', 'Mahmood ul Hassan', '3630212345680', '03081234510', 'وہاڑی روڈ، ملتان', 'موبائل فروش', 'وہاڑی روڈ، ملتان'],
        ];

        $customers = [];
        foreach ($rows as $row) {
            $customers[] = Customer::query()->create([
                'khata_number' => $row[0],
                'name' => $row[1],
                'father_name' => $row[2],
                'cnic' => $row[3],
                'phone' => $row[4],
                'address' => $row[5],
                'occupation' => $row[6],
                'shop_or_work_address' => $row[7],
            ]);
        }

        return $customers;
    }

    /**
     * @param  array<int, Customer>  $customers
     * @return array<int, Guarantor>
     */
    private function guarantors(array $customers): array
    {
        $rows = [
            ['طارق محمود', 'محمود احمد', '3630298765431', '03111234501'],
            ['ناصر علی', 'علی محمد', '3630298765432', '03121234502'],
            ['شاہد اقبال', 'اقبال حسین', '3630298765433', '03131234503'],
            ['راشد جمیل', 'جمیل احمد', '3630298765434', '03141234504'],
            ['فرحان یونس', 'یونس خان', '3630298765435', '03151234505'],
            ['عدنان لطیف', 'لطیف الرحمن', '3630298765436', '03161234506'],
            ['زبیر الحسن', 'حسن دین', '3630298765437', '03171234507'],
            ['کاشف نذیر', 'نذیر احمد', '3630298765438', '03181234508'],
            ['آصف جاوید', 'جاوید اقبال', '3630298765439', '03191234509'],
            ['حارث سلیم', 'سلیم اللہ', '3630298765440', '03201234510'],
        ];

        $guarantors = [];
        foreach ($customers as $index => $customer) {
            $row = $rows[$index];
            $guarantor = Guarantor::query()->create([
                'customer_id' => $customer->id,
                'name' => $row[0],
                'father_name' => $row[1],
                'cnic' => $row[2],
                'phone' => $row[3],
                'address' => $customer->address,
                'occupation' => 'کاروبار',
                'work_address' => 'ملتان',
            ]);
            $customer->guarantors()->attach($guarantor->id);
            $guarantors[] = $guarantor;
        }

        return $guarantors;
    }

    /**
     * One guarantor stands for two customers, as required by the shop rules.
     *
     * @param  array<int, Customer>  $customers
     * @param  array<int, Guarantor>  $guarantors
     */
    private function linkSharedGuarantor(array $customers, array $guarantors): void
    {
        $customers[1]->guarantors()->syncWithoutDetaching([$guarantors[0]->id]);
    }

    /**
     * @param  array<int, Customer>  $customers
     * @param  array<int, Guarantor>  $guarantors
     */
    private function salesAndPayments(array $customers, array $guarantors): void
    {
        $plans = [
            [0, 'ہونڈا CD 70 موٹر سائیکل', 'ENG-463-CD70', 185000, 35000, 10, '2026-03-10', 2, false],
            [1, 'ایل ای ڈی ٹی وی 43 انچ', null, 72000, 12000, 6, '2026-04-05', 1, false],
            [2, 'Dawlance فریج', null, 98000, 18000, 8, '2026-02-15', 3, false],
            [3, 'واشنگ مشین', null, 54000, 9000, 6, '2026-05-01', 1, false],
            [4, 'Infinix موبائل', null, 42000, 7000, 5, '2026-06-20', 2, false],
            [5, 'سپلٹ اے سی 1.5 ٹن', null, 145000, 25000, 12, '2026-01-31', 4, false],
            [6, 'Yamaha YBR 125', 'CHS-469-YBR', 265000, 65000, 12, '2025-11-10', 8, false],
            [7, 'اوون مائیکروویو', null, 28000, 8000, 4, '2026-07-01', 4, true],
            [8, 'سلائی مشین', null, 36000, 6000, 6, '2026-04-18', 0, false],
            [9, 'Samsung موبائل', null, 89000, 19000, 7, '2026-08-01', 1, false],
        ];

        foreach ($plans as $plan) {
            [$customerIndex, $item, $engine, $total, $advance, $count, $saleDate, $paidInstallments, $complete] = $plan;
            $customer = $customers[$customerIndex];
            $guarantor = $guarantors[$customerIndex];
            $remainingAfterAdvance = $total - $advance;
            $installment = (int) ceil($remainingAfterAdvance / $count);
            $firstDue = Carbon::parse($saleDate)->addMonth();

            $sale = Sale::query()->create([
                'customer_id' => $customer->id,
                'guarantor_id' => $guarantor->id,
                'sale_date' => $saleDate,
                'item_name' => $item,
                'engine_chassis_number' => $engine,
                'total_amount' => $total,
                'advance_amount' => $advance,
                'remaining_amount' => $remainingAfterAdvance,
                'installment_amount' => $installment,
                'number_of_installments' => $count,
                'first_due_date' => $firstDue->toDateString(),
                'due_day_of_month' => (int) $firstDue->day,
                'late_penalty_percent' => 20,
                'status' => Sale::STATUS_ACTIVE,
            ]);

            $this->createSchedule($sale, $remainingAfterAdvance, $count, $installment, $firstDue);

            if ($advance > 0) {
                Payment::query()->create([
                    'sale_id' => $sale->id,
                    'customer_id' => $customer->id,
                    'payment_date' => $saleDate,
                    'receipt_number' => Payment::nextReceiptNumber(),
                    'amount_paid' => $advance,
                    'balance_after' => $remainingAfterAdvance,
                    'payment_type' => Payment::TYPE_ADVANCE,
                    'notes' => 'Advance at sale',
                ]);
            }

            $installmentsToPay = $complete ? $count : $paidInstallments;
            for ($i = 1; $i <= $installmentsToPay; $i++) {
                $this->payInstallment($sale->fresh(), $i);
            }
        }
    }

    private function createSchedule(Sale $sale, int $remaining, int $count, int $installment, Carbon $firstDue): void
    {
        $allocated = 0;

        for ($number = 1; $number <= $count; $number++) {
            $dueDate = $this->dueDateFor($firstDue, $number, (int) $sale->due_day_of_month);
            $amount = $number === $count ? ($remaining - $allocated) : $installment;
            $allocated += $amount;

            InstallmentSchedule::query()->create([
                'sale_id' => $sale->id,
                'installment_number' => $number,
                'due_date' => $dueDate->toDateString(),
                'amount_due' => $amount,
                'amount_paid' => 0,
                'status' => InstallmentSchedule::STATUS_PENDING,
            ]);
        }
    }

    /**
     * Keep the due day, or use the last day when the month is shorter.
     */
    private function dueDateFor(Carbon $firstDue, int $installmentNumber, int $dueDay): Carbon
    {
        $date = $firstDue->copy()->startOfMonth()->addMonths($installmentNumber - 1);
        $day = min($dueDay, $date->daysInMonth);

        return $date->day($day);
    }

    private function payInstallment(Sale $sale, int $installmentNumber): void
    {
        $schedule = $sale->installmentSchedules()
            ->where('installment_number', $installmentNumber)
            ->firstOrFail();

        $amount = $schedule->remainingDue();
        $balanceAfter = $sale->remaining_amount - $amount;

        Payment::query()->create([
            'sale_id' => $sale->id,
            'customer_id' => $sale->customer_id,
            'payment_date' => $schedule->due_date->toDateString(),
            'receipt_number' => Payment::nextReceiptNumber(),
            'amount_paid' => $amount,
            'balance_after' => $balanceAfter,
            'payment_type' => Payment::TYPE_INSTALLMENT,
        ]);

        $schedule->update([
            'amount_paid' => $schedule->amount_due,
            'status' => InstallmentSchedule::STATUS_PAID,
        ]);

        $sale->update([
            'remaining_amount' => $balanceAfter,
            'status' => $balanceAfter === 0 ? Sale::STATUS_COMPLETED : Sale::STATUS_ACTIVE,
        ]);
    }
}
