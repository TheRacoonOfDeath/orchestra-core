<?php

/**
 * Plugin classes for DependenciesTest: only their constants matter.
 */

declare(strict_types=1);

namespace Orchestra\FakeCore {
    final class Plugin
    {
        public const VERSION = '0.24.0';
    }
}

namespace Orchestra\FakeLibrary {
    final class Plugin
    {
        public const VERSION = '0.16.0';
        public const REQUIRES = [\Orchestra\FakeCore\Plugin::class => '0.24.0'];
    }
}

namespace Orchestra\FakeOld {
    /** A release from before the check: no VERSION. */
    final class Plugin
    {
    }
}

namespace Orchestra\FakeProjects {
    final class Plugin
    {
        public const VERSION = '0.55.0';
        public const REQUIRES = [
            \Orchestra\FakeCore\Plugin::class => '0.24.0',
            \Orchestra\FakeLibrary\Plugin::class => '0.17.0',
        ];
    }
}

namespace Orchestra\FakeSeating {
    final class Plugin
    {
        public const VERSION = '0.19.0';
        public const REQUIRES = [\Orchestra\FakeProjects\Plugin::class => '0.55.0'];
    }
}

namespace Orchestra\FakeMembers {
    final class Plugin
    {
        public const VERSION = '0.28.0';
        public const REQUIRES = [
            \Orchestra\FakeCore\Plugin::class => '0.24.0',
            \Orchestra\FakeMissing\Plugin::class => '0.1.0',
        ];
        public const SUPPORTS = [
            \Orchestra\FakeLibrary\Plugin::class => '0.16.0',
            \Orchestra\FakeProjects\Plugin::class => '0.55.0',
            \Orchestra\FakeOld\Plugin::class => '0.1.0',
            \Orchestra\FakeMissing\Plugin::class => '0.1.0',
        ];
    }
}

namespace Orchestra\FakeDecorations {
    final class Plugin
    {
        public const VERSION = '0.3.0';
        public const REQUIRES = [
            \Orchestra\FakeCore\Plugin::class => '0.24.0',
            \Orchestra\FakeOld\Plugin::class => '0.1.0',
        ];
        public const SUPPORTS = [\Orchestra\FakeLibrary\Plugin::class => '0.17.0'];
    }
}
