# A request without the lock stores the index it built.
s/if \(!\$lock\) \{\n\s*return self::build\(\$now, \$signature\);/if (!\$lock) {\n            \$index = self::build(\$now, \$signature);\n            \\cache::make('theme_dimensions', self::CACHE)->set(self::INDEX_KEY, ['token' => self::token(\$now), 'index' => \$index]);\n            return \$index;/;
