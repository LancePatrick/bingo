<?php

$base = dirname(__DIR__);
$routes = file_get_contents($base.'/routes/web.php');
$sections = ['overview','agents','players','invitations','commissions','rounds','manual-loads','settings','audit','reports','company-earnings','bet-reports','commission-reports','wallet-reports','cash-reports','agent-reports','agent-loads','load-management','transfer-reports'];
foreach ($sections as $section) {
    $path = $base.'/resources/views/portal/pages/'.$section.'.blade.php';
    if (!is_file($path) || filesize($path) < 150) throw new RuntimeException('Missing portal page: '.$section);
}
if (!str_contains($routes, '/dashboard/{section}') || !str_contains($routes, '/admin/company-credit') || !str_contains($routes, '/agent/downline-load')) throw new RuntimeException('Portal routing incomplete.');
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base.'/resources/views')) as $file) {
    if (!$file->isFile() || !str_ends_with($file->getFilename(), '.blade.php')) continue;
    $view = file_get_contents($file->getPathname());
    if (preg_match('/@empty<(?:tr|span)/', $view)) throw new RuntimeException('Check spacing around @empty in '.$file->getFilename());
    // Detect obvious missing block endings. Real Blade compilation is checked by `php artisan view:cache`.
    $openers = ['if'=>'endif', 'unless'=>'endunless', 'foreach'=>'endforeach', 'forelse'=>'endforelse', 'for'=>'endfor', 'while'=>'endwhile', 'php'=>'endphp'];
    $stack = [];
    preg_match_all('/@(?<directive>if|unless|foreach|forelse|for|while|php|endif|endunless|endforeach|endforelse|endfor|endwhile|endphp)\b/', $view, $matches);
    foreach ($matches['directive'] as $directive) {
        if (isset($openers[$directive])) $stack[] = $openers[$directive];
        elseif (array_pop($stack) !== $directive) throw new RuntimeException('Unexpected @'.$directive.' in '.$file->getFilename());
    }
    if ($stack) throw new RuntimeException('Unclosed Blade directive in '.$file->getFilename().': '.implode(',', $stack));
}
echo 'PASS: '.count($sections).' portal pages, company load route and Blade directive structure. Run php artisan view:cache for Laravel compilation.' . PHP_EOL;
