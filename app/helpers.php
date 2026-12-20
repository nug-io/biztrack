<?php

if (! function_exists('format_rupiah')) {
    function format_rupiah(int $value): string
    {
        $sign = $value < 0 ? '-' : '';

        return $sign.'Rp'.number_format(abs($value), 0, ',', '.');
    }
}

if (! function_exists('format_tanggal')) {
    function format_tanggal(string|\DateTimeInterface $date): string
    {
        return \Carbon\Carbon::parse($date)->format('d/m/Y');
    }
}