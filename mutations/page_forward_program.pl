# The forward carries the program.
s/\$params\[self::PARAM_PROGRAM\] = self::program_from_request\(\);/\$params[self::PARAM_PROGRAM] = 0;/;
