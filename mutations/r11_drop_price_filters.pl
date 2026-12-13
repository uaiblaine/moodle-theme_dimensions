# Count only the search, the dates and the tree as narrowing (R11-M1, the R10 draft): a request narrowed by the
# favourites, a status chip or a field filter falls onto the grouped page and loses the subcategories' courses.
s/\$staysflat = \$this->flatnamed \|\| \$this->has_filters\(\);/\$staysflat = \$this->flatnamed || \$this->search !== '' || \$this->datefrom !== '' || \$this->dateto !== '' || \$this->cat > 0;/;
