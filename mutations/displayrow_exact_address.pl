# Take out a row of another page that ends in the same fragment.
s/bool => \$row\['url'\] !== \$url/bool => !str_ends_with(\$row['url'], \$url)/;
