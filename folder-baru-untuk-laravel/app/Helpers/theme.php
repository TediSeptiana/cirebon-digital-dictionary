<?php

if (! function_exists('themeEmoji')) {
    function themeEmoji(string $name): string
    {
        $n = mb_strtolower($name);
        if (str_contains($n, 'alam')) return '🏞️';
        if (str_contains($n, 'hewan') || str_contains($n, 'binatang')) return '🐃';
        if (str_contains($n, 'tumbuh')) return '🌿';
        if (str_contains($n, 'manusia') || str_contains($n, 'keluarga')) return '🧑‍🤝‍🧑';
        if (str_contains($n, 'budaya')) return '🎨';
        if (str_contains($n, 'tubuh') || str_contains($n, 'kesehatan')) return '🩺';  // ← baru
        if (str_contains($n, 'kegiatan') || str_contains($n, 'tindakan')) return '🏃';
        if (str_contains($n, 'kata')) return '💬';
        return '📚';
    }
}

if (! function_exists('themeColor')) {
    function themeColor(int $index): string
    {
        return ['mint', 'butter', 'blush', 'sky', 'lilac', 'peach'][$index % 6];
    }
}
if (! function_exists('bersihkan_placeholder')) {
    /**
     * Ganti placeholder -- atau == di dalam teks contoh dengan kata pengganti
     * (headword_asal atau lema_cirebon). Spasi di sekitar placeholder dirapikan.
     */
    function bersihkan_placeholder(?string $text, ?string $pengganti): string
    {
        $text = (string) ($text ?? '');
        $pengganti = trim((string) ($pengganti ?? ''));

        if ($pengganti === '' || $text === '') {
            return $text;
        }

        $hasil = preg_replace_callback(
            '/\s*(?:--|==)\s*/u',
            fn () => ' ' . $pengganti . ' ',
            $text
        );

        if ($hasil === null) {
            return $text;
        }

        $hasil = preg_replace('/\s+/u', ' ', $hasil);
        return trim((string) $hasil);
    }
}
if (! function_exists('highlight_search')) {
    /**
     * Highlight substring di dalam teks yang SUDAH di-escape.
     * Aman terhadap regex special char & HTML entity karena query
     * juga di-escape dulu sebelum di-quote.
     *
     * Output mengandung <mark> — render di Blade pakai {!! !!}.
     */
    function highlight_search(?string $text, ?string $query): string
    {
        $text  = (string) ($text ?? '');
        $query = (string) ($query ?? '');

        $safeText = e($text);
        if ($query === '' || $safeText === '') {
            return $safeText;
        }

        $safeQuery = e($query);
        $pattern   = '/' . preg_quote($safeQuery, '/') . '/iu';

        $result = preg_replace($pattern, '<mark>$0</mark>', $safeText);

        return $result ?? $safeText;
    }
}