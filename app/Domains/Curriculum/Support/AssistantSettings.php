<?php

namespace App\Domains\Curriculum\Support;

use App\Domains\Settings\Actions\GetSettingAction;
use App\Domains\Settings\Actions\SetSettingAction;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Where the assistant's key and provider live (CURRICULUM_BUILD_SPEC §11):
 * the settings table, the key encrypted with the app key, read back only
 * here and by the binding. Screens see its last four characters.
 */
final class AssistantSettings
{
    public const PROVIDERS = ['none', 'claude', 'gemini'];

    public const FEATURES = ['import', 'draft', 'improve', 'check', 'translate', 'consistency'];

    public static function provider(): string
    {
        $provider = (string) app(GetSettingAction::class)->execute('curriculum.assistant.provider', 'none');

        return in_array($provider, self::PROVIDERS, true) ? $provider : 'none';
    }

    public static function key(string $provider): string
    {
        $stored = (string) app(GetSettingAction::class)->execute('curriculum.assistant.key.'.$provider, '');
        if ($stored === '') {
            return '';
        }
        try {
            return Crypt::decryptString($stored);
        } catch (DecryptException) {
            // A key stored under another app key cannot be read: treat it as unset.
            return '';
        }
    }

    public static function lastFour(string $provider): ?string
    {
        $key = self::key($provider);

        return $key === '' ? null : mb_substr($key, -4);
    }

    public static function saveKey(string $provider, ?string $key): void
    {
        app(SetSettingAction::class)->execute('curriculum.assistant.key.'.$provider, $key === null || $key === '' ? '' : Crypt::encryptString($key), 'encrypted', 'curriculum', 'Curriculum assistant key ('.$provider.')');
    }

    public static function saveProvider(string $provider): void
    {
        app(SetSettingAction::class)->execute('curriculum.assistant.provider', $provider, 'string', 'curriculum', 'Curriculum assistant provider');
    }

    /** The master switch. */
    public static function on(): bool
    {
        return (bool) config('curriculum.assistant.enabled', false);
    }

    /** @return list<string> the features switched on, each needing the master switch too */
    public static function features(): array
    {
        if (! self::on()) {
            return [];
        }

        return array_values(array_filter(self::FEATURES, fn (string $f) => (bool) config('curriculum.assistant.features.'.$f, false)));
    }
}
