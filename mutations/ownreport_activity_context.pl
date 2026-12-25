# Judge who is a learner in the course when the request names an activity.
s/\$learnercontext = module_context::instance\(\$cm->id\);/\$learnercontext = \$coursecontext;/;
