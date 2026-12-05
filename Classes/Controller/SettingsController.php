<?php
namespace Cylancer\CyMessageboard\Controller;

use Cylancer\CyMessageboard\Domain\Model\Settings;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Http\ForwardResponse;
use Cylancer\CyMessageboard\Domain\Repository\FrontendUserRepository;
use Cylancer\CyMessageboard\Service\FrontendUserService;

/**
 *
 * This file is part of the "Message board" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2025-2026 C. Gogolin <service@cylancer.net>
 *
 */
class SettingsController extends ActionController
{
    public function __construct(
        private readonly FrontendUserService $frontendUserService,
        private readonly FrontendUserRepository $frontendUserRepository
    ) {
    }

    public function showAction(): ResponseInterface
    {
        $user = $this->frontendUserService->getCurrentUser();
        if ($user !== null) {
            $settings = new Settings();
            $settings->setInfoMailWhenMessageBoardChanged($user->getInfoMailWhenMessageBoardChanged());
            $this->view->assign('settings', $settings);
        }
        return $this->htmlResponse();
    }

    public function saveAction(Settings $settings): ResponseInterface
    {
        $user = $this->frontendUserService->getCurrentUser();
        if ($user !== null) {
            $user->setInfoMailWhenMessageBoardChanged($settings->getInfoMailWhenMessageBoardChanged());
            $this->frontendUserRepository->update($user);
        }
        return new ForwardResponse('show');
    }
}
