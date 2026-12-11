# A window that opens later states no price, which is not the rule.
s/(\$end = \(int\) \$instance->enrolenddate;)/if ((int) (\$instance->enrolstartdate ?? 0) > \$now) {\n                continue;\n            }\n            $1/;
