# A tie keeps the first instance's account alone (strict first-wins), instead of every instance at the amount.
s/&& self::rounded\(\$candidate\['cost'\], \$currency\) === self::rounded\(\$lowest\['cost'\], \$currency\)/\&\& \$candidate['id'] === \$lowest['id']/;
