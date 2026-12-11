# A tie keeps the first instance's account alone (strict first-wins), instead of every instance at the amount.
s/round\(\$candidate\['cost'\], 2\) === round\(\$lowest\['cost'\], 2\)/\$candidate['id'] === \$lowest['id']/;
