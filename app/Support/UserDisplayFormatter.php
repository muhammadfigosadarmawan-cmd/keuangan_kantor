<?php

namespace App\Support;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use LogicException;

class UserDisplayFormatter
{
    public function money($amount): string
    {
        $currency = $this->currentCurrency();
        $symbols = [
            'IDR' => 'Rp',
            'USD' => '$',
            'SGD' => 'S$',
            'EUR' => '€',
        ];

        if (!isset($symbols[$currency])) {
            throw new LogicException('Mata uang pengguna tidak didukung.');
        }

        return $symbols[$currency] . ' ' . $this->moneyValue($amount);
    }

    public function moneyValue($amount): string
    {
        $user = $this->currentUser();
        $currency = $this->currentCurrency();
        $rates = [
            'USD' => 'usd_to_idr_rate',
            'SGD' => 'sgd_to_idr_rate',
            'EUR' => 'eur_to_idr_rate',
        ];
        $value = (float) $amount;
        $decimals = 0;

        if ($currency !== 'IDR') {
            $rate = (float) ($user ? $user->getAttribute($rates[$currency]) : 0);

            if ($rate <= 0) {
                throw new LogicException('Kurs mata uang aktif harus lebih besar dari nol.');
            }

            $value /= $rate;
            $decimals = 2;
        }

        return number_format($value, $decimals, ',', '.');
    }

    public function date($date): string
    {
        $formats = [
            'D_MMMM_YYYY' => 'd F Y',
            'DD_MM_YYYY' => 'd/m/Y',
            'YYYY_MM_DD' => 'Y-m-d',
            'DD_MMM_YYYY' => 'd M Y',
        ];
        $user = $this->currentUser();
        $dateFormat = $user ? ($user->getAttribute('date_format') ?: 'D_MMMM_YYYY') : 'D_MMMM_YYYY';
        $format = $formats[$dateFormat] ?? $formats['D_MMMM_YYYY'];

        return Carbon::parse($date)->locale('id')->translatedFormat($format);
    }

    private function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    private function currentCurrency(): string
    {
        $user = $this->currentUser();
        $currency = $user ? ($user->getAttribute('currency') ?: 'IDR') : 'IDR';

        if (!\in_array($currency, ['IDR', 'USD', 'SGD', 'EUR'], true)) {
            throw new LogicException('Mata uang pengguna tidak didukung.');
        }

        return $currency;
    }
}
