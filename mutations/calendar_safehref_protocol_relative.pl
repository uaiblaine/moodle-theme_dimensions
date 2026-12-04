# Accept any address that resolves to a web scheme: `//host` and `/\\host` read as relative and leave the site.
s/ && \(absolute \|\| resolved\.origin === window\.location\.origin\)//;
