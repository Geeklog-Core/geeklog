<?php

namespace Geeklog;

/**
 * Resolve a site logo relative to the public HTML directory.
 */
class SiteLogo
{
    private static function existingPath($root, $path)
    {
        if (!is_string($path) || $path === '' ||
            preg_match('/[\x00-\x1f\x7f\\\\:%?#]/', $path) ||
            strpos($path, '//') !== false) {
            return '';
        }

        $path = ltrim($path, '/');
        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.' || $part === '..') {
                return '';
            }
        }
        if (!preg_match('/\.(png|svg|webp|jpe?g|gif)$/i', $path)) {
            return '';
        }

        return is_file(rtrim($root, '/\\') . '/' . $path) ? '/' . $path : '';
    }

    /**
     * Prefer the administrator's site-wide logo, then the common default,
     * then the theme's explicit logo and legacy theme assets.
     */
    public static function resolve($root, $configured, $themeLogo, $theme, $defaultTheme, $imageType)
    {
        $candidates = array($configured, '/images/logo.png', $themeLogo);
        foreach (array($theme, $defaultTheme) as $name) {
            if (!is_string($name) || !preg_match('/^[a-zA-Z0-9_-]+$/D', $name)) {
                continue;
            }
            foreach (array($imageType, 'png', 'svg', 'webp', 'jpg', 'jpeg', 'gif') as $extension) {
                $candidates[] = '/layout/' . $name . '/images/logo.' . $extension;
            }
        }
        foreach ($candidates as $candidate) {
            $path = self::existingPath($root, $candidate);
            if ($path !== '') {
                return $path;
            }
        }
        return '';
    }

    public static function url($siteUrl, $path)
    {
        if ($path === '') {
            return '';
        }
        return rtrim($siteUrl, '/') . '/' . implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));
    }
}
