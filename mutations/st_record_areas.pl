# A record's files are kept for every area the file names, not only the table's.
s/array_intersect_key\(\$raw\['files'\], \$this->areas\(\)\)/\$raw['files']/;
