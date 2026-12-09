# Without muprog the copies' entries go too, so the core and Boost Union half is checked against nothing.
s/\? array_merge\(\$copies, self::muprog_entries\(\)\) : \$copies;/? array_merge(\$copies, self::muprog_entries()) : [];/;
