<?php

declare(strict_types=1);

namespace Drupal\palefire;

use Drupal\Component\Utility\Html;
use Drupal\Core\Security\TrustedCallbackInterface;

/**
 * A video in an exhibition's text.
 *
 * A paragraph that is only a link to an MP4 in this site's own files
 * becomes a player in its place. The link's text is the video's name, so it
 * should say what it shows, how long it is and whether it has sound. A JPEG
 * of the same name beside the file is its poster and gives its proportions.
 * Nothing of the video loads until someone presses play. Text formats strip
 * <video>, so this runs after the format has.
 *
 * Use it for a silent clip described in the text: one with speech needs
 * captions, which this does not add.
 */
final class ExhibitVideo implements TrustedCallbackInterface {

  /**
   * A paragraph that holds one link and nothing else.
   */
  private const LINK = '#<p>\s*<a\s[^>]*?href="(?:https?://[^/"]+)?(/sites/[^/"]+/files/[^"?\#]+\.mp4)"[^>]*>([^<]+)</a>\s*</p>#i';

  /**
   * {@inheritdoc}
   */
  public static function trustedCallbacks(): array {
    return ['embed'];
  }

  /**
   * #post_render callback: plays linked videos in place.
   */
  public static function embed(string $markup, array $element): string {
    if (!str_contains($markup, '.mp4')) {
      return $markup;
    }
    return (string) preg_replace_callback(self::LINK, static function (array $m): string {
      $poster = preg_replace('/\.mp4$/i', '.jpg', $m[1]);
      $file = DRUPAL_ROOT . rawurldecode($poster);
      $size = !str_contains($file, '..') && is_file($file) ? @getimagesize($file) : FALSE;
      return '<video class="pf-exhibit-video" controls playsinline preload="none"'
        . ($size ? ' width="' . $size[0] . '" height="' . $size[1] . '" poster="' . $poster . '"' : '')
        . ' aria-label="' . Html::escape(Html::decodeEntities(trim($m[2]))) . '">'
        . '<source src="' . $m[1] . '" type="video/mp4"><a href="' . $m[1] . '">' . $m[2] . '</a></video>';
    }, $markup);
  }

}
