<?php

namespace App\View\Composers;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ShopBrandComposer
{
    private const URDU_NAME = 'القیوم الیکٹرونکس';

    public function compose(View $view): void
    {
        $shopName = 'Shop';
        $logoPath = null;

        if (Schema::hasTable('settings')) {
            $shopName = (string) Setting::getValue('shop_name', $shopName);
            $logoPath = Setting::getValue('shop_logo');
        }

        $view->with('shopName', $shopName);
        $view->with('shopUrduName', preg_match('/\p{Arabic}/u', $shopName) === 1 ? null : self::URDU_NAME);
        $view->with('shopLogoUrl', is_string($logoPath) && $logoPath !== '' ? asset('storage/'.$logoPath) : null);
    }
}
