<?php

/**
 * @file
 * Parses every committed Twig template with Twig 3 and lists syntax errors.
 *
 * Run by .github/workflows/lint.yml:
 *   php .github/scripts/twig-lint.php <path to Twig's vendor/autoload.php>
 *
 * Only syntax is checked. Drupal's filters, functions and tests (t, render,
 * clean_class, attach_library...) are accepted by name, and the trans tag
 * is parsed up to endtrans, so a template fails only when Twig itself can't
 * read it: an unclosed tag, a stray endif, a broken expression.
 */

declare(strict_types=1);

use Twig\Environment;
use Twig\Error\SyntaxError;
use Twig\Loader\ArrayLoader;
use Twig\Node\Node;
use Twig\Source;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Twig\TwigTest;

if ($argc < 2 || !is_file($argv[1])) {
  fwrite(STDERR, "Usage: php twig-lint.php <vendor/autoload.php>\n");
  exit(2);
}
require $argv[1];

/**
 * Drupal's {% trans %} ... {% plural count %} ... {% endtrans %}.
 */
final class PalefireLintTrans extends AbstractTokenParser {

  public function parse(Token $token): Node {
    $stream = $this->parser->getStream();
    if (!$stream->test(Token::BLOCK_END_TYPE)) {
      $this->parser->getExpressionParser()->parseExpression();
    }
    $stream->expect(Token::BLOCK_END_TYPE);
    $body = $this->parser->subparse([$this, 'decideForFork']);
    if ($stream->next()->getValue() === 'plural') {
      $this->parser->getExpressionParser()->parseExpression();
      $stream->expect(Token::BLOCK_END_TYPE);
      $this->parser->subparse([$this, 'decideForEnd'], TRUE);
    }
    $stream->expect(Token::BLOCK_END_TYPE);
    return $body;
  }

  public function decideForFork(Token $token): bool {
    return $token->test(['plural', 'endtrans']);
  }

  public function decideForEnd(Token $token): bool {
    return $token->test('endtrans');
  }

  public function getTag(): string {
    return 'trans';
  }

}

$twig = new Environment(new ArrayLoader([]), ['autoescape' => 'html']);
$twig->addTokenParser(new PalefireLintTrans());
$twig->registerUndefinedFilterCallback(static fn (string $name) => new TwigFilter($name, static fn () => NULL, ['is_variadic' => TRUE]));
$twig->registerUndefinedFunctionCallback(static fn (string $name) => new TwigFunction($name, static fn () => NULL, ['is_variadic' => TRUE]));
if (method_exists($twig, 'registerUndefinedTestCallback')) {
  $twig->registerUndefinedTestCallback(static fn (string $name) => new TwigTest($name, static fn () => FALSE));
}

$files = array_filter(explode("\0", (string) shell_exec('git ls-files -z -- "*.twig"')));
$failed = 0;
foreach ($files as $file) {
  try {
    $twig->parse($twig->tokenize(new Source((string) file_get_contents($file), $file, $file)));
  }
  catch (SyntaxError $e) {
    $failed++;
    $message = str_replace(["\r", "\n"], ' ', $e->getRawMessage());
    echo "::error file={$file},line={$e->getTemplateLine()}::{$message}\n";
  }
  catch (\Throwable $e) {
    // Anything else is a fault in this checker, not the template: say so
    // and fail, rather than pass a template nobody read.
    $failed++;
    $message = str_replace(["\r", "\n"], ' ', get_class($e) . ': ' . $e->getMessage());
    echo "::error file={$file}::Checker error: {$message}\n";
  }
}
// The count as a notice too, so the run page shows how many templates were
// read (a pass with none read would otherwise look the same).
$summary = count($files) . ' templates, ' . $failed . ' with syntax errors';
echo $summary . "\n";
echo "::notice title=Twig::{$summary}\n";
if (!$files) {
  echo "::error::No templates found to check\n";
  exit(1);
}
exit($failed ? 1 : 0);
