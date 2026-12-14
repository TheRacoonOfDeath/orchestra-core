<?php

declare(strict_types=1);

namespace Orchestra\Core\Tests\Dependencies;

use Orchestra\Core\Dependencies;
use Orchestra\Core\Tests\Fakes\WordPress;
use Orchestra\FakeDecorations\Plugin as Decorations;
use Orchestra\FakeLibrary\Plugin as Library;
use Orchestra\FakeMembers\Plugin as Members;
use Orchestra\FakeMissing\Plugin as Missing;
use Orchestra\FakeOld\Plugin as Old;
use Orchestra\FakeProjects\Plugin as Projects;
use Orchestra\FakeSeating\Plugin as Seating;
use PHPUnit\Framework\TestCase;

final class DependenciesTest extends TestCase
{
    protected function setUp(): void
    {
        WordPress::reset();
        Dependencies::reset();
    }

    public function testMetRequirementsRegisterNothing(): void
    {
        $this->assertTrue(Dependencies::check(Library::class, ['orchestra_library']));
        $this->assertSame([], Dependencies::reported());
        $this->assertSame([], WordPress::$shortcodes);
        $this->assertSame([], WordPress::$actions);
    }

    public function testATooOldProviderSwitchesThePluginOff(): void
    {
        $this->assertFalse(Dependencies::check(Projects::class, ['orchestra_projects']));

        $this->assertSame([[
            'plugin' => Projects::class,
            'provider' => Library::class,
            'kind' => Dependencies::TOO_OLD,
            'required' => '0.17.0',
            'installed' => '0.16.0',
            'optional' => false,
        ]], Dependencies::reported());
        $this->assertSame(['orchestra_projects'], \array_keys(WordPress::$shortcodes));
        $this->assertSame(['admin_notices'], WordPress::$actions);
        $this->assertSame(
            'Orchestra FakeProjects is switched off: it needs Orchestra FakeLibrary 0.17.0 or later'
                . ' (installed: 0.16.0). Please update Orchestra FakeLibrary.',
            Dependencies::message(Dependencies::reported()[0])
        );
    }

    public function testAPluginIsOffWhenAProviderIsOff(): void
    {
        $this->assertFalse(Dependencies::check(Seating::class));

        $problems = Dependencies::reported();
        $this->assertCount(1, $problems);
        $this->assertSame(Dependencies::SWITCHED_OFF, $problems[0]['kind']);
        $this->assertSame(
            'Orchestra FakeSeating is switched off because Orchestra FakeProjects is switched off.',
            Dependencies::message($problems[0])
        );
    }

    public function testMissingProvidersAndReleasesWithoutVersionAreReported(): void
    {
        $this->assertFalse(Dependencies::check(Members::class));
        $this->assertFalse(Dependencies::check(Decorations::class));

        $problems = Dependencies::reported();
        $this->assertSame([Dependencies::MISSING, Dependencies::TOO_OLD], \array_column($problems, 'kind'));
        $this->assertNull($problems[1]['installed']);
        $this->assertStringContainsString('(installed: an older version)', Dependencies::message($problems[1]));
        $this->assertStringContainsString('Please activate Orchestra FakeMissing', Dependencies::message($problems[0]));
    }

    public function testTheSameProblemIsReportedOnce(): void
    {
        Dependencies::check(Projects::class);
        Dependencies::check(Projects::class);

        $this->assertCount(1, Dependencies::reported());
        $this->assertSame(['admin_notices'], WordPress::$actions);
    }

    public function testOptionalPluginsAreUsedWhenRecentEnough(): void
    {
        $this->assertTrue(Dependencies::supports(Members::class, Library::class));
        $this->assertSame([], Dependencies::reported());
    }

    public function testMissingOptionalPluginsAreNotReported(): void
    {
        $this->assertFalse(Dependencies::supports(Members::class, Missing::class));
        $this->assertFalse(Dependencies::supports(Members::class, 'Orchestra\Undeclared\Plugin'));
        $this->assertSame([], Dependencies::reported());
    }

    public function testTooOldOptionalPluginsAreReported(): void
    {
        $this->assertFalse(Dependencies::supports(Decorations::class, Library::class));
        $this->assertFalse(Dependencies::supports(Members::class, Old::class));

        $problems = Dependencies::reported();
        $this->assertCount(2, $problems);
        $this->assertTrue($problems[0]['optional']);
        $this->assertSame(
            'Orchestra FakeDecorations works without Orchestra FakeLibrary until Orchestra FakeLibrary is'
                . ' updated to 0.17.0 or later (installed: 0.16.0).',
            Dependencies::message($problems[0])
        );
    }

    public function testOptionalPluginsThatAreSwitchedOffAreNotUsed(): void
    {
        $this->assertFalse(Dependencies::supports(Members::class, Projects::class));
        $this->assertSame([], Dependencies::reported(), 'the switched-off plugin reports its own problems');
    }

    public function testNamesComeFromTheNamespace(): void
    {
        $this->assertSame('Orchestra Library', Dependencies::name('Orchestra\Library\Plugin'));
    }
}
