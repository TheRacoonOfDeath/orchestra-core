<?php

declare(strict_types=1);

namespace Orchestra\Core;

use Orchestra\Core\Ui\Html;

/**
 * Checks the versions of the Orchestra plugins a plugin needs, since 0.24.
 *
 * WordPress's `Requires Plugins:` only checks that a plugin is active, and plugins are updated one by
 * one. A consumer updated before its provider would call code that does not exist yet. Every plugin's
 * `Plugin` class therefore declares
 *
 *     public const VERSION = '0.55.0';                              // = "Version:" in the header
 *     public const REQUIRES = [LibraryPlugin::class => '0.17.0'];   // switched off without them
 *     public const SUPPORTS = [EmailPlugin::class => '0.14.0'];     // optional integrations
 *
 * and calls {@see check()} first on `plugins_loaded`. A plugin whose requirements are not met stays
 * switched off: administrators get a notice, and its pages say that the area is being updated.
 * A plugin class without `VERSION` is a release from before this check, so it is too old.
 *
 * @phpstan-type Problem array{
 *     plugin: string, provider: string, kind: string, required: string, installed: ?string, optional: bool
 * }
 */
final class Dependencies
{
    public const MISSING = 'missing';
    public const TOO_OLD = 'too_old';
    public const SWITCHED_OFF = 'switched_off';

    /** @var list<Problem> */
    private static array $problems = [];

    private static bool $noticeRegistered = false;

    /**
     * Whether the plugin's {@see REQUIRES} are met. If not, the problems are shown to administrators
     * and the shortcodes say that the area is being updated; the plugin then registers nothing.
     *
     * @param class-string $plugin The plugin's `Plugin` class
     * @param list<non-empty-string> $shortcodes The plugin's shortcodes
     */
    public static function check(string $plugin, array $shortcodes = []): bool
    {
        $problems = self::problems($plugin);
        if ($problems === []) {
            return true;
        }

        foreach ($problems as $problem) {
            self::report($problem);
        }
        foreach ($shortcodes as $tag) {
            \add_shortcode($tag, [self::class, 'renderUnavailable']);
        }

        return false;
    }

    /**
     * Whether an optional plugin of {@see SUPPORTS} can be used: active, recent enough and running.
     * Only an active plugin that is too old is reported.
     *
     * @param class-string $plugin The plugin's `Plugin` class
     * @param class-string $optional The optional plugin's `Plugin` class
     */
    public static function supports(string $plugin, string $optional): bool
    {
        $required = self::constraints($plugin, 'SUPPORTS')[$optional] ?? null;
        if ($required === null || !\class_exists($optional)) {
            return false;
        }
        $installed = self::version($optional);
        if ($installed === null || \version_compare($installed, $required, '<')) {
            self::report(self::problem($plugin, $optional, self::TOO_OLD, $required, $installed, true));
            return false;
        }

        // A provider that is switched off reports its own problems.
        return self::problems($optional) === [];
    }

    /**
     * The unmet requirements of the plugin, without reporting them.
     *
     * @internal Public for tests.
     * @param class-string $plugin
     * @return list<Problem>
     */
    public static function problems(string $plugin): array
    {
        return self::unmet($plugin, [$plugin => true]);
    }

    /**
     * @internal Public for tests.
     * @return list<Problem>
     */
    public static function reported(): array
    {
        return self::$problems;
    }

    /**
     * @internal Public for tests.
     */
    public static function reset(): void
    {
        self::$problems = [];
        self::$noticeRegistered = false;
    }

    /**
     * "Orchestra Library" for `Orchestra\Library\Plugin`.
     */
    public static function name(string $plugin): string
    {
        $parts = \explode('\\', $plugin);

        return \count($parts) >= 2 ? $parts[0] . ' ' . $parts[1] : $plugin;
    }

    /**
     * @internal Shortcode callback of a switched-off plugin.
     */
    public static function renderUnavailable(): string
    {
        return Html::page(Html::empty(\__(
            'This area is being updated. Please try again in a few minutes.',
            'orchestra-core'
        )), false);
    }

    /**
     * @internal Hooked to `admin_notices`.
     */
    public static function renderNotice(): void
    {
        if (self::$problems === [] || !\current_user_can('update_plugins')) {
            return;
        }

        $items = '';
        foreach (self::$problems as $problem) {
            $items .= '<li>' . \esc_html(self::message($problem)) . '</li>';
        }
        echo '<div class="notice notice-error"><p><strong>'
            . \esc_html__('Orchestra plugins need an update', 'orchestra-core') . '</strong></p><ul>'
            . $items . '</ul></div>';
    }

