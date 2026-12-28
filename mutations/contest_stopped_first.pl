# A selection that is suspended is told as over.
s/\$this->situation\(\) \?\? (\$this->result\(\) \?\? .*?\$this->over\(\));/$1 ?? \$this->situation();/;
