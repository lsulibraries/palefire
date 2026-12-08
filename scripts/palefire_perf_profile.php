<?php

/**
 * @file
 * Times one cold build of a page and says where the time goes. Read only,
 * except with flush=1 (below).
 *
 *   drush php:script scripts/palefire_perf_profile.php -- path=/v2/special
 *
 * Builds the page through the site's own HTTP kernel, in this process, with
 * the render cache and the Dynamic Page Cache switched off for this process
 * only (an in-memory swap to a null cache: nothing is cleared or written to
 * the caches other pages use). The page cache is skipped with a unique
 * query string. Twig templates are compiled in memory, not written to disk.
 *
 * Two passes: the first also loads and compiles PHP classes and Twig
 * templates (close to the first request after a drush cr); the second is
 * the cold render alone, as after a content save invalidates the page's
 * cache tags. The CLI usually runs without opcache, so pass 1 is slower
 * than the web server would be; pass 2 is the number to compare.
 *
 * Reported, from pass 2:
 * - total time and peak memory;
 * - Twig templates by total and by own time ("own" = the template minus
 *   the templates it prints; a child's preprocess runs before the child's
 *   template starts, so it is counted in the parent's own time);
 * - database queries: count, time, slowest, most repeated shapes;
 * - outgoing HTTP calls (LibCal, LibAnswers and so on) with their times;
 * - the page's cache tags, contexts and max-age (what invalidates it).
 *
 * Optional arguments after "--":
 *   path=<alias>    The page (default /v2/special).
 *   base=<url>      Scheme and host (default https://lib.lsu.edu).
 *   top=<n>         Rows per table (default 25).
 *   entity=1        Also skip the persistent entity cache (as after drush cr).
 *   flush=1         Clear every cache first, exactly as drush cr does (this
 *                   one is not read only: run it only where a drush cr is
 *                   fine), then time the first build step by step: theme
 *                   registry, route lookup, each section, the rest.
 */

declare(strict_types=1);

use Drupal\Core\Cache\CacheableResponseInterface;
use Drupal\Core\Cache\NullBackend;
use Drupal\Core\Cache\VariationCache;
use Drupal\Core\Database\Database;
use Drupal\Core\Database\Event\StatementExecutionEndEvent;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Twig\Extension\ProfilerExtension;
use Twig\Profiler\Profile;

if (PHP_SAPI !== 'cli') {
  return;
}

$args = [];
foreach ((isset($extra) && is_array($extra)) ? $extra : [] as $arg) {
  if (str_contains((string) $arg, '=')) {
    [$k, $v] = explode('=', (string) $arg, 2);
    $args[trim($k)] = trim($v);
  }
}
$path = '/' . trim($args['path'] ?? '/v2/special', '/');
$base = rtrim($args['base'] ?? 'https://lib.lsu.edu', '/');
$top = max(1, (int) ($args['top'] ?? 25));
$skip_entity_cache = ($args['entity'] ?? '') === '1';

$cut = fn (string $s, int $n = 110): string => mb_strlen($s) > $n ? mb_substr($s, 0, $n - 1) . '…' : $s;
$ms = fn (float $s): string => number_format($s * 1000, 0) . ' ms';

/**
 * flush=1: clears every cache as drush cr does, then times the first build.
 *
 * Steps, each timed on its own: the theme registry, the route lookup, each
 * section of the page's Sections field rendered cold (in page order), then
 * the whole page through the HTTP kernel, which reuses the sections' fresh
 * render cache entries, so its time is everything else (header, footer,
 * blocks, the page template). Also counts the queries of each step.
 */
