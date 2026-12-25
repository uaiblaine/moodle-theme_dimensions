# Drop the activity filter on the way to the viewer's own report.
s/\$params\['mod'\] = \$moduleid;/unset(\$params['mod']);/;
