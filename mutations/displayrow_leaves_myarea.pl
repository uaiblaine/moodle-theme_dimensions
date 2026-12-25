# Leave core's row in "My area" as well: the destination is listed twice.
s/bool => \$row\['url'\] !== \$url/bool => true/;