$flush_profile = function (string $path, string $base, callable $ms, callable $cut): void {
  $start = microtime(TRUE);
  drupal_flush_all_caches();
  printf("Cache clear itself (not part of a visit): %s\n\n", $ms(microtime(TRUE) - $start));

  $container = \Drupal::getContainer();
  $rows = [];
  // Each query charged to the theme or custom module line that led to it
  // (the nearest such frame in its backtrace), and to its table.
  $origins = [];
  $tables = [];
  $chains = [];
  $details = [];
  if (class_exists(StatementExecutionEndEvent::class)) {
    Database::getConnection()->enableEvents([StatementExecutionEndEvent::class]);
    $container->get('event_dispatcher')->addListener(StatementExecutionEndEvent::class, function ($event) use (&$origins, &$tables, &$chains) {
      $where = '(core or contrib only)';
      $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 80);
      // The core and contrib calls between the database and the theme line:
      // the first eight above the database layer.
      $chain = [];
      foreach ($trace as $frame) {
        $class = (string) ($frame['class'] ?? '');
        if (str_starts_with($class, 'Drupal\Core\Database') || str_contains($class, 'Symfony\Component\EventDispatcher') || $class === 'Drupal\Component\EventDispatcher\ContainerAwareEventDispatcher' || ($frame['function'] ?? '') === '{closure}') {
          continue;
        }
        if (str_contains(str_replace('\\', '/', (string) ($frame['file'] ?? '')), '/custom/') || count($chain) >= 8) {
          break;
        }
        $chain[] = ($class !== '' ? substr((string) strrchr('\\' . $class, '\\'), 1) . '::' : '') . ($frame['function'] ?? '?');
      }
      $chain = implode(' < ', $chain);
      foreach ($trace as $frame) {
        $file = str_replace('\\', '/', (string) ($frame['file'] ?? ''));
        if ($file === '' || str_contains($file, 'palefire_perf_profile.php')) {
          continue;
        }
        if (preg_match('#/(?:themes|modules)/custom/(.+)$#', $file, $m) || preg_match('#/php/twig/(.+)$#', $file, $m)) {
          $where = $m[1] . ':' . ($frame['line'] ?? '?');
          break;
        }
      }
      $origins[$where] = ($origins[$where] ?? 0) + 1;
      $chains[$where][$chain] = ($chains[$where][$chain] ?? 0) + 1;
      $table = preg_match('/\bFROM\s+"?([a-z0-9_]+)/i', (string) $event->queryString, $m) ? $m[1] : '(other)';
      $tables[$table] = ($tables[$table] ?? 0) + 1;
    });
  }
  $step = function (string $label, callable $work) use (&$rows, &$origins, &$tables, &$chains, &$details) {
    Database::startLog('palefire_perf_profile');
    $origins = [];
    $tables = [];
    $chains = [];
    $start = microtime(TRUE);
    try {
      $result = $work();
    }
    catch (\Throwable $e) {
      $result = NULL;
      $label .= ' (failed: ' . $e->getMessage() . ')';
    }
    $elapsed = microtime(TRUE) - $start;
    $rows[] = [$label, $elapsed, count(Database::getLog('palefire_perf_profile'))];
    if ($elapsed > 0.3) {
      arsort($origins);
      arsort($tables);
      $top_chains = [];
      foreach (array_slice(array_keys($origins), 0, 2) as $where) {
        arsort($chains[$where]);
        $top_chains[$where] = array_slice($chains[$where], 0, 3, TRUE);
      }
      $details[] = [$label, array_slice($origins, 0, 12, TRUE), array_slice($tables, 0, 8, TRUE), $top_chains];
    }
    return $result;
  };

  $theme_manager = $container->get('theme.manager');
  $step('Theme registry and palefire theme', function () use ($container, $theme_manager) {
    $theme_manager->setActiveTheme($container->get('theme.initialization')->initTheme('palefire'));
    $probe = ['#theme' => 'item_list', '#items' => ['x']];
    return $container->get('renderer')->renderInIsolation($probe);
  });

  $request = Request::create($base . $path);
  // Forms in a section (search, Ask) need a session, as a visit has.
  $request->setSession(new Session(new MockArraySessionStorage()));
  $node = $step('Route lookup (router, aliases)', function () use ($container, $request) {
    $request->attributes->add($container->get('router')->matchRequest($request));
    $container->get('request_stack')->push($request);
    return $request->attributes->get('node');
  });

  $renderer = $container->get('renderer');
  if ($node instanceof \Drupal\node\NodeInterface) {
    $node = $step('Load the node', fn () => $container->get('entity_type.manager')->getStorage('node')->load($node->id()));
    foreach (['field_scroll_section', 'field_sections'] as $field) {
      if (!$node->hasField($field)) {
        continue;
      }
      foreach ($node->get($field) as $delta => $item) {
        $section = $item->entity;
        $title = ($section && $section->hasField('field_section_title')) ? (string) $section->get('field_section_title')->value : '';
        $label = sprintf('Section %d: %s %s', $delta + 1, $section ? $section->bundle() : '?', $title !== '' ? '“' . $cut($title, 40) . '”' : '');
        $step($label, function () use ($item, $renderer) {
          $build = $item->view('full');
          return $renderer->renderInIsolation($build);
        });
      }
    }
  }
  $container->get('request_stack')->pop();

  $response = $step('Whole page (everything not timed above)', function () use ($container, $base, $path) {
    return $container->get('http_kernel')->handle(Request::create($base . $path . '?pfperf=' . bin2hex(random_bytes(4))));
  });

  $total = 0.0;
  foreach ($rows as [$label, $t, $q]) {
    $total += $t;
    printf("  %9s %5d queries  %s\n", $ms($t), $q, $label);
  }
  printf("  %9s total\n", $ms($total));
  foreach ($details as [$label, $from, $by_table, $top_chains]) {
    echo PHP_EOL . $label . PHP_EOL . '  Queries by the line that led to them:' . PHP_EOL;
    foreach ($from as $where => $n) {
      printf("    %5d  %s\n", $n, $cut((string) $where, 110));
    }
    echo '  By table: ' . implode(', ', array_map(fn ($t, $n) => "{$t} {$n}", array_keys($by_table), $by_table)) . PHP_EOL;
    foreach ($top_chains as $where => $list) {
      echo '  Calls under ' . $where . ':' . PHP_EOL;
      foreach ($list as $chain => $n) {
        printf("    %5d  %s\n", $n, $cut((string) $chain, 240));
      }
    }
  }
  if ($response) {
    printf("Page: HTTP %d, %s KB\n", $response->getStatusCode(), number_format(strlen((string) $response->getContent()) / 1024, 0));
  }
};

