<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

final class InvitationMediaLayout
{
    public static function apply(DOMDocument $dom): void
    {
        $xpath = new DOMXPath($dom);
        foreach ($xpath->query('//img[@src]') as $image) {
            if (! InvitationIllustrations::isCustomerPhoto($image->getAttribute('src')) || $image->hasAttribute('data-invitation-photo')) {
                continue;
            }
            $image->setAttribute('data-invitation-photo', 'full');
            self::style($image, 'object-fit:contain!important;object-position:center!important;border-radius:0!important;clip-path:none!important;mask:none!important;-webkit-mask:none!important');
        }
        foreach ($xpath->query('//*[@style]') as $node) {
            $style = $node->getAttribute('style');
            if ($node->hasAttribute('data-invitation-background-photo') || ! preg_match('/background(?:-image)?\s*:/i', $style)) {
                continue;
            }
            preg_match_all('/url\(\s*["\']?([^"\')]+)["\']?\s*\)/i', $style, $urls);
            foreach ($urls[1] as $url) {
                if (InvitationIllustrations::isCustomerPhoto(trim($url))) {
                    $node->setAttribute('data-invitation-background-photo', 'full');
                    self::style($node, 'background-size:contain!important;background-position:center!important;background-repeat:no-repeat!important;border-radius:0!important;clip-path:none!important;mask:none!important;-webkit-mask:none!important');
                    break;
                }
            }
        }
    }

    private static function style(DOMElement $element, string $declarations): void
    {
        $element->setAttribute('style', rtrim($element->getAttribute('style'), '; ').';'.$declarations.';');
    }
}
