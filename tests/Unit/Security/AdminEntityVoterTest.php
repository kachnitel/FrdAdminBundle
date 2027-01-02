<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Security;

use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Security\AdminEntityVoter;
use Kachnitel\AdminBundle\Service\EntityDiscoveryService;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

#[PHPUnit\Group('voter')]
#[PHPUnit\AllowMockObjectsWithoutExpectations]
final class AdminEntityVoterTest extends TestCase
{
    /** @var EntityDiscoveryService&MockObject */
    private EntityDiscoveryService $entityDiscovery;

    /** @var TokenInterface&MockObject */
    private TokenInterface $token;

    /** @var AccessDecisionManagerInterface&MockObject */
    private AccessDecisionManagerInterface $decisionManager;

    protected function setUp(): void
    {
        $this->entityDiscovery = $this->createMock(EntityDiscoveryService::class);
        $this->token           = $this->createMock(TokenInterface::class);
        $this->decisionManager = $this->createMock(AccessDecisionManagerInterface::class);
    }

    private function makeVoter(?string $defaultRole = 'ROLE_ADMIN'): AdminEntityVoter {
        return new AdminEntityVoter(
            $this->entityDiscovery,
            $defaultRole,
            'App\\Entity\\',
            $this->decisionManager,
            $this->createStub(\Kachnitel\AdminBundle\DataSource\DataSourceRegistry::class)
        );
    }

    private function stubDiscovery(?Admin $attr = null): void
    {
        $this->entityDiscovery->method('resolveEntityClass')->willReturn('App\\Entity\\Product');
        $this->entityDiscovery->method('getAdminAttribute')->willReturn($attr);
    }

    /** * Configure the token AND the decision manager to recognize these roles.
     */
    private function stubAuthenticatedUser(string ...$roles): void
    {
        $this->token->method('getUser')->willReturn($this->createStub(\Symfony\Component\Security\Core\User\UserInterface::class));
        $this->token->method('getRoleNames')->willReturn($roles);

        // Tell the decision manager to return true if it's asked for any of these roles
        $this->decisionManager->method('decide')
            ->willReturnCallback(fn($token, array $attributes): bool => count(
                array_intersect(array_filter($attributes, 'is_string'), $roles)
            ) > 0);
    }