if (($args['flush'] ?? '') === '1') {
  $flush_profile($path, $base, $ms, $cut);
  return;
}

$container = \Drupal::getContainer();

// Null caches for this process only.
$null_bins = ['render', 'dynamic_page_cache', 'page'];
if ($skip_entity_cache) {
  $null_bins[] = 'entity';
}
foreach ($null_bins as $bin) {
  $container->set('cache.' . $bin, new NullBackend($bin));
}
$variation_factory = $container->get('variation_cache_factory');
$null_variation = function (string $bin) use ($container): VariationCache {
  return new VariationCache($container->get('request_stack'), new NullBackend($bin), $container->get('cache_contexts_manager'));
};
// The factory keeps one variation cache per bin in an array property: fill
// it with null ones before anything asks for them.
$swapped = FALSE;
foreach ((new \ReflectionObject($variation_factory))->getProperties() as $property) {
  $property->setAccessible(TRUE);
  if (is_array($property->getValue($variation_factory))) {
    $memo = $property->getValue($variation_factory);
    foreach (['render', 'dynamic_page_cache'] as $bin) {
      $memo[$bin] = $null_variation($bin);
    }
    $property->setValue($variation_factory, $memo);
    $swapped = TRUE;
  }
}
foreach (['render', 'dynamic_page_cache'] as $bin) {
  if ($container->has('variation_cache.' . $bin)) {
    $container->set('variation_cache.' . $bin, $null_variation($bin));
  }
}
if (!$swapped) {
  echo 'Could not switch the render cache off: the numbers below are warm.' . PHP_EOL;
}

// Twig profiling, compiled in memory.
$profile = NULL;
try {
  $twig = $container->get('twig');
  $profile = new Profile();
  $twig->addExtension(new ProfilerExtension($profile));
  $twig->setCache(FALSE);
}
catch (\Throwable $e) {
  $profile = NULL;
  echo 'Twig profiling unavailable: ' . $e->getMessage() . PHP_EOL;
}

// Outgoing HTTP calls.
$http_calls = [];
if ($container->has('http_handler_stack')) {
  $container->get('http_handler_stack')->push(function (callable $handler) use (&$http_calls) {
    return function ($request, array $options) use ($handler, &$http_calls) {
      $start = microtime(TRUE);
      $url = (string) $request->getUri();
      $promise = $handler($request, $options);
      return $promise->then(function ($response) use ($start, $url, &$http_calls) {
        $http_calls[] = [$url, microtime(TRUE) - $start, $response->getStatusCode()];
        return $response;
      }, function ($reason) use ($start, $url, &$http_calls) {
        $http_calls[] = [$url, microtime(TRUE) - $start, 'error'];
        return \GuzzleHttp\Promise\Create::rejectionFor($reason);
      });
    };
  }, 'palefire_perf_profile');
}

$kernel = $container->get('http_kernel');

$response = NULL;
foreach ([1, 2] as $pass) {
  if ($container->has('entity.memory_cache')) {
    $container->get('entity.memory_cache')->deleteAll();
  }
  if ($profile) {
    $profile->reset();
  }
  $http_calls = [];
  Database::startLog('palefire_perf_profile');
  $request = Request::create($base . $path . '?pfperf=' . bin2hex(random_bytes(4)));
  $start = microtime(TRUE);
  try {
    $response = $kernel->handle($request);
  }
  catch (\Throwable $e) {
    echo "Pass {$pass} failed: " . get_class($e) . ': ' . $e->getMessage() . PHP_EOL;
    return;
  }
  $elapsed = microtime(TRUE) - $start;
  $queries = Database::getLog('palefire_perf_profile');
  // Clear the log for the next pass.
  Database::startLog('palefire_perf_profile');
  printf("Pass %d: %s, HTTP %d, %s KB HTML, %d queries, peak memory %d MB\n",
    $pass, $ms($elapsed), $response->getStatusCode(),
    number_format(strlen((string) $response->getContent()) / 1024, 0),
    count($queries), memory_get_peak_usage(TRUE) / 1048576);
}

