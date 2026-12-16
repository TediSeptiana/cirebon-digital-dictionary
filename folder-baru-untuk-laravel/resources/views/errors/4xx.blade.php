@php
    $status = isset($exception) && method_exists($exception, 'getStatusCode')
        ? $exception->getStatusCode()
        : 400;

    [$title, $message] = match ($status) {
        401 => ['Perlu masuk terlebih dahulu', 'Silakan masuk untuk membuka halaman ini.'],
        403 => ['Akses tidak diizinkan', 'Anda tidak memiliki izin untuk membuka halaman ini.'],
        419 => ['Sesi telah berakhir', 'Muat ulang halaman lalu coba kirim kembali permintaan Anda.'],
        429 => ['Terlalu banyak permintaan', 'Mohon tunggu sebentar sebelum mencoba lagi.'],
        default => ['Permintaan tidak dapat diproses', 'Periksa kembali permintaan Anda, lalu coba lagi.'],
    };
@endphp

@include('errors.page', [
    'code' => (string) $status,
    'title' => $title,
    'message' => $message,
])
