# The open stage is told while the selection is suspended.
s/\$this->situation\(\) \?\? \$this->result\(\) \?\? \$this->open\(\) \?\?/\$this->result() ?? \$this->open() ?? \$this->situation() ??/;
