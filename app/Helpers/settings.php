<?php

if (!function_exists('setting')) {
    /**
     * Get a setting value by key.
     */
    function setting($key, $default = null)
    {
        return \App\Models\Setting::getValue($key, $default);
    }
}

if (!function_exists('whatsapp_number')) {
    /**
     * Resolve and normalize the official WhatsApp number (62... format).
     */
    function whatsapp_number(): string
    {
        $raw = setting('contact_whatsapp')
            ?: setting('site_whatsapp')
            ?: setting('contact_phone')
            ?: '6281343323155';

        $digits = preg_replace('/[^0-9]/', '', (string) $raw);

        if ($digits === '' || strlen($digits) < 6) {
            return '6281343323155';
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return $digits;
    }
}

if (!function_exists('whatsapp_url')) {
    /**
     * Build a valid wa.me link with optional prefilled message.
     */
    function whatsapp_url(?string $message = null): string
    {
        $base = 'https://wa.me/' . whatsapp_number();
        if ($message !== null && $message !== '') {
            return $base . '?text=' . rawurlencode($message);
        }

        return $base;
    }
}

if (!function_exists('whatsapp_display')) {
    /**
     * Format WhatsApp number cleanly for human display.
     */
    function whatsapp_display(): string
    {
        $num = whatsapp_number();
        if (str_starts_with($num, '62') && strlen($num) >= 10) {
            $local = '0' . substr($num, 2);
            return trim(chunk_split($local, 4, '-'), '-');
        }

        return '+' . $num;
    }
}

if (!function_exists('site_email')) {
    /**
     * Resolve primary contact email with brand-consistent fallback.
     */
    function site_email(): string
    {
        return setting('contact_email')
            ?: setting('site_email')
            ?: 'hello@andrewdevlog.my.id';
    }
}

if (!function_exists('site_logo_url')) {
    /**
     * Resolve brand logo URL.
     */
    function site_logo_url(): string
    {
        return setting('site_logo') ?: asset('assets/image/' . rawurlencode('Logo Modern Andrew.DevLog Studio.png'));
    }
}
