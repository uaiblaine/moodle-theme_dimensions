# A selection's card has no kind.
s/\$kind = contest::named_as\(\(int\) \$this->values->model\);/\$kind = (int) \$this->values->model;/;
