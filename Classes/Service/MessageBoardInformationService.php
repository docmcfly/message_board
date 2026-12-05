<?php

namespace Cylancer\CyMessageboard\Service;

use Cylancer\CyMessageboard\Domain\Model\FrontendUser;
use Cylancer\CyMessageboard\Domain\Model\Message;
use Cylancer\CyMessageboard\Domain\Repository\FrontendUserRepository;
use Cylancer\CyMessageboard\Domain\Repository\MessageRepository;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use Symfony\Component\Mime\Address;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Exception\SiteNotFoundException;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Mail\FluidEmail;
use TYPO3\CMS\Core\Mail\MailerInterface;
use TYPO3\CMS\Core\Mail\TemplatedEmailFactory;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\MailUtility;
use TYPO3\CMS\Extbase\Mvc\ExtbaseRequestParameters;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;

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

/**
 * Informs the users about new messages and removes expired messages (scheduler task).
 */
#[Autoconfigure(public: true)]
class MessageBoardInformationService
{
    private const MESSAGE_TABLE = 'tx_cymessageboard_domain_model_message';

    public function __construct(
        private readonly FrontendUserRepository $frontendUserRepository,
        private readonly MessageRepository $messageRepository,
        private readonly PersistenceManagerInterface $persistenceManager,
        private readonly PageRepository $pageRepository,
        private readonly SiteFinder $siteFinder,
        private readonly ConnectionPool $connectionPool,
        private readonly MailerInterface $mailer,
        private readonly TemplatedEmailFactory $emailFactory
    ) {
    }

    public function inform(
        int $storagePageUid,
        int $boardPageUid,
        int $validityPeriod,
        string $senderName,
        string $subject,
        string $siteIdentifier
    ): bool {
        try {
            $site = $this->siteFinder->getSiteByIdentifier($siteIdentifier);
        } catch (SiteNotFoundException) {
            return false;
        }
        if ($this->pageRepository->getPage($storagePageUid) === [] || $this->pageRepository->getPage($boardPageUid) === []) {
            return false;
        }
        $this->initializeRepositories($storagePageUid);
        $this->setMissingExpiryDates($validityPeriod);

        $users = [];
        /** @var FrontendUser $user */
        foreach ($this->frontendUserRepository->findBy(['infoMailWhenMessageBoardChanged' => true]) as $user) {
            if (filter_var($user->getEmail(), FILTER_VALIDATE_EMAIL)) {
                $users[] = $user;
            }
        }

        $isFirstMessage = true;
        /** @var Message $message */
        foreach ($this->messageRepository->findBy(['changed' => true]) as $message) {
            // Only one mail per run, however many messages have changed
            if ($isFirstMessage) {
                $request = $this->createRequest($site);
                foreach ($users as $user) {
                    $this->sendInfoMail($request, $user, $message, $boardPageUid, $senderName, $subject);
                }
                $isFirstMessage = false;
            }
            $message->setChanged(false);
            $this->messageRepository->update($message);
        }

        foreach ($this->messageRepository->findAllExpired() as $message) {
            $this->messageRepository->remove($message);
        }
        $this->persistenceManager->persistAll();

        return true;
    }

    private function initializeRepositories(int $storagePageUid): void
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $userStorageUids = $queryBuilder->select('uid')
            ->from('pages')
            ->where($queryBuilder->expr()->eq('module', $queryBuilder->createNamedParameter('fe_users')))
            ->executeQuery()
            ->fetchFirstColumn();

        $querySettings = $this->frontendUserRepository->createQuery()->getQuerySettings();
        $querySettings->setStoragePageIds($userStorageUids);
        $this->frontendUserRepository->setDefaultQuerySettings($querySettings);

        $querySettings = $this->messageRepository->createQuery()->getQuerySettings();
        $querySettings->setStoragePageIds([$storagePageUid]);
        $this->messageRepository->setDefaultQuerySettings($querySettings);
    }

    private function setMissingExpiryDates(int $validityPeriod): void
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::MESSAGE_TABLE);
        $queryBuilder->update(self::MESSAGE_TABLE)
            ->set('expiry_date', 'ADDDATE(timestamp, ' . $validityPeriod . ')', false)
            ->where($queryBuilder->expr()->isNull('expiry_date'))
            ->executeStatement();
    }

    private function sendInfoMail(
        ServerRequestInterface $request,
        FrontendUser $user,
        Message $message,
        int $boardPageUid,
        string $senderName,
        string $subject
    ): void {
        $email = $this->emailFactory->createFromRequest($request);
        $email
            ->to(new Address($user->getEmail(), trim($user->getFirstName() . ' ' . $user->getLastName())))
            ->from(new Address(MailUtility::getSystemFromAddress(), $senderName ?: (string)MailUtility::getSystemFromName()))
            ->subject($subject)
            ->format(FluidEmail::FORMAT_BOTH)
            ->setTemplate('MessageBoardInfoMail')
            ->assign('user', $user)
            ->assign('message', $message)
            ->assign('pageUid', $boardPageUid);
        $this->mailer->send($email);
    }

    private function createRequest(Site $site): ServerRequestInterface
    {
        return (new ServerRequest($site->getBase(), 'GET'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_FE)
            ->withAttribute('site', $site)
            ->withAttribute('extbase', GeneralUtility::makeInstance(ExtbaseRequestParameters::class));
    }
}
