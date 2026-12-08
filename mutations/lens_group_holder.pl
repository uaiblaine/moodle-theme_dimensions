# Host and Room are read from the address for a holder alone.
s/        if \(in_array\(\$group, self::HOLDER_GROUPS, true\) && !\(self::guide_offered\(\) && scope::guide_holder\(\)\)\) \{/        if (false) {/;
