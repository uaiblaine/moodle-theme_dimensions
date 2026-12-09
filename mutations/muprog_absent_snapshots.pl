# Without muprog its snapshots stay claimed: GitHub's CI reddens on files no entry reads.
s/        if \(!\(\$muprog \?\? self::muprog\(\)\)\) \{\n            \$files = array_values/        if (false) {\n            \$files = array_values/;
