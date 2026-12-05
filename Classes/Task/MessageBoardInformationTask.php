<?php

namespace Cylancer\CyMessageboard\Task;

use Cylancer\CyMessageboard\Service\MessageBoardInformationService;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Scheduler\Task\AbstractTask;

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

class MessageBoardInformationTask extends AbstractTask
{
    // The property names are those of version 4.x, so stored tasks can still be read.
    public int $messageBoardStorageUid = 0;
    public int $messageBoardPageUid = 0;
    public int $validtyPeriod = 60;
    public string $senderName = '';
    public string $subject = '';
    public string $siteIdentifier = '';

    public function execute(): bool
    {
        return GeneralUtility::makeInstance(MessageBoardInformationService::class)->inform(
            $this->messageBoardStorageUid,
            $this->messageBoardPageUid,
            $this->validtyPeriod,
            $this->senderName,
            $this->subject,
            $this->siteIdentifier
        );
    }

    public function getTaskParameters(): array
    {
        return [
            'tx_cymessageboard_storage_page' => $this->messageBoardStorageUid,
            'tx_cymessageboard_board_page' => $this->messageBoardPageUid,
            'tx_cymessageboard_validity_period' => $this->validtyPeriod,
            'tx_cymessageboard_sender_name' => $this->senderName,
            'tx_cymessageboard_subject' => $this->subject,
            'tx_cymessageboard_site' => $this->siteIdentifier,
        ];
    }

    /**
     * Receives the database fields or, for tasks saved with version 4.x, the old property names.
     */
    public function setTaskParameters(array $parameters): void
    {
        $value = static fn (string $old, string $field, mixed $default): mixed
            => $parameters[$old] ?? $parameters[$field] ?? $default;
        // The page selector of the form submits "pages_<uid>", the database holds the uid only.
        $pageUid = static fn (mixed $page): int => (int)str_replace('pages_', '', (string)$page);

        $this->messageBoardStorageUid = $pageUid($value('messageBoardStorageUid', 'tx_cymessageboard_storage_page', 0));
        $this->messageBoardPageUid = $pageUid($value('messageBoardPageUid', 'tx_cymessageboard_board_page', 0));
        $this->validtyPeriod = (int)$value('validtyPeriod', 'tx_cymessageboard_validity_period', 60);
        $this->senderName = (string)$value('senderName', 'tx_cymessageboard_sender_name', '');
        $this->subject = (string)$value('subject', 'tx_cymessageboard_subject', '');
        $this->siteIdentifier = (string)$value('siteIdentifier', 'tx_cymessageboard_site', '');
    }

    /**
     * itemsProcFunc of the site selector
     */
    public function addSiteItems(array &$parameters): void
    {
        foreach (GeneralUtility::makeInstance(SiteFinder::class)->getAllSites() as $identifier => $site) {
            $parameters['items'][] = ['label' => $identifier, 'value' => $identifier];
        }
    }

    public function getAdditionalInformation(): string
    {
        return 'Message board storage uid: ' . $this->messageBoardStorageUid
            . ' Message board page uid: ' . $this->messageBoardPageUid
            . ' Validity period: ' . $this->validtyPeriod
            . ' Subject: ' . $this->subject
            . ' Site identifier: ' . $this->siteIdentifier;
    }
}