    #[PHPUnit\Test]
    #[PHPUnit\Group('datasource-permissions')]
    public function dataSourcePermissionsDecideAccess(): void
    {
        $registry = $this->createStub(\Kachnitel\AdminBundle\DataSource\DataSourceRegistry::class);
        $registry->method('get')->willReturn(new \Kachnitel\AdminBundle\Tests\Fixtures\RestrictedDataSource());
        $this->stubAuthenticatedUser('ROLE_TEST_VIEW');
        $voter = new AdminEntityVoter($this->entityDiscovery, 'ROLE_ADMIN', 'App\\Entity\\', $this->decisionManager, $registry);

        $vote = fn (string $attribute): int => $voter->vote($this->token, 'restricted', [$attribute]);

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $vote(AdminEntityVoter::ADMIN_INDEX));
        // false disables the action
        $this->assertSame(VoterInterface::ACCESS_DENIED, $vote(AdminEntityVoter::ADMIN_SHOW));
        // unlisted actions fall back to the global role
        $this->assertSame(VoterInterface::ACCESS_DENIED, $vote(AdminEntityVoter::ADMIN_DELETE));
    }

    #[PHPUnit\Test]
    #[PHPUnit\Group('datasource-permissions')]
    public function unlistedActionsOfAnOverridingSourceKeepEntityRules(): void
    {
        $this->stubDiscovery(new Admin(permissions: ['edit' => 'ROLE_EDITOR', 'delete' => false]));
        $this->stubAuthenticatedUser('ROLE_ADMIN');
        $voter = $this->makeOverridingVoter([AdminEntityVoter::ADMIN_INDEX => 'ROLE_ADMIN']);

        $vote = fn (string $attribute): int => $voter->vote($this->token, 'Product', [$attribute]);

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $vote(AdminEntityVoter::ADMIN_INDEX));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $vote(AdminEntityVoter::ADMIN_EDIT));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $vote(AdminEntityVoter::ADMIN_DELETE));
        // neither the source nor the entity lists it: global role
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $vote(AdminEntityVoter::ADMIN_SHOW));
    }

    #[PHPUnit\Test]
    #[PHPUnit\Group('datasource-permissions')]
    public function listedSourcePermissionReplacesEntityRole(): void
    {
        $this->stubDiscovery(new Admin(permissions: ['edit' => 'ROLE_EDITOR']));
        $this->stubAuthenticatedUser('ROLE_AUDITOR');
        $voter = $this->makeOverridingVoter([AdminEntityVoter::ADMIN_EDIT => 'ROLE_AUDITOR']);

        $this->assertSame(
            VoterInterface::ACCESS_GRANTED,
            $voter->vote($this->token, 'Product', [AdminEntityVoter::ADMIN_EDIT]),
        );
    }

    /** @param array<AdminEntityVoter::ADMIN_*, string|false> $permissions */
    private function makeOverridingVoter(array $permissions): AdminEntityVoter
    {
        $source = $this->createStubForIntersectionOfInterfaces([
            \Kachnitel\DataSourceContracts\DataSourceInterface::class,
            \Kachnitel\AdminBundle\DataSource\PermissionAwareDataSourceInterface::class,
        ]);
        $source->method('getPermissions')->willReturn($permissions);
        $registry = $this->createStub(\Kachnitel\AdminBundle\DataSource\DataSourceRegistry::class);
        $registry->method('get')->willReturn($source);

        return new AdminEntityVoter($this->entityDiscovery, 'ROLE_ADMIN', 'App\\Entity\\', $this->decisionManager, $registry);
    }

    #[PHPUnit\Test]
    #[PHPUnit\Group('datasource-permissions')]
    public function unknownDataSourcePermissionKeyThrows(): void
    {
        $source = $this->createStubForIntersectionOfInterfaces([
            \Kachnitel\DataSourceContracts\DataSourceInterface::class,
            \Kachnitel\AdminBundle\DataSource\PermissionAwareDataSourceInterface::class,
        ]);
        $source->method('getPermissions')->willReturn(['index' => 'ROLE_AUDITOR']);
        $registry = $this->createStub(\Kachnitel\AdminBundle\DataSource\DataSourceRegistry::class);
        $registry->method('get')->willReturn($source);
        $voter = new AdminEntityVoter($this->entityDiscovery, 'ROLE_ADMIN', 'App\\Entity\\', $this->decisionManager, $registry);

        $this->expectException(\InvalidArgumentException::class);
        $voter->vote($this->token, 'audit', [AdminEntityVoter::ADMIN_INDEX]);
    }

    // -------------------------------------------------------------------------
    // supports()
    // -------------------------------------------------------------------------

    public function testAbstainsForNonStringSubject(): void
    {
        $voter  = $this->makeVoter();
        $result = $voter->vote($this->token, 42, [AdminEntityVoter::ADMIN_INDEX]);

        $this->assertSame(VoterInterface::ACCESS_ABSTAIN, $result);
    }

    public function testAbstainsForUnsupportedAttribute(): void
    {
        $voter  = $this->makeVoter();
        $result = $voter->vote($this->token, 'Product', ['NOT_AN_ADMIN_ATTR']);

        $this->assertSame(VoterInterface::ACCESS_ABSTAIN, $result);
    }

    #[PHPUnit\DataProvider('actionNamesProvider')]
    public function testActionForMapsEveryAdminAttribute(string $attribute, string $expectedAction): void
    {
        $this->assertSame($expectedAction, AdminEntityVoter::actionFor($attribute));
    }

    public function testActionForThrowsForUnknownAttribute(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        AdminEntityVoter::actionFor('ROLE_SOMETHING');
    }

    /** @return \Iterator<string, array{string, string}> */
    public static function actionNamesProvider(): \Iterator
    {
        yield 'index' => [AdminEntityVoter::ADMIN_INDEX, 'index'];
        yield 'show' => [AdminEntityVoter::ADMIN_SHOW, 'show'];
        yield 'new' => [AdminEntityVoter::ADMIN_NEW, 'new'];
        yield 'edit' => [AdminEntityVoter::ADMIN_EDIT, 'edit'];
        yield 'archive' => [AdminEntityVoter::ADMIN_ARCHIVE, 'archive'];
        yield 'delete' => [AdminEntityVoter::ADMIN_DELETE, 'delete'];
    }

    // -------------------------------------------------------------------------
    // All six ADMIN_* attributes are evaluated (not just INDEX)
    // -------------------------------------------------------------------------

    #[PHPUnit\DataProvider( 'allAdminAttributesProvider')]
    public function testAllAdminAttributesGrantAccessWhenRoleMatches(string $attribute): void
    {
        $this->stubDiscovery();
        $this->stubAuthenticatedUser('ROLE_ADMIN');

        $result = $this->makeVoter()->vote($this->token, 'Product', [$attribute]);
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $result);
    }

    #[PHPUnit\DataProvider('allAdminAttributesProvider')]
    public function testAllAdminAttributesDenyAccessWhenRoleMissing(string $attribute): void
    {
        $this->stubDiscovery();
        $this->stubAuthenticatedUser('ROLE_USER');

        $result = $this->makeVoter()->vote($this->token, 'Product', [$attribute]);

        $this->assertSame(VoterInterface::ACCESS_DENIED, $result);
    }

    /** @return \Iterator<string, array{string}> */
    public static function allAdminAttributesProvider(): \Iterator
    {
        yield 'ADMIN_INDEX' => [AdminEntityVoter::ADMIN_INDEX];
        yield 'ADMIN_SHOW' => [AdminEntityVoter::ADMIN_SHOW];
        yield 'ADMIN_NEW' => [AdminEntityVoter::ADMIN_NEW];
        yield 'ADMIN_EDIT' => [AdminEntityVoter::ADMIN_EDIT];
        yield 'ADMIN_ARCHIVE' => [AdminEntityVoter::ADMIN_ARCHIVE];
        yield 'ADMIN_DELETE' => [AdminEntityVoter::ADMIN_DELETE];
    }

    // -------------------------------------------------------------------------
    // Authentication disabled (defaultRequiredRole = null)
    // -------------------------------------------------------------------------

    public function testGrantsAccessWhenDefaultRequiredRoleIsNull(): void
    {
        $this->stubDiscovery();
        $this->token->expects($this->never())->method('getUser');

        $result = $this->makeVoter(defaultRole: null)->vote($this->token, 'Product', [AdminEntityVoter::ADMIN_INDEX]);

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $result);
    }

    public function testGrantsAccessWhenEntityPermissionNullOverridesGlobalRole(): void
    {
        // Admin attribute exists but has no permissions → falls back to defaultRole = null
        $this->stubDiscovery(new Admin());
        $this->token->expects($this->never())->method('getUser');

        $result = $this->makeVoter(defaultRole: null)->vote($this->token, 'Product', [AdminEntityVoter::ADMIN_INDEX]);

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $result);
    }

    // -------------------------------------------------------------------------
    // Unauthenticated user
    // -------------------------------------------------------------------------

    public function testDeniesAccessWhenUserIsNotAuthenticated(): void
    {
        $this->stubDiscovery();
        $this->token->method('getUser')->willReturn(null);

        $result = $this->makeVoter()->vote($this->token, 'Product', [AdminEntityVoter::ADMIN_INDEX]);

        $this->assertSame(VoterInterface::ACCESS_DENIED, $result);
    }

    // -------------------------------------------------------------------------
    // Role matching – no hierarchy
    // -------------------------------------------------------------------------

    public function testDeniesAccessWhenUserHasInheritingRoleButNoHierarchyConfigured(): void
    {
        // Without a RoleHierarchyInterface, the voter does simple string comparison.
        // ROLE_SUPER_ADMIN does NOT satisfy ROLE_ADMIN in that mode.
        $this->stubDiscovery();
        $this->stubAuthenticatedUser('ROLE_SUPER_ADMIN');

        $result = $this->makeVoter()->vote($this->token, 'Product', [AdminEntityVoter::ADMIN_INDEX]);

        $this->assertSame(VoterInterface::ACCESS_DENIED, $result);
    }

    // -------------------------------------------------------------------------
    // Entity-specific permission overrides
    // -------------------------------------------------------------------------

    public function testEntitySpecificPermissionOverridesDefaultRole(): void
    {
        // Default requires ROLE_ADMIN, but entity index only requires ROLE_USER.
        $this->stubDiscovery(new Admin(permissions: ['index' => 'ROLE_USER']));
        $this->stubAuthenticatedUser('ROLE_USER');

        $result = $this->makeVoter()->vote($this->token, 'Product', [AdminEntityVoter::ADMIN_INDEX]);

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $result);
    }

    public function testEntitySpecificPermissionDeniesWhenUserLacksOverrideRole(): void
    {
        // Entity edit requires ROLE_EDITOR — user only has ROLE_ADMIN (default).
        $this->stubDiscovery(new Admin(permissions: ['edit' => 'ROLE_EDITOR']));
        $this->stubAuthenticatedUser('ROLE_ADMIN');

        $result = $this->makeVoter()->vote($this->token, 'Product', [AdminEntityVoter::ADMIN_EDIT]);

        $this->assertSame(VoterInterface::ACCESS_DENIED, $result);
    }

    public function testEntitySpecificPermissionWorksWithHierarchy(): void
    {
        // Instead of mocking the hierarchy, we simply tell the DecisionManager
        // that SUPER_EDITOR is allowed to perform roles that standard users aren't.
        $this->stubDiscovery(new Admin(permissions: ['edit' => 'ROLE_EDITOR']));
        $this->token->method('getUser')->willReturn($this->createStub(\Symfony\Component\Security\Core\User\UserInterface::class));

        $this->decisionManager->expects($this->once())->method('decide')
            ->with($this->token, ['ROLE_EDITOR'])
            ->willReturn(true);

        $result = $this->makeVoter()->vote($this->token, 'Product', [AdminEntityVoter::ADMIN_EDIT]);
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $result);
    }

    #[PHPUnit\Group('action-disabling')]
    public function testDeniesDisabledActionEvenWhenUserHasRequiredRole(): void
    {
        $this->stubDiscovery(new Admin(permissions: ['new' => false]));
        $this->stubAuthenticatedUser('ROLE_ADMIN');

        $result = $this->makeVoter()->vote($this->token, 'Product', [AdminEntityVoter::ADMIN_NEW]);

        $this->assertSame(VoterInterface::ACCESS_DENIED, $result);
    }

    #[PHPUnit\Group('action-disabling')]
    public function testDeniesDisabledActionWhenDefaultRequiredRoleIsNull(): void
    {
        $this->stubDiscovery(new Admin(permissions: ['new' => false]));
        $this->token->expects($this->never())->method('getUser');

        $result = $this->makeVoter(defaultRole: null)->vote($this->token, 'Product', [AdminEntityVoter::ADMIN_NEW]);

        $this->assertSame(VoterInterface::ACCESS_DENIED, $result);
    }

    #[PHPUnit\Group('action-disabling')]
    public function testSiblingActionWithRolePermissionRemainsAccessible(): void
    {
        $this->stubDiscovery(new Admin(permissions: ['new' => false, 'edit' => 'ROLE_EDITOR']));
        $this->stubAuthenticatedUser('ROLE_EDITOR');

        $result = $this->makeVoter()->vote($this->token, 'Product', [AdminEntityVoter::ADMIN_EDIT]);

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $result);
    }

    #[PHPUnit\Group('action-disabling')]
    public function testEntityWithoutPermissionsStillUsesDefaultRole(): void
    {
        $this->stubDiscovery(new Admin());
        $this->stubAuthenticatedUser('ROLE_ADMIN');

        $result = $this->makeVoter()->vote($this->token, 'Product', [AdminEntityVoter::ADMIN_NEW]);

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $result);
    }

    // -------------------------------------------------------------------------
    // Entity resolution edge cases
    // -------------------------------------------------------------------------

    public function testFallsBackToDefaultRoleWhenEntityNotResolvable(): void
    {
        // resolveEntityClass returns null → voter uses defaultRequiredRole
        $this->entityDiscovery->method('resolveEntityClass')->willReturn(null);
        $this->entityDiscovery->expects($this->never())->method('getAdminAttribute');

        $this->stubAuthenticatedUser('ROLE_ADMIN');

        $result = $this->makeVoter()->vote($this->token, 'UnknownEntity', [AdminEntityVoter::ADMIN_INDEX]);

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $result);
    }

    public function testFallsBackToDefaultRoleWhenEntityHasNoAdminAttribute(): void
    {
        // Entity resolves but has no #[Admin] attribute
        $this->entityDiscovery->method('resolveEntityClass')->willReturn('App\\Entity\\Product');
        $this->entityDiscovery->method('getAdminAttribute')->willReturn(null);

        $this->stubAuthenticatedUser('ROLE_ADMIN');

        $result = $this->makeVoter()->vote($this->token, 'Product', [AdminEntityVoter::ADMIN_INDEX]);

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $result);
    }

    public function testDeniesWhenEntityNotResolvableAndUserLacksDefaultRole(): void
    {
        $this->entityDiscovery->method('resolveEntityClass')->willReturn(null);

        $this->stubAuthenticatedUser('ROLE_USER');

        $result = $this->makeVoter()->vote($this->token, 'UnknownEntity', [AdminEntityVoter::ADMIN_INDEX]);

        $this->assertSame(VoterInterface::ACCESS_DENIED, $result);
    }
}
