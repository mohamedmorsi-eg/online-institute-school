<?php
/**
 * Check that each custom Moodle plugin has matching Arabic and English keys.
 *
 * @package    onlineinstitute
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$plugins = [
    [
        'name' => 'local_onlineinstitute',
        'ar' => __DIR__ . '/../moodle-local/onlineinstitute/lang/ar/local_onlineinstitute.php',
        'en' => __DIR__ . '/../moodle-local/onlineinstitute/lang/en/local_onlineinstitute.php',
    ],
    [
        'name' => 'theme_onlineinstitute',
        'ar' => __DIR__ . '/../moodle-theme/onlineinstitute/lang/ar/theme_onlineinstitute.php',
        'en' => __DIR__ . '/../moodle-theme/onlineinstitute/lang/en/theme_onlineinstitute.php',
    ],
];

$failed = false;

foreach ($plugins as $plugin) {
    $sets = [];
    $pluginduplicates = false;
    foreach (['ar', 'en'] as $language) {
        $path = $plugin[$language];
        if (!is_readable($path)) {
            fwrite(STDERR, "Missing {$language} language file for {$plugin['name']}: {$path}\n");
            $failed = true;
            continue 2;
        }

        $source = file_get_contents($path);
        $pattern = <<<'REGEX'
/^\$string\['([^']+)'\]\s*=/m
REGEX;
        preg_match_all($pattern, $source, $matches);
        $keys = $matches[1];
        $duplicates = array_keys(array_filter(array_count_values($keys), static fn($count) => $count > 1));
        if ($duplicates) {
            fwrite(STDERR, "{$plugin['name']} {$language} has duplicate keys: " . implode(', ', $duplicates) . "\n");
            $failed = true;
            $pluginduplicates = true;
        }
        $sets[$language] = array_fill_keys($keys, true);
    }

    if (!isset($sets['ar'], $sets['en'])) {
        continue;
    }

    $missingenglish = array_diff_key($sets['ar'], $sets['en']);
    $missingarabic = array_diff_key($sets['en'], $sets['ar']);
    if ($missingenglish) {
        fwrite(STDERR, "{$plugin['name']} missing English strings: " . implode(', ', array_keys($missingenglish)) . "\n");
        $failed = true;
    }
    if ($missingarabic) {
        fwrite(STDERR, "{$plugin['name']} missing Arabic strings: " . implode(', ', array_keys($missingarabic)) . "\n");
        $failed = true;
    }
    if (!$missingenglish && !$missingarabic && !$pluginduplicates) {
        echo "{$plugin['name']}: Arabic/English string keys match.\n";
    }
}

if ($failed) {
    exit(1);
}

echo "All custom plugin language files passed parity checks.\n";
