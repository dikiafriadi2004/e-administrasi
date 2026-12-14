@props(['name', 'class' => 'h-5 w-5'])
@php
    // Coba dari public/icons dulu (production), fallback ke node_modules (local dev)
    $iconPath = public_path("icons/{$name}.svg");
    if (!file_exists($iconPath)) {
        $iconPath = base_path("node_modules/lucide-static/icons/{$name}.svg");
    }

    if (file_exists($iconPath)) {
        $svg = file_get_contents($iconPath);
        // Hapus script tags dan event handlers dari SVG (XSS prevention)
        $svg = preg_replace('/<script\b[^>]*>[\s\S]*?<\/script>/i', '', $svg);
        $svg = preg_replace('/\s+on\w+="[^"]*"/i', '', $svg);
        $svg = preg_replace('/\s+on\w+=\'[^\']*\'/i', '', $svg);
        $svg = preg_replace('/\s+on\w+=[^\s>]*/i', '', $svg);
        // Hapus javascript: URIs di href dan xlink:href
        $svg = preg_replace('/\s+(xlink:)?href\s*=\s*(["\'])javascript:[^"\']*\2/i', '', $svg);
        $svg = preg_replace('/\s+(xlink:)?href\s*=\s*javascript:[^\s>]*/i', '', $svg);
        // Hapus animate dan set elements yang bisa trigger JS
        $svg = preg_replace('/<animate\b[^>]*>[\s\S]*?<\/animate>/i', '', $svg);
        $svg = preg_replace('/<set\b[^>]*>[\s\S]*?<\/set>/i', '', $svg);
        // Hapus <use> elements yang merujuk ke external resource (bukan fragment #id)
        // Pattern 1: quoted href/xlink:href
        $svg = preg_replace('/<use\b[^>]*(?:xlink:href|href)\s*=\s*["\'](?!#)[^"\']*["\'][^>]*(?:\/>|>[\s\S]*?<\/use>)/i', '', $svg);
        // Pattern 2: unquoted href (e.g., <use href=https://evil.com/x.svg>)
        $svg = preg_replace('/<use\b[^>]*(?:xlink:href|href)\s*=\s*(?!#)(?!["\'])([^\s>]+)[^>]*(?:\/>|>[\s\S]*?<\/use>)/i', '', $svg);
        $svg = preg_replace('/<!--.*?-->/s', '', $svg);
        $svg = preg_replace('/\s+width="[^"]*"/', '', $svg);
        $svg = preg_replace('/\s+height="[^"]*"/', '', $svg);
        $svg = preg_replace('/\s+class="[^"]*"/', '', $svg);
        $svg = str_replace('<svg', '<svg class="' . $class . '"', $svg);
        $svg = trim($svg);
    } else {
        $svg = '<svg class="' . $class . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/></svg>';
    }
@endphp
{!! $svg !!}
