# A course narrowing reaches an added course only when it is eligible: without it any course id is a narrowing.
s/return self::eligible\(\$row, \$memo\) \? \$row : null;/return \$row;/;
