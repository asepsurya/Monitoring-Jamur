<?php

namespace App\Support;

class Network
{
    /**
     * True bila kedua IP berada pada jaringan yang sama.
     * - IP identik -> sama.
     * - IPv4 dengan /24 sama (3 oktet pertama) -> dianggap satu jaringan/WiFi.
     */
    public static function isSameNetwork(?string $a, ?string $b): bool
    {
        if (! $a || ! $b) {
            return false;
        }

        if ($a === $b) {
            return true;
        }

        $isV4A = filter_var($a, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4);
        $isV4B = filter_var($b, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4);

        if ($isV4A && $isV4B) {
            $pa = explode('.', $a);
            $pb = explode('.', $b);

            return $pa[0] === $pb[0] && $pa[1] === $pb[1] && $pa[2] === $pb[2];
        }

        return false;
    }
}
