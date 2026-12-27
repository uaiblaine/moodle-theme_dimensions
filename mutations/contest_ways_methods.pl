# A selection that does not go on still offers its methods.
s/(\? self::STATE_CLOSED : \$this->state,\n\s*)\[\]/$1\$this->methods/;
