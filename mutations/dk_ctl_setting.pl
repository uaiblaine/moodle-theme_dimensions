# Let core's picker store any colour for the controls.
s/(get_string\('darkcontrolcolor_desc'[^\n]*\n\s*\$setting = new )hexcolour_setting\(/$1admin_setting_configcolourpicker(/;
