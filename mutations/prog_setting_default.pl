# The programs switch is on unless an explicit 0 is stored.
s/get_config\('theme_dimensions', self::SETTING\) !== '0'/get_config('theme_dimensions', self::SETTING) === '1'/;
