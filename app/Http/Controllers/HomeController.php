<?php

namespace App\Http\Controllers;

use App\Support\Phone;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class HomeController extends Controller
{
    /** The only settings that visitors may see. Everything else stays private. */
    private const PUBLIC_SETTINGS = ['shop_name', 'shop_address', 'shop_phones', 'shop_whatsapp', 'shop_logo'];

    private const URDU_NAME = 'القیوم الیکٹرونکس';

    private const WHATSAPP_MESSAGE = 'السلام علیکم! میں {shop_name} سے الیکٹرونکس اور اقساط کی سہولت کے بارے میں معلومات حاصل کرنا چاہتا ہوں۔';

    /** Public home page. Shop details come from the settings table. */
    public function __invoke(): View
    {
        try {
            $settings = DB::table('settings')->whereIn('key', self::PUBLIC_SETTINGS)->pluck('value', 'key');
        } catch (Throwable) {
            $settings = collect(); // the page must open even before migrations run
        }

        $shopName = trim((string) $settings->get('shop_name')) ?: 'Al Qayyum Electronics';
        $address = trim((string) $settings->get('shop_address'));
        $logo = (string) $settings->get('shop_logo');
        $phones = $this->publicPhones((string) $settings->get('shop_phones'));
        $isFullAddress = $this->isFullAddress($address);

        return view('home', [
            'shopName' => $shopName,
            'urduName' => preg_match('/\p{Arabic}/u', $shopName) === 1 ? $shopName : self::URDU_NAME,
            'shopAddress' => $address,
            'shopLogoUrl' => $logo !== '' ? asset('storage/'.$logo) : null,
            'phones' => $phones,
            'whatsappUrl' => $this->whatsappUrl((string) $settings->get('shop_whatsapp'), $shopName),
            'mapUrl' => $isFullAddress
                ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($shopName.', '.$address)
                : null,
            'structuredData' => $this->structuredData($shopName, $isFullAddress ? $address : null, $phones),
        ]);
    }

    /**
     * Sample numbers such as 0300-0000000 are left out, so visitors never see a dummy contact.
     *
     * @return Collection<int, array{display: string, tel: string}>
     */
    private function publicPhones(string $value): Collection
    {
        return collect(preg_split('/[,،;\/\r\n]+/u', $value) ?: [])
            ->map(fn (string $phone): string => trim($phone))
            ->filter(function (string $phone): bool {
                $digits = (string) Phone::normalize($phone);

                return preg_match('/^0\d{9,10}$/', $digits) === 1 && preg_match('/(\d)\1{6}$/', $digits) !== 1;
            })
            ->map(fn (string $phone): array => [
                'display' => $phone,
                'tel' => (string) Phone::tel($phone),
            ])
            ->values();
    }

    /** Opens a chat with the message ready to review. Without a valid number there is no link. */
    private function whatsappUrl(string $number, string $shopName): ?string
    {
        if (! Phone::isValid($number)) {
            return null;
        }

        $message = strtr(self::WHATSAPP_MESSAGE, ['{shop_name}' => $shopName]);

        return 'https://wa.me/'.Phone::international($number).'?text='.rawurlencode($message);
    }

    /** A city name alone cannot lead a customer to the shop, so it gets no map link. */
    private function isFullAddress(string $address): bool
    {
        $rest = preg_replace('/multan|punjab|pakistan|ملتان|پنجاب|پاکستان|[\s,،.\-]+/iu', '', $address);

        return $rest !== null && $rest !== '';
    }

    /**
     * @param  Collection<int, array{display: string, tel: string}>  $phones
     * @return array<string, mixed>
     */
    private function structuredData(string $shopName, ?string $streetAddress, Collection $phones): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'ElectronicsStore',
            'name' => $shopName,
            'url' => route('home'),
            'telephone' => $phones->isNotEmpty() ? substr($phones[0]['tel'], 4) : null,
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $streetAddress,
                'addressLocality' => 'Multan',
                'addressCountry' => 'PK',
            ]),
        ]);
    }
}
