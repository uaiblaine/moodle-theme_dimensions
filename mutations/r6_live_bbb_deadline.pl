# Never stop a BigBlueButton read at its deadline.
s/if \(\$this->clock\(\) >= \$deadline\)/if (false)/;
