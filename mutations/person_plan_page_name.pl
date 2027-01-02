# The plan's page prints its name again under the header that says it.
s/\$data->dimperson = personpage::current\(\$this->page\) !== null;(\n\s+\$data->dimproficientlabel)/\$data->dimperson = false;$1/;