    /**
     * @param Problem $problem
     */
    public static function message(array $problem): string
    {
        $plugin = self::name($problem['plugin']);
        $provider = self::name($problem['provider']);
        if ($problem['kind'] === self::SWITCHED_OFF) {
            return \sprintf(
                /* translators: 1: plugin, e.g. Orchestra Seating, 2: plugin it needs, e.g. Orchestra Projects */
                \__('%1$s is switched off because %2$s is switched off.', 'orchestra-core'),
                $plugin,
                $provider
            );
        }
        if ($problem['kind'] === self::MISSING) {
            return \sprintf(
                /* translators: 1: plugin, 2: plugin it needs, 3: version, e.g. 0.17.0 */
                \__(
                    '%1$s is switched off: it needs %2$s %3$s or later. Please activate %2$s.',
                    'orchestra-core'
                ),
                $plugin,
                $provider,
                $problem['required']
            );
        }
        $installed = $problem['installed'] ?? \__('an older version', 'orchestra-core');

        return $problem['optional']
            ? \sprintf(
                /* translators: 1: plugin, 2: optional plugin, 3: version, 4: installed version */
                \__(
                    '%1$s works without %2$s until %2$s is updated to %3$s or later (installed: %4$s).',
                    'orchestra-core'
                ),
                $plugin,
                $provider,
                $problem['required'],
                $installed
            )
            : \sprintf(
                /* translators: 1: plugin, 2: plugin it needs, 3: version, 4: installed version */
                \__(
                    '%1$s is switched off: it needs %2$s %3$s or later (installed: %4$s). Please update %2$s.',
                    'orchestra-core'
                ),
                $plugin,
                $provider,
                $problem['required'],
                $installed
            );
    }

    /**
     * @param array<string, true> $visited Guards against cycles
     * @return list<Problem>
     */
    private static function unmet(string $plugin, array $visited): array
    {
        $problems = [];
        foreach (self::constraints($plugin, 'REQUIRES') as $provider => $required) {
            if (!\class_exists($provider)) {
                $problems[] = self::problem($plugin, $provider, self::MISSING, $required, null, false);
                continue;
            }
            $installed = self::version($provider);
            if ($installed === null || \version_compare($installed, $required, '<')) {
                $problems[] = self::problem($plugin, $provider, self::TOO_OLD, $required, $installed, false);
                continue;
            }
            if (!isset($visited[$provider]) && self::unmet($provider, $visited + [$provider => true]) !== []) {
                $problems[] = self::problem($plugin, $provider, self::SWITCHED_OFF, $required, $installed, false);
            }
        }

        return $problems;
    }

    /**
     * @return array<string, string> plugin class => minimum version
     */
    private static function constraints(string $plugin, string $constant): array
    {
        $name = $plugin . '::' . $constant;
        $value = \defined($name) ? \constant($name) : [];
        if (!\is_array($value)) {
            return [];
        }

        $constraints = [];
        foreach ($value as $provider => $version) {
            if (\is_string($provider) && \is_string($version)) {
                $constraints[$provider] = $version;
            }
        }

        return $constraints;
    }

    private static function version(string $plugin): ?string
    {
        $name = $plugin . '::VERSION';
        $value = \defined($name) ? \constant($name) : null;

        return \is_string($value) ? $value : null;
    }

    /**
     * @return Problem
     */
    private static function problem(
        string $plugin,
        string $provider,
        string $kind,
        string $required,
        ?string $installed,
        bool $optional
    ): array {
        return [
            'plugin' => $plugin,
            'provider' => $provider,
            'kind' => $kind,
            'required' => $required,
            'installed' => $installed,
            'optional' => $optional,
        ];
    }

    /**
     * Messages are built when the notice is shown: translations are loaded on `init`, after
     * `plugins_loaded`.
     *
     * @param Problem $problem
     */
    private static function report(array $problem): void
    {
        if (\in_array($problem, self::$problems, true)) {
            return;
        }
        self::$problems[] = $problem;
        if (!self::$noticeRegistered) {
            self::$noticeRegistered = true;
            \add_action('admin_notices', [self::class, 'renderNotice']);
        }
    }
}
