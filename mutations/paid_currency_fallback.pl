# An instance without a currency falls back to its plugin's default, as an earlier draft did.
s/(\$currency = trim\(\(string\) \(\$instance->currency \?\? ''\)\);)/$1\n        if (\$currency === '') {\n            \$currency = (string) get_config('enrol_' . \$instance->enrol, 'currency');\n        }/;
