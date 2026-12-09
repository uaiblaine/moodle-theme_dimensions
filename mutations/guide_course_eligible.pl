# The live service's course predicate admits a course inside a holder's narrowing only when it is eligible.
s/            return null;\n        \}\n        return self::eligible\(\$row, \$memo\) \? \$row : null;/            return null;\n        }\n        return \$row;/;
