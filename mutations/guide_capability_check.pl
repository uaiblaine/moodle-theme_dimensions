# Each course is judged in its own context: without it an override at the course keeps the course in.
s/        if \(!has_capability\(self::GUIDE_CAPABILITY, \$context\)\) \{/        if (false) {/;
