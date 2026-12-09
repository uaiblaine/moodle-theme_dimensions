# A place is compared with its spaces collapsed: without it "Sala  101" and "sala 101" are two rooms.
s/        return trim\(preg_replace\('\/\\s\+\/u', ' ', \$location\) \?\? ''\);/        return trim(\$location);/;
