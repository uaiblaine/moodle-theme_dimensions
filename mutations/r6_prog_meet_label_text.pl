# The room label is no longer cleaned as plain text.
s/self::place\(clean_param\(\$part, PARAM_TEXT\)\)/self::place(clean_param(\$part, PARAM_RAW))/;
