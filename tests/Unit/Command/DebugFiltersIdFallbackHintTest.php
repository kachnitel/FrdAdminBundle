<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Command;

use Kachnitel\AdminBundle\Command\DebugFiltersCommand;
use Kachnitel\AdminBundle\Service\FilterMetadataProvider;
use Kachnitel\AdminBundle\Tests\Unit\Support\CastText\CastTextChild;
use Kachnitel\AdminBundle\Tests\Unit\Support\CastText\EntityManagerFactory;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

#[PHPUnit\CoversNothing]
#[PHPUnit\Group('cast-text-filter')]
final class DebugFiltersIdFallbackHintTest extends TestCase
{
    private const HINT = 'fell back to "id"';

    #[PHPUnit\Test]
    public function hintIsShownOnlyForRelationsThatAutoDetectedId(): void
    {
        $output = $this->executeCommand(false);

        // `bare` has none of label/name/title/value and no explicit searchFields -> hint.
        // `explicitBare` sets searchFields: ['id'] itself, `parent` resolves to "name" -> no hint.
        $this->assertSame(1, substr_count($output, self::HINT), $output);
    }

    #[PHPUnit\Test]
    public function verboseModeExplainsTheFallbackAndHowToFixIt(): void
    {
        $output = $this->executeCommand(true);

        $this->assertStringContainsString('falling back to "id"', $output);
        $this->assertStringContainsString('searchFields', $output);
    }

    private function executeCommand(bool $verbose): string
    {
        $em = EntityManagerFactory::create();
        $tester = new CommandTester(new DebugFiltersCommand(
            $em,
            new FilterMetadataProvider($em),
        ));
        $tester->execute(
            ['entityClass' => CastTextChild::class],
            $verbose ? ['verbosity' => \Symfony\Component\Console\Output\OutputInterface::VERBOSITY_VERBOSE] : [],
        );

        return $tester->getDisplay();
    }
}
