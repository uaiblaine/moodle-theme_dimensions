# Decode before the request names a current source.
s/\$filearea === self::AREA_OGIMAGE && !self::og_request_names_source\(\$course, \$hash, \$filename\)/false/;
