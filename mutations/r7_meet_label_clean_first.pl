# A Meet label is cut before it is cleaned.
s/self::place\(clean_param\(\$part, PARAM_TEXT\)\)/self::place(clean_param(\\core_text::substr(\$part, 0, self::LABEL_MAX), PARAM_TEXT))/;
