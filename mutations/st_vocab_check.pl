# A value outside the vocabulary of its field is no longer refused.
s/&& !self::offered\(\$vocabulary\[\$field\], \$value\)/\&\& false/;
