<?php
namespace Cylancer\CyMessageboard\Service;

use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Core\Context\Context;
use Cylancer\CyMessageboard\Domain\Repository\FrontendUserRepository;
use Cylancer\CyMessageboard\Domain\Model\FrontendUser;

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
class FrontendUserService implements SingletonInterface
{
    public function __construct(
        private readonly FrontendUserRepository $frontendUserRepository,
        private readonly Context $context
    ) {
    }

    public function getCurrentUser(): ?FrontendUser
    {
        $uid = $this->getCurrentUserUid();
        return $uid === null ? null : $this->frontendUserRepository->findByUid($uid);
    }

    public function getCurrentUserUid(): ?int
    {
        return $this->isLogged() ? (int)$this->context->getPropertyFromAspect('frontend.user', 'id') : null;
    }

    public function isLogged(): bool
    {
        return (bool)$this->context->getPropertyFromAspect('frontend.user', 'isLoggedIn');
    }
}
