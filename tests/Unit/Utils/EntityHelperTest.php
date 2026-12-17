<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Utils;

use Kachnitel\AdminBundle\Utils\EntityHelper;
use Kachnitel\AdminBundle\Utils\ObjectHelper;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

/**
 * Covers EntityHelper::getEntityLabel() and, through it, ObjectHelper::stringify().
 *
 * Priority under test:
 *   label (getter, then public prop) -> name -> title -> value -> __toString() -> #getId() -> #id prop -> short class name
 *
 * An empty / null / non-stringable / throwing candidate is skipped, never returned.
 */
#[PHPUnit\CoversClass(EntityHelper::class)]
#[PHPUnit\UsesClass(ObjectHelper::class)]
#[PHPUnit\Group('entity-helper')]
final class EntityHelperTest extends TestCase
{
    // ── getLabel() / getName() / getTitle() getters ───────────────────────────

    #[PHPUnit\Test]
    public function prefersGetLabelOverEverythingElse(): void
    {
        $entity = new class {
            public function getLabel(): string { return 'From label'; }
            public function getName(): string { return 'From name'; }
            public function getTitle(): string { return 'From title'; }
            public function __toString(): string { return 'From toString'; }
            public function getId(): int { return 1; }
        };

        $this->assertSame('From label', EntityHelper::getEntityLabel($entity));
    }

    #[PHPUnit\Test]
    public function fallsBackToGetNameWhenNoGetLabel(): void
    {
        $entity = new class {
            public function getName(): string { return 'From name'; }
            public function getTitle(): string { return 'From title'; }
        };

        $this->assertSame('From name', EntityHelper::getEntityLabel($entity));
    }

    #[PHPUnit\Test]
    public function fallsBackToGetTitleWhenNoGetLabelOrGetName(): void
    {
        $entity = new class {
            public function getTitle(): string { return 'From title'; }
        };

        $this->assertSame('From title', EntityHelper::getEntityLabel($entity));
    }

    // ── Public property variants ──────────────────────────────────────────────

    #[PHPUnit\Test]
    public function usesPublicLabelPropertyWhenNoGetter(): void
    {
        $entity = new class {
            public string $label = 'Prop label';
        };

        $this->assertSame('Prop label', EntityHelper::getEntityLabel($entity));
    }

    #[PHPUnit\Test]
    public function usesPublicNameAndTitlePropertiesInOrder(): void
    {
        $nameAndTitle = new class {
            public string $title = 'Prop title';
            public string $name = 'Prop name';
        };
        $titleOnly = new class {
            public string $title = 'Prop title';
        };

        $this->assertSame('Prop name', EntityHelper::getEntityLabel($nameAndTitle));
        $this->assertSame('Prop title', EntityHelper::getEntityLabel($titleOnly));
    }

    #[PHPUnit\Test]
    public function getterForEarlierPropertyBeatsPublicPropertyOfLaterOne(): void
    {
        $entity = new class {
            public string $label = 'Prop label';
            public function getLabel(): string { return 'Getter label'; }
        };

        $this->assertSame('Getter label', EntityHelper::getEntityLabel($entity));
    }

    #[PHPUnit\Test]
    public function publicLabelPropertyBeatsGetNameGetter(): void
    {
        $entity = new class {
            public string $label = 'Prop label';
            public function getName(): string { return 'Getter name'; }
        };

        $this->assertSame('Prop label', EntityHelper::getEntityLabel($entity));
    }

    #[PHPUnit\Test]
    public function nullPublicPropertyIsSkipped(): void
    {
        $entity = new class {
            public ?string $label = null;
            public string $name = 'Prop name';
        };

        $this->assertSame('Prop name', EntityHelper::getEntityLabel($entity));
    }

    // ── ObjectHelper::stringify() behaviour via getters ──────────────────────────

    #[PHPUnit\Test]
    public function scalarGetterValuesAreCastToString(): void
    {
        $int = new class {
            public function getLabel(): int { return 5; }
        };
        $bool = new class {
            public function getLabel(): bool { return true; }
        };

        $this->assertSame('5', EntityHelper::getEntityLabel($int));
        $this->assertSame('1', EntityHelper::getEntityLabel($bool));
    }

    #[PHPUnit\Test]
    public function stringableGetterValueIsCastToString(): void
    {
        $entity = new class {
            public function getName(): object
            {
                return new class {
                    public function __toString(): string { return 'Stringable name'; }
                };
            }
        };

        $this->assertSame('Stringable name', EntityHelper::getEntityLabel($entity));
    }

    #[PHPUnit\Test]
    public function getterReturningNullIsSkipped(): void
    {
        $entity = new class {
            public function getLabel(): ?string { return null; } // @phpstan-ignore return.unusedType
            public function getName(): string { return 'From name'; }
        };

        $this->assertSame('From name', EntityHelper::getEntityLabel($entity));
    }

    #[PHPUnit\Test]
    public function getterReturningEmptyStringIsSkipped(): void
    {
        $entity = new class {
            public function getLabel(): string { return ''; }
            public function getName(): string { return 'From name'; }
        };

        $this->assertSame('From name', EntityHelper::getEntityLabel($entity));
    }

    #[PHPUnit\Test]
    public function nonStringableObjectGetterValueIsSkipped(): void
    {
        $entity = new class {
            public function getLabel(): object { return new \stdClass(); }
            public function getTitle(): string { return 'From title'; }
        };

        $this->assertSame('From title', EntityHelper::getEntityLabel($entity));
    }

