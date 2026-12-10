<?php

if (! function_exists('rupiah')) {
    /**
     * Format angka ke "Rp 14.850.000".
     */
    function rupiah(int|float|null $nilai, bool $denganPrefix = true): string
    {
        $teks = number_format((float) $nilai, 0, ',', '.');

        return $denganPrefix ? 'Rp '.$teks : $teks;
    }
}

if (! function_exists('qty')) {
    /**
     * Format kuantitas tanpa nol berlebih: 2.500 -> "2,5", 10.000 -> "10".
     */
    function qty(int|float|null $nilai): string
    {
        $nilai = (float) $nilai;
        $desimal = fmod($nilai, 1.0) === 0.0 ? 0 : (fmod($nilai * 10, 1.0) === 0.0 ? 1 : 2);

        return number_format($nilai, $desimal, ',', '.');
    }
}
