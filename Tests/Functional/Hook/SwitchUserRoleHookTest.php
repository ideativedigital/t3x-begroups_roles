<?php

declare(strict_types=1);

namespace IchHabRecht\BegroupsRoles\Tests\Functional\Hook;

use IchHabRecht\BegroupsRoles\Hook\SwitchUserRoleHook;
use IchHabRecht\BegroupsRoles\Tests\Functional\BackendUserTrait;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * The hook is called by the core during a real backend authentication (postUserLookUp)
 */
final class SwitchUserRoleHookTest extends FunctionalTestCase
{
    use BackendUserTrait;

    protected array $coreExtensionsToLoad = ['backend', 'frontend'];

    protected array $testExtensionsToLoad = [
        'ideative/begroups-roles',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/BackendUsers.csv');
    }

    #[Test]
    public function userWithoutRolesEnabledIsNotChanged(): void
    {
        $backendUser = $this->logInBackendUser(2);

        self::assertSame('2', (string)$backendUser->user['usergroup']);
        self::assertSame('', $this->storedGroups(2));
        self::assertSame('', $backendUser->getSessionData('tx_begroupsroles_role') ?? '');
    }

    #[Test]
    public function firstLoginStoresDirectAndInheritedGroupsAndKeepsAllGroups(): void
    {
        $backendUser = $this->logInBackendUser(3);

        self::assertSame('2,1,4', $this->storedGroups(3));
        self::assertSame(0, $backendUser->getSessionData('tx_begroupsroles_role'));
        self::assertSame('2', (string)$backendUser->user['usergroup']);
    }

    #[Test]
    public function limitedUserGetsTheFirstRoleInAlphabeticalOrder(): void
    {
        $backendUser = $this->logInBackendUser(5);

        // Roles of the user: Maintain Content (4), Maintain News (5), Maintain Products (6)
        self::assertSame(4, $backendUser->getSessionData('tx_begroupsroles_role'));
        self::assertSame(4, $backendUser->user['usergroup']);
        self::assertSame([4], $backendUser->userGroupsUID);
        self::assertSame('4', $backendUser->user['db_mountpoints']);
    }

    #[Test]
    public function roleFromSessionRestrictsTheUserToThatGroup(): void
    {
        $this->logInBackendUser(3);
        $backendUser = $this->logInBackendUser(3, 4);

        self::assertSame(4, $backendUser->getSessionData('tx_begroupsroles_role'));
        self::assertSame(4, $backendUser->user['usergroup']);
        self::assertSame([4], $backendUser->userGroupsUID);
        self::assertSame('4', $backendUser->user['db_mountpoints']);
    }

    #[Test]
    public function roleOutsideTheGroupsOfTheUserIsIgnored(): void
    {
        $this->logInBackendUser(3);
        $backendUser = $this->logInBackendUser(3, 5);

        self::assertSame(0, $backendUser->getSessionData('tx_begroupsroles_role'));
        self::assertSame('2', (string)$backendUser->user['usergroup']);
    }

    #[Test]
    public function adminLosesAdminRightsInARole(): void
    {
        $this->logInBackendUser(6);
        self::assertTrue($this->logInBackendUser(6)->isAdmin());

        $backendUser = $this->logInBackendUser(6, 4);

        self::assertFalse($backendUser->isAdmin());
        self::assertSame([4], $backendUser->userGroupsUID);
    }

    #[Test]
    public function frontendUserIsIgnored(): void
    {
        $frontendUser = new FrontendUserAuthentication();
        $frontendUser->user = ['uid' => 3, 'usergroup' => '2', 'tx_begroupsroles_enabled' => 1];

        $this->get(SwitchUserRoleHook::class)->setUserGroup(['pObj' => $frontendUser]);

        self::assertSame(['uid' => 3, 'usergroup' => '2', 'tx_begroupsroles_enabled' => 1], $frontendUser->user);
        self::assertSame('', $this->storedGroups(3));
    }
}