    #[PHPUnit\Test]
    public function throwingGetterIsSkipped(): void
    {
        $entity = new class {
            public function getLabel(): string { throw new \RuntimeException('boom'); }
            public function getName(): string { return 'From name'; }
        };

        $this->assertSame('From name', EntityHelper::getEntityLabel($entity));
    }

    #[PHPUnit\Test]
    public function emptyPublicPropertyIsSkipped(): void
    {
        $entity = new class {
            public string $label = '';
            public string $name = 'Prop name';
        };

        $this->assertSame('Prop name', EntityHelper::getEntityLabel($entity));
    }

    // ── value (between title and __toString) ──────────────────────────────────

    #[PHPUnit\Test]
    public function fallsBackToGetValueWhenNoLabelNameOrTitle(): void
    {
        $entity = new class {
            public function getValue(): string { return 'From value'; }
            public function __toString(): string { return 'From toString'; }
            public function getId(): int { return 1; }
        };

        $this->assertSame('From value', EntityHelper::getEntityLabel($entity));
    }

    #[PHPUnit\Test]
    public function usesPublicValuePropertyWhenNoGetter(): void
    {
        $entity = new class {
            public string $value = 'Prop value';
        };

        $this->assertSame('Prop value', EntityHelper::getEntityLabel($entity));
    }

    #[PHPUnit\Test]
    public function titleBeatsValue(): void
    {
        $entity = new class {
            public function getValue(): string { return 'From value'; }
            public function getTitle(): string { return 'From title'; }
        };

        $this->assertSame('From title', EntityHelper::getEntityLabel($entity));
    }

    // ── Custom getter ─────────────────────────────────────────────────────────

    #[PHPUnit\Test]
    public function customGetterBeatsTheWholeChain(): void
    {
        $entity = new class {
            public function getDisplayName(): string { return 'Custom'; }
            public function getLabel(): string { return 'From label'; }
        };

        $this->assertSame('Custom', EntityHelper::getEntityLabel($entity, 'getDisplayName'));
    }

    #[PHPUnit\Test]
    public function missingOrEmptyCustomGetterFallsThroughToTheChain(): void
    {
        $entity = new class {
            public function getBlank(): string { return ''; }
            public function getLabel(): string { return 'From label'; }
        };

        $this->assertSame('From label', EntityHelper::getEntityLabel($entity, 'getDoesNotExist'));
        $this->assertSame('From label', EntityHelper::getEntityLabel($entity, 'getBlank'));
    }

    // ── __toString() fallback ─────────────────────────────────────────────────

    #[PHPUnit\Test]
    public function emptyOrThrowingToStringFallsThroughToId(): void
    {
        $empty = new class {
            public function __toString(): string { return ''; }
            public function getId(): int { return 9; }
        };
        $throwing = new class {
            public function __toString(): string { throw new \RuntimeException('boom'); }
            public function getId(): int { return 3; }
        };

        $this->assertSame('#9', EntityHelper::getEntityLabel($empty));
        $this->assertSame('#3', EntityHelper::getEntityLabel($throwing));
    }

    #[PHPUnit\Test]
    public function fallsBackToToStringWhenNoLabelGettersOrProperties(): void
    {
        $entity = new class {
            public function __toString(): string { return 'From toString'; }
            public function getId(): int { return 9; }
        };

        $this->assertSame('From toString', EntityHelper::getEntityLabel($entity));
    }

    // ── Id fallbacks ──────────────────────────────────────────────────────────

    #[PHPUnit\Test]
    public function fallsBackToHashGetIdWhenNothingElseMatches(): void
    {
        $entity = new class {
            public function getId(): int { return 42; }
        };

        $this->assertSame('#42', EntityHelper::getEntityLabel($entity));
    }

    #[PHPUnit\Test]
    public function nullIdFallsThroughToShortClassName(): void
    {
        $entity = new EntityHelperUnsavedFixture();

        $this->assertSame('EntityHelperUnsavedFixture', EntityHelper::getEntityLabel($entity));
    }

    #[PHPUnit\Test]
    public function fallsBackToHashPublicIdPropertyWhenNoGetId(): void
    {
        $entity = new class {
            public int $id = 7;
        };

        $this->assertSame('#7', EntityHelper::getEntityLabel($entity));
    }

    #[PHPUnit\Test]
    public function getIdBeatsPublicIdProperty(): void
    {
        $entity = new class {
            public int $id = 7;
            public function getId(): int { return 8; }
        };

        $this->assertSame('#8', EntityHelper::getEntityLabel($entity));
    }

    // ── Last resort ───────────────────────────────────────────────────────────

    #[PHPUnit\Test]
    public function fallsBackToShortClassNameWhenNothingIsAvailable(): void
    {
        $this->assertSame('EntityHelperBareFixture', EntityHelper::getEntityLabel(new EntityHelperBareFixture()));
    }
}

/** Named (non-anonymous) fixture so getShortName() is predictable. */
final class EntityHelperBareFixture {}

/** Unsaved entity: getId() is null until Doctrine assigns it. */
final class EntityHelperUnsavedFixture
{
    public function getId(): ?int // @phpstan-ignore return.unusedType
    {
        return null;
    }
}
