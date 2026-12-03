# One snapshot more than KEEP is kept.
s/array_slice\(self::all\(\), self::KEEP\)/array_slice(self::all(), self::KEEP + 1)/;
