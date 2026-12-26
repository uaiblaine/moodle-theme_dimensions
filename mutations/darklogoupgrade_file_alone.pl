# Count a file in Boost Union's area as its choice although no value names it.
s/return get_file_storage\(\)->file_exists_by_hash\(sha1\("[^"]*"\)\);/return !get_file_storage()->is_area_empty(\$contextid, 'theme_boost_union', \$setting);/;
