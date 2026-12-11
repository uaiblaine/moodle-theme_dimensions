# The grouped organisation keeps a price facet its panels do not count.
s/\$this->price = !\$this->is_grouped\(\) && in_array\(/\$this->price = in_array(/;
