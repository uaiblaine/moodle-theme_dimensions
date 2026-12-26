# Count a value of Boost Union's as its choice although the file it names is gone.
s/return get_file_storage\(\)->file_exists_by_hash\(sha1\("[^"]*"\)\);/return !empty(\$value);/;
