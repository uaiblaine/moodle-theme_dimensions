# Registration is over when one of its rounds is.
s/count\(\$ended\) === count\(\$stages\)/count(\$ended) > 0/;
