<?php

declare(strict_types=1);

namespace IchHabRecht\BegroupsRoles\Tests\Functional\Backend\ToolbarItems;

use IchHabRecht\BegroupsRoles\Backend\ToolbarItems\RoleSwitcher;
use IchHabRecht\BegroupsRoles\Tests\Functional\BackendUserTrait;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\Toolbar\ToolbarItemsRegistry;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Page\ImportMapFactory;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class RoleSwitcherTest extends FunctionalTestCase
{
    use BackendUserTrait;

    protected array $coreExtensionsToLoad = ['backend'];

    protected array $testExtensionsToLoad = [
        'ideative/begroups-roles',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../../Fixtures/BackendUsers.csv');
    }

    private function roleSwitcher(): RoleSwitcher
    {
        return $this->get(RoleSwitcher::class);
    }

    #[Test]
    public function isRegisteredAsToolbarItem(): void
    {
        $this->logInBackendUser(3);

        $roleSwitchers = array_filter(
            $this->get(ToolbarItemsRegistry::class)->getToolbarItems(),
            static fn(object $toolbarItem): bool => $toolbarItem instanceof RoleSwitcher
        );
        self::assertCount(1, $roleSwitchers);
    }

    #[Test]
    public function noAccessWhenRolesAreNotEnabledForTheUser(): void
    {
        $this->logInBackendUser(2);

        self::assertFalse($this->roleSwitcher()->checkAccess());
    }

    #[Test]
    public function noAccessWhenTheUserHasNoRoleGroup(): void
    {
        $this->logInBackendUser(4);

        self::assertFalse($this->roleSwitcher()->checkAccess());
    }

    #[Test]
    public function itemShowsAllGroupsAndDropDownListsTheRoles(): void
    {
        $this->logInBackendUser(3);
        $roleSwitcher = $this->roleSwitcher();

        self::assertTrue($roleSwitcher->checkAccess());
        self::assertStringContainsString('[All groups]', $roleSwitcher->getItem());
        $dropDown = $roleSwitcher->getDropDown();
        self::assertStringContainsString('data-role="4"', $dropDown);
        self::assertStringContainsString('Maintain Content', $dropDown);
        // Neither "All groups" (already selected) nor groups that are not roles
        self::assertStringNotContainsString('data-role="0"', $dropDown);
        self::assertStringNotContainsString('data-role="2"', $dropDown);
    }

    #[Test]
    public function limitedUserSeesItsRoleAndCannotChooseAllGroups(): void
    {
        $this->logInBackendUser(5);
        $roleSwitcher = $this->roleSwitcher();

        self::assertTrue($roleSwitcher->checkAccess());
        self::assertStringContainsString('[Maintain Content]', $roleSwitcher->getItem());
        $dropDown = $roleSwitcher->getDropDown();
        self::assertStringNotContainsString('data-role="0"', $dropDown);
        self::assertStringNotContainsString('data-role="4"', $dropDown);
        self::assertStringContainsString('data-role="5"', $dropDown);
        self::assertStringContainsString('data-role="6"', $dropDown);
    }

    #[Test]
    public function subgroupsOfAGroupExcludingThemAreNotListed(): void
    {
        $this->logInBackendUser(7);
        $roleSwitcher = $this->roleSwitcher();

        self::assertTrue($roleSwitcher->checkAccess());
        $dropDown = $roleSwitcher->getDropDown();
        self::assertStringContainsString('data-role="7"', $dropDown);
        self::assertStringNotContainsString('data-role="5"', $dropDown);
    }

    #[Test]
    public function itemLoadsTheJavaScriptModuleFromTheImportMap(): void
    {
        $this->logInBackendUser(3);
        $roleSwitcher = $this->roleSwitcher();
        $roleSwitcher->checkAccess();
        $roleSwitcher->getItem();

        $specifier = '@ichhabrecht/begroups-roles/Toolbar/RoleSwitcher.js';
        self::assertStringContainsString($specifier, json_encode($this->get(PageRenderer::class)->getJavaScriptRenderer()->toArray(), JSON_UNESCAPED_SLASHES));
        self::assertStringContainsString(
            '/begroups_roles/Resources/Public/JavaScript/Toolbar/RoleSwitcher.js?',
            (string)$this->get(ImportMapFactory::class)->create(false)->resolveImport($specifier, false)
        );
    }

    #[Test]
    public function switchRoleStoresARoleOfTheUser(): void
    {
        $backendUser = $this->logInBackendUser(3);

        $response = $this->roleSwitcher()->switchRoleAction((new ServerRequest())->withParsedBody(['role' => '4']));

        self::assertSame(4, $backendUser->getSessionData('tx_begroupsroles_role'));
        self::assertStringContainsString('/main', json_decode((string)$response->getBody(), true)['redirectUrl']);
    }

    #[Test]
    public function switchRoleFallsBackToAllGroupsForAGroupTheUserIsNotPartOf(): void
    {
        $backendUser = $this->logInBackendUser(3);
        $backendUser->setAndSaveSessionData('tx_begroupsroles_role', 4);

        $this->roleSwitcher()->switchRoleAction((new ServerRequest())->withParsedBody(['role' => '5']));

        self::assertSame(0, $backendUser->getSessionData('tx_begroupsroles_role'));
    }
}
