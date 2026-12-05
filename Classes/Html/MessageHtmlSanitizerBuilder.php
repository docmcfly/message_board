<?php

declare(strict_types=1);

namespace Cylancer\CyMessageboard\Html;

use TYPO3\HtmlSanitizer\Behavior;
use TYPO3\HtmlSanitizer\Behavior\Attr\UriAttrValueBuilder;
use TYPO3\HtmlSanitizer\Builder\CommonBuilder;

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
 * Sanitizer rules for the messages: formatting, lists, links, tables and images.
 * No audio, video, forms or scripts, and only harmless CSS properties.
 */
class MessageHtmlSanitizerBuilder extends CommonBuilder
{
    private const REMOVED_TAGS = [
        'button', 'datalist', 'label', 'legend', 'meter', 'output', 'progress',
        'details', 'dialog', 'menu', 'summary', 'meta',
    ];

    private const CSS_PROPERTY = '(?:color|background-color|font(?:-family|-size|-style|-weight)?|text-align|text-decoration'
        . '|text-indent|line-height|vertical-align|list-style-type|float|(?:min-|max-)?(?:width|height)'
        . '|border-collapse|border-spacing|(?:margin|padding|border)(?:-[a-z]+)*)';

    public static function isSafeStyle(string $style): bool
    {
        foreach (explode(';', $style) as $declaration) {
            if (trim($declaration) === '') {
                continue;
            }
            $parts = explode(':', $declaration, 2);
            if (count($parts) !== 2 || !preg_match('/^' . self::CSS_PROPERTY . '$/i', trim($parts[0]))) {
                return false;
            }
            $value = trim($parts[1]);
            // no escapes or markup, function calls only for colors
            if (!preg_match('/^[a-zA-Z0-9\s#%.,\'"()\/+!-]+$/', $value)) {
                return false;
            }
            $withoutColors = (string)preg_replace('/\b(?:rgba?|hsla?)\(\s*[0-9.,%\s\/]+\)/i', '', $value);
            if (str_contains($withoutColors, '(') || str_contains($withoutColors, ')')) {
                return false;
            }
        }
        return true;
    }

    protected function createGlobalAttrs(): array
    {
        $attrs = $this->createAttrs('class', 'dir', 'lang', 'title');
        $attrs[] = (new Behavior\Attr('style'))
            ->addValues(new Behavior\ClosureAttrValue(static fn (string $value): bool => self::isSafeStyle($value)));
        return $attrs;
    }

    protected function createBasicTags(): array
    {
        return array_diff_key(parent::createBasicTags(), array_flip(self::REMOVED_TAGS));
    }

    protected function createMediaTags(): array
    {
        return array_intersect_key(parent::createMediaTags(), ['img' => true]);
    }

    protected function createUriAttrValueBuilders(): array
    {
        return [
            'href' => (new UriAttrValueBuilder())
                ->allowLocal(true)
                ->allowSchemes('http', 'https', 'mailto', 'tel', 't3'),
            'src' => (new UriAttrValueBuilder())
                ->allowLocal(true)
                ->allowSchemes('http', 'https')
                ->allowDataMediaTypes('image'),
        ];
    }
}
