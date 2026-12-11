# The instance's raw cost instead of the showcase's rule: no plugin default, and no cost is still a price.
s/return price::cost\(\$instance, \[\$instance->enrol => \(float\) \$plugin->get_config\('cost'\)\]\);/return (float) \$instance->cost;/;
