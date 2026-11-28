<?php

declare(strict_types=1);

/*
 * This file is part of the Lemonade Framework.
 *
 * (c) Jan Mudrak <honzamudrak@gmail.com>
 *
 * This source file is licensed under the Apache License, Version 2.0.
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Lemonade\Framework\Localization\Config;

use Lemonade\Framework\Core\Config\Internal\ConfigValueNormalizer;
use RuntimeException;

final class LocalizationConfigResolver
{
    public function resolve(LocalizationConfigDefinition ...$definitions): LocalizationConfig
    {
        $defaultLocale = 'en';
        $fallbackLocale = 'en';
        $supportedLocales = ['en'];
        $urlEnabled = false;
        $localizedRouteNamePrefix = 'localized.';
        $routePrefix = '/{locale}';
        $localeParameter = 'locale';
        $includeDefaultLocale = false;

        foreach ($definitions as $definition) {
            $data = $definition->toArray();

            if (array_key_exists('default_locale', $data)) {
                $defaultLocale = $this->localeOr($data['default_locale'], $defaultLocale);
            }

            if (array_key_exists('fallback_locale', $data)) {
                $fallbackLocale = $this->localeOr($data['fallback_locale'], $fallbackLocale);
            }

            if (array_key_exists('supported_locales', $data)) {
                $supportedLocales = $this->supportedLocalesList($data['supported_locales']);
            }

            $url = is_array($data['url'] ?? null) ? $data['url'] : [];

            if (array_key_exists('enabled', $url)) {
                $urlEnabled = ConfigValueNormalizer::boolOr($url['enabled'], $urlEnabled);
            }

            if (array_key_exists('localized_route_name_prefix', $url)) {
                $localizedRouteNamePrefix = ConfigValueNormalizer::nonEmptyStringOr(
                    $url['localized_route_name_prefix'],
                    $localizedRouteNamePrefix,
                );
            }

            if (array_key_exists('route_prefix', $url)) {
                $routePrefix = ConfigValueNormalizer::nonEmptyStringOr($url['route_prefix'], $routePrefix);
            }

            if (array_key_exists('locale_parameter', $url)) {
                $localeParameter = ConfigValueNormalizer::nonEmptyStringOr(
                    $url['locale_parameter'],
                    $localeParameter,
                );
            }

            if (array_key_exists('include_default_locale', $url)) {
                $includeDefaultLocale = ConfigValueNormalizer::boolOr(
                    $url['include_default_locale'],
                    $includeDefaultLocale,
                );
            }
        }

        return new LocalizationConfig(
            defaultLocale: $defaultLocale,
            fallbackLocale: $fallbackLocale,
            supportedLocales: $supportedLocales,
            url: new LocalizationUrlConfig(
                enabled: $urlEnabled,
                localizedRouteNamePrefix: $localizedRouteNamePrefix,
                routePrefix: $routePrefix,
                localeParameter: $localeParameter,
                includeDefaultLocale: $includeDefaultLocale,
            ),
        );
    }

    /**
     * @return non-empty-list<string>
     */
    private function supportedLocalesList(mixed $value): array
    {
        if (!is_array($value)) {
            throw new RuntimeException('Localization supported locales must be a non-empty array.');
        }

        $locales = [];

        foreach ($value as $locale) {
            $normalized = $this->nullableLocale($locale);

            if ($normalized !== null && !in_array($normalized, $locales, true)) {
                $locales[] = $normalized;
            }
        }

        if ($locales === []) {
            throw new RuntimeException('Localization supported locales must contain at least one valid locale.');
        }

        return $locales;
    }

    private function localeOr(mixed $value, string $default): string
    {
        return $this->nullableLocale($value) ?? $default;
    }

    private function nullableLocale(mixed $value): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }

        $normalized = strtolower(trim((string) $value));

        return $normalized === '' ? null : $normalized;
    }

}
