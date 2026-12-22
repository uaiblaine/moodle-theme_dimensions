# Name a menu by its key alone, which a menu without a location lacks.
s/return self::key_of\(\(string\) \(\$raw\['title'\] \?\? ''\), \$location\);/return \$location ? self::key_of((string) \$raw['title'], \$location) : null;/;
