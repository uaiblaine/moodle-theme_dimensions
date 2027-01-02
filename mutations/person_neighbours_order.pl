# The neighbours follow core's order by surname, and the picker beside them the report's.
s/classreport::ordered\(\$this->page->context, \(int\) \$this->group\(\$output\)\)/array_keys(\$listed)/;
