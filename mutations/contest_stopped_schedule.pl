# A stage is open while the selection is suspended.
s/\$isrunning = !\$this->board->is_stopped\(\)/\$isrunning = true/;
