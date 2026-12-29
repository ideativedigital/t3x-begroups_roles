<?php

declare(strict_types=1);

namespace IchHabRecht\BegroupsRoles\Tests\Functional;

use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Session\UserSessionManager;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Logs a backend user in through a real authentication (which calls the postUserLookUp hook), with an optional
 * role already stored in the session
 */
trait BackendUserTrait
{
    protected function logInBackendUser(int $uid, ?int $role = null): BackendUserAuthentication
    {
        $backendUser = GeneralUtility::makeInstance(BackendUserAuthentication::class);
        $session = $backendUser->createUserSession($this->getBackendUserRecordFromDatabase($uid));
        if ($role !== null) {
            $session->set('tx_begroupsroles_role', $role);
            UserSessionManager::create('BE')->updateSession($session);
        }
        $request = new ServerRequest('https://typo3-testing.local/typo3/', 'GET', null, [], [
            'HTTP_HOST' => 'typo3-testing.local',
            'HTTPS' => 'on',
            'REMOTE_ADDR' => '127.0.0.1',
        ]);
        $request = $request
            ->withAttribute('normalizedParams', NormalizedParams::createFromRequest($request))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
            ->withCookieParams(['be_typo_user' => $session->getJwt()]);
        $backendUser = $this->authenticateBackendUser($backendUser, $request);
        $GLOBALS['BE_USER'] = $backendUser;
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
        $GLOBALS['TYPO3_REQUEST'] = $request;
        return $backendUser;
    }

    protected function storedGroups(int $uid): string
    {
        return (string)$this->getBackendUserRecordFromDatabase($uid)['tx_begroupsroles_groups'];
    }
}
