<?php
use Cylancer\CyMessageboard\Controller\BoardController;
use Cylancer\CyMessageboard\Controller\SettingsController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') || die('Access denied.');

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

ExtensionUtility::configurePlugin( //
    'CyMessageboard', //
    'Messageboard', //
    [
        BoardController::class => 'show, save, remove'
    ],
    // non-cacheable actions
    [
        BoardController::class => 'show, save, remove'
    ],
    ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT
);

ExtensionUtility::configurePlugin( //
    'CyMessageboard', //
    'UserSettings', //
    [
        SettingsController::class => 'show, save'
    ],
    // non-cacheable actions
    [
        SettingsController::class => 'show, save'
    ],
    ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT
);

// E-mail templates
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['templateRootPaths'][1733250000] = 'EXT:cy_messageboard/Resources/Private/Templates/MessageBoardInfoMail/';
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['layoutRootPaths'][1733250000] = 'EXT:cy_messageboard/Resources/Private/Layouts/MessageBoardInfoMail/';
