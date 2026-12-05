<?php

declare(strict_types=1);

namespace Cylancer\CyMessageboard\Service;

use Cylancer\CyMessageboard\Html\MessageHtmlSanitizerBuilder;
use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\HtmlSanitizer\Sanitizer;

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

class MessageHtmlSanitizerService implements SingletonInterface
{
    private ?Sanitizer $sanitizer = null;

    /**
     * Returns the cleaned HTML, or an empty string if there is neither text nor an image.
     */
    public function sanitize(string $html): string
    {
        $this->sanitizer ??= (new MessageHtmlSanitizerBuilder())->build();
        $html = trim($this->sanitizer->sanitize(trim($html)));

        $content = html_entity_decode(strip_tags($html, ['img']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(str_replace("\u{00a0}", ' ', $content)) === '' ? '' : $html;
    }
}
