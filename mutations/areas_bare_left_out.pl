# Draw no areas section where the rule left no poster: a search in place lists its areas nowhere.
s/\$areas \?\? \(\$isgrouped && \$this->result->pruned \? .*? : null\)/\$areas/;
