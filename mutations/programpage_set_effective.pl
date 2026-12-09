# A set's delayed completion folds it before its time.
s/'completed' => self::in_effect\(\$completions, \(int\) \$group\['id'\], \$now\),/'completed' => isset(\$completions[(int) \$group['id']]),/;