echo PHP_EOL . '== Pass 2 detail ==' . PHP_EOL;

// Twig.
if ($profile) {
  $total = [];
  $own = [];
  $count = [];
  $walk = function (Profile $node) use (&$walk, &$total, &$own, &$count): void {
    foreach ($node as $child) {
      if ($child->isTemplate()) {
        $name = $child->getTemplate();
        $children = 0.0;
        $sum = function (Profile $p) use (&$sum, &$children): void {
          foreach ($p as $c) {
            if ($c->isTemplate()) {
              $children += $c->getDuration();
            }
            else {
              $sum($c);
            }
          }
        };
        $sum($child);
        $total[$name] = ($total[$name] ?? 0) + $child->getDuration();
        $own[$name] = ($own[$name] ?? 0) + max(0, $child->getDuration() - $children);
        $count[$name] = ($count[$name] ?? 0) + 1;
      }
      $walk($child);
    }
  };
  $walk($profile);
  // Nested calls of one template add up more than once in $total.
  arsort($own);
  echo PHP_EOL . "Twig templates by own time (own / total / renders):" . PHP_EOL;
  foreach (array_slice($own, 0, $top, TRUE) as $name => $t) {
    printf("  %8s %8s %4dx  %s\n", $ms($t), $ms($total[$name]), $count[$name], $cut($name, 90));
  }
  echo '  Sum of own time: ' . $ms(array_sum($own)) . PHP_EOL;
}

// Queries.
$query_time = 0.0;
$shapes = [];
$slow = [];
foreach ($queries as $q) {
  $t = (float) ($q['time'] ?? 0);
  $query_time += $t;
  $shape = preg_replace(['/\d+/', '/\s+/'], ['N', ' '], (string) $q['query']);
  $shapes[$shape]['n'] = ($shapes[$shape]['n'] ?? 0) + 1;
  $shapes[$shape]['t'] = ($shapes[$shape]['t'] ?? 0) + $t;
  $caller = $q['caller'] ?? [];
  $shapes[$shape]['caller'] = is_array($caller) ? (($caller['class'] ?? '') . '::' . ($caller['function'] ?? '')) : '';
  $slow[] = [$t, (string) $q['query']];
}
printf(PHP_EOL . "Queries: %d, %s in the database\n", count($queries), $ms($query_time));
uasort($shapes, fn ($a, $b) => $b['n'] <=> $a['n']);
echo 'Most repeated (count / time / caller / query):' . PHP_EOL;
foreach (array_slice($shapes, 0, $top, TRUE) as $shape => $s) {
  printf("  %4dx %7s  %-40s %s\n", $s['n'], $ms($s['t']), $cut($s['caller'], 40), $cut($shape, 100));
}
usort($slow, fn ($a, $b) => $b[0] <=> $a[0]);
echo 'Slowest:' . PHP_EOL;
foreach (array_slice($slow, 0, 10) as [$t, $sql]) {
  printf("  %7s  %s\n", $ms($t), $cut(preg_replace('/\s+/', ' ', $sql), 120));
}

// HTTP.
echo PHP_EOL . 'Outgoing HTTP calls: ' . count($http_calls) . PHP_EOL;
foreach ($http_calls as [$url, $t, $status]) {
  printf("  %7s  %s  %s\n", $ms($t), $status, $cut(preg_replace('/([?&](key|token|client_secret|secret|api_key|password)=)[^&]*/i', '$1…', $url), 120));
}

// Cacheability.
if ($response instanceof CacheableResponseInterface) {
  $meta = $response->getCacheableMetadata();
  $tags = $meta->getCacheTags();
  sort($tags);
  echo PHP_EOL . 'Cache max-age: ' . $meta->getCacheMaxAge() . PHP_EOL;
  echo 'Cache contexts: ' . implode(', ', $meta->getCacheContexts()) . PHP_EOL;
  $lists = array_values(array_filter($tags, fn ($t) => str_contains($t, '_list') || !str_contains($t, ':')));
  echo 'Broad tags (any save of that kind rebuilds this page): ' . implode(', ', $lists) . PHP_EOL;
  $kinds = [];
  foreach ($tags as $t) {
    $kinds[strtok($t, ':')] = ($kinds[strtok($t, ':')] ?? 0) + 1;
  }
  arsort($kinds);
  echo 'Tags by kind: ' . implode(', ', array_map(fn ($k, $n) => "{$k} {$n}", array_keys($kinds), $kinds)) . ' (' . count($tags) . ' in all)' . PHP_EOL;
}
