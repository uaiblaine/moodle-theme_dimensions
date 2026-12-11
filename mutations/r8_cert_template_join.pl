# An issue whose template is gone is linked to a view that cannot open it.
s/JOIN \{tool_certificate_templates\} t ON t\.id = i\.templateid/LEFT JOIN {tool_certificate_templates} t ON t.id = i.templateid/;
