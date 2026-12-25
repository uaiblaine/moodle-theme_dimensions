# Ignore the learner the request names: the viewer's own report would redirect to itself.
s/optional_param\(classreport::PARAM_USER, null, PARAM_INT\)/0/;
