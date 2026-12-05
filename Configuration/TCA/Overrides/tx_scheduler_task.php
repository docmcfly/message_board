<?php

use Cylancer\CyMessageboard\Task\MessageBoardInformationTask;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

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

if (isset($GLOBALS['TCA']['tx_scheduler_task'])) {
    $translationPath = 'LLL:EXT:cy_messageboard/Resources/Private/Language/locallang.xlf:task.messageBoardInformation.';

    $page = static fn (string $label): array => [
        'label' => $label,
        'config' => [
            'type' => 'group',
            'allowed' => 'pages',
            'size' => 1,
            'maxitems' => 1,
            'minitems' => 1,
        ],
    ];

    ExtensionManagementUtility::addTCAcolumns(
        'tx_scheduler_task',
        [
            'tx_cymessageboard_storage_page' => $page($translationPath . 'messageBoardStorageUid')
                + ['description' => $translationPath . 'hint.text'],
            'tx_cymessageboard_board_page' => $page($translationPath . 'messageBoardPageUid'),
            'tx_cymessageboard_validity_period' => [
                'label' => $translationPath . 'validtyPeriod',
                'config' => [
                    'type' => 'number',
                    'range' => ['lower' => 1],
                    'default' => 60,
                ],
            ],
            'tx_cymessageboard_sender_name' => [
                'label' => $translationPath . 'senderName',
                'config' => [
                    'type' => 'input',
                    'eval' => 'trim',
                ],
            ],
            'tx_cymessageboard_subject' => [
                'label' => $translationPath . 'subject',
                'config' => [
                    'type' => 'input',
                    'eval' => 'trim',
                    'required' => true,
                    'default' => 'Neues auf der Anschlagtafel',
                ],
            ],
            'tx_cymessageboard_site' => [
                'label' => $translationPath . 'siteIdentifier',
                'config' => [
                    'type' => 'select',
                    'renderType' => 'selectSingle',
                    'items' => [],
                    'itemsProcFunc' => MessageBoardInformationTask::class . '->addSiteItems',
                    'required' => true,
                ],
            ],
        ]
    );

    $GLOBALS['TCA']['tx_scheduler_task']['columns']['tasktype']['config']['itemGroups']['cy_messageboard']
        = 'LLL:EXT:cy_messageboard/Resources/Private/Language/locallang_be.xlf:plugins.group.cyMessageboard.name';

    ExtensionManagementUtility::addRecordType(
        [
            'label' => $translationPath . 'title',
            'description' => $translationPath . 'description',
            'value' => MessageBoardInformationTask::class,
            'icon' => 'mimetypes-x-tx_scheduler_task_group',
            'group' => 'cy_messageboard',
        ],
        '
            --div--;core.form.tabs:general,
                tasktype,
                task_group,
                description,
                tx_cymessageboard_storage_page,
                tx_cymessageboard_board_page,
                tx_cymessageboard_validity_period,
                tx_cymessageboard_sender_name,
                tx_cymessageboard_subject,
                tx_cymessageboard_site,
            --div--;core.form.tabs:timing,
                --palette--;;execution,
            --div--;core.form.tabs:access,
                disable,
            --div--;core.form.tabs:extended,',
        [],
        '',
        'tx_scheduler_task'
    );
}
