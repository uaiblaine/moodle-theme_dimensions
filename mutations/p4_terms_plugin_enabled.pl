# A gateway plugin disabled on the site is offered.
s/            if \(!isset\(\$enabled\[\$gateway\]\)\) \{\n                continue;/            if (false) {\n                continue;/;
